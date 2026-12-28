@extends('layouts.app')

@section('title', 'Detail Transaksi')
@section('header', 'Detail Transaksi')
@section('subheader', $transaksi->kode_transaksi)

@section('content')
@php
    $isManager = auth()->user()->canManageKas();
    $isOwner = auth()->user()->anggota && $transaksi->anggota_id === auth()->user()->anggota->id;
@endphp

<div class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <p class="font-mono text-xs font-semibold text-slate-500">{{ $transaksi->kode_transaksi }}</p>
                <h2 class="mt-1 text-3xl font-bold tabular-nums {{ $transaksi->tipe === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $transaksi->tipe === 'masuk' ? '+' : '−' }} Rp {{ number_format((float) $transaksi->nominal, 0, ',', '.') }}
                </h2>
                <p class="mt-1 text-sm text-slate-600">{{ $transaksi->keterangan }}</p>
            </div>

            <div class="flex flex-col items-end gap-2">
                @if ($transaksi->status === 'verified')
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Terverifikasi</span>
                @elseif ($transaksi->status === 'pending')
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu Verifikasi</span>
                @else
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">Ditolak</span>
                @endif
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 uppercase">
                    {{ $transaksi->tipe === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}
                </span>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Tanggal Transaksi</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $transaksi->tanggal->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Kategori</dt>
                <dd class="mt-1 inline-flex items-center gap-1.5 font-medium text-slate-900">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $transaksi->category?->warna ?? '#64748b' }}"></span>
                    {{ $transaksi->category?->nama ?? '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Metode Pembayaran</dt>
                <dd class="mt-1 font-medium text-slate-900 uppercase">{{ $transaksi->metode_pembayaran }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Anggota Terkait</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $transaksi->anggota?->nama ?? 'Umum' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Dicatat Oleh</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $transaksi->creator?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500 uppercase">Diverifikasi Oleh</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    {{ $transaksi->verifier?->name ?? '-' }}
                    @if ($transaksi->verified_at)
                        <span class="text-xs text-slate-500">({{ $transaksi->verified_at->translatedFormat('d M Y H:i') }})</span>
                    @endif
                </dd>
            </div>
            @if ($transaksi->catatan_verifikasi)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase">Catatan Verifikasi</dt>
                    <dd class="mt-1 rounded-lg bg-slate-50 p-3 text-slate-700">{{ $transaksi->catatan_verifikasi }}</dd>
                </div>
            @endif
        </dl>

        @if ($transaksi->bukti_pembayaran && ($isManager || $isOwner))
            <div class="mt-5 border-t border-slate-100 pt-5">
                <p class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Bukti / Nota</p>
                <a href="{{ route('transaksi.bukti', $transaksi) }}" target="_blank"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100">
                    Buka Bukti Pembayaran ↗
                </a>
            </div>
        @endif

        @if ($isManager && $transaksi->status === 'pending')
            <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <form method="POST" action="{{ route('transaksi.verify', $transaksi) }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        ✓ Setujui & Verifikasi
                    </button>
                </form>

                <form method="POST" action="{{ route('transaksi.reject', $transaksi) }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="catatan_verifikasi" required placeholder="Alasan penolakan..."
                           class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-rose-500">
                    <button type="submit" class="shrink-0 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                        Tolak
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="flex items-center justify-between">
        <a href="{{ route('transaksi.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← Kembali ke Daftar Transaksi</a>
        @if ($isManager)
            <div class="flex items-center gap-2">
                <a href="{{ route('transaksi.edit', $transaksi) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Edit</a>
            </div>
        @endif
    </div>
</div>
@endsection
