@extends('layouts.member')

@section('title', 'Pinjaman Saya')

@section('content')
<div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Dashboard Pinjaman Saya</h1>
        <p class="mt-1 text-sm text-slate-500">
            Anggota <strong class="text-slate-800">{{ auth()->user()->name }}</strong> &middot;
            <span class="font-mono text-xs font-semibold text-[#1E3A8A]">{{ auth()->user()->member_code }}</span>
        </p>
    </div>
    <div class="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm">
        <span>Kuota Peminjaman Aktif:</span>
        <span class="font-mono text-sm font-extrabold {{ $activeLoanItems->count() >= 3 ? 'text-[#991B1B]' : 'text-[#0D9488]' }}">
            {{ $activeLoanItems->count() }} / 3 Buku
        </span>
    </div>
</div>

{{-- Red Alert Banner if Unpaid Fines Exist --}}
@if ($unpaidFinesTotal > 0)
    <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-[#FECACA] bg-[#FEE2E2] p-5 text-[#991B1B] sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <i data-lucide="alert-triangle" class="mt-0.5 h-6 w-6 shrink-0"></i>
            <div>
                <h2 class="text-sm font-extrabold">Akun Peminjaman Terkunci — Terdapat Denda Belum Lunas</h2>
                <p class="mt-0.5 text-xs leading-relaxed">
                    Anda memiliki total tunggakan denda sebesar <strong class="font-mono text-sm">Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}</strong>.
                    Hak peminjaman buku baru dan reservasi antrean sementara dibekukan hingga denda dilunasi di meja pustakawan.
                </p>
            </div>
        </div>
    </div>
@endif

{{-- Alpine.js 3-Tab Dashboard --}}
<div x-data="{ tab: 'active' }" class="space-y-6">
    <div class="no-scrollbar flex items-center gap-2 overflow-x-auto border-b border-slate-200 pb-3">
        <button
            type="button"
            @click="tab = 'active'"
            :class="tab === 'active' ? 'bg-[#1E3A8A] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
            class="inline-flex min-h-[42px] shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold whitespace-nowrap transition"
        >
            <i data-lucide="book-open-check" class="h-4 w-4"></i>
            Sedang Dipinjam
            <span class="rounded-full bg-black/15 px-2 py-0.5 font-mono text-xs">{{ $activeLoanItems->count() }}</span>
        </button>

        <button
            type="button"
            @click="tab = 'reservations'"
            :class="tab === 'reservations' ? 'bg-[#1E3A8A] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
            class="inline-flex min-h-[42px] shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold whitespace-nowrap transition"
        >
            <i data-lucide="clock" class="h-4 w-4"></i>
            Antrean Reservasi
            <span class="rounded-full bg-black/15 px-2 py-0.5 font-mono text-xs">{{ $reservations->count() }}</span>
        </button>

        <button
            type="button"
            @click="tab = 'history'"
            :class="tab === 'history' ? 'bg-[#1E3A8A] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
            class="inline-flex min-h-[42px] shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold whitespace-nowrap transition"
        >
            <i data-lucide="history" class="h-4 w-4"></i>
            Riwayat & Denda
            <span class="rounded-full bg-black/15 px-2 py-0.5 font-mono text-xs">{{ $fines->count() }}</span>
        </button>
    </div>

    {{-- Tab 1: Sedang Dipinjam --}}
    <div x-show="tab === 'active'" x-cloak>
        @if ($activeLoanItems->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-12 text-center">
                <p class="text-sm font-bold text-slate-700">Anda tidak memiliki pinjaman buku aktif saat ini.</p>
                <a href="{{ route('catalog.index') }}" class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white hover:bg-[#172554]">
                    Jelajahi Katalog Buku
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($activeLoanItems as $item)
                    @php
                        $dueDate = $item->loan->due_date;
                        $isOverdue = now()->gt($dueDate);
                        $daysDiff = $isOverdue
                            ? $item->days_overdue
                            : (int) ceil(now()->diffInSeconds($dueDate) / 86400);
                    @endphp
                    <div class="flex flex-col justify-between rounded-2xl border {{ $isOverdue ? 'border-[#FECACA] bg-[#FEE2E2]/20' : 'border-[#E2E8F0] bg-white' }} p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-[#1E3A8A]">{{ $item->loan->loan_code }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="font-mono text-xs text-slate-500">{{ $item->copy->barcode }}</span>
                                </div>
                                <a href="{{ route('books.show', $item->copy->book) }}" class="mt-1.5 block text-base font-bold text-slate-900 hover:text-[#1E3A8A]">
                                    {{ $item->copy->book->title }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $item->copy->book->author }}</p>
                            </div>
                            <x-status-badge :status="$isOverdue ? 'overdue' : 'borrowed'" />
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-[#E2E8F0] pt-3.5 text-xs">
                            <div>
                                <span class="text-slate-500">Jatuh Tempo:</span>
                                <strong class="ml-1 font-mono {{ $isOverdue ? 'text-[#991B1B]' : 'text-slate-800' }}">
                                    {{ $dueDate->translatedFormat('d M Y') }}
                                </strong>
                            </div>
                            @if ($isOverdue)
                                <span class="font-bold text-[#991B1B]">
                                    Terlambat {{ $daysDiff }} hari (Est. Rp{{ number_format($daysDiff * 2000, 0, ',', '.') }})
                                </span>
                            @else
                                <span class="font-bold text-[#0D9488]">
                                    Sisa {{ $daysDiff }} hari lagi
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Tab 2: Antrean Reservasi --}}
    <div x-show="tab === 'reservations'" x-cloak>
        @if ($reservations->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-12 text-center">
                <p class="text-sm font-bold text-slate-700">Belum ada antrean reservasi buku.</p>
                <p class="mt-1 text-xs text-slate-500">Jika buku yang Anda cari sedang habis, gunakan tombol "Booking Antrean" di halaman detail buku.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($reservations as $reservation)
                    <div class="flex flex-col gap-4 rounded-2xl border {{ $reservation->status === 'ready' ? 'border-[#93C5FD] bg-[#DBEAFE]/40' : 'border-[#E2E8F0] bg-white' }} p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$reservation->status" />
                                <span class="font-mono text-xs text-slate-500">
                                    Dipesan {{ $reservation->reserved_at->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            <a href="{{ route('books.show', $reservation->book) }}" class="mt-2 block text-base font-bold text-slate-900 hover:text-[#1E3A8A]">
                                {{ $reservation->book->title }}
                            </a>
                            <p class="text-xs text-slate-600">{{ $reservation->book->author }} &middot; Rak <span class="font-mono font-semibold">{{ $reservation->book->category->shelf_code }}</span></p>
                        </div>

                        <div class="flex items-center gap-3">
                            @if ($reservation->status === 'ready')
                                <div class="rounded-xl border border-[#BFDBFE] bg-white px-4 py-2.5 text-right">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#1E40AF]">Batas Pengambilan (24 Jam)</p>
                                    <p class="font-mono text-xs font-extrabold text-slate-900">
                                        {{ $reservation->expires_at?->translatedFormat('d M Y, H:i') }} WIB
                                    </p>
                                    @if ($reservation->expires_at && $reservation->expires_at->isFuture())
                                        <p class="text-[11px] font-semibold text-[#0D9488]">
                                            {{ $reservation->expires_at->diffForHumans() }}
                                        </p>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-xl bg-slate-100 px-4 py-2 text-center">
                                    <p class="text-[10px] font-bold uppercase text-slate-500">Posisi Antrean</p>
                                    <p class="font-mono text-base font-extrabold text-slate-900">#{{ $reservation->queue_position }}</p>
                                </div>
                                <form action="{{ route('reservations.cancel', $reservation) }}" method="POST" onsubmit="return confirm('Batalkan antrean reservasi buku ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-[#FEE2E2] hover:text-[#991B1B] transition">
                                        Batalkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Tab 3: Riwayat & Denda --}}
    <div x-show="tab === 'history'" x-cloak class="space-y-6">
        {{-- Fines Table --}}
        <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Catatan Denda</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Buku & Kode Pinjam</th>
                            <th class="px-6 py-3">Alasan</th>
                            <th class="px-6 py-3">Nominal</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($fines as $fine)
                            <tr>
                                <td class="px-6 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $fine->loanItem?->copy?->book?->title ?? '-' }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $fine->loanItem?->loan?->loan_code }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-xs font-medium text-slate-700">{{ $fine->reason_label }}</td>
                                <td class="px-6 py-3.5 font-mono text-xs font-bold text-slate-900">
                                    Rp{{ number_format($fine->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <x-status-badge :status="$fine->is_paid ? 'paid' : 'unpaid'" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-xs text-slate-500">
                                    Tidak ada riwayat denda. Pertahankan kedisiplinan pengembalian buku!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Loan History Table --}}
        <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Riwayat Peminjaman Selesai</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Kode</th>
                            <th class="px-6 py-3">Judul Buku</th>
                            <th class="px-6 py-3">Tanggal Pinjam</th>
                            <th class="px-6 py-3">Dikembalikan</th>
                            <th class="px-6 py-3">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($loanHistory as $history)
                            <tr>
                                <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-600">{{ $history->loan->loan_code }}</td>
                                <td class="px-6 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $history->copy->book->title }}</p>
                                    <p class="font-mono text-xs text-slate-400">{{ $history->copy->barcode }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-xs text-slate-600">{{ $history->loan->borrowed_at->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-xs text-slate-600">{{ $history->returned_at?->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    <x-status-badge :status="$history->return_condition ?? 'good'" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-xs text-slate-500">
                                    Belum ada riwayat peminjaman yang selesai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
