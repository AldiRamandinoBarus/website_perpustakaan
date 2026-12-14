@extends('layouts.member')

@section('title', $book->title)

@section('content')
<div class="mb-6">
    <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-[#1E3A8A] transition">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        Kembali ke Katalog
    </a>
</div>

<div class="grid grid-cols-1 gap-6 lg:gap-8 lg:grid-cols-12">
    {{-- Left Column: Large Cover + Primary CTA --}}
    <div class="min-w-0 lg:col-span-4">
        <div class="mx-auto max-w-xs lg:max-w-none lg:sticky lg:top-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <x-book-cover :book="$book" size="lg" />

            <div class="mt-5 space-y-3">
                @if ($availableCount > 0)
                    <div class="rounded-xl border border-[#BBF7D0] bg-[#DCFCE7]/50 p-4">
                        <div class="flex items-center gap-2 text-sm font-bold text-[#166534]">
                            <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0"></i>
                            <span>{{ $availableCount }} Eksemplar Tersedia di Rak</span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#166534]/90">
                            Ambil buku di lokasi rak <strong class="font-mono">{{ $book->category->shelf_code }}</strong> ({{ $book->category->name }}) lalu bawa ke Meja Sirkulasi untuk dipinjam.
                        </p>
                    </div>
                @else
                    <div class="rounded-xl border border-[#FECACA] bg-[#FEE2E2]/50 p-4">
                        <div class="flex items-center gap-2 text-sm font-bold text-[#991B1B]">
                            <i data-lucide="clock" class="h-4 w-4 shrink-0"></i>
                            <span>Seluruh Eksemplar Sedang Dipinjam</span>
                        </div>
                        <p class="mt-1 text-xs text-[#991B1B]/90">
                            Saat ini ada <strong>{{ $waitingCount }}</strong> anggota dalam antrean reservasi.
                        </p>
                    </div>

                    @auth
                        @if ($userReservation)
                            <div class="rounded-xl border border-[#BFDBFE] bg-[#DBEAFE]/60 p-4 text-xs text-[#1E40AF]">
                                <p class="font-bold">
                                    {{ $userReservation->status === 'ready' ? 'Buku Siap Anda Ambil!' : 'Anda Sudah Masuk Antrean' }}
                                </p>
                                <p class="mt-1">
                                    @if ($userReservation->status === 'ready')
                                        Segera ambil di meja sirkulasi sebelum {{ $userReservation->expires_at?->translatedFormat('d M Y, H:i') }} WIB.
                                    @else
                                        Status: Menunggu pengembalian eksemplar. Pantau progres di halaman Pinjaman Saya.
                                    @endif
                                </p>
                            </div>
                        @elseif ($hasUnpaidFines)
                            <button
                                type="button"
                                disabled
                                class="w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-3 text-sm font-bold text-slate-500"
                            >
                                Booking Antrean Terkunci (Ada Denda)
                            </button>
                            <p class="text-center text-xs text-[#991B1B]">
                                Lunasi denda Anda terlebih dahulu untuk melakukan reservasi buku.
                            </p>
                        @else
                            <form action="{{ route('books.reserve', $book) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-[#172554] transition"
                                >
                                    <i data-lucide="bookmark-plus" class="h-4 w-4"></i>
                                    Booking Antrean
                                </button>
                            </form>
                        @endif
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-[#172554] transition"
                        >
                            <i data-lucide="log-in" class="h-4 w-4"></i>
                            Masuk untuk Booking Antrean
                        </a>
                    @endauth
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Metadata, Synopsis, Physical Copies Table --}}
    <div class="min-w-0 space-y-6 lg:col-span-8">
        <div class="rounded-2xl border border-[#E2E8F0] bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-[#1E3A8A]/10 px-3 py-1 text-xs font-bold text-[#1E3A8A]">
                    {{ $book->category->name }}
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-semibold text-slate-700">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0D9488]"></i>
                    {{ $book->category->shelf_code }}
                </span>
            </div>

            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                {{ $book->title }}
            </h1>
            <p class="mt-1.5 text-base font-medium text-slate-600">oleh {{ $book->author }}</p>

            {{-- Bibliographic Metadata --}}
            <dl class="mt-6 grid grid-cols-2 gap-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 sm:grid-cols-3">
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">ISBN</dt>
                    <dd class="mt-1 font-mono text-xs font-semibold text-slate-800">{{ $book->isbn }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Penerbit</dt>
                    <dd class="mt-1 text-xs font-semibold text-slate-800">{{ $book->publisher }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tahun Terbit</dt>
                    <dd class="mt-1 font-mono text-xs font-semibold text-slate-800">{{ $book->publish_year }}</dd>
                </div>
            </dl>

            {{-- Synopsis --}}
            <div class="mt-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Sinopsis</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    {{ $book->synopsis ?: 'Belum ada sinopsis yang ditambahkan untuk buku ini.' }}
                </p>
            </div>
        </div>

        {{-- Physical Copies Table --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Eksemplar Fisik</h2>
                    <p class="text-xs text-slate-500">Setiap salinan fisik memiliki kode barcode dan status ketersediaan tersendiri.</p>
                </div>
                <span class="font-mono text-xs font-semibold text-slate-500 whitespace-nowrap">
                    Total: {{ $book->copies->count() }} eks
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Barcode</th>
                            <th class="px-6 py-3">Lokasi Rak</th>
                            <th class="px-6 py-3">Kondisi Fisik</th>
                            <th class="px-6 py-3">Status Sirkulasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] bg-white">
                        @forelse ($book->copies as $copy)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    {{ $copy->barcode }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-600">
                                    {{ $book->category->shelf_code }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    <x-status-badge :status="$copy->condition" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    <x-status-badge :status="$copy->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500">
                                    Belum ada eksemplar fisik yang terdaftar untuk judul ini.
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
