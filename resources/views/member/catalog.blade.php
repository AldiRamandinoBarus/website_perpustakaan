@extends('layouts.member')

@section('title', 'Library — Kumpulan Buku')

@section('content')
@php
    $baseParams = array_filter([
        'q' => $search !== '' ? $search : null,
        'available' => $availableOnly ? 1 : null,
        'publish_year' => $publishYear ?: null,
        'sort' => $sort !== 'latest' ? $sort : null,
    ], fn ($v) => $v !== null);

    $activeFilterCount = count($selectedCategories)
        + ($publishYear ? 1 : 0)
        + ($availableOnly ? 1 : 0)
        + ($sort !== 'latest' ? 1 : 0);
@endphp

<div x-data="{ filterDrawerOpen: false }" class="space-y-6">
    {{-- Page Header + Prominent Multi-Attribute Search Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Library & Koleksi Buku</h1>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">
                    Cari buku berdasarkan judul, genre, penulis, penerbit, ISBN, kode rak, atau barcode eksemplar.
                </p>
            </div>
            <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                <p class="font-mono text-xs text-slate-500">
                    <strong class="text-slate-900">{{ $books->total() }}</strong> judul ditemukan
                </p>

                {{-- Mobile/Tablet "Filter & Urutkan" Button (< lg) --}}
                <button
                    type="button"
                    @click="filterDrawerOpen = true"
                    class="lg:hidden inline-flex min-h-[42px] items-center gap-2 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-xs font-bold text-slate-800 hover:border-[#1E3A8A] hover:text-[#1E3A8A] transition"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 text-[#1E3A8A]"></i>
                    <span>Filter & Urutkan</span>
                    @if ($activeFilterCount > 0)
                        <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#1E3A8A] px-1.5 font-mono text-[10px] font-bold text-white">
                            {{ $activeFilterCount }}
                        </span>
                    @endif
                </button>
            </div>
        </div>

        {{-- Multi-Attribute Live Search Bar inside Library --}}
        <div
            x-data="liveSearchBar(@js($search), '{{ route('books.search-preview') }}', '{{ route('catalog.index') }}')"
            @click.outside="open = false"
            class="relative"
        >
            <form action="{{ route('catalog.index') }}" method="GET" @submit="open = false" class="flex gap-2">
                @if ($activeGenre)
                    <input type="hidden" name="genre" value="{{ $activeGenre }}">
                @endif
                @if ($availableOnly)
                    <input type="hidden" name="available" value="1">
                @endif
                @if ($publishYear)
                    <input type="hidden" name="publish_year" value="{{ $publishYear }}">
                @endif
                @if ($sort !== 'latest')
                    <input type="hidden" name="sort" value="{{ $sort }}">
                @endif

                <div class="relative min-w-0 flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        name="q"
                        x-model="query"
                        @input="onInput()"
                        @focus="if (query.trim().length > 0) open = true"
                        @keydown.escape="open = false"
                        autocomplete="off"
                        placeholder="Cari judul, genre (Novel, Teknologi...), penulis, ISBN, atau kode rak..."
                        class="min-h-[46px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] py-2.5 pl-10 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1E3A8A] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A]/15 transition"
                    >
                    <button
                        type="button"
                        x-show="query.length > 0"
                        x-cloak
                        @click="clearSearch()"
                        aria-label="Hapus pencarian"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
                    >
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <button
                    type="submit"
                    class="min-h-[46px] shrink-0 rounded-xl bg-[#1E3A8A] px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-[#172554] transition"
                >
                    Cari
                </button>
            </form>

            {{-- Floating Live Search Preview Dropdown --}}
            <div
                x-show="open && query.trim().length > 0"
                x-cloak
                x-transition
                class="absolute left-0 right-0 mt-2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl z-40"
            >
                <div x-show="loading" class="flex items-center gap-2 px-4 py-4 text-xs font-medium text-slate-500">
                    <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#1E3A8A] border-t-transparent"></span>
                    Mencari koleksi...
                </div>

                <div x-show="!loading && results.length === 0" class="px-4 py-5 text-center">
                    <p class="text-xs font-semibold text-slate-700">Tidak ada buku yang cocok dengan "<span x-text="query"></span>"</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Coba kata kunci judul, genre, penulis, ISBN, atau kode rak lain.</p>
                </div>

                <ul x-show="!loading && results.length > 0" class="divide-y divide-slate-100 max-h-[380px] overflow-y-auto">
                    <template x-for="item in results" :key="item.id">
                        <li>
                            <a :href="item.url" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50 transition">
                                <div class="relative h-12 w-8 shrink-0 overflow-hidden rounded border border-slate-200 bg-gradient-to-br from-[#1E3A8A] to-[#0D9488] flex items-center justify-center text-[8px] font-mono font-bold text-white">
                                    <template x-if="item.cover_url">
                                        <img :src="item.cover_url" :alt="item.title" class="h-full w-full object-cover" onerror="this.remove()">
                                    </template>
                                    <span x-show="!item.cover_url" x-text="item.shelf_code"></span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-slate-900" x-html="highlight(item.title)"></p>
                                    <p class="truncate text-xs text-slate-500" x-html="highlight(item.author)"></p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700" x-text="item.category_name"></span>
                                        <span class="rounded bg-[#1E3A8A]/10 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#1E3A8A]" x-text="item.shelf_code"></span>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold whitespace-nowrap"
                                        :class="item.available_count > 0 ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#FEE2E2] text-[#991B1B]'"
                                        x-text="item.available_count > 0 ? `Tersedia ${item.available_count} eks` : 'Stok Habis'"
                                    ></span>
                                </div>
                            </a>
                        </li>
                    </template>
                </ul>

                <div x-show="!loading && results.length > 0" class="border-t border-slate-100 bg-slate-50 px-4 py-2 text-center">
                    <button
                        type="button"
                        @click="submitFullSearch()"
                        class="text-xs font-bold text-[#1E3A8A] hover:underline"
                    >
                        Tekan Enter untuk melihat semua hasil "<span x-text="query"></span>" &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Interactive Horizontal Genre Quick-Filter Pill Bar --}}
    <div class="-mx-4 px-4 sm:mx-0 sm:px-0">
        <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-1">
            @php
                $isAllActive = empty($selectedCategories);
                $allUrl = route('catalog.index', $baseParams);
            @endphp
            <a
                href="{{ $allUrl }}"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition whitespace-nowrap {{ $isAllActive ? 'border-[#1E3A8A] bg-[#1E3A8A] text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-[#1E3A8A]/40 hover:text-[#1E3A8A]' }}"
            >
                <span>Semua Genre</span>
                <span class="rounded-full px-1.5 py-0.5 font-mono text-[10px] {{ $isAllActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                    {{ $totalBooksCount }}
                </span>
            </a>

            @foreach ($categories as $category)
                @php
                    $isGenreActive = count($selectedCategories) === 1 && in_array($category->id, $selectedCategories, true);
                    $genreUrl = route('catalog.index', array_merge($baseParams, ['genre' => $category->id]));
                @endphp
                <a
                    href="{{ $genreUrl }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition whitespace-nowrap {{ $isGenreActive ? 'border-[#1E3A8A] bg-[#1E3A8A] text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-[#1E3A8A]/40 hover:text-[#1E3A8A]' }}"
                >
                    <span>{{ $category->name }}</span>
                    <span class="rounded-full px-1.5 py-0.5 font-mono text-[10px] {{ $isGenreActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                        {{ $category->books_count }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Main Workspace: Desktop Fixed Sidebar (w-64) + Fluid Book Grid --}}
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
        {{-- Desktop Left Filter Sidebar (lg:block hidden) --}}
        <aside class="hidden lg:block w-64 shrink-0">
            <form action="{{ route('catalog.index') }}" method="GET" class="sticky top-24 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif

                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4 text-[#1E3A8A]"></i>
                        Filter & Urutkan
                    </h2>
                    @if ($hasActiveFilters)
                        <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">
                            Reset
                        </a>
                    @endif
                </div>

                {{-- Sort Select --}}
                <div>
                    <label for="desktop_sort" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Urutkan</label>
                    <select
                        id="desktop_sort"
                        name="sort"
                        onchange="this.form.submit()"
                        class="mt-1.5 min-h-[40px] w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs font-semibold text-slate-700 focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                    >
                        <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                        <option value="title_asc" @selected($sort === 'title_asc')>Judul A–Z</option>
                        <option value="year_desc" @selected($sort === 'year_desc')>Tahun Terbit Terbaru</option>
                        <option value="stock_desc" @selected($sort === 'stock_desc')>Stok Terbanyak</option>
                    </select>
                </div>

                {{-- Availability Toggle --}}
                <div>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#F8FAFC] p-3">
                        <span class="text-xs font-semibold leading-snug text-slate-700">
                            Hanya tampilkan buku tersedia
                        </span>
                        <input
                            type="checkbox"
                            name="available"
                            value="1"
                            @checked($availableOnly)
                            onchange="this.form.submit()"
                            class="h-4 w-4 rounded border-slate-300 text-[#0D9488] focus:ring-[#0D9488]"
                        >
                    </label>
                </div>

                {{-- Category Checkboxes --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Genre / Kategori Rak</h3>
                    <div class="mt-2.5 space-y-2">
                        @foreach ($categories as $category)
                            <label class="flex cursor-pointer items-center justify-between gap-2 text-sm text-slate-700 hover:text-slate-900">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <input
                                        type="checkbox"
                                        name="categories[]"
                                        value="{{ $category->id }}"
                                        @checked(in_array($category->id, $selectedCategories, true))
                                        onchange="this.form.submit()"
                                        class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#1E3A8A] focus:ring-[#1E3A8A]"
                                    >
                                    <span class="truncate text-xs font-medium">{{ $category->name }}</span>
                                </span>
                                <span class="shrink-0 font-mono text-[10px] font-semibold text-slate-400">
                                    {{ $category->shelf_code }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Publish Year --}}
                <div>
                    <label for="desktop_year" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Tahun Terbit</label>
                    <select
                        id="desktop_year"
                        name="publish_year"
                        onchange="this.form.submit()"
                        class="mt-1.5 min-h-[40px] w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs font-semibold text-slate-700 focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                    >
                        <option value="">Semua Tahun</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((string) $publishYear === (string) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </aside>

        {{-- Right Content Area: Active Filter Summary + Book Grid --}}
        <section class="min-w-0 flex-1">
            @if ($search !== '' || $hasActiveFilters)
                <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        @if ($search !== '')
                            <span class="text-slate-600">
                                Pencarian: <strong class="text-[#1E3A8A]">"{{ $search }}"</strong>
                            </span>
                        @endif
                        @if ($availableOnly)
                            <span class="rounded-full bg-[#DCFCE7] px-2.5 py-0.5 font-semibold text-[#166534]">Tersedia Saja</span>
                        @endif
                        @if ($publishYear)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono font-semibold text-slate-700">Tahun {{ $publishYear }}</span>
                        @endif
                    </div>
                    <a href="{{ route('catalog.index') }}" class="shrink-0 font-bold text-[#991B1B] hover:underline">
                        Reset Semua Filter
                    </a>
                </div>
            @endif

            @if ($books->isEmpty())
                {{-- Clean Empty State Card --}}
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-sm">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="book-x" class="h-7 w-7"></i>
                    </div>
                    <h3 class="mt-4 text-base font-extrabold text-slate-900">Buku Tidak Ditemukan</h3>
                    <p class="mt-1.5 max-w-md text-xs sm:text-sm leading-relaxed text-slate-500">
                        @if ($search !== '')
                            Tidak ada koleksi yang cocok dengan kata kunci <strong class="text-slate-800">"{{ $search }}"</strong> dan kombinasi filter saat ini.
                        @else
                            Tidak ada koleksi yang sesuai dengan filter genre, tahun terbit, atau ketersediaan yang dipilih.
                        @endif
                    </p>
                    <a
                        href="{{ route('catalog.index') }}"
                        class="mt-6 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#1E3A8A] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#172554] transition"
                    >
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset Semua Filter
                    </a>
                </div>
            @else
                {{-- Responsive Proportionate Book Grid --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-5">
                    @foreach ($books as $book)
                        @php
                            $available = $book->available_copies_count;
                            $total = $book->total_copies_count;
                        @endphp
                        <a
                            href="{{ route('books.show', $book) }}"
                            class="group flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-2.5 sm:p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#1E3A8A]/40 hover:shadow-md"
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

                                {{-- Pinned Footer Metadata --}}
                                <div class="mt-auto flex flex-wrap items-center justify-between gap-1.5 border-t border-slate-100 pt-2.5 mt-3">
                                    <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $book->category?->shelf_code }}
                                    </span>

                                    @if ($available > 0)
                                        <span class="inline-flex items-center rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[10px] font-bold text-[#166534] whitespace-nowrap">
                                            Tersedia {{ $available }}/{{ $total }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[10px] font-bold text-[#991B1B] whitespace-nowrap">
                                            Stok Habis
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($books->hasPages())
                    <div class="mt-8">
                        {{ $books->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>

    {{-- Mobile & Tablet Slide-Over Filter Drawer (< lg) --}}
    <x-slide-over show="filterDrawerOpen" title="'Filter & Urutkan Katalog'" subtitle="'Sesuaikan genre, ketersediaan, dan urutan buku'" maxWidth="max-w-sm">
        <form action="{{ route('catalog.index') }}" method="GET" class="space-y-5">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Urutkan Berdasarkan</label>
                <select
                    name="sort"
                    class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 text-sm font-semibold text-slate-800"
                >
                    <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                    <option value="title_asc" @selected($sort === 'title_asc')>Judul A–Z</option>
                    <option value="year_desc" @selected($sort === 'year_desc')>Tahun Terbit Terbaru</option>
                    <option value="stock_desc" @selected($sort === 'stock_desc')>Stok Terbanyak</option>
                </select>
            </div>

            <div>
                <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-3">
                    <span class="text-sm font-semibold text-slate-700">Hanya tampilkan buku tersedia</span>
                    <input
                        type="checkbox"
                        name="available"
                        value="1"
                        @checked($availableOnly)
                        class="h-5 w-5 rounded border-slate-300 text-[#0D9488] focus:ring-[#0D9488]"
                    >
                </label>
            </div>

            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Genre / Kategori Rak</h3>
                <div class="mt-2.5 space-y-2.5">
                    @foreach ($categories as $category)
                        <label class="flex min-h-[38px] cursor-pointer items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 text-sm text-slate-700">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <input
                                    type="checkbox"
                                    name="categories[]"
                                    value="{{ $category->id }}"
                                    @checked(in_array($category->id, $selectedCategories, true))
                                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#1E3A8A]"
                                >
                                <span class="truncate text-xs font-semibold">{{ $category->name }}</span>
                            </span>
                            <span class="shrink-0 font-mono text-[11px] text-slate-400">{{ $category->shelf_code }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Tahun Terbit</label>
                <select
                    name="publish_year"
                    class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 text-sm font-semibold text-slate-800"
                >
                    <option value="">Semua Tahun</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected((string) $publishYear === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 pt-3 border-t border-slate-200">
                <a
                    href="{{ route('catalog.index') }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50"
                >
                    Reset
                </a>
                <button
                    type="submit"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#172554]"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>
    </x-slide-over>
</div>
@endsection
