@extends('layouts.app')

@section('title', 'Kategori Kas')
@section('header', 'Kategori Kas')
@section('subheader', 'Atur kategori pemasukan dan pengeluaran untuk pencatatan yang rapi')

@section('content')
<div class="grid grid-cols-1 gap-5 lg:grid-cols-3" x-data="{ editItem: null }">
    {{-- Add Form --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-sm font-semibold text-slate-900">Tambah Kategori Baru</h2>
        <form method="POST" action="{{ route('kategori.store') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700">Nama Kategori</label>
                <input type="text" name="nama" required placeholder="Contoh: Donasi, Konsumsi"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700">Tipe</label>
                    <select name="tipe" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="masuk">Pemasukan</option>
                        <option value="keluar">Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700">Warna Label</label>
                    <input type="color" name="warna" value="#10b981" class="mt-1 block h-9 w-full cursor-pointer rounded-lg border border-slate-300 p-1">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Deskripsi <span class="text-slate-400">(opsional)</span></label>
                <textarea name="deskripsi" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                + Simpan Kategori
            </button>
        </form>
    </div>

    {{-- Category List --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Daftar Kategori ({{ $categories->count() }})</h2>
            <div class="flex gap-1.5 text-xs">
                <a href="{{ route('kategori.index') }}" class="rounded-lg px-2.5 py-1 {{ ! request('tipe') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' }}">Semua</a>
                <a href="{{ route('kategori.index', ['tipe' => 'masuk']) }}" class="rounded-lg px-2.5 py-1 {{ request('tipe') === 'masuk' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">Masuk</a>
                <a href="{{ route('kategori.index', ['tipe' => 'keluar']) }}" class="rounded-lg px-2.5 py-1 {{ request('tipe') === 'keluar' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600' }}">Keluar</a>
            </div>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($categories as $cat)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                    <div class="flex items-center gap-3">
                        <span class="h-3.5 w-3.5 rounded-full" style="background-color: {{ $cat->warna }}"></span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $cat->nama }}
                                @if (! $cat->is_active)
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Nonaktif</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-500">{{ $cat->deskripsi ?: '—' }} · {{ $cat->transaksis_count }} transaksi</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cat->tipe === 'masuk' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $cat->tipe === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}
                        </span>
                        <button type="button"
                                @click="editItem = @js(['action' => route('kategori.update', $cat), 'nama' => $cat->nama, 'tipe' => $cat->tipe, 'warna' => $cat->warna, 'deskripsi' => $cat->deskripsi ?? '', 'is_active' => $cat->is_active])"
                                class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('kategori.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-400">Belum ada kategori.</p>
            @endforelse
        </div>
    </div>

    {{-- Edit Modal --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.outside="editItem = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-semibold text-slate-900">Edit Kategori</h3>
            <template x-if="editItem">
                <form method="POST" :action="editItem.action" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nama</label>
                        <input type="text" name="nama" x-model="editItem.nama" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Tipe</label>
                            <select name="tipe" x-model="editItem.tipe" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="masuk">Pemasukan</option>
                                <option value="keluar">Pengeluaran</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Warna</label>
                            <input type="color" name="warna" x-model="editItem.warna" class="mt-1 block h-9 w-full rounded-lg border border-slate-300 p-1">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Deskripsi</label>
                        <textarea name="deskripsi" x-model="editItem.deskripsi" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="editItem.is_active" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                        Kategori Aktif
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editItem = null" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection
