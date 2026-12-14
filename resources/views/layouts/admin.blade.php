<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace Pustakawan') — PerpusNusantara</title>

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
    </style>
</head>
<body class="min-h-screen overflow-x-clip bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    @php
        $navItems = [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard'],
            ['route' => 'admin.circulation.index', 'pattern' => 'admin.circulation.*', 'label' => 'Meja Sirkulasi', 'icon' => 'scan-barcode'],
            ['route' => 'admin.books.index', 'pattern' => 'admin.books.*', 'label' => 'Katalog & Eksemplar', 'icon' => 'book-copy'],
            ['route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'label' => 'Kategori & Rak', 'icon' => 'tags'],
            ['route' => 'admin.members.index', 'pattern' => 'admin.members.*', 'label' => 'Data Anggota', 'icon' => 'users'],
            ['route' => 'admin.reservations.index', 'pattern' => 'admin.reservations.*', 'label' => 'Antrean Reservasi', 'icon' => 'clock'],
            ['route' => 'admin.fines.index', 'pattern' => 'admin.fines.*', 'label' => 'Denda & Laporan', 'icon' => 'receipt-text'],
        ];
    @endphp

    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen">
        {{-- Mobile Sidebar Backdrop Overlay (< lg) --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
        ></div>

        {{-- Responsive Sidebar (Fixed w-64 on lg:, Slide-out Drawer on < lg) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out"
        >
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#1E3A8A] text-white shadow-sm">
                        <i data-lucide="library" class="h-5 w-5"></i>
                    </div>
                    <div class="leading-tight min-w-0">
                        <span class="block truncate text-sm font-extrabold tracking-tight text-slate-900">PerpusNusantara</span>
                        <span class="block truncate text-[11px] font-semibold text-[#0D9488]">Workspace Pustakawan</span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    aria-label="Tutup menu"
                    class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['pattern']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @click="sidebarOpen = false"
                        class="flex min-h-[44px] items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ $active ? 'bg-[#1E3A8A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4 shrink-0"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <div class="mt-4 border-t border-slate-200 pt-4">
                    <a
                        href="{{ route('catalog.index') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition"
                    >
                        <i data-lucide="external-link" class="h-4 w-4 shrink-0"></i>
                        <span class="truncate">Lihat Portal Anggota</span>
                    </a>
                </div>
            </nav>

            {{-- Admin Profile Footer --}}
            <div class="border-t border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-bold text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="font-mono text-[11px] text-slate-500">{{ auth()->user()->member_code }}</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 hover:bg-[#FEE2E2] hover:text-[#991B1B] transition"
                        >
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Workspace Canvas --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-slate-200/80 bg-white/85 px-4 py-3.5 shadow-[0_4px_20px_rgb(15,23,42,0.04)] backdrop-blur-xl sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Mobile Hamburger Trigger (< lg) --}}
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        aria-label="Buka navigasi pustakawan"
                        class="lg:hidden inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition"
                    >
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>

                    <div class="min-w-0">
                        <h1 class="truncate text-base sm:text-lg font-extrabold tracking-tight text-slate-900">@yield('page-title', 'Ringkasan')</h1>
                        @hasSection('page-subtitle')
                            <p class="hidden sm:block truncate text-xs text-slate-500">@yield('page-subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <span class="hidden md:inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-1.5 font-mono text-xs text-slate-600 whitespace-nowrap">
                        <i data-lucide="calendar" class="h-3.5 w-3.5 text-[#0D9488]"></i>
                        {{ now()->translatedFormat('d M Y') }}
                    </span>
                    @yield('header-actions')
                </div>
            </header>

            <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <x-flash-alerts />
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
    @stack('scripts')
</body>
</html>
