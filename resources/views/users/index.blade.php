@extends('layouts.app')

@section('title', 'Pengguna & Role')
@section('header', 'Manajemen Pengguna & Role')
@section('subheader', 'Atur akun login dan hak akses Admin, Bendahara, serta Anggota')

@section('content')
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500 uppercase">Total User</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-indigo-600 uppercase">Admin</p>
        <p class="mt-1 text-2xl font-bold text-indigo-700">{{ $summary['admin'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-emerald-600 uppercase">Bendahara</p>
        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['bendahara'] }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500 uppercase">Anggota</p>
        <p class="mt-1 text-2xl font-bold text-slate-800">{{ $summary['anggota'] }}</p>
    </div>
</div>

<div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
    <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..."
               class="w-60 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
        <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
    </form>

    <a href="{{ route('users.create') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
        + Tambah Pengguna
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Pengguna</th>
                    <th class="px-5 py-3">Role</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Login Terakhir</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr class="transition hover:bg-slate-50/80">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">
                                    {{ $u->initials }}
                                </div>
                                <div>
                                    <p class="font-medium text-slate-900">{{ $u->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $u->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $u->role->badgeClass() }}">
                                {{ $u->role->label() }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            @if ($u->is_active)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>
                            @else
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Nonaktif</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                            {{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah' }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('users.edit', $u) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Edit</a>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus/nonaktifkan pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">{{ $users->links() }}</div>
    @endif
</div>
@endsection
