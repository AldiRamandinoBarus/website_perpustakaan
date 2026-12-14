@extends('layouts.member')

@section('title', 'Akun')

@section('content')
<div class="mx-auto max-w-2xl py-4 sm:py-8">
    @auth
        {{-- Logged-in Account Overview --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#1E3A8A] text-xl font-extrabold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex items-center rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-bold text-[#166534]">
                            {{ auth()->user()->isAdmin() ? 'Admin Perpustakaan' : 'Anggota Aktif' }}
                        </span>
                        <h1 class="mt-1 truncate text-xl font-extrabold text-slate-900">{{ auth()->user()->name }}</h1>
                        <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-right">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kode Akun</p>
                    <p class="font-mono text-sm font-extrabold text-[#1E3A8A]">{{ auth()->user()->member_code }}</p>
                </div>
            </div>

            {{-- Account Quick Stats --}}
            <div class="mt-6 grid grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                    <p class="text-[11px] font-bold text-slate-500">Pinjaman Aktif</p>
                    <p class="mt-1 font-mono text-xl font-extrabold text-slate-900">{{ $accountSummary['active_loans'] }} / 3</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                    <p class="text-[11px] font-bold text-slate-500">Reservasi</p>
                    <p class="mt-1 font-mono text-xl font-extrabold text-[#1E3A8A]">{{ $accountSummary['active_reservations'] }}</p>
                </div>
                <div class="rounded-xl border {{ $accountSummary['unpaid_fines_total'] > 0 ? 'border-[#FECACA] bg-[#FEE2E2]/50' : 'border-slate-200 bg-[#F8FAFC]' }} p-4">
                    <p class="text-[11px] font-bold {{ $accountSummary['unpaid_fines_total'] > 0 ? 'text-[#991B1B]' : 'text-slate-500' }}">Denda</p>
                    <p class="mt-1 font-mono text-base sm:text-xl font-extrabold {{ $accountSummary['unpaid_fines_total'] > 0 ? 'text-[#991B1B]' : 'text-[#166534]' }}">
                        Rp{{ number_format($accountSummary['unpaid_fines_total'], 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Primary Actions --}}
            <div class="mt-6 flex flex-wrap gap-3">
                <a
                    href="{{ route('my-loans.index') }}"
                    class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#172554] transition"
                >
                    <i data-lucide="bookmark-check" class="h-4 w-4"></i>
                    Buka Pinjaman Saya
                </a>

                @if (auth()->user()->isAdmin())
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl bg-[#0D9488] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#0F766E] transition"
                    >
                        <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                        Panel Admin
                    </a>
                @endif

                <form action="{{ route('logout') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl border border-[#FECACA] bg-[#FEE2E2]/60 px-4 py-2.5 text-sm font-bold text-[#991B1B] hover:bg-[#FEE2E2] transition"
                    >
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    @else
        {{-- Guest View: Secure Login Form Only --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#1E3A8A]/10 text-[#1E3A8A]">
                    <i data-lucide="lock" class="h-6 w-6"></i>
                </div>
                <h1 class="mt-4 text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Masuk ke PerpusNusantara</h1>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">
                    Masukkan email dan kata sandi akun Anda untuk melanjutkan.
                </p>
            </div>

            <form action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="login_email" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Alamat Email</label>
                    <input
                        id="login_email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="nama@email.com"
                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#1E3A8A] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A]/15"
                    >
                </div>

                <div>
                    <label for="login_password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kata Sandi</label>
                    <input
                        id="login_password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#1E3A8A] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A]/15"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-[#1E3A8A] focus:ring-[#1E3A8A]">
                    Ingat sesi saya
                </label>

                <button
                    type="submit"
                    class="min-h-[46px] w-full rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-[#172554] transition"
                >
                    Masuk Sekarang
                </button>
            </form>

            <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 text-xs text-slate-600">
                <i data-lucide="shield-alert" class="mt-0.5 h-4 w-4 shrink-0 text-[#0D9488]"></i>
                <p class="leading-relaxed">
                    Belum memiliki akun? Pendaftaran anggota baru hanya dapat dilakukan melalui <strong>Admin / Petugas Perpustakaan</strong> di meja layanan.
                </p>
            </div>
        </div>
    @endauth
</div>
@endsection
