<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Anggota;
use App\Models\Category;
use App\Models\MonthlyDue;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createAnggotaForUser(User $user, string $kode = 'AGT-001'): Anggota
    {
        return Anggota::query()->create([
            'user_id' => $user->id,
            'kode_anggota' => $kode,
            'nama' => $user->name,
            'email' => $user->email,
            'tanggal_gabung' => now()->toDateString(),
            'status' => 'aktif',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_public_registration_always_assigns_anggota_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Anggota Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard'));
        $user = User::query()->where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame(UserRole::Anggota, $user->role);
        $this->assertNotNull($user->anggota);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_access_control_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $bendahara = User::factory()->bendahara()->create();
        $anggota = User::factory()->anggota()->create();
        $this->createAnggotaForUser($anggota);

        // Anggota: allowed dashboard, transaksi, iuran; blocked admin & manager routes
        $this->actingAs($anggota)->get(route('dashboard'))->assertOk();
        $this->actingAs($anggota)->get(route('transaksi.index'))->assertOk();
        $this->actingAs($anggota)->get(route('iuran.index'))->assertOk();
        $this->actingAs($anggota)->get(route('transaksi.create'))->assertForbidden();
        $this->actingAs($anggota)->get(route('anggota.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('kategori.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('laporan.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('users.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('activity-logs.index'))->assertForbidden();

        // Bendahara: allowed manager routes; blocked admin routes
        $this->actingAs($bendahara)->get(route('dashboard'))->assertOk();
        $this->actingAs($bendahara)->get(route('transaksi.create'))->assertOk();
        $this->actingAs($bendahara)->get(route('anggota.index'))->assertOk();
        $this->actingAs($bendahara)->get(route('kategori.index'))->assertOk();
        $this->actingAs($bendahara)->get(route('laporan.index'))->assertOk();
        $this->actingAs($bendahara)->get(route('users.index'))->assertForbidden();
        $this->actingAs($bendahara)->get(route('activity-logs.index'))->assertForbidden();

        // Admin: full access
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('activity-logs.index'))->assertOk();
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::Anggota->value,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_transaksi_creation_verification_and_balance_calculation(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $catMasuk = Category::query()->create(['nama' => 'Donasi', 'tipe' => 'masuk', 'warna' => '#10b981']);
        $catKeluar = Category::query()->create(['nama' => 'ATK', 'tipe' => 'keluar', 'warna' => '#f43f5e']);

        // Mismatch category type should fail validation
        $this->actingAs($bendahara)->post(route('transaksi.store'), [
            'tanggal' => now()->toDateString(),
            'tipe' => 'masuk',
            'category_id' => $catKeluar->id,
            'nominal' => 100000,
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Salah kategori',
        ])->assertSessionHasErrors('category_id');

        // Verified income
        $this->actingAs($bendahara)->post(route('transaksi.store'), [
            'tanggal' => now()->toDateString(),
            'tipe' => 'masuk',
            'category_id' => $catMasuk->id,
            'nominal' => 500000,
            'metode_pembayaran' => 'transfer',
            'keterangan' => 'Donasi awal',
            'status' => 'verified',
        ])->assertRedirect(route('transaksi.index'));

        // Pending expense should NOT affect balance until verified
        $this->actingAs($bendahara)->post(route('transaksi.store'), [
            'tanggal' => now()->toDateString(),
            'tipe' => 'keluar',
            'category_id' => $catKeluar->id,
            'nominal' => 125000,
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Beli kertas',
            'status' => 'pending',
        ])->assertRedirect(route('transaksi.index'));

        $this->assertEquals(500000.0, Transaksi::currentBalance());

        $pending = Transaksi::query()->where('status', 'pending')->firstOrFail();
        $this->actingAs($bendahara)->post(route('transaksi.verify', $pending))->assertSessionHas('success');
        $this->assertEquals(375000.0, Transaksi::currentBalance());
    }

    public function test_anggota_cannot_view_unverified_transaction(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $anggota = User::factory()->anggota()->create();
        $catKeluar = Category::query()->create(['nama' => 'Operasional', 'tipe' => 'keluar', 'warna' => '#f43f5e']);

        $pending = Transaksi::query()->create([
            'kode_transaksi' => 'KK-TEST-0001',
            'tanggal' => now()->toDateString(),
            'tipe' => 'keluar',
            'category_id' => $catKeluar->id,
            'nominal' => 50000,
            'metode_pembayaran' => 'tunai',
            'keterangan' => 'Pengajuan belum diverifikasi',
            'status' => 'pending',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($anggota)->get(route('transaksi.show', $pending))->assertForbidden();
    }

    public function test_monthly_due_generate_proof_submission_and_verification_flow(): void
    {
        Storage::fake('local');

        $bendahara = User::factory()->bendahara()->create();
        $userA = User::factory()->anggota()->create();
        $userB = User::factory()->anggota()->create();
        $anggotaA = $this->createAnggotaForUser($userA, 'AGT-001');
        $anggotaB = $this->createAnggotaForUser($userB, 'AGT-002');

        // Generate dues twice to confirm idempotency
        $this->actingAs($bendahara)->post(route('iuran.generate'), [
            'bulan' => 5,
            'tahun' => 2026,
            'nominal' => 50000,
        ])->assertSessionHas('success');

        $this->actingAs($bendahara)->post(route('iuran.generate'), [
            'bulan' => 5,
            'tahun' => 2026,
            'nominal' => 50000,
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('monthly_dues', 2);

        $dueA = MonthlyDue::query()->where('anggota_id', $anggotaA->id)->firstOrFail();
        $dueB = MonthlyDue::query()->where('anggota_id', $anggotaB->id)->firstOrFail();

        // User B cannot upload proof for User A's due
        $this->actingAs($userB)->post(route('iuran.submit-proof', $dueA), [
            'tanggal_bayar' => '2026-05-05',
            'metode_pembayaran' => 'transfer',
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertForbidden();

        // User A submits proof
        $this->actingAs($userA)->post(route('iuran.submit-proof', $dueA), [
            'tanggal_bayar' => '2026-05-05',
            'metode_pembayaran' => 'transfer',
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg'),
            'catatan' => 'Sudah transfer',
        ])->assertSessionHas('success');

        $this->assertSame('menunggu_verifikasi', $dueA->fresh()->status);

        // User B cannot view User A's receipt
        $this->actingAs($userB)->get(route('iuran.bukti', $dueA))->assertForbidden();
        $this->actingAs($userA)->get(route('iuran.bukti', $dueA))->assertOk();

        // Bendahara approves User A's due -> creates linked verified Transaksi
        $this->actingAs($bendahara)->post(route('iuran.verify', $dueA))->assertSessionHas('success');
        $dueA->refresh();
        $this->assertSame('lunas', $dueA->status);
        $this->assertNotNull($dueA->transaksi_id);
        $this->assertEquals(50000.0, Transaksi::currentBalance());

        // Bendahara records direct payment for User B
        $this->actingAs($bendahara)->post(route('iuran.pay-direct', $dueB), [
            'tanggal_bayar' => '2026-05-06',
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHas('success');
        $this->assertSame('lunas', $dueB->fresh()->status);
        $this->assertEquals(100000.0, Transaksi::currentBalance());
    }

    public function test_laporan_csv_export_neutralizes_formula_injection(): void
    {
        $admin = User::factory()->admin()->create();
        $catMasuk = Category::query()->create(['nama' => 'Lainnya', 'tipe' => 'masuk', 'warna' => '#10b981']);

        Transaksi::query()->create([
            'kode_transaksi' => 'KM-CSV-0001',
            'tanggal' => now()->toDateString(),
            'tipe' => 'masuk',
            'category_id' => $catMasuk->id,
            'nominal' => 25000,
            'metode_pembayaran' => 'tunai',
            'keterangan' => '=SUM(A1:A2)',
            'status' => 'verified',
            'created_by' => $admin->id,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('laporan.export-csv', [
            'dari_tanggal' => now()->startOfMonth()->toDateString(),
            'sampai_tanggal' => now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
    }
}
