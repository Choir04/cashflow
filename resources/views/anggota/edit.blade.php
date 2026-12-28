@extends('layouts.app')

@section('title', 'Edit Anggota')
@section('header', 'Edit Data Anggota')

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
    <form method="POST" action="{{ route('anggota.update', $anggota) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Kode Anggota</label>
                <input type="text" name="kode_anggota" value="{{ old('kode_anggota', $anggota->kode_anggota) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Tanggal Bergabung</label>
                <input type="date" name="tanggal_gabung" value="{{ old('tanggal_gabung', $anggota->tanggal_gabung->toDateString()) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
            <input type="text" name="nama" value="{{ old('nama', $anggota->nama) }}" required
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $anggota->email) }}"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">No. HP / WhatsApp</label>
                <input type="text" name="no_hp" value="{{ old('no_hp', $anggota->no_hp) }}"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Status</label>
                <select name="status" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
                    <option value="aktif" @selected(old('status', $anggota->status) === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $anggota->status) === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Hubungkan Akun Login</label>
                <select name="user_id" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
                    <option value="">— Tidak dihubungkan —</option>
                    @foreach ($unlinkedUsers as $u)
                        <option value="{{ $u->id }}" @selected((string) old('user_id', $anggota->user_id) === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Alamat</label>
            <textarea name="alamat" rows="2" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">{{ old('alamat', $anggota->alamat) }}</textarea>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('anggota.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</a>
            <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Perbarui</button>
        </div>
    </form>
</div>
@endsection
