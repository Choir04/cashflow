@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div x-data="{ email: @js(old('email', '')), password: '' }">
    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Akun Anda</h2>
        <p class="mt-1 text-sm text-slate-500">Masukkan email dan password untuk mengakses dashboard kas.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                x-model="email"
                required
                autofocus
                placeholder="nama@email.com"
                class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                x-model="password"
                required
                placeholder="••••••••"
                class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
            >
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500/30">
            Masuk
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-emerald-600 hover:text-emerald-700">Daftar sebagai Anggota</a>
    </p>

    {{-- Demo account quick-fill --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4">
        <p class="mb-2.5 text-xs font-semibold tracking-wider text-slate-500 uppercase">Akun Demo Cepat (Password: <code class="rounded bg-slate-100 px-1 py-0.5 text-slate-700">password</code>)</p>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" @click="email = 'admin@kasflow.id'; password = 'password'"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                Admin
            </button>
            <button type="button" @click="email = 'bendahara@kasflow.id'; password = 'password'"
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                Bendahara
            </button>
            <button type="button" @click="email = 'budi@kasflow.id'; password = 'password'"
                    class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">
                Anggota
            </button>
        </div>
    </div>
</div>
@endsection
