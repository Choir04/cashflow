<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Anggota;
use App\Models\Category;
use App\Models\MonthlyDue;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyDueController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tahun = $request->integer('tahun') ?: (int) now()->year;
        $bulan = $request->has('bulan') && $request->input('bulan') !== '' ? $request->integer('bulan') : null;
        $status = $request->string('status')->toString();

        $query = MonthlyDue::query()->with(['anggota', 'transaksi', 'verifier']);

        if (! $user->canManageKas()) {
            $anggota = $user->anggota;
            if (! $anggota) {
                return view('iuran.index', [
                    'dues' => collect(),
                    'isManager' => false,
                    'hasAnggotaProfile' => false,
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'status' => $status,
                    'bulanList' => MonthlyDue::NAMA_BULAN,
                    'tahunList' => range((int) now()->year + 1, (int) now()->year - 3),
                    'summary' => ['total' => 0, 'lunas' => 0, 'menunggu' => 0, 'belum_bayar' => 0],
                ]);
            }

            $query->where('anggota_id', $anggota->id);
        }

        $query->where('tahun', $tahun);

        if ($bulan) {
            $query->where('bulan', $bulan);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($user->canManageKas() && ($search = trim((string) $request->string('search')))) {
            $query->whereHas('anggota', function ($builder) use ($search): void {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_anggota', 'like', "%{$search}%");
            });
        }

        $summaryBase = clone $query;
        $summary = [
            'total' => (float) (clone $summaryBase)->sum('nominal'),
            'lunas' => (float) (clone $summaryBase)->where('status', 'lunas')->sum('nominal'),
            'menunggu' => (float) (clone $summaryBase)->where('status', 'menunggu_verifikasi')->sum('nominal'),
            'belum_bayar' => (float) (clone $summaryBase)->where('status', 'belum_bayar')->sum('nominal'),
        ];

        $dues = $query->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('anggota_id')
            ->paginate(15)
            ->withQueryString();

        $availableYears = MonthlyDue::query()
            ->select('tahun')
            ->distinct()
            ->pluck('tahun')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('iuran.index', [
            'dues' => $dues,
            'isManager' => $user->canManageKas(),
            'hasAnggotaProfile' => true,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'status' => $status,
            'bulanList' => MonthlyDue::NAMA_BULAN,
            'tahunList' => $availableYears,
            'summary' => $summary,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'nominal' => ['required', 'numeric', 'min:1000', 'max:99999999'],
        ], [
            'nominal.min' => 'Nominal iuran minimal Rp 1.000.',
        ]);

        $createdCount = DB::transaction(function () use ($validated): int {
            $activeAnggotas = Anggota::query()->where('status', 'aktif')->get(['id']);
            $created = 0;

            foreach ($activeAnggotas as $anggota) {
                $due = MonthlyDue::query()->firstOrCreate(
                    [
                        'anggota_id' => $anggota->id,
                        'bulan' => (int) $validated['bulan'],
                        'tahun' => (int) $validated['tahun'],
                    ],
                    [
                        'nominal' => $validated['nominal'],
                        'status' => 'belum_bayar',
                    ]
                );

                if ($due->wasRecentlyCreated) {
                    $created++;
                }
            }

            $bulanNama = MonthlyDue::NAMA_BULAN[(int) $validated['bulan']];
            ActivityLog::record(
                'generate_iuran',
                "Membuat {$created} tagihan iuran periode {$bulanNama} {$validated['tahun']} (Rp ".number_format((float) $validated['nominal'], 0, ',', '.').').'
            );

            return $created;
        });

        $bulanNama = MonthlyDue::NAMA_BULAN[(int) $validated['bulan']];

        return back()->with('success', "Berhasil membuat {$createdCount} tagihan iuran baru untuk {$bulanNama} {$validated['tahun']}.");
    }

    public function payDirect(Request $request, MonthlyDue $due): RedirectResponse
    {
        if ($due->status === 'lunas') {
            return back()->with('error', 'Tagihan iuran ini sudah berstatus lunas.');
        }

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($due, $validated, $request): void {
            $iuranCategory = $this->resolveIuranCategory();
            $due->loadMissing('anggota');

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => Transaksi::generateKode('masuk', $validated['tanggal_bayar']),
                'tanggal' => $validated['tanggal_bayar'],
                'tipe' => 'masuk',
                'category_id' => $iuranCategory->id,
                'anggota_id' => $due->anggota_id,
                'nominal' => $due->nominal,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'keterangan' => "Pembayaran Iuran {$due->periode_label} - {$due->anggota->nama}",
                'bukti_pembayaran' => $due->bukti_pembayaran,
                'status' => 'verified',
                'created_by' => $request->user()->id,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $due->update([
                'status' => 'lunas',
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'catatan' => $validated['catatan'] ?? 'Pembayaran dicatat langsung oleh pengelola.',
                'transaksi_id' => $transaksi->id,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            ActivityLog::record('pay_iuran', "Mencatat pelunasan iuran {$due->periode_label} untuk {$due->anggota->nama}.");
        });

        return back()->with('success', "Iuran {$due->periode_label} berhasil ditandai lunas dan otomatis tercatat di Transaksi Kas.");
    }

    public function submitProof(Request $request, MonthlyDue $due): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->anggota && $due->anggota_id === $user->anggota->id, 403, 'Anda hanya dapat mengirim bukti untuk iuran Anda sendiri.');

        if ($due->status === 'lunas') {
            return back()->with('error', 'Tagihan iuran ini sudah lunas.');
        }

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::in(['transfer', 'qris', 'tunai'])],
            'bukti_pembayaran' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_pembayaran.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        if ($due->bukti_pembayaran && Storage::disk('local')->exists($due->bukti_pembayaran)) {
            Storage::disk('local')->delete($due->bukti_pembayaran);
        }

        $path = $request->file('bukti_pembayaran')->store('bukti', 'local');

        $due->update([
            'status' => 'menunggu_verifikasi',
            'tanggal_bayar' => $validated['tanggal_bayar'],
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'bukti_pembayaran' => $path,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        ActivityLog::record('submit_iuran', "Mengunggah bukti pembayaran iuran {$due->periode_label}.");

        return back()->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi bendahara.');
    }

    public function verify(Request $request, MonthlyDue $due): RedirectResponse
    {
        if ($due->status !== 'menunggu_verifikasi') {
            return back()->with('error', 'Hanya iuran berstatus menunggu verifikasi yang dapat disetujui.');
        }

        DB::transaction(function () use ($due, $request): void {
            $iuranCategory = $this->resolveIuranCategory();
            $due->loadMissing('anggota');
            $tanggal = ($due->tanggal_bayar ?? now())->toDateString();

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => Transaksi::generateKode('masuk', $tanggal),
                'tanggal' => $tanggal,
                'tipe' => 'masuk',
                'category_id' => $iuranCategory->id,
                'anggota_id' => $due->anggota_id,
                'nominal' => $due->nominal,
                'metode_pembayaran' => $due->metode_pembayaran ?? 'transfer',
                'keterangan' => "Pembayaran Iuran {$due->periode_label} - {$due->anggota->nama}",
                'bukti_pembayaran' => $due->bukti_pembayaran,
                'status' => 'verified',
                'created_by' => $request->user()->id,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $due->update([
                'status' => 'lunas',
                'transaksi_id' => $transaksi->id,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            ActivityLog::record('verify_iuran', "Memverifikasi iuran {$due->periode_label} milik {$due->anggota->nama}.");
        });

        return back()->with('success', "Pembayaran iuran {$due->periode_label} berhasil diverifikasi & masuk ke saldo kas.");
    }

    public function reject(Request $request, MonthlyDue $due): RedirectResponse
    {
        if ($due->status !== 'menunggu_verifikasi') {
            return back()->with('error', 'Hanya iuran berstatus menunggu verifikasi yang dapat ditolak.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $due->loadMissing('anggota');
        $due->update([
            'status' => 'belum_bayar',
            'catatan' => 'Ditolak: '.$validated['catatan'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        ActivityLog::record('reject_iuran', "Menolak bukti iuran {$due->periode_label} milik {$due->anggota->nama}: {$validated['catatan']}.");

        return back()->with('success', 'Bukti pembayaran ditolak dan status dikembalikan menjadi belum bayar.');
    }

    public function bukti(Request $request, MonthlyDue $due): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $user->anggota && $due->anggota_id === $user->anggota->id;

        if (! $user->canManageKas() && ! $isOwner) {
            abort(403, 'Anda tidak berhak melihat bukti pembayaran ini.');
        }

        abort_unless(
            $due->bukti_pembayaran && Storage::disk('local')->exists($due->bukti_pembayaran),
            404,
            'File bukti pembayaran tidak ditemukan.'
        );

        return Storage::disk('local')->response($due->bukti_pembayaran);
    }

    private function resolveIuranCategory(): Category
    {
        return Category::query()->firstOrCreate(
            ['nama' => 'Iuran Bulanan', 'tipe' => 'masuk'],
            ['warna' => '#10b981', 'deskripsi' => 'Pembayaran iuran kas rutin anggota', 'is_active' => true]
        );
    }
}
