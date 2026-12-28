@extends('layouts.app')

@section('title', $isManager ? 'Iuran Bulanan' : 'Iuran Saya')
@section('header', $isManager ? 'Manajemen Iuran Bulanan' : 'Status Iuran Saya')
@section('subheader', $isManager ? 'Generate tagihan massal, catat pelunasan, dan verifikasi bukti pembayaran anggota' : 'Pantau status iuran bulanan dan kirim bukti pembayaran')

@section('content')
<div x-data="{
    showGenerate: false,
    payModal: null,
    proofModal: null,
    rejectModal: null
}">
    @if (! $isManager && ! $hasAnggotaProfile)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
            <h2 class="text-base font-semibold text-amber-900">Profil Anggota Belum Terhubung</h2>
            <p class="mt-1 text-sm text-amber-800">Akun Anda belum ditautkan ke data anggota. Silakan hubungi Admin atau Bendahara.</p>
        </div>
    @else
        {{-- Summary cards --}}
        <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Total Tagihan</p>
                <p class="mt-1 text-xl font-bold text-slate-900 tabular-nums">Rp {{ number_format($summary['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Lunas</p>
                <p class="mt-1 text-xl font-bold text-emerald-600 tabular-nums">Rp {{ number_format($summary['lunas'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Menunggu Verifikasi</p>
                <p class="mt-1 text-xl font-bold text-amber-600 tabular-nums">Rp {{ number_format($summary['menunggu'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium tracking-wider text-slate-500 uppercase">Belum Bayar</p>
                <p class="mt-1 text-xl font-bold text-rose-600 tabular-nums">Rp {{ number_format($summary['belum_bayar'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Filter & Generate --}}
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('iuran.index') }}" class="flex flex-wrap items-center gap-2.5">
                    @if ($isManager)
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama anggota..."
                               class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                    @endif
                    <select name="tahun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                        @foreach ($tahunList as $y)
                            <option value="{{ $y }}" @selected((int) $tahun === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    <select name="bulan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                        <option value="">Semua Bulan</option>
                        @foreach ($bulanList as $num => $name)
                            <option value="{{ $num }}" @selected((int) $bulan === (int) $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-500">
                        <option value="">Semua Status</option>
                        <option value="belum_bayar" @selected($status === 'belum_bayar')>Belum Bayar</option>
                        <option value="menunggu_verifikasi" @selected($status === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                        <option value="lunas" @selected($status === 'lunas')>Lunas</option>
                    </select>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
                </form>

                @if ($isManager)
                    <button type="button" @click="showGenerate = true"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-emerald-700">
                        + Generate Tagihan Bulanan
                    </button>
                @endif
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            @if ($isManager)
                                <th class="px-5 py-3">Anggota</th>
                            @endif
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3 text-right">Nominal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Tgl Bayar</th>
                            <th class="px-5 py-3">Bukti</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($dues as $due)
                            <tr class="transition hover:bg-slate-50/80">
                                @if ($isManager)
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-slate-900">{{ $due->anggota?->nama }}</p>
                                        <p class="text-xs text-slate-400">{{ $due->anggota?->kode_anggota }}</p>
                                    </td>
                                @endif
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">
                                    {{ $due->periode_label }}
                                    @if ($due->catatan)
                                        <p class="max-w-xs truncate text-xs font-normal text-slate-400" title="{{ $due->catatan }}">{{ $due->catatan }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold text-slate-900 tabular-nums">
                                    Rp {{ number_format((float) $due->nominal, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($due->status === 'lunas')
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Lunas</span>
                                    @elseif ($due->status === 'menunggu_verifikasi')
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Menunggu Verifikasi</span>
                                    @else
                                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Belum Bayar</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                                    {{ $due->tanggal_bayar?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                    @if ($due->bukti_pembayaran)
                                        <a href="{{ route('iuran.bukti', $due) }}" target="_blank" class="font-semibold text-emerald-600 hover:underline">Lihat Bukti</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    @if ($isManager)
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($due->status === 'menunggu_verifikasi')
                                                <form method="POST" action="{{ route('iuran.verify', $due) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                                </form>
                                                <button type="button"
                                                        @click="rejectModal = { action: @js(route('iuran.reject', $due)), label: @js($due->anggota?->nama . ' - ' . $due->periode_label) }"
                                                        class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                    Tolak
                                                </button>
                                            @elseif ($due->status === 'belum_bayar')
                                                <button type="button"
                                                        @click="payModal = { action: @js(route('iuran.pay-direct', $due)), label: @js($due->anggota?->nama . ' - ' . $due->periode_label), nominal: @js(number_format((float) $due->nominal, 0, ',', '.')) }"
                                                        class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-800">
                                                    Tandai Lunas
                                                </button>
                                            @elseif ($due->transaksi_id)
                                                <a href="{{ route('transaksi.show', $due->transaksi_id) }}" class="text-xs font-semibold text-slate-600 hover:text-emerald-600">Transaksi →</a>
                                            @endif
                                        </div>
                                    @else
                                        @if ($due->status !== 'lunas')
                                            <button type="button"
                                                    @click="proofModal = { action: @js(route('iuran.submit-proof', $due)), label: @js($due->periode_label), nominal: @js(number_format((float) $due->nominal, 0, ',', '.')) }"
                                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                                {{ $due->status === 'menunggu_verifikasi' ? 'Unggah Ulang' : 'Kirim Bukti Bayar' }}
                                            </button>
                                        @else
                                            <span class="text-xs text-emerald-600 font-medium">✓ Selesai</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isManager ? 7 : 6 }}" class="px-5 py-12 text-center text-sm text-slate-400">
                                    Belum ada tagihan iuran untuk periode yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($dues->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">
                    {{ $dues->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Generate Tagihan (Manager) --}}
    @if ($isManager)
        <div x-show="showGenerate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.outside="showGenerate = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Generate Tagihan Iuran Massal</h3>
                <p class="mt-1 text-xs text-slate-500">Sistem otomatis membuat tagihan untuk seluruh anggota aktif (tanpa duplikasi).</p>
                <form method="POST" action="{{ route('iuran.generate') }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Bulan</label>
                            <select name="bulan" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($bulanList as $num => $name)
                                    <option value="{{ $num }}" @selected($num === (int) now()->month)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Tahun</label>
                            <input type="number" name="tahun" value="{{ now()->year }}" min="2020" max="2100" required
                                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nominal per Anggota (Rp)</label>
                        <input type="number" name="nominal" value="50000" min="1000" step="1000" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showGenerate = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Buat Tagihan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Bayar Langsung --}}
        <div x-show="payModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.outside="payModal = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Catat Pembayaran Langsung</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="payModal ? `${payModal.label} (Rp ${payModal.nominal})` : ''"></p>
                <form method="POST" :action="payModal?.action" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Tanggal Bayar</label>
                        <input type="date" name="tanggal_bayar" value="{{ now()->toDateString() }}" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Metode</label>
                        <select name="metode_pembayaran" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Catatan (opsional)</label>
                        <input type="text" name="catatan" placeholder="Diterima langsung oleh bendahara"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="payModal = null" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Konfirmasi Lunas</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Tolak Bukti --}}
        <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.outside="rejectModal = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Tolak Bukti Pembayaran</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="rejectModal?.label"></p>
                <form method="POST" :action="rejectModal?.action" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Alasan Penolakan</label>
                        <textarea name="catatan" rows="3" required placeholder="Contoh: Nominal transfer tidak sesuai / bukti buram"
                                  class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="rejectModal = null" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                        <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Tolak Bukti</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        {{-- Modal Upload Bukti (Anggota) --}}
        <div x-show="proofModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.outside="proofModal = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-900">Kirim Bukti Pembayaran</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="proofModal ? `Periode ${proofModal.label} — Rp ${proofModal.nominal}` : ''"></p>
                <form method="POST" :action="proofModal?.action" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Tanggal Transfer / Bayar</label>
                        <input type="date" name="tanggal_bayar" value="{{ now()->toDateString() }}" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Metode Pembayaran</label>
                        <select name="metode_pembayaran" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="tunai">Tunai</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">File Bukti (JPG/PNG/PDF, maks. 2 MB)</label>
                        <input type="file" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.pdf" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Catatan (opsional)</label>
                        <input type="text" name="catatan" placeholder="Contoh: Transfer via m-BCA"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="proofModal = null" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Kirim Bukti</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
