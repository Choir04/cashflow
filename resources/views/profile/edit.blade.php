@extends('layouts.app')

@section('title', 'Profil & Keamanan')
@section('header', 'Profil & Keamanan')
@section('subheader', 'Kelola informasi akun dan perbarui password Anda')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    {{-- Informasi Akun --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-5 flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-900 text-lg font-bold text-white">
                {{ $user->initials }}
            </div>
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $user->name }}</h2>
                <div class="mt-1 flex items-center gap-2">
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $user->role->badgeClass() }}">
                        {{ $user->role->label() }}
                    </span>
                    @if ($user->anggota)
                        <span class="text-xs text-slate-500">{{ $user->anggota->kode_anggota }}</span>
                    @endif
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            @if ($user->anggota)
                <div>
                    <label for="no_hp" class="block text-sm font-medium text-slate-700">No. HP / WhatsApp</label>
                    <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $user->anggota->no_hp) }}"
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                </div>

                <div>
                    <label for="alamat" class="block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2"
                              class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">{{ old('alamat', $user->anggota->alamat) }}</textarea>
                </div>
            @endif

            <div class="pt-2">
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    {{-- Ubah Password --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Ubah Password</h2>
        <p class="mt-1 mb-5 text-sm text-slate-500">Gunakan password minimal 8 karakter untuk menjaga keamanan akun.</p>

        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700">Password Saat Ini</label>
                <input id="current_password" name="current_password" type="password" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password Baru</label>
                <input id="password" name="password" type="password" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Password Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <div class="pt-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">
                    Perbarui Password
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
