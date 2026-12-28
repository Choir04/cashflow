<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function index(Request $request): View
    {
        $query = Anggota::query()
            ->with('user')
            ->withCount([
                'monthlyDues as lunas_count' => fn ($q) => $q->where('status', 'lunas'),
                'monthlyDues as belum_bayar_count' => fn ($q) => $q->where('status', 'belum_bayar'),
            ]);

        if ($search = trim((string) $request->string('search'))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_anggota', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $anggotas = $query->orderBy('nama')->paginate(12)->withQueryString();

        $summary = [
            'total' => Anggota::query()->count(),
            'aktif' => Anggota::query()->where('status', 'aktif')->count(),
            'nonaktif' => Anggota::query()->where('status', 'nonaktif')->count(),
        ];

        return view('anggota.index', [
            'anggotas' => $anggotas,
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        $unlinkedUsers = User::query()
            ->doesntHave('anggota')
            ->where('role', UserRole::Anggota->value)
            ->orderBy('name')
            ->get();

        return view('anggota.create', [
            'nextKode' => Anggota::generateKode(),
            'unlinkedUsers' => $unlinkedUsers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_anggota' => ['required', 'string', 'max:20', 'unique:anggotas,kode_anggota'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_gabung' => ['required', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'user_id' => ['nullable', 'exists:users,id', 'unique:anggotas,user_id'],
        ], [
            'kode_anggota.required' => 'Kode anggota wajib diisi.',
            'kode_anggota.unique' => 'Kode anggota sudah digunakan.',
            'nama.required' => 'Nama anggota wajib diisi.',
            'user_id.unique' => 'Akun pengguna tersebut sudah terhubung dengan anggota lain.',
        ]);

        $anggota = Anggota::query()->create($validated);
        ActivityLog::record('create_anggota', "Menambahkan anggota {$anggota->nama} ({$anggota->kode_anggota}).");

        return redirect()->route('anggota.index')->with('success', 'Data anggota berhasil ditambahkan.');
    }

    public function show(Anggota $anggota): View
    {
        $anggota->load([
            'user',
            'monthlyDues' => fn ($q) => $q->orderByDesc('tahun')->orderByDesc('bulan'),
            'transaksis' => fn ($q) => $q->with('category')->orderByDesc('tanggal')->limit(10),
        ]);

        return view('anggota.show', [
            'anggota' => $anggota,
            'totalLunas' => (float) $anggota->monthlyDues->where('status', 'lunas')->sum('nominal'),
            'totalTunggakan' => (float) $anggota->monthlyDues->where('status', 'belum_bayar')->sum('nominal'),
        ]);
    }

    public function edit(Anggota $anggota): View
    {
        $unlinkedUsers = User::query()
            ->where(function ($query) use ($anggota): void {
                $query->doesntHave('anggota')
                    ->orWhere('id', $anggota->user_id);
            })
            ->orderBy('name')
            ->get();

        return view('anggota.edit', [
            'anggota' => $anggota,
            'unlinkedUsers' => $unlinkedUsers,
        ]);
    }

    public function update(Request $request, Anggota $anggota): RedirectResponse
    {
        $validated = $request->validate([
            'kode_anggota' => ['required', 'string', 'max:20', Rule::unique('anggotas', 'kode_anggota')->ignore($anggota->id)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_gabung' => ['required', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('anggotas', 'user_id')->ignore($anggota->id)],
        ]);

        $anggota->update($validated);
        ActivityLog::record('update_anggota', "Memperbarui data anggota {$anggota->nama} ({$anggota->kode_anggota}).");

        return redirect()->route('anggota.index')->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota): RedirectResponse
    {
        if ($anggota->monthlyDues()->where('status', 'lunas')->exists() || $anggota->transaksis()->exists()) {
            $anggota->update(['status' => 'nonaktif']);
            ActivityLog::record('deactivate_anggota', "Menonaktifkan anggota {$anggota->nama} karena sudah memiliki riwayat pembayaran.");

            return back()->with('success', 'Anggota memiliki riwayat transaksi/iuran sehingga status diubah menjadi nonaktif.');
        }

        $nama = $anggota->nama;
        $anggota->delete();
        ActivityLog::record('delete_anggota', "Menghapus anggota {$nama}.");

        return back()->with('success', 'Data anggota berhasil dihapus.');
    }
}
