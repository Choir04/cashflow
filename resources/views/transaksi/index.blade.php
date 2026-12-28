@extends('layouts.app')

@section('title', 'Transaksi Kas')
@section('header', 'Transaksi Kas')
@section('subheader', auth()->user()->canManageKas() ? 'Catat, verifikasi, dan kelola seluruh pemasukan serta pengeluaran kas' : 'Daftar transparansi transaksi kas yang telah diverifikasi')

@section('content')
@php $isManager = auth()->user()->canManageKas(); @endphp

{{-- Summary strip --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Total Pemasukan (Filter)</p>
        <p class="mt-1.5 text-xl font-bold text-emerald-600 tabular-nums">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Total Pengeluaran (Filter)</p>
        <p class="mt-1.5 text-xl font-bold text-rose-600 tabular-nums">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4 text-white shadow-xs">
        <p class="text-xs font-medium tracking-wider text-slate-400 uppercase">Saldo Kas Saat Ini</p>
        <p class="mt-1.5 text-xl font-bold tabular-nums">Rp {{ number_format($saldoKas, 0, ',', '.') }}</p>
    </div>
</div>

{{-- Filter Bar --}}
<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
    <form method="GET" action="{{ route('transaksi.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau keterangan..."
                   class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
        </div>
        <div>
            <select name="tipe" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                <option value="">Semua Tipe</option>
                <option value="masuk" @selected(request('tipe') === 'masuk')>Pemasukan</option>
                <option value="keluar" @selected(request('tipe') === 'keluar')>Pengeluaran</option>
            </select>
        </div>
        <div>
            <select name="category_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->nama }} ({{ $cat->tipe }})</option>
                @endforeach
            </select>
        </div>
        @if ($isManager)
            <div>
                <select name="status" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                    <option value="">Semua Status</option>
                    <option value="verified" @selected(request('status') === 'verified')>Terverifikasi</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                </select>
            </div>
        @endif
        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('transaksi.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    @if ($isManager)
        <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
            <a href="{{ route('transaksi.create', ['tipe' => 'masuk']) }}" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                + Pemasukan
            </a>
            <a href="{{ route('transaksi.create', ['tipe' => 'keluar']) }}" class="rounded-lg bg-rose-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                − Pengeluaran
            </a>
        </div>
    @endif
</div>

{{-- Table --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Kode & Tanggal</th>
                    <th class="px-5 py-3">Keterangan</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Metode</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Nominal</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transaksis as $trx)
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <p class="font-mono text-xs font-semibold text-slate-900">{{ $trx->kode_transaksi }}</p>
                            <p class="text-xs text-slate-500">{{ $trx->tanggal->translatedFormat('d M Y') }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <a href="{{ route('transaksi.show', $trx) }}" class="font-medium text-slate-900 hover:text-emerald-600">
                                {{ Str::limit($trx->keterangan, 48) }}
                            </a>
                            @if ($trx->anggota)
                                <p class="text-xs text-slate-500">Anggota: {{ $trx->anggota->nama }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $trx->category?->warna ?? '#64748b' }}"></span>
                                {{ $trx->category?->nama ?? '-' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs font-medium text-slate-600 uppercase">
                            {{ $trx->metode_pembayaran }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            @if ($trx->status === 'verified')
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Terverifikasi</span>
                            @elseif ($trx->status === 'pending')
                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Pending</span>
                            @else
                                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Ditolak</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums {{ $trx->tipe === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $trx->tipe === 'masuk' ? '+' : '−' }} Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('transaksi.show', $trx) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                @if ($isManager)
                                    <a href="{{ route('transaksi.edit', $trx) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Edit</a>
                                    <form method="POST" action="{{ route('transaksi.destroy', $trx) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">
                            Tidak ada transaksi yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($transaksis->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">
            {{ $transaksis->links() }}
        </div>
    @endif
</div>
@endsection
