@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('header', 'Log Aktivitas Sistem')
@section('subheader', 'Jejak audit tindakan pengguna untuk transparansi dan keamanan')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
    <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-wrap items-center gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi aktivitas..."
               class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
        <select name="aksi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
            <option value="">Semua Aksi</option>
            @foreach ($aksiList as $a)
                <option value="{{ $a }}" @selected(request('aksi') === $a)>{{ $a }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        <a href="{{ route('activity-logs.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600">Reset</a>
    </form>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Pengguna</th>
                    <th class="px-5 py-3">Aksi</th>
                    <th class="px-5 py-3">Deskripsi</th>
                    <th class="px-5 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-xs font-medium text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="whitespace-nowrap px-5 py-3">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-700">{{ $log->aksi }}</span>
                        </td>
                        <td class="px-5 py-3 text-slate-700">{{ $log->deskripsi }}</td>
                        <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada log aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
