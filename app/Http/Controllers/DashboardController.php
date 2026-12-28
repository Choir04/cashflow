<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\MonthlyDue;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();

        $totalMasuk = (float) Transaksi::query()->verified()->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = (float) Transaksi::query()->verified()->where('tipe', 'keluar')->sum('nominal');
        $saldoKas = $totalMasuk - $totalKeluar;

        $masukBulanIni = (float) Transaksi::query()
            ->verified()
            ->where('tipe', 'masuk')
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->sum('nominal');

        $keluarBulanIni = (float) Transaksi::query()
            ->verified()
            ->where('tipe', 'keluar')
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->sum('nominal');

        $jumlahAnggotaAktif = Anggota::query()->where('status', 'aktif')->count();

        $totalTunggakan = (float) MonthlyDue::query()
            ->where('status', 'belum_bayar')
            ->sum('nominal');

        $chartLabels = [];
        $chartMasuk = [];
        $chartKeluar = [];

        $sixMonthsStart = $now->copy()->subMonths(5)->startOfMonth()->toDateString();
        $recentWindowTransaksi = Transaksi::query()
            ->verified()
            ->whereBetween('tanggal', [$sixMonthsStart, $endOfMonth])
            ->get(['tanggal', 'tipe', 'nominal']);

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = $now->copy()->subMonths($i);
            $monthKey = $monthDate->format('Y-m');
            $chartLabels[] = $monthDate->translatedFormat('M Y');

            $chartMasuk[] = (float) $recentWindowTransaksi
                ->filter(fn (Transaksi $t): bool => $t->tipe === 'masuk' && $t->tanggal->format('Y-m') === $monthKey)
                ->sum('nominal');

            $chartKeluar[] = (float) $recentWindowTransaksi
                ->filter(fn (Transaksi $t): bool => $t->tipe === 'keluar' && $t->tanggal->format('Y-m') === $monthKey)
                ->sum('nominal');
        }

        $categoryBreakdown = Transaksi::query()
            ->with('category')
            ->verified()
            ->where('tipe', 'keluar')
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('category_id')
            ->map(function ($items): array {
                $category = $items->first()?->category;

                return [
                    'nama' => $category?->nama ?? 'Lainnya',
                    'warna' => $category?->warna ?? '#64748b',
                    'total' => (float) $items->sum('nominal'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $transaksiTerbaru = Transaksi::query()
            ->with(['category', 'anggota'])
            ->verified()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $pendingDues = collect();
        $pendingTransaksis = collect();
        $myDues = collect();
        $myUnpaidTotal = 0.0;
        $myPaidCount = 0;

        if ($user->canManageKas()) {
            $pendingDues = MonthlyDue::query()
                ->with('anggota')
                ->where('status', 'menunggu_verifikasi')
                ->orderBy('updated_at')
                ->limit(5)
                ->get();

            $pendingTransaksis = Transaksi::query()
                ->with(['category', 'creator'])
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->limit(5)
                ->get();
        } else {
            $anggota = $user->anggota;

            if ($anggota) {
                $myDues = MonthlyDue::query()
                    ->where('anggota_id', $anggota->id)
                    ->orderByDesc('tahun')
                    ->orderByDesc('bulan')
                    ->limit(6)
                    ->get();

                $myUnpaidTotal = (float) MonthlyDue::query()
                    ->where('anggota_id', $anggota->id)
                    ->where('status', 'belum_bayar')
                    ->sum('nominal');

                $myPaidCount = MonthlyDue::query()
                    ->where('anggota_id', $anggota->id)
                    ->where('status', 'lunas')
                    ->count();
            }
        }

        return view('dashboard.index', [
            'saldoKas' => $saldoKas,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'masukBulanIni' => $masukBulanIni,
            'keluarBulanIni' => $keluarBulanIni,
            'jumlahAnggotaAktif' => $jumlahAnggotaAktif,
            'totalTunggakan' => $totalTunggakan,
            'chartLabels' => $chartLabels,
            'chartMasuk' => $chartMasuk,
            'chartKeluar' => $chartKeluar,
            'categoryBreakdown' => $categoryBreakdown,
            'transaksiTerbaru' => $transaksiTerbaru,
            'pendingDues' => $pendingDues,
            'pendingTransaksis' => $pendingTransaksis,
            'myDues' => $myDues,
            'myUnpaidTotal' => $myUnpaidTotal,
            'myPaidCount' => $myPaidCount,
            'bulanSekarangLabel' => $now->translatedFormat('F Y'),
        ]);
    }
}
