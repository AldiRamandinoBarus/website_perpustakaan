@extends('layouts.admin')

@section('title', 'Ringkasan Pustakawan')
@section('page-title', 'Ringkasan Operasional')
@section('page-subtitle', 'Pantau sirkulasi harian, keterlambatan pengembalian, dan antrean reservasi.')

@section('header-actions')
    <a href="{{ route('admin.circulation.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#172554] transition">
        <i data-lucide="scan-barcode" class="h-4 w-4"></i>
        Buka Meja Sirkulasi
    </a>
@endsection

@section('content')
{{-- 4 KPI Stat Cards --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Judul Buku</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#1E3A8A]/10 text-[#1E3A8A]">
                <i data-lucide="book-open" class="h-5 w-5"></i>
            </div>
        </div>
        <p class="mt-3 font-mono text-3xl font-extrabold text-slate-900">{{ number_format($totalBooks) }}</p>
        <p class="mt-1 text-xs text-slate-500">Judul aktif dalam katalog</p>
    </div>

    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Eksemplar Aktif</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0D9488]/10 text-[#0D9488]">
                <i data-lucide="layers" class="h-5 w-5"></i>
            </div>
        </div>
        <p class="mt-3 font-mono text-3xl font-extrabold text-slate-900">{{ number_format($totalActiveCopies) }}</p>
        <p class="mt-1 text-xs text-slate-500">Salinan fisik tercatat</p>
    </div>

    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Sedang Dipinjam</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FEF3C7] text-[#92400E]">
                <i data-lucide="book-up" class="h-5 w-5"></i>
            </div>
        </div>
        <p class="mt-3 font-mono text-3xl font-extrabold text-slate-900">{{ number_format($borrowedCount) }}</p>
        <p class="mt-1 text-xs text-slate-500">Eksemplar di tangan anggota</p>
    </div>

    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Terlambat Hari Ini</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FEE2E2] text-[#991B1B]">
                <i data-lucide="alert-octagon" class="h-5 w-5"></i>
            </div>
        </div>
        <p class="mt-3 font-mono text-3xl font-extrabold text-[#991B1B]">{{ number_format($overdueCount) }}</p>
        <p class="mt-1 text-xs text-slate-500">
            Denda belum lunas: <strong class="font-mono text-slate-700">Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}</strong>
        </p>
    </div>
</div>

{{-- Two Quick Operational Tables --}}
<div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
    {{-- Table 1: Jatuh Tempo Hari Ini & Terlambat --}}
    <div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Jatuh Tempo Hari Ini & Terlambat</h2>
                <p class="text-xs text-slate-500">Daftar pinjaman yang harus segera dikembalikan.</p>
            </div>
            <span class="rounded-full bg-[#FEE2E2] px-2.5 py-0.5 font-mono text-xs font-bold text-[#991B1B]">
                {{ $dueTodayItems->count() }} item
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Anggota</th>
                        <th class="px-5 py-3">Buku & Barcode</th>
                        <th class="px-5 py-3">Jatuh Tempo</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($dueTodayItems as $item)
                        @php $isLate = now()->gt($item->loan->due_date); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $item->loan->member->name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $item->loan->member->member_code }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-[200px] truncate font-medium text-slate-800">{{ $item->copy->book->title }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $item->copy->barcode }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs {{ $isLate ? 'font-bold text-[#991B1B]' : 'text-slate-700' }}">
                                {{ $item->loan->due_date->translatedFormat('d M Y') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($isLate)
                                    <x-status-badge status="overdue" :label="'Terlambat '.$item->days_overdue.' hari'" />
                                @else
                                    <x-status-badge status="borrowed" label="Jatuh Tempo Hari Ini" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500">
                                Tidak ada pinjaman yang jatuh tempo hari ini atau terlambat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 2: Siap Diambil / Reservasi Ready --}}
    <div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-6 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Siap Diambil (Reservasi Ready)</h2>
                <p class="text-xs text-slate-500">Buku yang disisihkan di rak reservasi menunggu pengambilan anggota.</p>
            </div>
            <span class="rounded-full bg-[#DBEAFE] px-2.5 py-0.5 font-mono text-xs font-bold text-[#1E40AF]">
                {{ $readyReservations->count() }} siap
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Anggota</th>
                        <th class="px-5 py-3">Judul Buku</th>
                        <th class="px-5 py-3">Batas Ambil</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($readyReservations as $res)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $res->member->name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $res->member->member_code }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-[200px] truncate font-medium text-slate-800">{{ $res->book->title }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $res->book->category->shelf_code }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-700">
                                {{ $res->expires_at?->translatedFormat('d M, H:i') }} WIB
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <x-status-badge status="ready" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500">
                                Belum ada reservasi yang berstatus siap diambil.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
