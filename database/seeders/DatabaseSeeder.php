<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Anggota;
use App\Models\Category;
use App\Models\MonthlyDue;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@kasflow.id'],
            [
                'name' => 'Raka Wijaya',
                'password' => $password,
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $bendahara = User::query()->updateOrCreate(
            ['email' => 'bendahara@kasflow.id'],
            [
                'name' => 'Nadia Kusuma',
                'password' => $password,
                'role' => UserRole::Bendahara,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $budiUser = User::query()->updateOrCreate(
            ['email' => 'budi@kasflow.id'],
            [
                'name' => 'Budi Santoso',
                'password' => $password,
                'role' => UserRole::Anggota,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $membersData = [
            ['kode' => 'AGT-001', 'nama' => 'Budi Santoso', 'email' => 'budi@kasflow.id', 'no_hp' => '081234567801', 'user_id' => $budiUser->id],
            ['kode' => 'AGT-002', 'nama' => 'Siti Rahmawati', 'email' => 'siti@example.com', 'no_hp' => '081234567802', 'user_id' => null],
            ['kode' => 'AGT-003', 'nama' => 'Andi Pratama', 'email' => 'andi@example.com', 'no_hp' => '081234567803', 'user_id' => null],
            ['kode' => 'AGT-004', 'nama' => 'Dewi Lestari', 'email' => 'dewi@example.com', 'no_hp' => '081234567804', 'user_id' => null],
            ['kode' => 'AGT-005', 'nama' => 'Rizky Hidayat', 'email' => 'rizky@example.com', 'no_hp' => '081234567805', 'user_id' => null],
            ['kode' => 'AGT-006', 'nama' => 'Maya Putri', 'email' => 'maya@example.com', 'no_hp' => '081234567806', 'user_id' => null],
        ];

        $anggotas = collect($membersData)->map(function (array $row): Anggota {
            return Anggota::query()->updateOrCreate(
                ['kode_anggota' => $row['kode']],
                [
                    'user_id' => $row['user_id'],
                    'nama' => $row['nama'],
                    'email' => $row['email'],
                    'no_hp' => $row['no_hp'],
                    'alamat' => 'Jl. Merdeka No. '.rand(10, 99),
                    'tanggal_gabung' => now()->subMonths(6)->toDateString(),
                    'status' => 'aktif',
                ]
            );
        });

        $catIuran = Category::query()->firstOrCreate(
            ['nama' => 'Iuran Bulanan', 'tipe' => 'masuk'],
            ['warna' => '#10b981', 'deskripsi' => 'Pembayaran iuran rutin anggota', 'is_active' => true]
        );
        $catDonasi = Category::query()->firstOrCreate(
            ['nama' => 'Donasi & Sponsor', 'tipe' => 'masuk'],
            ['warna' => '#0ea5e9', 'deskripsi' => 'Sumbangan sukarela atau sponsor kegiatan', 'is_active' => true]
        );
        $catKasAwal = Category::query()->firstOrCreate(
            ['nama' => 'Saldo Awal', 'tipe' => 'masuk'],
            ['warna' => '#6366f1', 'deskripsi' => 'Saldo awal pembukaan buku kas', 'is_active' => true]
        );
        $catKonsumsi = Category::query()->firstOrCreate(
            ['nama' => 'Konsumsi Rapat', 'tipe' => 'keluar'],
            ['warna' => '#f59e0b', 'deskripsi' => 'Snack dan minuman rapat rutin', 'is_active' => true]
        );
        $catOperasional = Category::query()->firstOrCreate(
            ['nama' => 'Operasional & ATK', 'tipe' => 'keluar'],
            ['warna' => '#f43f5e', 'deskripsi' => 'Kebutuhan alat tulis dan cetak dokumen', 'is_active' => true]
        );
        $catSosial = Category::query()->firstOrCreate(
            ['nama' => 'Kegiatan Sosial', 'tipe' => 'keluar'],
            ['warna' => '#8b5cf6', 'deskripsi' => 'Santunan, bakti sosial, dan acara bersama', 'is_active' => true]
        );

        if (Transaksi::query()->exists()) {
            return;
        }

        // Saldo awal 5 bulan lalu
        Transaksi::query()->create([
            'kode_transaksi' => Transaksi::generateKode('masuk', now()->subMonths(5)->startOfMonth()->toDateString()),
            'tanggal' => now()->subMonths(5)->startOfMonth()->toDateString(),
            'tipe' => 'masuk',
            'category_id' => $catKasAwal->id,
            'nominal' => 2500000,
            'metode_pembayaran' => 'transfer',
            'keterangan' => 'Saldo awal pembukuan kas periode berjalan',
            'status' => 'verified',
            'created_by' => $admin->id,
            'verified_by' => $admin->id,
            'verified_at' => now()->subMonths(5)->startOfMonth(),
        ]);

        // Historical 6-month transactions
        for ($m = 5; $m >= 0; $m--) {
            $monthDate = Carbon::now()->subMonths($m);

            if ($m >= 1) {
                Transaksi::query()->create([
                    'kode_transaksi' => Transaksi::generateKode('masuk', $monthDate->copy()->day(10)->toDateString()),
                    'tanggal' => $monthDate->copy()->day(10)->toDateString(),
                    'tipe' => 'masuk',
                    'category_id' => $catDonasi->id,
                    'nominal' => rand(2, 6) * 150000,
                    'metode_pembayaran' => 'transfer',
                    'keterangan' => 'Donasi sukarela kegiatan '.$monthDate->translatedFormat('F Y'),
                    'status' => 'verified',
                    'created_by' => $bendahara->id,
                    'verified_by' => $admin->id,
                    'verified_at' => $monthDate->copy()->day(10),
                ]);
            }

            Transaksi::query()->create([
                'kode_transaksi' => Transaksi::generateKode('keluar', $monthDate->copy()->day(min(18, $monthDate->daysInMonth))->toDateString()),
                'tanggal' => $monthDate->copy()->day(min(18, $monthDate->daysInMonth))->toDateString(),
                'tipe' => 'keluar',
                'category_id' => $m % 2 === 0 ? $catKonsumsi->id : $catOperasional->id,
                'nominal' => rand(2, 5) * 85000,
                'metode_pembayaran' => 'tunai',
                'keterangan' => ($m % 2 === 0 ? 'Konsumsi rapat koordinasi ' : 'Pembelian ATK & print ').$monthDate->translatedFormat('F Y'),
                'status' => 'verified',
                'created_by' => $bendahara->id,
                'verified_by' => $admin->id,
                'verified_at' => $monthDate->copy()->day(min(18, $monthDate->daysInMonth)),
            ]);
        }

        // Social expense this month
        Transaksi::query()->create([
            'kode_transaksi' => Transaksi::generateKode('keluar', now()->toDateString()),
            'tanggal' => now()->toDateString(),
            'tipe' => 'keluar',
            'category_id' => $catSosial->id,
            'nominal' => 350000,
            'metode_pembayaran' => 'transfer',
            'keterangan' => 'Santunan sosial anggota bulan '.now()->translatedFormat('F Y'),
            'status' => 'verified',
            'created_by' => $bendahara->id,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        // Pending transaction sample
        Transaksi::query()->create([
            'kode_transaksi' => Transaksi::generateKode('keluar', now()->toDateString()),
            'tanggal' => now()->toDateString(),
            'tipe' => 'keluar',
            'category_id' => $catOperasional->id,
            'nominal' => 175000,
            'metode_pembayaran' => 'transfer',
            'keterangan' => 'Pengajuan pembelian banner kegiatan tahunan',
            'status' => 'pending',
            'created_by' => $bendahara->id,
        ]);

        // Generate monthly dues for last 3 months
        for ($m = 2; $m >= 0; $m--) {
            $period = Carbon::now()->subMonths($m);
            foreach ($anggotas as $idx => $anggota) {
                $status = 'lunas';
                if ($m === 0) {
                    $status = match ($idx) {
                        0, 1, 2 => 'lunas',
                        3 => 'menunggu_verifikasi',
                        default => 'belum_bayar',
                    };
                }

                $transaksiId = null;
                $tglBayar = null;

                if ($status === 'lunas') {
                    $tglBayar = $period->copy()->day(min(5 + $idx, $period->daysInMonth))->toDateString();
                    $trx = Transaksi::query()->create([
                        'kode_transaksi' => Transaksi::generateKode('masuk', $tglBayar),
                        'tanggal' => $tglBayar,
                        'tipe' => 'masuk',
                        'category_id' => $catIuran->id,
                        'anggota_id' => $anggota->id,
                        'nominal' => 50000,
                        'metode_pembayaran' => $idx % 2 === 0 ? 'transfer' : 'qris',
                        'keterangan' => "Pembayaran Iuran {$period->translatedFormat('F Y')} - {$anggota->nama}",
                        'status' => 'verified',
                        'created_by' => $bendahara->id,
                        'verified_by' => $bendahara->id,
                        'verified_at' => Carbon::parse($tglBayar),
                    ]);
                    $transaksiId = $trx->id;
                } elseif ($status === 'menunggu_verifikasi') {
                    $tglBayar = now()->toDateString();
                }

                MonthlyDue::query()->create([
                    'anggota_id' => $anggota->id,
                    'bulan' => (int) $period->month,
                    'tahun' => (int) $period->year,
                    'nominal' => 50000,
                    'status' => $status,
                    'tanggal_bayar' => $tglBayar,
                    'metode_pembayaran' => $status !== 'belum_bayar' ? 'transfer' : null,
                    'catatan' => $status === 'menunggu_verifikasi' ? 'Transfer via mobile banking, mohon diverifikasi.' : null,
                    'transaksi_id' => $transaksiId,
                    'verified_by' => $status === 'lunas' ? $bendahara->id : null,
                    'verified_at' => $status === 'lunas' ? now() : null,
                ]);
            }
        }

        ActivityLog::record('seed', 'Data awal demo KasFlow berhasil dibuat.', $admin->id);
    }
}
