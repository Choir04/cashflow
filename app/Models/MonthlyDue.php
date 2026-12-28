<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'anggota_id',
    'bulan',
    'tahun',
    'nominal',
    'status',
    'tanggal_bayar',
    'metode_pembayaran',
    'bukti_pembayaran',
    'catatan',
    'transaksi_id',
    'verified_by',
    'verified_at',
])]
class MonthlyDue extends Model
{
    /** @var array<int, string> */
    public const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal' => 'decimal:2',
            'tanggal_bayar' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getPeriodeLabelAttribute(): string
    {
        $bulanLabel = self::NAMA_BULAN[$this->bulan] ?? (string) $this->bulan;

        return "{$bulanLabel} {$this->tahun}";
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'lunas' => 'Lunas',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            default => 'Belum Bayar',
        };
    }
}
