<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_transaksi', 30)->unique();
            $table->date('tanggal')->index();
            $table->string('tipe', 10)->index();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('anggota_id')->nullable()->constrained('anggotas')->nullOnDelete();
            $table->decimal('nominal', 15, 2);
            $table->string('metode_pembayaran', 20)->default('tunai');
            $table->text('keterangan');
            $table->string('bukti_pembayaran')->nullable();
            $table->string('status', 20)->default('verified')->index();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
