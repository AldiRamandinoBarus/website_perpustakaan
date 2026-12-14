<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulationService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');

        $booksQuery = Book::query()
            ->with([
                'category',
                'copies' => fn ($q) => $q->orderBy('barcode'),
            ])
            ->withCount([
                'copies as total_copies_count',
                'copies as available_copies_count' => function ($query) {
                    $query->where('status', 'available')->where('condition', 'good');
                },
            ]);

        if ($search !== '') {
            $booksQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if (! empty($categoryId)) {
            $booksQuery->where('category_id', (int) $categoryId);
        }

        $books = $booksQuery->orderByDesc('created_at')->get();
        $categories = Category::orderBy('shelf_code')->get();

        return view('admin.books', compact('books', 'categories', 'search', 'categoryId'));
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $initialCopies = (int) ($data['initial_copies'] ?? 0);
        unset($data['initial_copies']);

        $book = DB::transaction(function () use ($data, $initialCopies) {
            $book = Book::create($data);

            if ($initialCopies > 0) {
                $this->generateCopiesForBook($book, $initialCopies);
            }

            return $book;
        });

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Judul buku \"{$book->title}\" berhasil ditambahkan".($initialCopies > 0 ? " beserta {$initialCopies} eksemplar fisik." : '.'));
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'isbn' => ['required', 'string', 'max:32', 'unique:books,isbn,'.$book->id],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:255'],
            'publish_year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'synopsis' => ['nullable', 'string'],
            'cover_url' => ['nullable', 'url', 'max:500'],
        ], [
            'isbn.unique' => 'Nomor ISBN ini sudah digunakan oleh buku lain.',
        ]);

        $book->update($validated);

        return redirect()
            ->route('admin.books.index', ['drawer_book' => $book->id])
            ->with('success', "Metadata buku \"{$book->title}\" berhasil diperbarui.");
    }

    public function storeCopies(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'condition' => ['required', 'in:good,damaged'],
        ], [
            'quantity.required' => 'Jumlah eksemplar wajib diisi.',
            'quantity.min' => 'Minimal tambah 1 eksemplar.',
            'quantity.max' => 'Maksimal generate 20 eksemplar sekaligus.',
        ]);

        $createdBarcodes = DB::transaction(function () use ($book, $validated) {
            return $this->generateCopiesForBook($book, (int) $validated['quantity'], $validated['condition']);
        });

        $count = count($createdBarcodes);
        $range = $count === 1 ? $createdBarcodes[0] : "{$createdBarcodes[0]} s.d. {$createdBarcodes[$count - 1]}";

        return redirect()
            ->route('admin.books.index', ['drawer_book' => $book->id])
            ->with('success', "Berhasil menambahkan {$count} eksemplar baru ({$range}) untuk \"{$book->title}\".");
    }

    public function updateCopy(Request $request, BookCopy $copy): RedirectResponse
    {
        $validated = $request->validate([
            'condition' => ['required', 'in:good,damaged,lost'],
        ]);

        if ($copy->status === 'borrowed' && $validated['condition'] !== $copy->condition) {
            return back()->with('error', 'Kondisi eksemplar yang sedang dipinjam hanya dapat diubah melalui proses pengembalian.');
        }

        $copy->update(['condition' => $validated['condition']]);

        return redirect()
            ->route('admin.books.index', ['drawer_book' => $copy->book_id])
            ->with('success', "Kondisi eksemplar {$copy->barcode} diperbarui.");
    }

    public function destroy(Book $book): RedirectResponse
    {
        $title = $book->title;
        $this->circulationService->deleteBook($book);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Buku \"{$title}\" berhasil diarsipkan (soft delete). Riwayat peminjaman tetap terjaga.");
    }

    public function destroyCopy(BookCopy $copy): RedirectResponse
    {
        $bookId = $copy->book_id;
        $barcode = $copy->barcode;
        $this->circulationService->deleteCopy($copy);

        return redirect()
            ->route('admin.books.index', ['drawer_book' => $bookId])
            ->with('success', "Eksemplar {$barcode} berhasil diarsipkan.");
    }

    /**
     * @return array<int, string>
     */
    protected function generateCopiesForBook(Book $book, int $quantity, string $condition = 'good'): array
    {
        $bookCode = str_pad((string) $book->id, 4, '0', STR_PAD_LEFT);
        $prefix = "BK-{$bookCode}-";

        $lastCopy = BookCopy::withTrashed()
            ->where('book_id', $book->id)
            ->where('barcode', 'like', $prefix.'%')
            ->orderByDesc('barcode')
            ->lockForUpdate()
            ->first();

        $sequence = 0;
        if ($lastCopy) {
            $sequence = (int) substr($lastCopy->barcode, strlen($prefix));
        }

        $created = [];
        for ($i = 0; $i < $quantity; $i++) {
            $sequence++;
            $barcode = $prefix.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);

            BookCopy::create([
                'book_id' => $book->id,
                'barcode' => $barcode,
                'condition' => $condition,
                'status' => 'available',
            ]);

            $created[] = $barcode;
        }

        return $created;
    }
}
