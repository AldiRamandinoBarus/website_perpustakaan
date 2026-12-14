@extends('layouts.admin')

@section('title', 'Data Anggota')
@section('page-title', 'Manajemen Data Anggota (Member)')
@section('page-subtitle', 'Lihat daftar akun member, tambah anggota baru, ubah status keanggotaan, atau hapus akun.')

@section('content')
@php
    $membersPayload = $members->map(fn ($m) => [
        'id' => $m->id,
        'member_code' => $m->member_code,
        'name' => $m->name,
        'email' => $m->email,
        'is_active' => (bool) $m->is_active,
        'update_url' => route('admin.members.update', $m),
    ])->keyBy('id');
@endphp

<div x-data="memberManager({{ Js::from($membersPayload) }})" class="space-y-6">
    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Anggota</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-slate-900">{{ number_format($totalMembers) }}</p>
            <p class="mt-1 text-xs text-slate-500">Seluruh member terdaftar</p>
        </div>
        <div class="rounded-2xl border border-[#BBF7D0] bg-[#DCFCE7]/40 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#166534]">Anggota Aktif</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-[#166534]">{{ number_format($activeMembers) }}</p>
            <p class="mt-1 text-xs text-[#166534]/80">Dapat meminjam & reservasi</p>
        </div>
        <div class="rounded-2xl border border-[#FECACA] bg-[#FEE2E2]/40 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#991B1B]">Anggota Nonaktif</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-[#991B1B]">{{ number_format($inactiveMembers) }}</p>
            <p class="mt-1 text-xs text-[#991B1B]/80">Akses peminjaman dibekukan</p>
        </div>
    </div>

    {{-- Toolbar: Search, Filter & Add Member Button --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.members.index') }}" method="GET" class="flex flex-1 flex-wrap items-center gap-2.5">
            <div class="relative min-w-[200px] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, email, atau kode anggota..."
                    class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] py-2 pl-9 pr-3 text-sm focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                >
            </div>

            <select
                name="status"
                onchange="this.form.submit()"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-sm text-slate-700"
            >
                <option value="all" @selected($status === 'all')>Semua Status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>

            <button type="submit" class="min-h-[42px] rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                Cari
            </button>
        </form>

        <button
            type="button"
            @click="showAddModal = true"
            class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#172554] transition"
        >
            <i data-lucide="user-plus" class="h-4 w-4"></i>
            Tambah Member Baru
        </button>
    </div>

    {{-- Members Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Kode & Nama Anggota</th>
                        <th class="px-6 py-3.5">Pinjaman Aktif</th>
                        <th class="px-6 py-3.5">Denda Belum Lunas</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($members as $member)
                        @php $unpaid = (int) ($member->unpaid_fines_total ?? 0); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900">{{ $member->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <span class="font-mono font-semibold text-[#1E3A8A]">{{ $member->member_code }}</span>
                                    &middot; {{ $member->email }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-bold text-slate-700">
                                {{ $member->active_loans_count }} / 3 buku
                                <span class="block font-sans text-[11px] font-normal text-slate-400">
                                    Total riwayat: {{ $member->total_loans_count }} transaksi
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-bold {{ $unpaid > 0 ? 'text-[#991B1B]' : 'text-[#166534]' }}">
                                {{ $unpaid > 0 ? 'Rp'.number_format($unpaid, 0, ',', '.') : 'Rp0' }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($member->is_active)
                                    <x-status-badge status="available" label="Aktif" />
                                @else
                                    <x-status-badge status="overdue" label="Nonaktif" />
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click="openEdit({{ $member->id }})"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:border-[#1E3A8A] hover:text-[#1E3A8A] transition"
                                    >
                                        Edit
                                    </button>

                                    <form action="{{ route('admin.members.toggle-status', $member) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold {{ $member->is_active ? 'text-[#92400E] hover:bg-[#FEF3C7]' : 'text-[#166534] hover:bg-[#DCFCE7]' }} transition"
                                        >
                                            {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.members.destroy', $member) }}" method="POST" onsubmit="return confirm('Hapus akun anggota {{ $member->name }} ({{ $member->member_code }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            title="Hapus member"
                                            class="rounded-lg border border-[#FECACA] bg-[#FEE2E2]/50 px-2.5 py-1.5 text-xs font-bold text-[#991B1B] hover:bg-[#FEE2E2] transition"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-xs text-slate-500">
                                Tidak ada data anggota yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Slide-Over: Tambah Member Baru --}}
    <x-slide-over show="showAddModal" title="'Tambah Anggota Baru'" subtitle="'Daftarkan member baru secara langsung dari panel admin'">
        <form action="{{ route('admin.members.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Contoh: Dewi Lestari" class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Alamat Email</label>
                <input type="email" name="email" required placeholder="dewi@perpus.id" class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kata Sandi Awal</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kode Anggota (Opsional)</label>
                <input type="text" name="member_code" placeholder="Kosongkan untuk generate otomatis (LIB-2026-XXX)" class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 font-mono text-sm uppercase">
            </div>

            <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-[#1E3A8A]">
                Aktifkan keanggotaan langsung
            </label>

            <button type="submit" class="min-h-[46px] w-full rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#172554] transition">
                Simpan Anggota Baru
            </button>
        </form>
    </x-slide-over>

    {{-- Slide-Over: Edit Member --}}
    <x-slide-over show="showEditModal" title="editingMember ? `Edit ${editingMember.name}` : ''" subtitle="editingMember ? editingMember.member_code : ''">
        <template x-if="editingMember">
            <form :action="editingMember.update_url" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editingMember.name" required class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Alamat Email</label>
                    <input type="email" name="email" x-model="editingMember.email" required class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Reset Kata Sandi (Opsional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti" class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm">
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="editingMember.is_active" class="h-4 w-4 rounded border-slate-300 text-[#1E3A8A]">
                    Status Keanggotaan Aktif
                </label>

                <button type="submit" class="min-h-[46px] w-full rounded-xl bg-[#0D9488] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#0F766E] transition">
                    Simpan Perubahan
                </button>
            </form>
        </template>
    </x-slide-over>
</div>
@endsection

@push('scripts')
<script>
function memberManager(membersMap) {
    return {
        membersMap,
        showAddModal: false,
        showEditModal: false,
        editingMember: null,

        openEdit(id) {
            const m = this.membersMap[id];
            if (!m) return;
            this.editingMember = { ...m };
            this.showEditModal = true;
        }
    };
}
</script>
@endpush
