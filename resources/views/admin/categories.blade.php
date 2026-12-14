@extends('layouts.admin')

@section('title', 'Kategori & Rak')
@section('page-title', 'Kategori Genre & Lokasi Rak')
@section('page-subtitle', 'Kelola daftar genre buku dan pemetaan kode rak perpustakaan.')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    {{-- Form Tambah Kategori & Rak --}}
    <div class="min-w-0 lg:col-span-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900">Tambah Kategori / Rak Baru</h2>
            <p class="mt-1 text-xs text-slate-500">Kategori akan otomatis muncul sebagai filter genre di halaman Library.</p>

            <form action="{{ route('admin.categories.store') }}" method="POST" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Genre / Kategori</label>
                    <input
                        type="text"
                        name="name"
                        required
                        placeholder="Contoh: Sains & Matematika"
                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kode Rak</label>
                    <input
                        type="text"
                        name="shelf_code"
                        required
                        placeholder="Contoh: RAK-E1"
                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 font-mono text-sm uppercase focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                    >
                </div>

                <button
                    type="submit"
                    class="min-h-[44px] w-full rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#172554] transition"
                >
                    + Simpan Kategori Baru
                </button>
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Kategori & Rak --}}
    <div class="min-w-0 lg:col-span-8">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Daftar Kategori Terdaftar ({{ $categories->count() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode Rak</th>
                            <th class="px-6 py-3.5">Nama Genre / Kategori</th>
                            <th class="px-6 py-3.5">Jumlah Judul</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($categories as $category)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="rounded-lg bg-[#1E3A8A]/10 px-2.5 py-1 font-mono text-xs font-bold text-[#1E3A8A]">
                                        {{ $category->shelf_code }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $category->name }}</td>
                                <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-semibold text-slate-600">
                                    {{ $category->books_count }} judul
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            @disabled($category->books_count > 0)
                                            title="{{ $category->books_count > 0 ? 'Masih digunakan oleh buku' : 'Hapus kategori' }}"
                                            class="rounded-lg border border-[#FECACA] bg-[#FEE2E2]/50 px-3 py-1.5 text-xs font-bold text-[#991B1B] hover:bg-[#FEE2E2] disabled:cursor-not-allowed disabled:opacity-40 transition"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500">
                                    Belum ada kategori terdaftar.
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
