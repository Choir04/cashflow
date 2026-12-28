@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('header', 'Laporan Keuangan Kas')
@section('subheader', 'Ringkasan saldo awal, arus kas periode, rekap per kategori, cetak & export CSV')

@section('content')
{{-- Filter & Export --}}
<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
    <form method="GET" action="{{ route('laporan.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Dari Tanggal</label>
            <input type="date" name="dari_tanggal" value="{{ $dariTanggal }}"
                   class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Sampai Tanggal</label>
            <input type="date" name="sampai_tanggal" value="{{ $sampaiTanggal }}"
                   class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Tipe</label>
            <select name="tipe" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                <option value="">Semua</option>
                <option value="masuk" @selected($tipe === 'masuk')>Pemasukan</option>
                <option value="keluar" @selected($tipe === 'keluar')>Pengeluaran</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Kategori</label>
            <select name="category_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((int) $categoryId === (int) $cat->id)>{{ $cat->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Tampilkan</button>
        </div>
    </form>

    <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
        <a href="{{ route('laporan.print', request()->query()) }}" target="_blank"
           class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Cetak / PDF
        </a>
        <a href="{{ route('laporan.export-csv', request()->query()) }}"
           class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
            Export CSV (Excel)
        </a>
    </div>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500 uppercase">Saldo Awal Periode</p>
        <p class="mt-1 text-xl font-bold text-slate-900 tabular-nums">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500 uppercase">Total Pemasukan</p>
        <p class="mt-1 text-xl font-bold text-emerald-600 tabular-nums">+ Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500 uppercase">Total Pengeluaran</p>
        <p class="mt-1 text-xl font-bold text-rose-600 tabular-nums">− Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4 text-white shadow-xs">
        <p class="text-xs font-medium text-slate-400 uppercase">Saldo Akhir Periode</p>
        <p class="mt-1 text-xl font-bold tabular-nums">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</p>
    </div>
</div>

{{-- Rekap per Kategori --}}
@if ($rekapKategori->isNotEmpty())
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="mb-3 text-sm font-semibold text-slate-900">Rekap per Kategori</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($rekapKategori as $rk)
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/80 p-3">
                    <div class="flex items-center gap-2.5">
                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $rk['warna'] }}"></span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $rk['nama'] }}</p>
                            <p class="text-xs text-slate-500">{{ $rk['jumlah_transaksi'] }} transaksi · {{ $rk['tipe'] === 'masuk' ? 'Masuk' : 'Keluar' }}</p>
                        </div>
                    </div>
                    <p class="text-sm font-bold tabular-nums {{ $rk['tipe'] === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                        Rp {{ number_format($rk['total'], 0, ',', '.') }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Detail Ledger --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-100 px-5 py-4">
        <h2 class="text-sm font-semibold text-slate-900">Buku Kas ({{ $transaksis->count() }} transaksi terverifikasi)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Keterangan</th>
                    <th class="px-5 py-3 text-right">Masuk</th>
                    <th class="px-5 py-3 text-right">Keluar</th>
                    <th class="px-5 py-3 text-right">Saldo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @php $runningBalance = $saldoAwal; @endphp
                <tr class="bg-slate-50/70 font-medium text-slate-600">
                    <td colspan="6" class="px-5 py-2.5 text-xs uppercase">Saldo Awal Periode</td>
                    <td class="whitespace-nowrap px-5 py-2.5 text-right tabular-nums">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</td>
                </tr>
                @forelse ($transaksis as $item)
                    @php
                        $nominal = (float) $item->nominal;
                        $runningBalance += $item->tipe === 'masuk' ? $nominal : -$nominal;
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-700">{{ $item->kode_transaksi }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-700">{{ $item->category?->nama ?? '-' }}</td>
                        <td class="px-5 py-3 text-slate-900">{{ $item->keterangan }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-right text-emerald-600 tabular-nums">
                            {{ $item->tipe === 'masuk' ? 'Rp ' . number_format($nominal, 0, ',', '.') : '-' }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-3 text-right text-rose-600 tabular-nums">
                            {{ $item->tipe === 'keluar' ? 'Rp ' . number_format($nominal, 0, ',', '.') : '-' }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-slate-900 tabular-nums">
                            Rp {{ number_format($runningBalance, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
