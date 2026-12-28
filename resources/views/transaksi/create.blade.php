@extends('layouts.app')

@section('title', 'Catat Transaksi')
@section('header', 'Catat Transaksi Baru')
@section('subheader', 'Tambahkan data pemasukan atau pengeluaran kas')

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
     x-data="{
        tipe: @js(old('tipe', $defaultTipe)),
        categories: @js($categories->map(fn ($c) => ['id' => $c->id, 'nama' => $c->nama, 'tipe' => $c->tipe]))
     }">
    <form method="POST" action="{{ route('transaksi.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div>
            <label class="block text-sm font-medium text-slate-700">Jenis Transaksi</label>
            <div class="mt-1.5 grid grid-cols-2 gap-3">
                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-sm font-semibold transition"
                       :class="tipe === 'masuk' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                    <input type="radio" name="tipe" value="masuk" x-model="tipe" class="sr-only">
                    + Pemasukan
                </label>
                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border p-3 text-sm font-semibold transition"
                       :class="tipe === 'keluar' ? 'border-rose-500 bg-rose-50 text-rose-700 ring-1 ring-rose-500' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                    <input type="radio" name="tipe" value="keluar" x-model="tipe" class="sr-only">
                    − Pengeluaran
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tanggal" class="block text-sm font-medium text-slate-700">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->toDateString()) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div>
                <label for="category_id" class="block text-sm font-medium text-slate-700">Kategori</label>
                <select id="category_id" name="category_id" required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">-- Pilih Kategori --</option>
                    <template x-for="cat in categories.filter(c => c.tipe === tipe)" :key="cat.id">
                        <option :value="cat.id" :selected="String(cat.id) === @js((string) old('category_id', ''))" x-text="cat.nama"></option>
                    </template>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="nominal" class="block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                <input id="nominal" name="nominal" type="number" step="100" min="100" value="{{ old('nominal') }}" required placeholder="50000"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div>
                <label for="metode_pembayaran" class="block text-sm font-medium text-slate-700">Metode Pembayaran</label>
                <select id="metode_pembayaran" name="metode_pembayaran" required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                    <option value="transfer" @selected(old('metode_pembayaran') === 'transfer')>Transfer Bank</option>
                    <option value="qris" @selected(old('metode_pembayaran') === 'qris')>QRIS</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="anggota_id" class="block text-sm font-medium text-slate-700">Terkait Anggota <span class="text-slate-400">(opsional)</span></label>
                <select id="anggota_id" name="anggota_id"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">— Umum / Tidak spesifik —</option>
                    @foreach ($anggotas as $anggota)
                        <option value="{{ $anggota->id }}" @selected((string) old('anggota_id') === (string) $anggota->id)>
                            {{ $anggota->kode_anggota }} - {{ $anggota->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700">Status Pencatatan</label>
                <select id="status" name="status"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="verified" @selected(old('status', 'verified') === 'verified')>Langsung Terverifikasi</option>
                    <option value="pending" @selected(old('status') === 'pending')>Pending (Perlu Persetujuan)</option>
                </select>
            </div>
        </div>

        <div>
            <label for="keterangan" class="block text-sm font-medium text-slate-700">Keterangan / Uraian</label>
            <textarea id="keterangan" name="keterangan" rows="3" required placeholder="Contoh: Pembelian perlengkapan rapat bulanan"
                      class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">{{ old('keterangan') }}</textarea>
        </div>

        <div>
            <label for="bukti_pembayaran" class="block text-sm font-medium text-slate-700">Bukti / Nota <span class="text-slate-400">(JPG/PNG/PDF, maks. 2 MB)</span></label>
            <input id="bukti_pembayaran" name="bukti_pembayaran" type="file" accept=".jpg,.jpeg,.png,.pdf"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('transaksi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Simpan Transaksi</button>
        </div>
    </form>
</div>
@endsection
