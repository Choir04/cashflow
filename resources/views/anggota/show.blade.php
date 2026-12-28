@extends('layouts.app')

@section('title', 'Detail Anggota')
@section('header', $anggota->nama)
@section('subheader', $anggota->kode_anggota . ' — Bergabung ' . $anggota->tanggal_gabung->translatedFormat('d F Y'))

@section('content')
<div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Profil Anggota</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $anggota->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                    {{ ucfirst($anggota->status) }}
                </span>
            </div>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Email</dt>
                    <dd class="font-medium text-slate-900">{{ $anggota->email ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">No. HP</dt>
                    <dd class="font-medium text-slate-900">{{ $anggota->no_hp ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Alamat</dt>
                    <dd class="font-medium text-slate-900">{{ $anggota->alamat ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Akun Login</dt>
                    <dd class="font-medium text-slate-900">{{ $anggota->user?->email ?? 'Belum ditautkan' }}</dd>
                </div>
            </dl>
            <div class="mt-4 flex gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('anggota.edit', $anggota) }}" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-center text-xs font-semibold text-white hover:bg-slate-800">Edit</a>
                <a href="{{ route('anggota.index') }}" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-center text-xs font-medium text-slate-700">Kembali</a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-medium text-slate-500 uppercase">Total Lunas</p>
                <p class="mt-1 text-base font-bold text-emerald-600 tabular-nums">Rp {{ number_format($totalLunas, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-medium text-slate-500 uppercase">Tunggakan</p>
                <p class="mt-1 text-base font-bold text-rose-600 tabular-nums">Rp {{ number_format($totalTunggakan, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs lg:col-span-2">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Iuran Bulanan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Tgl Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($anggota->monthlyDues as $due)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $due->periode_label }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums">Rp {{ number_format((float) $due->nominal, 0, ',', '.') }}</td>
                            <td class="px-5 py-3">
                                @if ($due->status === 'lunas')
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Lunas</span>
                                @elseif ($due->status === 'menunggu_verifikasi')
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Verifikasi</span>
                                @else
                                    <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Belum Bayar</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $due->tanggal_bayar?->translatedFormat('d M Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada tagihan iuran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
