<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Anggota;
use App\Models\Category;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Transaksi::query()->with(['category', 'anggota', 'creator', 'verifier']);

        if (! $user->canManageKas()) {
            $query->where('status', 'verified');
        } elseif ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->string('search'))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($tipe = $request->string('tipe')->toString()) {
            $query->where('tipe', $tipe);
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($dariTanggal = $request->string('dari_tanggal')->toString()) {
            $query->whereDate('tanggal', '>=', $dariTanggal);
        }

        if ($sampaiTanggal = $request->string('sampai_tanggal')->toString()) {
            $query->whereDate('tanggal', '<=', $sampaiTanggal);
        }

        $filteredTotalsQuery = clone $query;
        $totalMasuk = (float) (clone $filteredTotalsQuery)->where('status', 'verified')->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = (float) (clone $filteredTotalsQuery)->where('status', 'verified')->where('tipe', 'keluar')->sum('nominal');

        $transaksis = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();
        $categories = Category::query()->orderBy('tipe')->orderBy('nama')->get();

        return view('transaksi.index', [
            'transaksis' => $transaksis,
            'categories' => $categories,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldoKas' => Transaksi::currentBalance(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('transaksi.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('tipe')->orderBy('nama')->get(),
            'anggotas' => Anggota::query()->where('status', 'aktif')->orderBy('nama')->get(),
            'defaultTipe' => in_array($request->string('tipe')->toString(), ['masuk', 'keluar'], true)
                ? $request->string('tipe')->toString()
                : 'masuk',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'category_id' => ['required', 'exists:categories,id'],
            'anggota_id' => ['nullable', 'exists:anggotas,id'],
            'nominal' => ['required', 'numeric', 'min:100', 'max:999999999999'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'keterangan' => ['required', 'string', 'max:500'],
            'status' => ['nullable', Rule::in(['verified', 'pending'])],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'nominal.min' => 'Nominal minimal Rp 100.',
            'bukti_pembayaran.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'bukti_pembayaran.max' => 'Ukuran file bukti maksimal 2 MB.',
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);
        if ($category->tipe !== $validated['tipe']) {
            return back()->withErrors([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.',
            ])->withInput();
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti', 'local');
        }

        $status = $validated['status'] ?? 'verified';

        $transaksi = DB::transaction(function () use ($validated, $buktiPath, $status, $request): Transaksi {
            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => Transaksi::generateKode($validated['tipe'], $validated['tanggal']),
                'tanggal' => $validated['tanggal'],
                'tipe' => $validated['tipe'],
                'category_id' => $validated['category_id'],
                'anggota_id' => $validated['anggota_id'] ?? null,
                'nominal' => $validated['nominal'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'keterangan' => $validated['keterangan'],
                'bukti_pembayaran' => $buktiPath,
                'status' => $status,
                'created_by' => $request->user()->id,
                'verified_by' => $status === 'verified' ? $request->user()->id : null,
                'verified_at' => $status === 'verified' ? now() : null,
            ]);

            ActivityLog::record(
                'create_transaksi',
                "Mencatat transaksi {$transaksi->kode_transaksi} ({$transaksi->tipe}) sebesar Rp ".number_format((float) $transaksi->nominal, 0, ',', '.').'.'
            );

            return $transaksi;
        });

        return redirect()->route('transaksi.index')->with('success', "Transaksi {$transaksi->kode_transaksi} berhasil disimpan.");
    }

    public function show(Request $request, Transaksi $transaksi): View
    {
        $user = $request->user();

        if (! $user->canManageKas() && $transaksi->status !== 'verified') {
            abort(403, 'Anda tidak memiliki akses melihat transaksi ini.');
        }

        $transaksi->load(['category', 'anggota', 'creator', 'verifier', 'monthlyDue']);

        return view('transaksi.show', [
            'transaksi' => $transaksi,
        ]);
    }

    public function edit(Transaksi $transaksi): View
    {
        return view('transaksi.edit', [
            'transaksi' => $transaksi,
            'categories' => Category::query()->orderBy('tipe')->orderBy('nama')->get(),
            'anggotas' => Anggota::query()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'category_id' => ['required', 'exists:categories,id'],
            'anggota_id' => ['nullable', 'exists:anggotas,id'],
            'nominal' => ['required', 'numeric', 'min:100', 'max:999999999999'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'keterangan' => ['required', 'string', 'max:500'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);
        if ($category->tipe !== $validated['tipe']) {
            return back()->withErrors([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.',
            ])->withInput();
        }

        $buktiPath = $transaksi->bukti_pembayaran;
        if ($request->hasFile('bukti_pembayaran')) {
            if ($buktiPath && Storage::disk('local')->exists($buktiPath)) {
                Storage::disk('local')->delete($buktiPath);
            }
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti', 'local');
        }

        $transaksi->update([
            'tanggal' => $validated['tanggal'],
            'tipe' => $validated['tipe'],
            'category_id' => $validated['category_id'],
            'anggota_id' => $validated['anggota_id'] ?? null,
            'nominal' => $validated['nominal'],
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'keterangan' => $validated['keterangan'],
            'bukti_pembayaran' => $buktiPath,
        ]);

        ActivityLog::record('update_transaksi', "Memperbarui transaksi {$transaksi->kode_transaksi}.");

        return redirect()->route('transaksi.index')->with('success', "Transaksi {$transaksi->kode_transaksi} berhasil diperbarui.");
    }

    public function verify(Request $request, Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->status !== 'pending') {
            return back()->with('error', 'Transaksi ini tidak dalam status menunggu verifikasi.');
        }

        $transaksi->update([
            'status' => 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $request->string('catatan_verifikasi')->toString() ?: 'Disetujui.',
        ]);

        ActivityLog::record('verify_transaksi', "Memverifikasi transaksi {$transaksi->kode_transaksi}.");

        return back()->with('success', "Transaksi {$transaksi->kode_transaksi} telah diverifikasi.");
    }

    public function reject(Request $request, Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->status !== 'pending') {
            return back()->with('error', 'Transaksi ini tidak dalam status menunggu verifikasi.');
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:255'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $transaksi->update([
            'status' => 'rejected',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $validated['catatan_verifikasi'],
        ]);

        ActivityLog::record('reject_transaksi', "Menolak transaksi {$transaksi->kode_transaksi}: {$validated['catatan_verifikasi']}.");

        return back()->with('success', "Transaksi {$transaksi->kode_transaksi} ditolak.");
    }

    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->monthlyDue()->exists()) {
            return back()->with('error', 'Transaksi ini terkait dengan iuran bulanan yang lunas. Kelola melalui menu Iuran Bulanan.');
        }

        if ($transaksi->bukti_pembayaran && Storage::disk('local')->exists($transaksi->bukti_pembayaran)) {
            Storage::disk('local')->delete($transaksi->bukti_pembayaran);
        }

        $kode = $transaksi->kode_transaksi;
        $transaksi->delete();
        ActivityLog::record('delete_transaksi', "Menghapus transaksi {$kode}.");

        return redirect()->route('transaksi.index')->with('success', "Transaksi {$kode} berhasil dihapus.");
    }

    public function bukti(Request $request, Transaksi $transaksi): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $user->anggota && $transaksi->anggota_id === $user->anggota->id;

        if (! $user->canManageKas() && ! $isOwner) {
            abort(403, 'Anda tidak berhak mengakses bukti transaksi ini.');
        }

        abort_unless(
            $transaksi->bukti_pembayaran && Storage::disk('local')->exists($transaksi->bukti_pembayaran),
            404,
            'File bukti tidak ditemukan.'
        );

        return Storage::disk('local')->response($transaksi->bukti_pembayaran);
    }
}
