<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan KasFlow ({{ $dariTanggal }} s/d {{ $sampaiTanggal }})</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-8 font-sans text-slate-900">
<div class="mx-auto max-w-4xl">
    <div class="no-print mb-6 flex justify-end gap-2">
        <button onclick="window.print()" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Cetak / Simpan PDF</button>
        <button onclick="window.close()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Tutup</button>
    </div>

    <div class="border-b-2 border-slate-900 pb-4">
        <h1 class="text-2xl font-bold tracking-tight">LAPORAN KEUANGAN KAS</h1>
        <p class="text-sm text-slate-600">KasFlow — Periode {{ \Carbon\Carbon::parse($dariTanggal)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($sampaiTanggal)->translatedFormat('d F Y') }}</p>
        <p class="mt-1 text-xs text-slate-500">Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }}</p>
    </div>

    <div class="my-6 grid grid-cols-4 gap-3 text-sm">
        <div class="rounded-lg border border-slate-200 p-3">
            <p class="text-xs text-slate-500">Saldo Awal</p>
            <p class="mt-1 font-bold tabular-nums">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 p-3">
            <p class="text-xs text-slate-500">Total Pemasukan</p>
            <p class="mt-1 font-bold text-emerald-700 tabular-nums">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 p-3">
            <p class="text-xs text-slate-500">Total Pengeluaran</p>
            <p class="mt-1 font-bold text-rose-700 tabular-nums">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-slate-900 bg-slate-50 p-3">
            <p class="text-xs text-slate-600">Saldo Akhir</p>
            <p class="mt-1 font-bold tabular-nums">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</p>
        </div>
    </div>

    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="border-y border-slate-900 bg-slate-100 text-left">
                <th class="px-2 py-2">Tanggal</th>
                <th class="px-2 py-2">Kode</th>
                <th class="px-2 py-2">Kategori</th>
                <th class="px-2 py-2">Keterangan</th>
                <th class="px-2 py-2 text-right">Masuk</th>
                <th class="px-2 py-2 text-right">Keluar</th>
                <th class="px-2 py-2 text-right">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @php $runningBalance = $saldoAwal; @endphp
            <tr class="border-b border-slate-200 font-semibold">
                <td colspan="6" class="px-2 py-2">Saldo Awal Periode</td>
                <td class="px-2 py-2 text-right tabular-nums">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</td>
            </tr>
            @foreach ($transaksis as $item)
                @php
                    $nominal = (float) $item->nominal;
                    $runningBalance += $item->tipe === 'masuk' ? $nominal : -$nominal;
                @endphp
                <tr class="border-b border-slate-200">
                    <td class="whitespace-nowrap px-2 py-1.5">{{ $item->tanggal->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-2 py-1.5 font-mono">{{ $item->kode_transaksi }}</td>
                    <td class="px-2 py-1.5">{{ $item->category?->nama ?? '-' }}</td>
                    <td class="px-2 py-1.5">{{ $item->keterangan }}</td>
                    <td class="whitespace-nowrap px-2 py-1.5 text-right tabular-nums">{{ $item->tipe === 'masuk' ? number_format($nominal, 0, ',', '.') : '-' }}</td>
                    <td class="whitespace-nowrap px-2 py-1.5 text-right tabular-nums">{{ $item->tipe === 'keluar' ? number_format($nominal, 0, ',', '.') : '-' }}</td>
                    <td class="whitespace-nowrap px-2 py-1.5 text-right font-semibold tabular-nums">{{ number_format($runningBalance, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-12 grid grid-cols-2 gap-12 text-center text-sm">
        <div>
            <p class="text-slate-600">Mengetahui,</p>
            <p class="font-semibold">Ketua / Admin</p>
            <div class="h-16"></div>
            <p class="border-t border-slate-400 pt-1">( ________________________ )</p>
        </div>
        <div>
            <p class="text-slate-600">Dibuat oleh,</p>
            <p class="font-semibold">Bendahara</p>
            <div class="h-16"></div>
            <p class="border-t border-slate-400 pt-1">( {{ auth()->user()->name }} )</p>
        </div>
    </div>
</div>
</body>
</html>
