@extends('layouts.app')

@section('title', 'Edit Transaksi')
@section('header', 'Edit Transaksi ' . $transaksi->kode_transaksi)

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
     x-data="{
        tipe: @js(old('tipe', $transaksi->tipe)),
        categories: @js($categories->map(fn ($c) => ['id' => $c->id, 'nama' => $c->nama, 'tipe' => $c->tipe]))
     }">
    <form method="POST" action="{{ route('transaksi.update', $transaksi) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium text-slate-700">Jenis Transaksi</label>
            <div class="mt-1.5 grid grid-cols-2 gap-3">
                <label class="flex cursor-pointer items-center justify-center rounded-xl border p-3 text-sm font-semibold transition"
                       :class="tipe === 'masuk' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500' : 'border-slate-200 text-slate-600'">
                    <input type="radio" name="tipe" value="masuk" x-model="tipe" class="sr-only">
                    + Pemasukan
                </label>
                <label class="flex cursor-pointer items-center justify-center rounded-xl border p-3 text-sm font-semibold transition"
                       :class="tipe === 'keluar' ? 'border-rose-500 bg-rose-50 text-rose-700 ring-1 ring-rose-500' : 'border-slate-200 text-slate-600'">
                    <input type="radio" name="tipe" value="keluar" x-model="tipe" class="sr-only">
                    − Pengeluaran
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tanggal" class="block text-sm font-medium text-slate-700">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', $transaksi->tanggal->toDateString()) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>

            <div>
                <label for="category_id" class="block text-sm font-medium text-slate-700">Kategori</label>
                <select id="category_id" name="category_id" required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
                    <template x-for="cat in categories.filter(c => c.tipe === tipe)" :key="cat.id">
                        <option :value="cat.id" :selected="String(cat.id) === @js((string) old('category_id', $transaksi->category_id))" x-text="cat.nama"></option>
                    </template>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="nominal" class="block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                <input id="nominal" name="nominal" type="number" step="100" min="100" value="{{ old('nominal', (float) $transaksi->nominal) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums outline-none focus:border-emerald-500">
            </div>

            <div>
                <label for="metode_pembayaran" class="block text-sm font-medium text-slate-700">Metode Pembayaran</label>
                <select id="metode_pembayaran" name="metode_pembayaran" required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
                    <option value="tunai" @selected(old('metode_pembayaran', $transaksi->metode_pembayaran) === 'tunai')>Tunai</option>
                    <option value="transfer" @selected(old('metode_pembayaran', $transaksi->metode_pembayaran) === 'transfer')>Transfer Bank</option>
                    <option value="qris" @selected(old('metode_pembayaran', $transaksi->metode_pembayaran) === 'qris')>QRIS</option>
                </select>
            </div>
        </div>

        <div>
            <label for="anggota_id" class="block text-sm font-medium text-slate-700">Terkait Anggota <span class="text-slate-400">(opsional)</span></label>
            <select id="anggota_id" name="anggota_id"
                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
                <option value="">— Umum / Tidak spesifik —</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}" @selected((string) old('anggota_id', $transaksi->anggota_id) === (string) $anggota->id)>
                        {{ $anggota->kode_anggota }} - {{ $anggota->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="keterangan" class="block text-sm font-medium text-slate-700">Keterangan</label>
            <textarea id="keterangan" name="keterangan" rows="3" required
                      class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">{{ old('keterangan', $transaksi->keterangan) }}</textarea>
        </div>

        <div>
            <label for="bukti_pembayaran" class="block text-sm font-medium text-slate-700">Ganti Bukti / Nota <span class="text-slate-400">(opsional)</span></label>
            <input id="bukti_pembayaran" name="bukti_pembayaran" type="file" accept=".jpg,.jpeg,.png,.pdf"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600">
            @if ($transaksi->bukti_pembayaran)
                <p class="mt-1 text-xs text-slate-500">
                    Bukti saat ini: <a href="{{ route('transaksi.bukti', $transaksi) }}" target="_blank" class="font-semibold text-emerald-600 hover:underline">Lihat File</a>
                </p>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('transaksi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Perbarui</button>
        </div>
    </form>
</div>
@endsection
