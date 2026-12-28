<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Bendahara => 'Bendahara',
            self::Anggota => 'Anggota',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Akses penuh ke seluruh sistem, pengguna, laporan, dan audit log',
            self::Bendahara => 'Kelola transaksi kas, iuran bulanan, kategori, anggota, dan laporan',
            self::Anggota => 'Pantau transparansi kas, cek status iuran pribadi, dan kirim bukti bayar',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Bendahara => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Anggota => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    }
}
