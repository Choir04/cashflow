<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('laporan.index', [
            ...$data,
            'categories' => Category::query()->orderBy('tipe')->orderBy('nama')->get(),
        ]);
    }

    public function print(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('laporan.print', $data);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);
        $filename = "laporan-kas-{$data['dariTanggal']}-sd-{$data['sampaiTanggal']}.csv";

        ActivityLog::record('export_laporan', "Mengunduh laporan CSV periode {$data['dariTanggal']} s/d {$data['sampaiTanggal']}.");

        return response()->streamDownload(function () use ($data): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // UTF-8 BOM so Microsoft Excel reads Indonesian characters properly.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['Kode Transaksi', 'Tanggal', 'Tipe', 'Kategori', 'Anggota', 'Metode', 'Keterangan', 'Nominal (Rp)']);

            foreach ($data['transaksis'] as $item) {
                fputcsv($output, [
                    $this->safeCsvCell($item->kode_transaksi),
                    $item->tanggal->format('Y-m-d'),
                    $item->tipe === 'masuk' ? 'Pemasukan' : 'Pengeluaran',
                    $this->safeCsvCell($item->category?->nama ?? '-'),
                    $this->safeCsvCell($item->anggota?->nama ?? '-'),
                    $this->safeCsvCell(strtoupper($item->metode_pembayaran)),
                    $this->safeCsvCell($item->keterangan),
                    (float) $item->nominal,
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $dariTanggal = $request->string('dari_tanggal')->toString() ?: Carbon::now()->startOfMonth()->toDateString();
        $sampaiTanggal = $request->string('sampai_tanggal')->toString() ?: Carbon::now()->endOfMonth()->toDateString();
        $tipe = $request->string('tipe')->toString();
        $categoryId = $request->integer('category_id');

        $masukSebelum = (float) Transaksi::query()
            ->verified()
            ->where('tipe', 'masuk')
            ->whereDate('tanggal', '<', $dariTanggal)
            ->sum('nominal');

        $keluarSebelum = (float) Transaksi::query()
            ->verified()
            ->where('tipe', 'keluar')
            ->whereDate('tanggal', '<', $dariTanggal)
            ->sum('nominal');

        $saldoAwal = $masukSebelum - $keluarSebelum;

        $query = Transaksi::query()
            ->with(['category', 'anggota', 'creator'])
            ->verified()
            ->whereBetween('tanggal', [$dariTanggal, $sampaiTanggal]);

        if (in_array($tipe, ['masuk', 'keluar'], true)) {
            $query->where('tipe', $tipe);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $transaksis = $query->orderBy('tanggal')->orderBy('id')->get();

        $totalMasuk = (float) $transaksis->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = (float) $transaksis->where('tipe', 'keluar')->sum('nominal');
        $saldoAkhir = $saldoAwal + $totalMasuk - $totalKeluar;

        $rekapKategori = $transaksis
            ->groupBy('category_id')
            ->map(function ($items): array {
                $category = $items->first()?->category;

                return [
                    'nama' => $category?->nama ?? 'Lainnya',
                    'tipe' => $items->first()?->tipe ?? 'masuk',
                    'warna' => $category?->warna ?? '#64748b',
                    'jumlah_transaksi' => $items->count(),
                    'total' => (float) $items->sum('nominal'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return [
            'dariTanggal' => $dariTanggal,
            'sampaiTanggal' => $sampaiTanggal,
            'tipe' => $tipe,
            'categoryId' => $categoryId,
            'saldoAwal' => $saldoAwal,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldoAkhir' => $saldoAkhir,
            'transaksis' => $transaksis,
            'rekapKategori' => $rekapKategori,
        ];
    }

    private function safeCsvCell(string $value): string
    {
        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
