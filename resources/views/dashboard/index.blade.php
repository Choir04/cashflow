@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard Ringkasan Kas')
@section('subheader', 'Periode ' . $bulanSekarangLabel . ' — Selamat datang kembali, ' . auth()->user()->name)

@section('content')
@php
    $isManager = auth()->user()->canManageKas();
@endphp

{{-- KPI Cards --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="relative overflow-hidden rounded-2xl border border-slate-800 bg-slate-950 p-5 text-white shadow-sm">
        <div class="pointer-events-none absolute -top-8 -right-8 h-28 w-28 rounded-full bg-emerald-500/20 blur-2xl"></div>
        <p class="text-xs font-medium tracking-wider text-slate-400 uppercase">Total Saldo Kas</p>
        <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums">
            Rp {{ number_format($saldoKas, 0, ',', '.') }}
        </p>
        <p class="mt-2 text-xs text-emerald-400">Saldo terverifikasi real-time</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Pemasukan Bulan Ini</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                </svg>
            </span>
        </div>
        <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
            Rp {{ number_format($masukBulanIni, 0, ',', '.') }}
        </p>
        <p class="mt-2 text-xs text-slate-500">Total akumulasi: Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex items-center justify-between">
            <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Pengeluaran Bulan Ini</p>
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 4.5 15 15m0 0V8.25m0 11.25H8.25" />
                </svg>
            </span>
        </div>
        <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
            Rp {{ number_format($keluarBulanIni, 0, ',', '.') }}
        </p>
        <p class="mt-2 text-xs text-slate-500">Total akumulasi: Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
    </div>

    @if ($isManager)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Tunggakan Iuran</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
                Rp {{ number_format($totalTunggakan, 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">{{ $jumlahAnggotaAktif }} anggota aktif terdaftar</p>
        </div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Tunggakan Iuran Saya</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $myUnpaidTotal > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
                Rp {{ number_format($myUnpaidTotal, 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">{{ $myPaidCount }} periode iuran sudah lunas</p>
        </div>
    @endif
</div>

{{-- Quick Actions --}}
@if ($isManager)
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('transaksi.create', ['tipe' => 'masuk']) }}"
           class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700">
            <span>+ Catat Pemasukan</span>
        </a>
        <a href="{{ route('transaksi.create', ['tipe' => 'keluar']) }}"
           class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800">
            <span>− Catat Pengeluaran</span>
        </a>
        <a href="{{ route('iuran.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
            Kelola Iuran
        </a>
        <a href="{{ route('laporan.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
            Lihat Laporan
        </a>
    </div>
@endif

{{-- Charts Row --}}
<div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Arus Kas 6 Bulan Terakhir</h2>
                <p class="text-xs text-slate-500">Perbandingan pemasukan dan pengeluaran terverifikasi</p>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="cashflowChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="mb-4">
            <h2 class="text-sm font-semibold text-slate-900">Komposisi Pengeluaran</h2>
            <p class="text-xs text-slate-500">Bulan {{ $bulanSekarangLabel }}</p>
        </div>
        @if ($categoryBreakdown->isEmpty())
            <div class="flex h-56 flex-col items-center justify-center text-center">
                <p class="text-sm font-medium text-slate-500">Belum ada pengeluaran</p>
                <p class="mt-1 text-xs text-slate-400">Data akan muncul otomatis setelah transaksi dicatat.</p>
            </div>
        @else
            <div class="relative mx-auto h-44 w-44">
                <canvas id="expenseChart"></canvas>
            </div>
            <ul class="mt-4 space-y-2">
                @foreach ($categoryBreakdown->take(4) as $item)
                    <li class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2 text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $item['warna'] }}"></span>
                            <span class="truncate">{{ $item['nama'] }}</span>
                        </span>
                        <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format($item['total'], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

{{-- Lower Grid --}}
<div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
    {{-- Transaksi Terbaru --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Transaksi Kas Terbaru</h2>
                <p class="text-xs text-slate-500">Transaksi yang telah diverifikasi</p>
            </div>
            <a href="{{ route('transaksi.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Lihat Semua →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50/70 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Keterangan</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transaksiTerbaru as $trx)
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ $trx->tanggal->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-5 py-3">
                                <a href="{{ route('transaksi.show', $trx) }}" class="font-medium text-slate-900 hover:text-emerald-600">
                                    {{ Str::limit($trx->keterangan, 42) }}
                                </a>
                                <p class="text-xs text-slate-400">{{ $trx->kode_transaksi }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $trx->category?->warna ?? '#64748b' }}"></span>
                                    {{ $trx->category?->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums {{ $trx->tipe === 'masuk' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $trx->tipe === 'masuk' ? '+' : '−' }} Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-400">
                                Belum ada transaksi kas yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Right Sidebar Panel --}}
    @if ($isManager)
        <div class="space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">Verifikasi Iuran</h2>
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ $pendingDues->count() }}</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pendingDues as $due)
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $due->anggota?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $due->periode_label }} · Rp {{ number_format((float) $due->nominal, 0, ',', '.') }}</p>
                            </div>
                            <a href="{{ route('iuran.index', ['status' => 'menunggu_verifikasi', 'tahun' => $due->tahun]) }}"
                               class="shrink-0 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                                Cek
                            </a>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-center text-xs text-slate-400">Tidak ada bukti iuran yang menunggu verifikasi.</p>
                    @endforelse
                </div>
            </div>

            @if ($pendingTransaksis->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">Transaksi Pending</h2>
                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ $pendingTransaksis->count() }}</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($pendingTransaksis as $pt)
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $pt->keterangan }}</p>
                                    <p class="text-xs text-slate-500">Rp {{ number_format((float) $pt->nominal, 0, ',', '.') }}</p>
                                </div>
                                <a href="{{ route('transaksi.show', $pt) }}" class="shrink-0 text-xs font-semibold text-emerald-600 hover:underline">
                                    Detail
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Status Iuran Saya</h2>
                <a href="{{ route('iuran.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Kelola →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($myDues as $due)
                    <div class="flex items-center justify-between gap-2 px-5 py-3">
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $due->periode_label }}</p>
                            <p class="text-xs text-slate-500 tabular-nums">Rp {{ number_format((float) $due->nominal, 0, ',', '.') }}</p>
                        </div>
                        @if ($due->status === 'lunas')
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Lunas</span>
                        @elseif ($due->status === 'menunggu_verifikasi')
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Verifikasi</span>
                        @else
                            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Belum Bayar</span>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-xs text-slate-400">Belum ada tagihan iuran untuk akun Anda.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formatRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val);

    const cashflowCtx = document.getElementById('cashflowChart');
    if (cashflowCtx && window.Chart) {
        new Chart(cashflowCtx, {
            type: 'bar',
            data: {
                labels: @js($chartLabels),
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: @js($chartMasuk),
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Pengeluaran',
                        data: @js($chartKeluar),
                        backgroundColor: 'rgba(244, 63, 94, 0.8)',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatRp(ctx.raw)}`
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.15)' },
                        ticks: {
                            callback: (value) => value >= 1000000 ? (value / 1000000).toFixed(1) + ' jt' : (value / 1000).toFixed(0) + ' rb'
                        }
                    }
                }
            }
        });
    }

    const expenseCtx = document.getElementById('expenseChart');
    if (expenseCtx && window.Chart) {
        const breakdown = @js($categoryBreakdown);
        new Chart(expenseCtx, {
            type: 'doughnut',
            data: {
                labels: breakdown.map(i => i.nama),
                datasets: [{
                    data: breakdown.map(i => i.total),
                    backgroundColor: breakdown.map(i => i.warna),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${formatRp(ctx.raw)}`
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
