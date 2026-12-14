<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $activeGenre = $request->query('genre');
        $selectedCategories = array_values(array_filter(array_map('intval', (array) $request->query('categories', []))));

        if (! empty($activeGenre) && is_numeric($activeGenre)) {
            $activeGenre = (int) $activeGenre;
            if (! in_array($activeGenre, $selectedCategories, true)) {
                $selectedCategories[] = $activeGenre;
            }
        } else {
            $activeGenre = null;
        }

        $publishYear = $request->query('publish_year');
        $availableOnly = $request->boolean('available') || $request->boolean('available_only');
        $sort = (string) $request->query('sort', 'latest');

        $booksQuery = Book::query()
            ->with('category')
            ->withCount([
                'copies as total_copies_count',
                'copies as available_copies_count' => function ($query) {
                    $query->where('status', 'available')->where('condition', 'good');
                },
            ]);

        if ($search !== '') {
            $this->applyMultiFieldSearch($booksQuery, $search);
        }

        if (! empty($selectedCategories)) {
            $booksQuery->whereIn('category_id', $selectedCategories);
        }

        if (! empty($publishYear)) {
            $booksQuery->where('publish_year', (int) $publishYear);
        }

        if ($availableOnly) {
            $booksQuery->whereHas('copies', function ($query) {
                $query->where('status', 'available')->where('condition', 'good');
            });
        }

        match ($sort) {
            'title_asc' => $booksQuery->orderBy('title', 'asc'),
            'year_desc' => $booksQuery->orderByDesc('publish_year')->orderBy('title', 'asc'),
            'stock_desc' => $booksQuery->orderByDesc('available_copies_count')->orderBy('title', 'asc'),
            default => $booksQuery->orderByDesc('created_at')->orderBy('title', 'asc'),
        };

        $books = $booksQuery->paginate(15)->withQueryString();
        $categories = Category::withCount('books')->orderBy('shelf_code')->get();
        $totalBooksCount = Book::count();
        $years = Book::query()
            ->select('publish_year')
            ->distinct()
            ->orderByDesc('publish_year')
            ->pluck('publish_year');

        $hasActiveFilters = $search !== ''
            || ! empty($selectedCategories)
            || ! empty($publishYear)
            || $availableOnly
            || ($sort !== '' && $sort !== 'latest');

        return view('member.catalog', compact(
            'books',
            'categories',
            'totalBooksCount',
            'years',
            'search',
            'activeGenre',
            'selectedCategories',
            'publishYear',
            'availableOnly',
            'sort',
            'hasActiveFilters'
        ));
    }

    public function searchPreview(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        if ($search === '') {
            return response()->json(['results' => []]);
        }

        $books = Book::query()
            ->with('category')
            ->withCount([
                'copies as total_copies_count',
                'copies as available_copies_count' => function ($query) {
                    $query->where('status', 'available')->where('condition', 'good');
                },
            ])
            ->tap(fn (Builder $q) => $this->applyMultiFieldSearch($q, $search))
            ->orderByDesc('available_copies_count')
            ->orderBy('title')
            ->limit(6)
            ->get();

        return response()->json([
            'results' => $books->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'publish_year' => $book->publish_year,
                'cover_url' => $book->cover_url,
                'category_id' => $book->category_id,
                'category_name' => $book->category?->name ?? 'Umum',
                'shelf_code' => $book->category?->shelf_code ?? '-',
                'available_count' => $book->available_copies_count,
                'total_count' => $book->total_copies_count,
                'url' => route('books.show', $book),
            ])->values(),
        ]);
    }

    public function show(Request $request, Book $book): View
    {
        $book->load([
            'category',
            'copies' => fn ($q) => $q->orderBy('barcode'),
        ]);

        $availableCount = $book->copies
            ->where('status', 'available')
            ->where('condition', 'good')
            ->count();

        $waitingCount = Reservation::where('book_id', $book->id)
            ->where('status', 'waiting')
            ->count();

        $userReservation = null;
        $hasUnpaidFines = false;

        if ($user = $request->user()) {
            $userReservation = Reservation::where('book_id', $book->id)
                ->where('member_id', $user->id)
                ->whereIn('status', ['waiting', 'ready'])
                ->first();

            $hasUnpaidFines = $user->unpaidFines()->exists();
        }

        return view('member.book-detail', compact(
            'book',
            'availableCount',
            'waitingCount',
            'userReservation',
            'hasUnpaidFines'
        ));
    }

    protected function applyMultiFieldSearch(Builder $query, string $search): void
    {
        $term = '%'.$search.'%';

        $query->where(function (Builder $q) use ($term) {
            $q->where('books.title', 'like', $term)
                ->orWhere('books.author', 'like', $term)
                ->orWhere('books.publisher', 'like', $term)
                ->orWhere('books.isbn', 'like', $term)
                ->orWhereHas('category', function (Builder $catQuery) use ($term) {
                    $catQuery->where('name', 'like', $term)
                        ->orWhere('shelf_code', 'like', $term);
                })
                ->orWhereHas('copies', function (Builder $copyQuery) use ($term) {
                    $copyQuery->where('barcode', 'like', $term);
                });
        });
    }
}
