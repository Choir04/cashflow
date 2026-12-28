<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'kode_anggota',
    'nama',
    'email',
    'no_hp',
    'alamat',
    'tanggal_gabung',
    'status',
])]
class Anggota extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_gabung' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monthlyDues(): HasMany
    {
        return $this->hasMany(MonthlyDue::class);
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public static function generateKode(): string
    {
        $last = static::query()->orderByDesc('id')->first();
        $nextNumber = $last ? ((int) preg_replace('/\D/', '', $last->kode_anggota)) + 1 : 1;

        while (static::query()->where('kode_anggota', sprintf('AGT-%03d', $nextNumber))->exists()) {
            $nextNumber++;
        }

        return sprintf('AGT-%03d', $nextNumber);
    }
}
