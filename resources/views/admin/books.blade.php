@extends('layouts.admin')

@section('title', 'Katalog & Eksemplar')
@section('page-title', 'Manajemen Katalog & Eksemplar')
@section('page-subtitle', 'Kelola judul buku, tambah batch barcode eksemplar fisik, dan perbarui kondisi buku.')

@section('content')
@php
    $booksPayload = $books->map(function ($book) {
        return [
            'id' => $book->id,
            'category_id' => $book->category_id,
            'title' => $book->title,
            'author' => $book->author,
            'isbn' => $book->isbn,
            'publisher' => $book->publisher,
            'publish_year' => $book->publish_year,
            'synopsis' => $book->synopsis ?? '',
            'cover_url' => $book->cover_url ?? '',
            'shelf_code' => $book->category?->shelf_code,
            'category_name' => $book->category?->name,
            'available_count' => $book->available_copies_count,
            'total_count' => $book->total_copies_count,
            'store_copies_url' => route('admin.books.copies.store', $book),
            'update_book_url' => route('admin.books.update', $book),
            'delete_book_url' => route('admin.books.destroy', $book),
            'copies' => $book->copies->map(fn ($c) => [
                'id' => $c->id,
                'barcode' => $c->barcode,
                'condition' => $c->condition,
                'status' => $c->status,
                'update_url' => route('admin.copies.update', $c),
                'delete_url' => route('admin.copies.destroy', $c),
            ])->values(),
        ];
    })->keyBy('id');
@endphp

<div
    x-data="bookManager({{ Js::from($booksPayload) }}, {{ (int) request('drawer_book', 0) }})"
    class="space-y-6"
>
    {{-- Toolbar: Search, Category Filter & Add Book Button --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.books.index') }}" method="GET" class="flex flex-1 flex-wrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[220px]">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari judul, penulis, atau ISBN..."
                    class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] py-2 pl-9 pr-3 text-sm focus:border-[#1E3A8A] focus:bg-white focus:outline-none"
                >
            </div>
            <select
                name="category_id"
                onchange="this.form.submit()"
                class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm text-slate-700 focus:border-[#1E3A8A] focus:outline-none"
            >
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>
                        {{ $cat->shelf_code }} — {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-800">
                Cari
            </button>
        </form>

        <button
            type="button"
            @click="showAddBook = true"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#172554] transition"
        >
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Judul Buku
        </button>
    </div>

    {{-- Books Data Table --}}
    <div class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Judul & Penulis</th>
                        <th class="px-6 py-3.5">ISBN</th>
                        <th class="px-6 py-3.5">Rak / Kategori</th>
                        <th class="px-6 py-3.5">Tersedia / Total</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($books as $book)
                        <tr
                            @click="openBook({{ $book->id }})"
                            class="cursor-pointer hover:bg-blue-50/40 transition"
                        >
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900">{{ $book->title }}</p>
                                <p class="text-xs text-slate-500">{{ $book->author }} &middot; {{ $book->publisher }} ({{ $book->publish_year }})</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-slate-600">
                                {{ $book->isbn }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-700">{{ $book->category?->shelf_code }}</span>
                                <span class="ml-1.5 text-xs text-slate-500">{{ $book->category?->name }}</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-xs font-bold {{ $book->available_copies_count > 0 ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#FEE2E2] text-[#991B1B]' }}">
                                    {{ $book->available_copies_count }} / {{ $book->total_copies_count }} eks
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <button
                                    type="button"
                                    @click.stop="openBook({{ $book->id }})"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-bold text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition"
                                >
                                    Kelola Eksemplar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-xs text-slate-500">
                                Tidak ada data buku yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Right Slide-Over Drawer: Copy Manager for Selected Book --}}
    <x-slide-over show="drawerOpen" title="selectedBook ? selectedBook.title : ''" subtitle="selectedBook ? `${selectedBook.author} • ISBN ${selectedBook.isbn}` : ''">
        <template x-if="selectedBook">
            <div class="space-y-6">
                {{-- Batch-Generate New Physical Copies --}}
                <form :action="selectedBook.store_copies_url" method="POST" class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 space-y-3">
                    @csrf
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1E3A8A]">Tambah Batch Eksemplar Fisik</h3>
                        <span class="font-mono text-xs text-slate-500" x-text="`Rak ${selectedBook.shelf_code}`"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">Jumlah Eksemplar Baru</label>
                            <input
                                type="number"
                                name="quantity"
                                value="3"
                                min="1"
                                max="20"
                                required
                                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 font-mono text-sm font-bold text-slate-900 focus:border-[#1E3A8A] focus:outline-none"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">Kondisi Awal</label>
                            <select
                                name="condition"
                                class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#1E3A8A] focus:outline-none"
                            >
                                <option value="good">Baik (Good)</option>
                                <option value="damaged">Rusak (Damaged)</option>
                            </select>
                        </div>
                    </div>
                    <button
                        type="submit"
                        class="w-full rounded-lg bg-[#0D9488] px-4 py-2 text-xs font-bold text-white hover:bg-[#0F766E] transition"
                    >
                        Generate Barcode Eksemplar Otomatis
                    </button>
                </form>

                {{-- Copies List with Inline Condition Update & Safe Archive --}}
                <div>
                    <div class="mb-2.5 flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                            Daftar Eksemplar (<span x-text="selectedBook.copies.length"></span>)
                        </h3>
                        <span class="font-mono text-xs text-slate-500" x-text="`Tersedia: ${selectedBook.available_count}`"></span>
                    </div>

                    <div class="space-y-2">
                        <template x-for="copy in selectedBook.copies" :key="copy.id">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E2E8F0] bg-white p-3">
                                <div>
                                    <p class="font-mono text-xs font-bold text-slate-900" x-text="copy.barcode"></p>
                                    <span
                                        class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                        :class="{
                                            'bg-[#DCFCE7] text-[#166534]': copy.status === 'available',
                                            'bg-[#FEF3C7] text-[#92400E]': copy.status === 'borrowed',
                                            'bg-[#DBEAFE] text-[#1E40AF]': copy.status === 'reserved',
                                        }"
                                        x-text="copy.status === 'available' ? 'Tersedia' : (copy.status === 'borrowed' ? 'Dipinjam' : 'Direservasi')"
                                    ></span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <form :action="copy.update_url" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="condition"
                                            :disabled="copy.status === 'borrowed'"
                                            onchange="this.form.submit()"
                                            class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-1 text-xs font-semibold text-slate-700 disabled:opacity-50"
                                        >
                                            <option value="good" :selected="copy.condition === 'good'">Baik</option>
                                            <option value="damaged" :selected="copy.condition === 'damaged'">Rusak</option>
                                            <option value="lost" :selected="copy.condition === 'lost'">Hilang</option>
                                        </select>
                                    </form>

                                    <form :action="copy.delete_url" method="POST" onsubmit="return confirm('Arsipkan eksemplar fisik ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            :disabled="copy.status === 'borrowed'"
                                            title="Arsipkan eksemplar"
                                            class="rounded-lg p-1.5 text-slate-400 hover:bg-[#FEE2E2] hover:text-[#991B1B] disabled:cursor-not-allowed disabled:opacity-30"
                                        >
                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Edit Book Metadata Collapsible Section --}}
                <div x-data="{ editOpen: false }" class="rounded-xl border border-slate-200 bg-white">
                    <button
                        type="button"
                        @click="editOpen = !editOpen"
                        class="flex w-full items-center justify-between px-4 py-3 text-left text-xs font-extrabold uppercase tracking-wider text-slate-700 hover:bg-slate-50 rounded-xl transition"
                    >
                        <span>Edit Detail Metadata Buku</span>
                        <span x-text="editOpen ? 'Tutup' : 'Ubah'"></span>
                    </button>

                    <form x-show="editOpen" x-cloak :action="selectedBook.update_book_url" method="POST" class="space-y-3 border-t border-slate-200 p-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">Kategori & Rak</label>
                            <select name="category_id" x-model="selectedBook.category_id" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->shelf_code }} — {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">Judul Buku</label>
                            <input type="text" name="title" x-model="selectedBook.title" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600">ISBN</label>
                                <input type="text" name="isbn" x-model="selectedBook.isbn" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 font-mono text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600">Tahun Terbit</label>
                                <input type="number" name="publish_year" x-model="selectedBook.publish_year" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 font-mono text-xs">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600">Penulis</label>
                                <input type="text" name="author" x-model="selectedBook.author" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600">Penerbit</label>
                                <input type="text" name="publisher" x-model="selectedBook.publisher" required class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">URL Sampul (Opsional)</label>
                            <input type="url" name="cover_url" x-model="selectedBook.cover_url" placeholder="https://..." class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600">Sinopsis</label>
                            <textarea name="synopsis" x-model="selectedBook.synopsis" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs"></textarea>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-[#1E3A8A] px-4 py-2 text-xs font-bold text-white hover:bg-[#172554] transition">
                            Simpan Perubahan Buku
                        </button>
                    </form>
                </div>

                {{-- Safe Delete Book Footer --}}
                <div class="border-t border-[#E2E8F0] pt-4">
                    <form :action="selectedBook.delete_book_url" method="POST" onsubmit="return confirm('Arsipkan judul buku ini? Penghapusan otomatis ditolak jika masih ada eksemplar yang dipinjam.')">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="w-full rounded-lg border border-[#FECACA] bg-[#FEE2E2]/50 px-4 py-2 text-xs font-bold text-[#991B1B] hover:bg-[#FEE2E2] transition"
                        >
                            Arsipkan Judul Buku (Soft Delete)
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </x-slide-over>

    {{-- Right Slide-Over Drawer: Add New Book Form --}}
    <x-slide-over show="showAddBook" title="'Tambah Judul Buku Baru'" subtitle="'Lengkapi metadata bibliografi dan jumlah eksemplar awal'">
        <form action="{{ route('admin.books.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Kategori & Rak</label>
                <select name="category_id" required class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->shelf_code }} — {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">ISBN</label>
                <input type="text" name="isbn" required placeholder="978-602-XXXX-XX-X" class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Judul Buku</label>
                <input type="text" name="title" required placeholder="Judul lengkap buku..." class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Penulis</label>
                    <input type="text" name="author" required class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Penerbit</label>
                    <input type="text" name="publisher" required class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Tahun Terbit</label>
                    <input type="number" name="publish_year" value="{{ date('Y') }}" min="1900" max="2100" required class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Eksemplar Awal</label>
                    <input type="number" name="initial_copies" value="2" min="0" max="50" class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Sinopsis (Opsional)</label>
                <textarea name="synopsis" rows="3" class="mt-1 w-full rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#172554] transition">
                Simpan Judul Buku
            </button>
        </form>
    </x-slide-over>
</div>
@endsection

@push('scripts')
<script>
function bookManager(booksMap, initialBookId) {
    return {
        booksMap,
        drawerOpen: false,
        showAddBook: false,
        selectedBook: null,

        init() {
            if (initialBookId && this.booksMap[initialBookId]) {
                this.openBook(initialBookId);
            }
        },

        openBook(id) {
            this.selectedBook = this.booksMap[id] || null;
            this.drawerOpen = Boolean(this.selectedBook);
            this.$nextTick(() => {
                if (window.lucide) lucide.createIcons();
            });
        }
    };
}
</script>
@endpush
