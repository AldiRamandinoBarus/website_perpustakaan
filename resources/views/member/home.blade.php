@extends('layouts.member')

@section('title', 'Beranda')

@section('content')
<div class="space-y-14 sm:space-y-20">
    {{-- 1. Hero Section dengan Ambient Glow & Glass Stats --}}
    <section class="relative overflow-hidden rounded-[2rem] border border-[#1E3A8A]/20 bg-gradient-to-br from-[#0F172A] via-[#1E3A8A] to-[#0F766E] px-6 py-12 text-white shadow-xl shadow-[#1E3A8A]/10 sm:px-12 sm:py-16">
        {{-- Ambient Decorative Glows --}}
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-teal-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-20 h-72 w-72 rounded-full bg-blue-400/20 blur-3xl"></div>

        <div class="relative z-10 grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
            <div class="min-w-0 lg:col-span-8">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-bold tracking-wide text-blue-100 backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                    Perpustakaan Modern & Sirkulasi Digital
                </span>

                <h1 class="mt-5 text-3xl font-extrabold leading-[1.15] tracking-tight sm:text-4xl lg:text-5xl">
                    Ruang Membaca Nyaman,<br class="hidden sm:inline">
                    <span class="bg-gradient-to-r from-blue-200 via-white to-teal-200 bg-clip-text text-transparent">
                        Koleksi Lengkap dalam Satu Genggaman
                    </span>
                </h1>

                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-blue-100/90 sm:text-base">
                    Jelajahi ribuan koleksi buku di menu <strong>Library</strong>, nikmati fasilitas ruang baca ber-AC dan co-working modern, serta bergabunglah sebagai anggota tahunan untuk akses peminjaman penuh.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a
                        href="{{ route('catalog.index') }}"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-extrabold text-[#1E3A8A] shadow-lg shadow-slate-900/15 hover:bg-blue-50 hover:-translate-y-0.5 transition"
                    >
                        <i data-lucide="library" class="h-4 w-4"></i>
                        Buka Library & Cari Buku
                    </a>
                    <a
                        href="#harga-member"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-bold text-white backdrop-blur-md hover:bg-white/20 transition"
                    >
                        <i data-lucide="badge-percent" class="h-4 w-4"></i>
                        Lihat Harga Member
                    </a>
                </div>
            </div>

            {{-- Glassmorphic Quick Stats --}}
            <div class="grid grid-cols-3 gap-3 lg:col-span-4 lg:grid-cols-1">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 sm:p-5 backdrop-blur-md transition hover:bg-white/15">
                    <div class="flex items-center justify-between">
                        <p class="font-mono text-2xl font-extrabold sm:text-3xl">{{ number_format($stats['books']) }}</p>
                        <i data-lucide="book-open" class="hidden sm:block h-5 w-5 text-blue-200/80"></i>
                    </div>
                    <p class="mt-1 text-xs font-medium text-blue-100">Judul Buku Aktif</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 sm:p-5 backdrop-blur-md transition hover:bg-white/15">
                    <div class="flex items-center justify-between">
                        <p class="font-mono text-2xl font-extrabold sm:text-3xl">{{ number_format($stats['copies']) }}</p>
                        <i data-lucide="layers" class="hidden sm:block h-5 w-5 text-teal-200/80"></i>
                    </div>
                    <p class="mt-1 text-xs font-medium text-blue-100">Eksemplar Fisik</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 sm:p-5 backdrop-blur-md transition hover:bg-white/15">
                    <div class="flex items-center justify-between">
                        <p class="font-mono text-2xl font-extrabold sm:text-3xl">{{ number_format($stats['categories']) }}</p>
                        <i data-lucide="tags" class="hidden sm:block h-5 w-5 text-amber-200/80"></i>
                    </div>
                    <p class="mt-1 text-xs font-medium text-blue-100">Genre & Rak Buku</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Informasi Harga Member Per Tahun --}}
    <section id="harga-member" class="scroll-mt-24 space-y-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1E3A8A]/15 bg-[#1E3A8A]/5 px-3.5 py-1 text-xs font-bold text-[#1E3A8A]">
                <i data-lucide="badge-percent" class="h-3.5 w-3.5"></i>
                Keanggotaan Tahunan
            </span>
            <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                Harga Member Perpustakaan Per Tahun
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Biaya keanggotaan transparan sekali bayar untuk satu tahun penuh. Nikmati akses peminjaman buku dan seluruh fasilitas ruang baca kami.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($membershipPlans as $plan)
                <div class="relative flex h-full flex-col overflow-hidden rounded-3xl border {{ $plan['popular'] ? 'border-[#1E3A8A] bg-white ring-4 ring-[#1E3A8A]/10 shadow-xl shadow-[#1E3A8A]/10' : 'border-slate-200 bg-white shadow-sm hover:shadow-md' }} transition duration-300">
                    @if ($plan['popular'])
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#1E3A8A] via-[#2563EB] to-[#0D9488]"></div>
                    @endif

                    <div class="flex flex-1 flex-col p-6 sm:p-7">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-extrabold {{ $plan['popular'] ? 'bg-[#1E3A8A] text-white' : 'bg-slate-100 text-slate-600' }}">
                                {{ $plan['badge'] }}
                            </span>
                            @if ($plan['popular'])
                                <i data-lucide="star" class="h-4 w-4 text-amber-500 fill-amber-400"></i>
                            @endif
                        </div>

                        <h3 class="mt-4 text-lg font-extrabold text-slate-900">{{ $plan['name'] }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $plan['description'] }}</p>

                        <div class="mt-5 flex items-baseline gap-1.5 border-y border-slate-100 py-5">
                            <span class="font-mono text-3xl font-extrabold tracking-tight text-slate-900">
                                Rp{{ number_format($plan['price'], 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-semibold text-slate-500">/ {{ $plan['period'] }}</span>
                        </div>

                        <ul class="mt-5 flex-1 space-y-3 text-xs sm:text-sm text-slate-700">
                            @foreach ($plan['features'] as $feature)
                                <li class="flex items-start gap-2.5">
                                    <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#0D9488]"></i>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-7 pt-2">
                            <div class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-center text-xs font-bold {{ $plan['popular'] ? 'bg-[#1E3A8A]/10 text-[#1E3A8A]' : 'border border-slate-200 bg-[#F8FAFC] text-slate-600' }}">
                                <i data-lucide="building-2" class="h-4 w-4 shrink-0"></i>
                                <span>Daftar langsung melalui Admin Perpustakaan</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. Galeri Foto Fasilitas Lokal --}}
    <section id="fasilitas" class="scroll-mt-24 space-y-7">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#0D9488]/20 bg-[#0D9488]/10 px-3.5 py-1 text-xs font-bold text-[#0D9488]">
                    <i data-lucide="building-2" class="h-3.5 w-3.5"></i>
                    Fasilitas Perpustakaan
                </span>
                <h2 class="mt-2.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                    Ruang & Fasilitas Kami
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Suasana nyaman dan estetik untuk membaca, berdiskusi, dan mengerjakan tugas sepanjang hari.
                </p>
            </div>
            <p class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-[11px] text-slate-500 shadow-sm">
                Foto lokal: <strong class="text-slate-800">public/images/fasilitas/</strong>
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($facilities as $facility)
                <div class="group flex h-full flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                        @if ($facility['image_url'])
                            <img
                                src="{{ $facility['image_url'] }}"
                                alt="{{ $facility['title'] }}"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                loading="lazy"
                            >
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br {{ $facility['gradient'] }} p-5 text-center text-white">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-md transition group-hover:scale-110">
                                    <i data-lucide="{{ $facility['icon'] }}" class="h-6 w-6"></i>
                                </div>
                                <span class="mt-3 rounded-full bg-black/25 px-3 py-1 font-mono text-[10px] text-white/90">
                                    {{ $facility['expected_file'] }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-[#1E3A8A] transition">{{ $facility['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $facility['caption'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4. Cuplikan Koleksi Buku Pilihan (CTA ke Library) --}}
    <section class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Koleksi Pilihan di Library</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">Lihat beberapa judul populer yang tersedia untuk dipinjam.</p>
            </div>
            <a
                href="{{ route('catalog.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs sm:text-sm font-bold text-[#1E3A8A] shadow-sm hover:border-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition"
            >
                Lihat Semua di Library
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-5">
            @foreach ($featuredBooks as $book)
                @php
                    $available = $book->available_copies_count;
                    $total = $book->total_copies_count;
                @endphp
                <a
                    href="{{ route('books.show', $book) }}"
                    class="group flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-2.5 sm:p-3.5 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#1E3A8A]/40 hover:shadow-lg"
                >
                    <x-book-cover :book="$book" />

                    <div class="mt-3 flex flex-1 min-w-0 flex-col">
                        <span class="truncate text-[10px] font-bold uppercase tracking-wider text-[#0D9488]">
                            {{ $book->category?->name }}
                        </span>
                        <h3 class="mt-0.5 line-clamp-2 text-xs sm:text-sm font-bold leading-snug text-slate-900 group-hover:text-[#1E3A8A] transition">
                            {{ $book->title }}
                        </h3>
                        <p class="mt-1 line-clamp-1 text-[11px] sm:text-xs text-slate-500">
                            {{ $book->author }}
                        </p>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5 border-t border-slate-100 pt-2.5 mt-3">
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 whitespace-nowrap">
                                {{ $book->category?->shelf_code }}
                            </span>
                            @if ($available > 0)
                                <span class="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[10px] font-bold text-[#166534] whitespace-nowrap">
                                    Tersedia {{ $available }}/{{ $total }}
                                </span>
                            @else
                                <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[10px] font-bold text-[#991B1B] whitespace-nowrap">
                                    Stok Habis
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection
