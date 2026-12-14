@extends('layouts.admin')

@section('title', 'Antrean Reservasi')
@section('page-title', 'Manajemen Antrean Reservasi')
@section('page-subtitle', 'Pantau buku yang siap diambil anggota (batas 24 jam) dan antrean menunggu pengembalian.')

@section('content')
<div class="space-y-6">
    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-[#BFDBFE] bg-[#DBEAFE]/50 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#1E40AF]">Siap Diambil (Ready)</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-[#1E40AF]">{{ $counts['ready'] }}</p>
            <p class="mt-1 text-xs text-[#1E40AF]/80">Tersimpan di rak reservasi</p>
        </div>
        <div class="rounded-2xl border border-[#FDE68A] bg-[#FEF3C7]/50 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#92400E]">Menunggu Antrean</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-[#92400E]">{{ $counts['waiting'] }}</p>
            <p class="mt-1 text-xs text-[#92400E]/80">Menunggu pengembalian buku</p>
        </div>
        <div class="rounded-2xl border border-[#BBF7D0] bg-[#DCFCE7]/50 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#166534]">Terpenuhi</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-[#166534]">{{ $counts['fulfilled'] }}</p>
            <p class="mt-1 text-xs text-[#166534]/80">Sudah dipinjam anggota</p>
        </div>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['all' => 'Semua', 'ready' => 'Siap Diambil', 'waiting' => 'Menunggu', 'fulfilled' => 'Terpenuhi', 'expired' => 'Kedaluwarsa'] as $key => $label)
            <a
                href="{{ route('admin.reservations.index', ['status' => $key]) }}"
                class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $status === $key ? 'bg-[#1E3A8A] text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Reservations Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Anggota</th>
                        <th class="px-6 py-3.5">Judul Buku</th>
                        <th class="px-6 py-3.5">Waktu Reservasi</th>
                        <th class="px-6 py-3.5">Batas Ambil</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($reservations as $res)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900">{{ $res->member->name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $res->member->member_code }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-800">{{ $res->book->title }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $res->book->category?->shelf_code }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-slate-600">
                                {{ $res->reserved_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-slate-700">
                                {{ $res->expires_at ? $res->expires_at->translatedFormat('d M Y, H:i').' WIB' : '-' }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <x-status-badge :status="$res->status" />
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if (in_array($res->status, ['waiting', 'ready'], true))
                                    <form action="{{ route('admin.reservations.expire', $res) }}" method="POST" onsubmit="return confirm('Batalkan / tandai kedaluwarsa reservasi ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-[#FECACA] bg-[#FEE2E2]/60 px-3 py-1.5 text-xs font-bold text-[#991B1B] hover:bg-[#FEE2E2] transition">
                                            Batalkan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-xs text-slate-500">
                                Tidak ada data reservasi untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
