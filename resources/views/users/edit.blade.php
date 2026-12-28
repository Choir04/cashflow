@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('header', 'Edit Pengguna: ' . $user->name)

@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
    <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Role / Hak Akses</label>
            <div class="mt-2 space-y-2">
                @foreach ($roles as $r)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                        <input type="radio" name="role" value="{{ $r->value }}" @checked(old('role', $user->role->value) === $r->value) class="mt-1 text-emerald-600">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $r->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $r->description() }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Password Baru <span class="text-slate-400">(opsional)</span></label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak diubah"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="h-4 w-4 rounded border-slate-300 text-emerald-600">
            Akun Aktif
        </label>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</a>
            <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Perbarui</button>
        </div>
    </form>
</div>
@endsection
