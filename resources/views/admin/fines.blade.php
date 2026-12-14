@extends('layouts.admin')

@section('title', 'Denda & Laporan')
@section('page-title', 'Denda & Laporan Sirkulasi')
@section('page-subtitle', 'Verifikasi pelunasan denda anggota dan ekspor laporan bulanan dalam format CSV.')

@section('header-actions')
    <a
        href="{{ route('admin.fines.export') }}"
        class="inline-flex items-center gap-2 rounded-lg bg-[#0D9488] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#0F766E] transition"
    >
        <i data-lucide="download" class="h-4 w-4"></i>
        Ekspor Laporan CSV
    </a>
@endsection

@section('content')
{{-- Summary Cards --}}
<div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
    <div class="rounded-2xl border border-[#FECACA] bg-[#FEE2E2]/40 p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-[#991B1B]">Total Denda Belum Lunas</p>
        <p class="mt-2 font-mono text-2xl font-extrabold text-[#991B1B]">
            Rp{{ number_format($totalUnpaid, 0, ',', '.') }}
        </p>
        <p class="mt-1 text-xs text-[#991B1B]/80">{{ $unpaidCount }} tagihan aktif</p>
    </div>

    <div class="rounded-2xl border border-[#BBF7D0] bg-[#DCFCE7]/40 p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-[#166534]">Total Denda Terbayar</p>
        <p class="mt-2 font-mono text-2xl font-extrabold text-[#166534]">
            Rp{{ number_format($totalPaid, 0, ',', '.') }}
        </p>
        <p class="mt-1 text-xs text-[#166534]/80">Akumulasi penerimaan denda</p>
    </div>

    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tarif Keterlambatan</p>
        <p class="mt-2 font-mono text-2xl font-extrabold text-slate-900">Rp2.000<span class="text-sm font-medium text-slate-400">/hari</span></p>
        <p class="mt-1 text-xs text-slate-500">Dihitung otomatis saat pengembalian</p>
    </div>
</div>

{{-- Filter Bar --}}
<form action="{{ route('admin.fines.index') }}" method="GET" class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
    <div class="relative flex-1 min-w-[200px]">
        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        <input
            type="search"
            name="q"
            value="{{ $search }}"
            placeholder="Cari nama atau kode anggota..."
            class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] py-2 pl-9 pr-3 text-sm focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
        >
    </div>

    <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm text-slate-700">
        <option value="all" @selected($status === 'all')>Semua Status</option>
        <option value="unpaid" @selected($status === 'unpaid')>Belum Lunas</option>
        <option value="paid" @selected($status === 'paid')>Sudah Lunas</option>
    </select>

    <select name="reason" onchange="this.form.submit()" class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm text-slate-700">
        <option value="all" @selected($reason === 'all')>Semua Alasan</option>
        <option value="late" @selected($reason === 'late')>Keterlambatan</option>
        <option value="damaged" @selected($reason === 'damaged')>Buku Rusak</option>
        <option value="lost" @selected($reason === 'lost')>Buku Hilang</option>
    </select>

    <button type="submit" class="rounded-lg bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white hover:bg-[#172554]">
        Filter
    </button>
</form>

{{-- Fines Table --}}
<div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-6 py-3.5">Anggota</th>
                    <th class="px-6 py-3.5">Buku & Transaksi</th>
                    <th class="px-6 py-3.5">Alasan</th>
                    <th class="px-6 py-3.5">Nominal</th>
                    <th class="px-6 py-3.5">Status</th>
                    <th class="px-6 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($fines as $fine)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-900">{{ $fine->member->name }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $fine->member->member_code }}</p>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-semibold text-slate-800">{{ $fine->loanItem?->copy?->book?->title ?? '-' }}</p>
                            <p class="font-mono text-xs text-slate-400">
                                {{ $fine->loanItem?->loan?->loan_code }} &middot; {{ $fine->loanItem?->copy?->barcode }}
                            </p>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-xs font-medium text-slate-700">
                            {{ $fine->reason_label }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm font-extrabold text-slate-900">
                            Rp{{ number_format($fine->amount, 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <x-status-badge :status="$fine->is_paid ? 'paid' : 'unpaid'" />
                            @if ($fine->paid_at)
                                <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $fine->paid_at->translatedFormat('d M Y, H:i') }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            @if (! $fine->is_paid)
                                <form action="{{ route('admin.fines.pay', $fine) }}" method="POST" onsubmit="return confirm('Tandai denda Rp{{ number_format($fine->amount, 0, ',', '.') }} atas nama {{ $fine->member->name }} sebagai LUNAS?')">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#166534] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#14532D] transition"
                                    >
                                        <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        Tandai Lunas
                                    </button>
                                </form>
                            @else
                                <span class="text-xs font-medium text-slate-400">Terverifikasi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-xs text-slate-500">
                            Tidak ada catatan denda yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
