<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'kode_transaksi',
    'tanggal',
    'tipe',
    'category_id',
    'anggota_id',
    'nominal',
    'metode_pembayaran',
    'keterangan',
    'bukti_pembayaran',
    'status',
    'catatan_verifikasi',
    'created_by',
    'verified_by',
    'verified_at',
])]
class Transaksi extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function monthlyDue(): HasOne
    {
        return $this->hasOne(MonthlyDue::class);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', 'verified');
    }

    public static function generateKode(string $tipe, string $tanggal): string
    {
        $prefix = $tipe === 'masuk' ? 'KM' : 'KK';
        $datePart = date('Ymd', strtotime($tanggal));
        $randomPart = Str::upper(Str::random(4));
        $kode = "{$prefix}-{$datePart}-{$randomPart}";

        while (static::query()->where('kode_transaksi', $kode)->exists()) {
            $randomPart = Str::upper(Str::random(4));
            $kode = "{$prefix}-{$datePart}-{$randomPart}";
        }

        return $kode;
    }

    public static function currentBalance(): float
    {
        $masuk = (float) static::query()->verified()->where('tipe', 'masuk')->sum('nominal');
        $keluar = (float) static::query()->verified()->where('tipe', 'keluar')->sum('nominal');

        return $masuk - $keluar;
    }
}
