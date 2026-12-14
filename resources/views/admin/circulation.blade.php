@extends('layouts.admin')

@section('title', 'Meja Sirkulasi')
@section('page-title', 'Meja Sirkulasi Cepat')
@section('page-subtitle', 'Scan kartu anggota & barcode eksemplar untuk peminjaman dan pengembalian instan.')

@section('content')
{{-- High-Visibility Blue Alert Box when Returned Book Triggers Ready Reservation --}}
@if (session('reserved_for_member'))
    @php $resAlert = session('reserved_for_member'); @endphp
    <div class="mb-6 rounded-2xl border-2 border-[#3B82F6] bg-[#DBEAFE] p-5 text-[#1E40AF] shadow-sm">
        <div class="flex items-start gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#1E40AF] text-white">
                <i data-lucide="bell-ring" class="h-5 w-5"></i>
            </div>
            <div>
                <h2 class="text-base font-extrabold">PERHATIAN: Sisihkan Buku ke Rak Reservasi!</h2>
                <p class="mt-1 text-sm leading-relaxed">
                    Eksemplar <strong class="font-mono">{{ $resAlert['barcode'] }}</strong>
                    (<strong>{{ $resAlert['book_title'] }}</strong>) otomatis berstatus <strong>DI RESERVASI (SIAP DIAMBIL)</strong> untuk anggota:
                </p>
                <div class="mt-2.5 inline-flex flex-wrap items-center gap-3 rounded-xl bg-white/90 px-4 py-2 text-xs font-bold text-slate-900">
                    <span>{{ $resAlert['member_name'] }}</span>
                    <span class="font-mono text-[#1E40AF]">{{ $resAlert['member_code'] }}</span>
                    <span class="text-slate-400">|</span>
                    <span>Batas Ambil: <span class="font-mono text-[#0D9488]">{{ $resAlert['expires_at'] }}</span></span>
                </div>
            </div>
        </div>
    </div>
@endif

<div
    x-data="circulationDesk('{{ request('tab', 'borrow') }}')"
    class="grid grid-cols-1 gap-6 lg:grid-cols-12"
>
    {{-- LEFT PANEL: Verifikasi Anggota --}}
    <section class="min-w-0 lg:col-span-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">1. Verifikasi Anggota</h2>
                    <p class="text-xs text-slate-500">Scan atau ketik kode anggota lalu tekan Enter.</p>
                </div>
                <span class="rounded-lg bg-[#1E3A8A]/10 px-2.5 py-1 font-mono text-xs font-bold text-[#1E3A8A]">PANEL KIRI</span>
            </div>

            <div class="mt-4">
                <label for="member_code_input" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Kode Anggota</label>
                <div class="mt-1.5 flex gap-2">
                    <input
                        id="member_code_input"
                        type="text"
                        x-model="memberCode"
                        @keydown.enter.prevent="lookupMember()"
                        autofocus
                        placeholder="Contoh: LIB-2026-001"
                        class="min-h-[44px] min-w-0 flex-1 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 font-mono text-sm font-semibold uppercase text-slate-900 focus:border-[#1E3A8A] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A]/15"
                    >
                    <button
                        type="button"
                        @click="lookupMember()"
                        :disabled="loadingMember"
                        class="inline-flex min-h-[44px] shrink-0 items-center gap-1.5 rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#172554] disabled:opacity-50 transition"
                    >
                        <span x-show="!loadingMember">Cek</span>
                        <span x-show="loadingMember">...</span>
                    </button>
                </div>

                {{-- Quick Demo Member Chips --}}
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] text-slate-400">Cepat:</span>
                    @foreach ($recentMembers as $m)
                        <button
                            type="button"
                            @click="memberCode = '{{ $m->member_code }}'; lookupMember()"
                            class="rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-0.5 font-mono text-[11px] font-medium text-slate-600 hover:border-[#1E3A8A] hover:text-[#1E3A8A] transition"
                        >
                            {{ $m->member_code }}
                        </button>
                    @endforeach
                </div>

                <p x-show="memberError" x-cloak x-text="memberError" class="mt-3 rounded-lg bg-[#FEE2E2] px-3 py-2 text-xs font-semibold text-[#991B1B]"></p>
            </div>

            {{-- Member Profile Card --}}
            <template x-if="member">
                <div class="mt-5 space-y-4">
                    <div class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-base font-extrabold text-slate-900" x-text="member.name"></p>
                                <p class="font-mono text-xs font-semibold text-[#1E3A8A]" x-text="member.member_code"></p>
                                <p class="text-xs text-slate-500" x-text="member.email"></p>
                            </div>
                            <span
                                :class="member.is_blocked ? 'bg-[#FEE2E2] text-[#991B1B]' : 'bg-[#DCFCE7] text-[#166534]'"
                                class="rounded-full px-2.5 py-0.5 text-xs font-bold"
                                x-text="member.is_blocked ? 'Terkunci' : 'Aktif'"
                            ></span>
                        </div>

                        {{-- Quota Progress Bar --}}
                        <div class="mt-4 border-t border-[#E2E8F0] pt-3">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-slate-600">Kuota Pinjaman Aktif</span>
                                <span
                                    class="font-mono"
                                    :class="member.active_loans_count >= member.max_loans ? 'text-[#991B1B]' : 'text-[#0D9488]'"
                                    x-text="`${member.active_loans_count} / ${member.max_loans} Buku`"
                                ></span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="member.active_loans_count >= member.max_loans ? 'bg-[#991B1B]' : 'bg-[#0D9488]'"
                                    :style="`width: ${Math.min(100, (member.active_loans_count / member.max_loans) * 100)}%`"
                                ></div>
                            </div>
                        </div>
                    </div>

                    {{-- Unpaid Fine Lock Warning --}}
                    <template x-if="member.unpaid_fines_total > 0">
                        <div class="rounded-xl border border-[#FECACA] bg-[#FEE2E2] p-4 text-xs text-[#991B1B]">
                            <p class="font-extrabold">PEMINJAMAN DITOLAK — DENDA BELUM LUNAS</p>
                            <p class="mt-1">
                                Anggota memiliki denda sebesar
                                <strong class="font-mono" x-text="formatRupiah(member.unpaid_fines_total)"></strong>.
                                Lunasi di menu <a href="{{ route('admin.fines.index', ['status' => 'unpaid']) }}" class="underline font-bold">Denda & Laporan</a> terlebih dahulu.
                            </p>
                        </div>
                    </template>

                    {{-- Ready Reservations --}}
                    <template x-if="member.ready_reservations.length > 0">
                        <div class="rounded-xl border border-[#BFDBFE] bg-[#DBEAFE]/60 p-3.5 text-xs text-[#1E40AF]">
                            <p class="font-bold">Reservasi Siap Diambil:</p>
                            <ul class="mt-1 list-disc pl-4 space-y-0.5">
                                <template x-for="res in member.ready_reservations" :key="res.book_title">
                                    <li>
                                        <span class="font-semibold" x-text="res.book_title"></span>
                                        (s.d. <span class="font-mono" x-text="res.expires_at"></span>)
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    {{-- Active Loans List --}}
                    <template x-if="member.active_items.length > 0">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sedang Dipinjam</p>
                            <ul class="mt-2 space-y-1.5">
                                <template x-for="item in member.active_items" :key="item.barcode">
                                    <li class="flex items-center justify-between rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs">
                                        <div class="min-w-0 pr-2">
                                            <p class="truncate font-semibold text-slate-800" x-text="item.title"></p>
                                            <p class="font-mono text-[11px] text-slate-500" x-text="item.barcode"></p>
                                        </div>
                                        <span
                                            class="shrink-0 font-mono text-[11px] font-bold"
                                            :class="item.is_overdue ? 'text-[#991B1B]' : 'text-slate-600'"
                                            x-text="item.is_overdue ? `Telat ${item.days_overdue} hr` : item.due_date"
                                        ></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </section>

    {{-- RIGHT PANEL: Transaksi Cepat (Peminjaman & Pengembalian) --}}
    <section class="min-w-0 lg:col-span-7">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
            {{-- Instant Tabs --}}
            <div class="flex items-center gap-2 border-b border-slate-200 pb-4">
                <button
                    type="button"
                    @click="tab = 'borrow'; $nextTick(() => $refs.borrowBarcodeInput?.focus())"
                    :class="tab === 'borrow' ? 'bg-[#1E3A8A] text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
                    class="min-h-[44px] flex-1 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-bold transition"
                >
                    Tab Peminjaman
                </button>
                <button
                    type="button"
                    @click="tab = 'return'; $nextTick(() => $refs.returnBarcodeInput?.focus())"
                    :class="tab === 'return' ? 'bg-[#0D9488] text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
                    class="min-h-[44px] flex-1 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-bold transition"
                >
                    Tab Pengembalian
                </button>
            </div>

            {{-- TAB 1: PEMINJAMAN --}}
            <div x-show="tab === 'borrow'" x-cloak class="mt-5 space-y-5">
                <div>
                    <label for="borrow_barcode" class="block text-xs font-bold uppercase tracking-wider text-slate-500">
                        Scan Barcode Eksemplar Buku
                    </label>
                    <div class="mt-1.5 flex gap-2">
                        <input
                            id="borrow_barcode"
                            x-ref="borrowBarcodeInput"
                            type="text"
                            x-model="borrowBarcode"
                            @keydown.enter.prevent="addCopyToStaging()"
                            placeholder="Scan barcode (contoh: BK-0001-02) lalu Enter..."
                            class="min-h-[44px] min-w-0 flex-1 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 font-mono text-sm font-semibold uppercase text-slate-900 focus:border-[#1E3A8A] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1E3A8A]/15"
                        >
                        <button
                            type="button"
                            @click="addCopyToStaging()"
                            class="min-h-[44px] shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition"
                        >
                            + Tambah
                        </button>
                    </div>

                    {{-- Quick sample available barcodes --}}
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400">Contoh tersedia:</span>
                        @foreach ($sampleAvailableCopies as $sample)
                            <button
                                type="button"
                                @click="borrowBarcode = '{{ $sample->barcode }}'; addCopyToStaging()"
                                class="rounded border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-0.5 font-mono text-[11px] text-slate-600 hover:border-[#0D9488] hover:text-[#0D9488]"
                            >
                                {{ $sample->barcode }}
                            </button>
                        @endforeach
                    </div>

                    <p x-show="borrowError" x-cloak x-text="borrowError" class="mt-3 rounded-lg bg-[#FEE2E2] px-3 py-2 text-xs font-semibold text-[#991B1B]"></p>
                </div>

                {{-- Staging List Form --}}
                <form action="{{ route('admin.circulation.borrow') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="member_code" :value="member ? member.member_code : memberCode">

                    <div class="overflow-hidden rounded-xl border border-[#E2E8F0]">
                        <div class="flex items-center justify-between bg-[#F8FAFC] px-4 py-2.5 text-xs font-bold text-slate-600">
                            <span>Daftar Buku yang Akan Dipinjam (<span x-text="stagedCopies.length"></span>)</span>
                            <span class="font-mono text-[#0D9488]">Jatuh Tempo: {{ now()->addDays(7)->translatedFormat('d M Y') }} (7 hari)</span>
                        </div>

                        <template x-if="stagedCopies.length === 0">
                            <div class="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada barcode yang di-scan. Scan eksemplar di atas untuk memasukkan ke daftar peminjaman.
                            </div>
                        </template>

                        <ul class="divide-y divide-[#E2E8F0] bg-white" x-show="stagedCopies.length > 0">
                            <template x-for="(item, idx) in stagedCopies" :key="item.barcode">
                                <li class="flex items-center justify-between px-4 py-3 text-sm">
                                    <input type="hidden" name="barcodes[]" :value="item.barcode">
                                    <div class="min-w-0 pr-3">
                                        <p class="truncate font-bold text-slate-900" x-text="item.book.title"></p>
                                        <div class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                            <span class="font-mono font-semibold text-[#1E3A8A]" x-text="item.barcode"></span>
                                            <span>&middot;</span>
                                            <span class="font-mono" x-text="item.book.shelf_code"></span>
                                            <template x-if="item.borrow_note">
                                                <span class="rounded bg-[#DBEAFE] px-1.5 py-0.5 text-[10px] font-bold text-[#1E40AF]" x-text="item.borrow_note"></span>
                                            </template>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="stagedCopies.splice(idx, 1)"
                                        class="rounded-lg p-1.5 text-slate-400 hover:bg-[#FEE2E2] hover:text-[#991B1B]"
                                        title="Hapus dari daftar"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <button
                        type="submit"
                        :disabled="!member || member.is_blocked || stagedCopies.length === 0"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] px-5 py-3 text-sm font-extrabold text-white shadow-sm hover:bg-[#172554] disabled:cursor-not-allowed disabled:bg-slate-300 transition"
                    >
                        <i data-lucide="check-circle" class="h-4 w-4"></i>
                        Proses Pinjam (<span x-text="stagedCopies.length"></span> Buku)
                    </button>
                </form>
            </div>

            {{-- TAB 2: PENGEMBALIAN --}}
            <div x-show="tab === 'return'" x-cloak class="mt-5 space-y-5">
                <div>
                    <label for="return_barcode" class="block text-xs font-bold uppercase tracking-wider text-slate-500">
                        Scan Barcode Buku yang Dikembalikan (Tanpa Pilih Anggota)
                    </label>
                    <div class="mt-1.5 flex gap-2">
                        <input
                            id="return_barcode"
                            x-ref="returnBarcodeInput"
                            type="text"
                            x-model="returnBarcode"
                            @keydown.enter.prevent="lookupReturnCopy()"
                            placeholder="Scan barcode buku (contoh: BK-0003-02) lalu Enter..."
                            class="min-h-[44px] min-w-0 flex-1 rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2.5 font-mono text-sm font-semibold uppercase text-slate-900 focus:border-[#0D9488] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]/20"
                        >
                        <button
                            type="button"
                            @click="lookupReturnCopy()"
                            class="min-h-[44px] shrink-0 rounded-xl bg-[#0D9488] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#0F766E] transition"
                        >
                            Periksa
                        </button>
                    </div>

                    {{-- Quick sample borrowed barcodes --}}
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400">Sedang dipinjam:</span>
                        @foreach ($sampleBorrowedCopies as $sample)
                            <button
                                type="button"
                                @click="returnBarcode = '{{ $sample->barcode }}'; lookupReturnCopy()"
                                class="rounded border border-[#FDE68A] bg-[#FEF3C7]/60 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#92400E] hover:bg-[#FEF3C7]"
                            >
                                {{ $sample->barcode }}
                            </button>
                        @endforeach
                    </div>

                    <p x-show="returnError" x-cloak x-text="returnError" class="mt-3 rounded-lg bg-[#FEE2E2] px-3 py-2 text-xs font-semibold text-[#991B1B]"></p>
                </div>

                {{-- Return Preview & Submit Form --}}
                <template x-if="returnCopy && returnCopy.active_loan">
                    <form action="{{ route('admin.circulation.return') }}" method="POST" class="space-y-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-5">
                        @csrf
                        <input type="hidden" name="barcode" :value="returnCopy.barcode">

                        <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] pb-4">
                            <div>
                                <span class="font-mono text-xs font-bold text-[#1E3A8A]" x-text="returnCopy.barcode"></span>
                                <h3 class="mt-0.5 text-base font-extrabold text-slate-900" x-text="returnCopy.book.title"></h3>
                                <p class="text-xs text-slate-500">
                                    Peminjam: <strong class="text-slate-800" x-text="returnCopy.active_loan.member_name"></strong>
                                    (<span class="font-mono" x-text="returnCopy.active_loan.member_code"></span>)
                                </p>
                            </div>
                            <div class="text-right text-xs">
                                <p class="text-slate-500">Jatuh Tempo</p>
                                <p class="font-mono font-bold text-slate-800" x-text="returnCopy.active_loan.due_date"></p>
                            </div>
                        </div>

                        {{-- Overdue & Auto-Fine Preview --}}
                        <template x-if="returnCopy.active_loan.days_late > 0">
                            <div class="flex items-center justify-between rounded-xl border border-[#FECACA] bg-[#FEE2E2] px-4 py-3 text-xs text-[#991B1B]">
                                <div>
                                    <p class="font-extrabold">Terlambat <span x-text="returnCopy.active_loan.days_late"></span> Hari</p>
                                    <p>Denda keterlambatan otomatis Rp2.000/hari akan dicatat.</p>
                                </div>
                                <p class="font-mono text-base font-extrabold" x-text="formatRupiah(returnCopy.active_loan.estimated_late_fine)"></p>
                            </div>
                        </template>

                        {{-- Reservation Queue Warning Preview --}}
                        <template x-if="returnCopy.active_loan.has_waiting_reservation">
                            <div class="rounded-xl border border-[#93C5FD] bg-[#DBEAFE] px-4 py-3 text-xs text-[#1E40AF]">
                                <p class="font-extrabold">Antrean Reservasi Terdeteksi!</p>
                                <p class="mt-0.5">
                                    Jika dikembalikan dalam kondisi <strong>Baik</strong>, buku ini akan otomatis berstatus <strong>Siap Diambil</strong> untuk
                                    <strong x-text="returnCopy.active_loan.next_in_queue.member_name"></strong>
                                    (<span class="font-mono" x-text="returnCopy.active_loan.next_in_queue.member_code"></span>).
                                </p>
                            </div>
                        </template>

                        {{-- Return Condition & Optional Damage Fine --}}
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kondisi Fisik Kembali</label>
                                <select
                                    name="return_condition"
                                    x-model="returnCondition"
                                    class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm font-semibold text-slate-800 focus:border-[#0D9488] focus:outline-none"
                                >
                                    <option value="good">Baik (Good)</option>
                                    <option value="damaged">Rusak (Damaged)</option>
                                    <option value="lost">Hilang (Lost)</option>
                                </select>
                            </div>

                            <div x-show="returnCondition !== 'good'" x-cloak>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Denda Kerusakan/Hilang (Rp)</label>
                                <input
                                    type="number"
                                    name="extra_damage_fine"
                                    min="0"
                                    step="1000"
                                    x-model="extraDamageFine"
                                    placeholder="Contoh: 50000"
                                    class="mt-1.5 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 font-mono text-sm font-semibold text-slate-800 focus:border-[#991B1B] focus:outline-none"
                                >
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0D9488] px-5 py-3 text-sm font-extrabold text-white shadow-sm hover:bg-[#0F766E] transition"
                        >
                            <i data-lucide="corner-down-left" class="h-4 w-4"></i>
                            Konfirmasi Pengembalian Buku
                        </button>
                    </form>
                </template>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function circulationDesk(initialTab) {
    return {
        tab: initialTab === 'return' ? 'return' : 'borrow',
        memberCode: '',
        member: null,
        memberError: '',
        loadingMember: false,

        borrowBarcode: '',
        borrowError: '',
        stagedCopies: [],

        returnBarcode: '',
        returnCopy: null,
        returnError: '',
        returnCondition: 'good',
        extraDamageFine: 0,

        formatRupiah(amount) {
            return 'Rp' + Number(amount || 0).toLocaleString('id-ID');
        },

        async lookupMember() {
            this.memberError = '';
            const code = this.memberCode.trim().toUpperCase();
            if (!code) return;

            this.loadingMember = true;
            try {
                const res = await fetch(`{{ route('admin.circulation.lookup-member') }}?member_code=${encodeURIComponent(code)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) {
                    this.member = null;
                    this.memberError = data.message || 'Anggota tidak ditemukan.';
                    return;
                }
                this.member = data.member;
                if (this.tab === 'borrow') {
                    this.$nextTick(() => this.$refs.borrowBarcodeInput?.focus());
                }
            } catch (e) {
                this.memberError = 'Gagal terhubung ke server.';
            } finally {
                this.loadingMember = false;
            }
        },

        async addCopyToStaging() {
            this.borrowError = '';
            const barcode = this.borrowBarcode.trim().toUpperCase();
            if (!barcode) return;

            if (!this.member) {
                this.borrowError = 'Verifikasi kode anggota di panel kiri terlebih dahulu.';
                return;
            }
            if (this.member.is_blocked) {
                this.borrowError = 'Anggota ini terkunci (memiliki denda belum lunas atau tidak aktif).';
                return;
            }
            if (this.stagedCopies.some(c => c.barcode === barcode)) {
                this.borrowError = `Barcode ${barcode} sudah ada dalam daftar.`;
                this.borrowBarcode = '';
                return;
            }
            if (this.member.active_loans_count + this.stagedCopies.length >= this.member.max_loans) {
                this.borrowError = 'Batas maksimal peminjaman adalah 3 buku aktif.';
                return;
            }

            try {
                const url = `{{ route('admin.circulation.lookup-copy') }}?barcode=${encodeURIComponent(barcode)}&member_code=${encodeURIComponent(this.member.member_code)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!res.ok) {
                    this.borrowError = data.message || 'Barcode tidak ditemukan.';
                    return;
                }
                if (!data.copy.can_borrow) {
                    this.borrowError = `Eksemplar ${barcode} tidak tersedia untuk dipinjam (status: ${data.copy.status}, kondisi: ${data.copy.condition}).`;
                    return;
                }
                this.stagedCopies.push(data.copy);
                this.borrowBarcode = '';
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            } catch (e) {
                this.borrowError = 'Gagal memeriksa barcode eksemplar.';
            }
        },

        async lookupReturnCopy() {
            this.returnError = '';
            this.returnCopy = null;
            this.returnCondition = 'good';
            this.extraDamageFine = 0;

            const barcode = this.returnBarcode.trim().toUpperCase();
            if (!barcode) return;

            try {
                const res = await fetch(`{{ route('admin.circulation.lookup-copy') }}?barcode=${encodeURIComponent(barcode)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) {
                    this.returnError = data.message || 'Eksemplar tidak ditemukan.';
                    return;
                }
                if (!data.copy.active_loan) {
                    this.returnError = `Eksemplar ${barcode} (${data.copy.book.title}) tidak sedang dalam status dipinjam.`;
                    return;
                }
                this.returnCopy = data.copy;
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            } catch (e) {
                this.returnError = 'Gagal memeriksa data peminjaman.';
            }
        }
    };
}
</script>
@endpush
