@extends('layouts.app')

@section('title', 'Data Anggota')
@section('header', 'Data Anggota')
@section('subheader', 'Kelola daftar anggota dan pantau kepatuhan pembayaran iuran')

@section('content')
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Total Anggota</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Aktif</p>
        <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['aktif'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Nonaktif</p>
        <p class="mt-1 text-2xl font-bold text-slate-500">{{ $summary['nonaktif'] }}</p>
    </div>
</div>

<div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
    <form method="GET" action="{{ route('anggota.index') }}" class="flex flex-wrap items-center gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, email, HP..."
               class="w-60 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
    </form>

    <a href="{{ route('anggota.create') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
        + Tambah Anggota
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Nama & Kontak</th>
                    <th class="px-5 py-3">Akun Login</th>
                    <th class="px-5 py-3">Iuran</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($anggotas as $anggota)
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $anggota->kode_anggota }}</td>
                        <td class="px-5 py-3.5">
                            <a href="{{ route('anggota.show', $anggota) }}" class="font-medium text-slate-900 hover:text-emerald-600">{{ $anggota->nama }}</a>
                            <p class="text-xs text-slate-500">{{ $anggota->email ?? '-' }} · {{ $anggota->no_hp ?? '-' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                            @if ($anggota->user)
                                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 font-medium text-indigo-700">Terhubung</span>
                            @else
                                <span class="text-slate-400">Belum ada</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                            <span class="font-semibold text-emerald-600">{{ $anggota->lunas_count }} lunas</span>
                            @if ($anggota->belum_bayar_count > 0)
                                <span class="ml-1.5 font-semibold text-rose-600">{{ $anggota->belum_bayar_count }} tunggakan</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            @if ($anggota->status === 'aktif')
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('anggota.show', $anggota) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                <a href="{{ route('anggota.edit', $anggota) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Edit</a>
                                <form method="POST" action="{{ route('anggota.destroy', $anggota) }}" onsubmit="return confirm('Hapus/nonaktifkan anggota ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data anggota.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($anggotas->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">{{ $anggotas->links() }}</div>
    @endif
</div>
@endsection
