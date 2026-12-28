<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — KasFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800">
<div class="grid min-h-full lg:grid-cols-2">
    {{-- Brand showcase --}}
    <div class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-12 text-white lg:flex">
        <div class="pointer-events-none absolute -top-24 -left-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute right-0 bottom-0 h-96 w-96 rounded-full bg-teal-500/15 blur-3xl"></div>

        <div class="relative z-10 flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-slate-950 shadow-lg shadow-emerald-500/25">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                </svg>
            </div>
            <span class="text-xl font-bold tracking-tight">KasFlow</span>
        </div>

        <div class="relative z-10 max-w-md space-y-6">
            <h1 class="text-4xl leading-tight font-bold tracking-tight text-white">
                Kelola uang kas organisasi secara transparan & akurat.
            </h1>
            <p class="text-base leading-relaxed text-slate-300">
                Sistem pencatatan pemasukan, pengeluaran, iuran bulanan anggota, dan verifikasi pembayaran dengan hak akses multi-role.
            </p>

            <div class="grid grid-cols-3 gap-3 pt-2">
                <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
                    <p class="text-xs font-semibold text-indigo-400">Admin</p>
                    <p class="mt-1 text-xs text-slate-400">Kontrol penuh, user, & audit log</p>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
                    <p class="text-xs font-semibold text-emerald-400">Bendahara</p>
                    <p class="mt-1 text-xs text-slate-400">Transaksi, iuran, & laporan</p>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
                    <p class="text-xs font-semibold text-slate-200">Anggota</p>
                    <p class="mt-1 text-xs text-slate-400">Cek kas & unggah bukti bayar</p>
                </div>
            </div>
        </div>

        <p class="relative z-10 text-xs text-slate-500">
            &copy; {{ date('Y') }} KasFlow — Aplikasi Manajemen Uang Kas Multi-Role.
        </p>
    </div>

    {{-- Form area --}}
    <div class="flex flex-col justify-center bg-slate-50 px-6 py-12 sm:px-12 lg:px-16">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-slate-950">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75" />
                    </svg>
                </div>
                <span class="text-xl font-bold text-slate-900">KasFlow</span>
            </div>

            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
