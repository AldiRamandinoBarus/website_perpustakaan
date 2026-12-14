<!DOCTYPE html>
<html lang="id" class="overflow-x-clip scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PerpusNusantara') — PerpusNusantara</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        navy: '#1E3A8A',
                        tealAccent: '#0D9488',
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-screen overflow-x-clip bg-[#F8FAFC] font-sans text-slate-800 antialiased selection:bg-[#1E3A8A] selection:text-white">
    {{-- Fixed Floating Glassmorphism Navbar (Selalu Mengikuti Scroll) --}}
    <header
        x-data="{
            scrolled: false,
            progress: 0,
            updateScroll() {
                this.scrolled = window.scrollY > 10;
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                this.progress = docHeight > 0 ? Math.min(100, (window.scrollY / docHeight) * 100) : 0;
            }
        }"
        x-init="updateScroll()"
        @scroll.window="updateScroll()"
        :class="scrolled
            ? 'bg-white/85 backdrop-blur-xl border-slate-200/80 shadow-[0_8px_30px_rgb(15,23,42,0.06)] py-2.5'
            : 'bg-white/95 backdrop-blur-md border-slate-200/70 py-3.5'"
        class="fixed top-0 inset-x-0 z-40 border-b transition-all duration-300"
    >
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            {{-- Brand Logo --}}
            <a href="{{ route('home') }}" class="group flex items-center gap-2.5 shrink-0 min-w-0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#1E3A8A] to-[#0D9488] text-white shadow-md shadow-[#1E3A8A]/20 transition group-hover:scale-105">
                    <i data-lucide="book-open" class="h-5 w-5"></i>
                </div>
                <div class="leading-tight min-w-0">
                    <span class="block truncate text-sm sm:text-base font-extrabold tracking-tight text-slate-900">
                        Perpus<span class="text-[#1E3A8A]">Nusantara</span>
                    </span>
                    <span class="hidden sm:block text-[11px] font-medium text-slate-500">Perpustakaan & Sirkulasi Digital</span>
                </div>
            </a>

            {{-- Primary Pill Navigation Menu: Home | Library | Akun --}}
            <div class="flex items-center gap-2">
                <nav aria-label="Navigasi Utama" class="flex items-center gap-1 rounded-2xl border border-slate-200/80 bg-slate-100/80 p-1">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl px-3 sm:px-4 py-1.5 text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('home') ? 'bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] text-white shadow-sm shadow-[#1E3A8A]/25' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900' }}"
                    >
                        <i data-lucide="home" class="h-4 w-4 shrink-0"></i>
                        <span>Home</span>
                    </a>

                    <a
                        href="{{ route('catalog.index') }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl px-3 sm:px-4 py-1.5 text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('catalog.*', 'books.*') ? 'bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] text-white shadow-sm shadow-[#1E3A8A]/25' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900' }}"
                    >
                        <i data-lucide="library" class="h-4 w-4 shrink-0"></i>
                        <span>Library</span>
                    </a>

                    <a
                        href="{{ route('account.index') }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl px-3 sm:px-4 py-1.5 text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('account.*', 'login', 'my-loans.*') ? 'bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] text-white shadow-sm shadow-[#1E3A8A]/25' : 'text-slate-600 hover:bg-white/80 hover:text-slate-900' }}"
                    >
                        <i data-lucide="user-circle-2" class="h-4 w-4 shrink-0"></i>
                        <span>Akun</span>
                        @auth
                            @if ($navActiveLoansCount > 0)
                                <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 font-mono text-[10px] font-bold {{ request()->routeIs('account.*', 'login', 'my-loans.*') ? 'bg-white text-[#1E3A8A]' : 'bg-[#0D9488] text-white' }}">
                                    {{ $navActiveLoansCount }}
                                </span>
                            @endif
                        @endauth
                    </a>
                </nav>

                @auth
                    @if (auth()->user()->isAdmin())
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="hidden md:inline-flex min-h-[42px] items-center gap-1.5 rounded-xl border border-[#0D9488]/30 bg-[#0D9488]/10 px-3.5 py-2 text-xs sm:text-sm font-bold text-[#0F766E] hover:bg-[#0D9488] hover:text-white transition"
                        >
                            <i data-lucide="layout-dashboard" class="h-4 w-4 shrink-0"></i>
                            <span>Panel Admin</span>
                        </a>
                    @endif
                @endauth
            </div>
        </div>

        {{-- Subtle Scroll Progress Bar --}}
        <div class="absolute bottom-0 left-0 h-[2px] w-full bg-transparent">
            <div
                class="h-full bg-gradient-to-r from-[#1E3A8A] via-[#2563EB] to-[#0D9488] transition-[width] duration-100"
                :style="`width: ${progress}%`"
            ></div>
        </div>
    </header>

    {{-- Spacer untuk Fixed Navbar --}}
    <div class="h-[68px] sm:h-[72px]"></div>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <x-flash-alerts />
        @yield('content')
    </main>

    {{-- Modern Editorial Footer --}}
    <footer class="mt-20 border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                <div>
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-[#1E3A8A] to-[#0D9488] text-white">
                            <i data-lucide="book-open" class="h-4 w-4"></i>
                        </div>
                        <span class="text-base font-extrabold tracking-tight text-slate-900">PerpusNusantara</span>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-slate-500">
                        Sistem manajemen perpustakaan modern dengan katalog real-time, reservasi antrean online, dan fasilitas ruang baca nyaman.
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">Navigasi Cepat</h3>
                    <ul class="mt-3 space-y-2 text-xs font-medium text-slate-500">
                        <li><a href="{{ route('home') }}" class="hover:text-[#1E3A8A] transition">Home & Info Keanggotaan</a></li>
                        <li><a href="{{ route('catalog.index') }}" class="hover:text-[#1E3A8A] transition">Library & Pencarian Buku</a></li>
                        <li><a href="{{ route('account.index') }}" class="hover:text-[#1E3A8A] transition">Akun Anggota</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">Aturan Sirkulasi</h3>
                    <ul class="mt-3 space-y-1.5 font-mono text-xs text-slate-500">
                        <li>Maks. Peminjaman: <strong class="text-slate-800">3 Buku Aktif</strong></li>
                        <li>Durasi Pinjam: <strong class="text-slate-800">7 Hari Kalender</strong></li>
                        <li>Denda Terlambat: <strong class="text-slate-800">Rp2.000 / hari</strong></li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 border-t border-slate-100 pt-6 flex flex-col items-center justify-between gap-2 text-xs text-slate-400 sm:flex-row">
                <p>&copy; {{ date('Y') }} PerpusNusantara. Hak cipta dilindungi.</p>
                <p>Dibangun untuk kenyamanan membaca & literasi digital.</p>
            </div>
        </div>
    </footer>

    <script>
        function liveSearchBar(initialQuery, previewUrl, catalogUrl) {
            return {
                query: initialQuery || '',
                results: [],
                loading: false,
                open: false,
                timer: null,

                onInput() {
                    clearTimeout(this.timer);
                    const term = this.query.trim();
                    if (!term) {
                        this.results = [];
                        this.open = false;
                        return;
                    }
                    this.open = true;
                    this.loading = true;
                    this.timer = setTimeout(() => this.fetchPreview(term), 250);
                },

                async fetchPreview(term) {
                    try {
                        const res = await fetch(`${previewUrl}?q=${encodeURIComponent(term)}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.results = data.results || [];
                    } catch (e) {
                        this.results = [];
                    } finally {
                        this.loading = false;
                    }
                },

                clearSearch() {
                    this.query = '';
                    this.results = [];
                    this.open = false;
                    const params = new URLSearchParams(window.location.search);
                    if (params.has('q')) {
                        params.delete('q');
                        const qs = params.toString();
                        window.location.href = qs ? `${catalogUrl}?${qs}` : catalogUrl;
                    }
                },

                submitFullSearch() {
                    const params = new URLSearchParams(window.location.search);
                    params.set('q', this.query.trim());
                    window.location.href = `${catalogUrl}?${params.toString()}`;
                },

                highlight(text) {
                    const safe = String(text || '').replace(/[&<>"']/g, m => ({
                        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                    })[m]);
                    const term = this.query.trim();
                    if (!term) return safe;
                    const escaped = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    return safe.replace(new RegExp(`(${escaped})`, 'gi'), '<mark class="rounded bg-amber-100 px-0.5 text-slate-900 font-extrabold">$1</mark>');
                }
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
    @stack('scripts')
</body>
</html>
