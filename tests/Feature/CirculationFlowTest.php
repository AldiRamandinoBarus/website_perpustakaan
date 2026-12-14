<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CirculationFlowTest extends TestCase
{
    use RefreshDatabase;

    private CirculationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CirculationService::class);
    }

    public function test_borrow_is_rejected_when_member_has_unpaid_fine(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $category = Category::create(['name' => 'Fiksi', 'shelf_code' => 'RAK-A1']);
        $book = Book::create([
            'category_id' => $category->id,
            'isbn' => '978-000-0001',
            'title' => 'Buku Uji',
            'author' => 'Penulis',
            'publisher' => 'Penerbit',
            'publish_year' => 2024,
        ]);
        $copy1 = BookCopy::create(['book_id' => $book->id, 'barcode' => 'BK-9001-01', 'condition' => 'good', 'status' => 'available']);
        $copy2 = BookCopy::create(['book_id' => $book->id, 'barcode' => 'BK-9001-02', 'condition' => 'good', 'status' => 'available']);

        $loan = Loan::create([
            'loan_code' => 'TRX-TEST-001',
            'member_id' => $member->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(3),
        ]);
        $item = LoanItem::create([
            'loan_id' => $loan->id,
            'copy_id' => $copy1->id,
            'returned_at' => now(),
            'return_condition' => 'good',
            'status' => 'returned',
        ]);
        Fine::create([
            'loan_item_id' => $item->id,
            'member_id' => $member->id,
            'reason' => 'late',
            'amount' => 6000,
            'is_paid' => false,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Peminjaman ditolak: Anggota masih memiliki denda yang belum dilunasi.');

        $this->service->createLoan($member, $admin, [$copy2->barcode]);
    }

    public function test_borrow_rejects_more_than_three_active_books(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $category = Category::create(['name' => 'Teknologi', 'shelf_code' => 'RAK-B2']);
        $book = Book::create([
            'category_id' => $category->id,
            'isbn' => '978-000-0002',
            'title' => 'Laravel Guide',
            'author' => 'Penulis',
            'publisher' => 'Penerbit',
            'publish_year' => 2024,
        ]);

        $copies = [];
        for ($i = 1; $i <= 4; $i++) {
            $copies[] = BookCopy::create([
                'book_id' => $book->id,
                'barcode' => "BK-9002-0{$i}",
                'condition' => 'good',
                'status' => 'available',
            ]);
        }

        $this->service->createLoan($member, $admin, [$copies[0]->barcode, $copies[1]->barcode, $copies[2]->barcode]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Batas maksimal peminjaman adalah 3 buku aktif.');

        $this->service->createLoan($member, $admin, [$copies[3]->barcode]);
    }

    public function test_return_calculates_late_fine_and_triggers_waiting_reservation(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create();
        $waiter = User::factory()->create();
        $category = Category::create(['name' => 'Sastra', 'shelf_code' => 'RAK-A1']);
        $book = Book::create([
            'category_id' => $category->id,
            'isbn' => '978-000-0003',
            'title' => 'Laut Bercerita',
            'author' => 'Leila S. Chudori',
            'publisher' => 'KPG',
            'publish_year' => 2017,
        ]);
        $copy = BookCopy::create(['book_id' => $book->id, 'barcode' => 'BK-9003-01', 'condition' => 'good', 'status' => 'borrowed']);

        $loan = Loan::create([
            'loan_code' => 'TRX-TEST-002',
            'member_id' => $borrower->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(2)->subHours(1), // > 2 days -> ceil = 3 days late = Rp6.000
        ]);
        LoanItem::create([
            'loan_id' => $loan->id,
            'copy_id' => $copy->id,
            'status' => 'overdue',
        ]);

        $reservation = $this->service->createReservation($waiter, $book);
        $this->assertEquals('waiting', $reservation->status);

        $result = $this->service->returnBookCopy($copy->barcode, 'good');

        $this->assertEquals(3, $result['days_late']);
        $this->assertEquals(6000, $result['late_fine']);
        $this->assertNotNull($result['reserved_for_member']);
        $this->assertEquals($waiter->member_code, $result['reserved_for_member']['member_code']);

        $copy->refresh();
        $reservation->refresh();
        $this->assertEquals('reserved', $copy->status);
        $this->assertEquals('ready', $reservation->status);
        $this->assertNotNull($reservation->expires_at);
    }

    public function test_safe_delete_blocks_deleting_borrowed_book(): void
    {
        $category = Category::create(['name' => 'Sejarah', 'shelf_code' => 'RAK-C1']);
        $book = Book::create([
            'category_id' => $category->id,
            'isbn' => '978-000-0004',
            'title' => 'Sejarah Nusantara',
            'author' => 'Penulis',
            'publisher' => 'Penerbit',
            'publish_year' => 2020,
        ]);
        BookCopy::create(['book_id' => $book->id, 'barcode' => 'BK-9004-01', 'condition' => 'good', 'status' => 'borrowed']);

        $this->expectException(ValidationException::class);
        $this->service->deleteBook($book);
    }

    public function test_public_and_admin_routes_render_cleanly(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Harga Member Perpustakaan Per Tahun')
            ->assertSee('Ruang & Fasilitas Kami', false);

        $this->get('/library')->assertOk()->assertSee('Library & Koleksi Buku', false);
        $this->get('/akun')->assertOk()->assertSee('Masuk ke PerpusNusantara')->assertDontSee('Daftar Anggota Baru');

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Ringkasan Operasional');
        $this->actingAs($admin)->get('/admin/circulation')->assertOk()->assertSee('Meja Sirkulasi Cepat');
        $this->actingAs($admin)->get('/admin/books')->assertOk()->assertSee('Manajemen Katalog');
        $this->actingAs($admin)->get('/admin/fines')->assertOk()->assertSee('Denda & Laporan Sirkulasi');

        $member = User::where('member_code', 'LIB-2026-001')->firstOrFail();
        $this->actingAs($member)->get('/my-loans')->assertOk()->assertSee('Dashboard Pinjaman Saya');
        $this->actingAs($member)->get('/akun')->assertOk()->assertDontSee('Panel Admin');

        // Member strictly blocked (403 Forbidden) from all admin routes & mutations
        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->actingAs($member)->get('/admin/books')->assertForbidden();
        $this->actingAs($member)->get('/admin/members')->assertForbidden();
        $this->actingAs($member)->post('/admin/members', ['name' => 'Hacker'])->assertForbidden();

        // Guest redirected to login when hitting admin routes
        $this->app['auth']->logout();
        $this->get('/admin')->assertRedirect(route('login'));

        // Demo-login bypass route is permanently removed
        $this->post('/demo-login', ['user_id' => $admin->id])->assertNotFound();
    }

    public function test_public_registration_is_disabled_and_only_one_admin_exists(): void
    {
        $this->seed();

        $this->post('/register', [
            'name' => 'Tamu Publik',
            'email' => 'tamu@perpus.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertNotFound();

        $this->assertEquals(1, User::where('role', 'admin')->count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@perpus.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_multi_attribute_search_genre_filter_sorting_and_live_preview(): void
    {
        $this->seed();

        // Search by genre name ("Teknologi")
        $this->get('/library?q=Teknologi')
            ->assertOk()
            ->assertSee('Rekayasa Perangkat Lunak Modern')
            ->assertDontSee('Laskar Pelangi');

        // Search by shelf code ("RAK-C1")
        $this->get('/library?q=RAK-C1')
            ->assertOk()
            ->assertSee('Nusantara: Sejarah Indonesia');

        // Search by physical copy barcode ("BK-0001-01")
        $this->get('/library?q=BK-0001-01')
            ->assertOk()
            ->assertSee('Laskar Pelangi');

        // Empty state when no match
        $this->get('/library?q=BukuYangTidakAdaXYZ')
            ->assertOk()
            ->assertSee('Buku Tidak Ditemukan')
            ->assertSee('Reset Semua Filter');

        // Combined genre + available + sort
        $cat = Category::where('shelf_code', 'RAK-A1')->firstOrFail();
        $this->get("/library?genre={$cat->id}&available=1&sort=title_asc")
            ->assertOk()
            ->assertSee('Bumi Manusia')
            ->assertDontSee('Laut Bercerita');

        // Live search JSON preview endpoint (max 6 results)
        $this->getJson('/books/search-preview?q=Sastra')
            ->assertOk()
            ->assertJsonStructure([
                'results' => [
                    '*' => ['id', 'title', 'author', 'category_name', 'shelf_code', 'available_count', 'total_count', 'url'],
                ],
            ]);
    }

    public function test_admin_can_manage_members_categories_reservations_and_books(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();

        // Admin views render cleanly
        $this->actingAs($admin)->get('/admin/members')->assertOk()->assertSee('Manajemen Data Anggota');
        $this->actingAs($admin)->get('/admin/categories')->assertOk()->assertSee('Kategori Genre & Lokasi Rak');
        $this->actingAs($admin)->get('/admin/reservations')->assertOk()->assertSee('Manajemen Antrean Reservasi');

        // Admin adds a new member
        $this->actingAs($admin)->post('/admin/members', [
            'name' => 'Rizky Ramadhan',
            'email' => 'rizky@perpus.id',
            'password' => 'password123',
            'is_active' => 1,
        ])->assertRedirect(route('admin.members.index'));

        $newMember = User::where('email', 'rizky@perpus.id')->firstOrFail();
        $this->assertEquals('member', $newMember->role);

        // Admin toggles member status & deletes member without history
        $this->actingAs($admin)->patch(route('admin.members.toggle-status', $newMember))->assertRedirect();
        $this->assertFalse($newMember->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.members.destroy', $newMember))->assertRedirect(route('admin.members.index'));
        $this->assertDatabaseMissing('users', ['id' => $newMember->id]);

        // Admin adds and deletes a category
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Sains & Alam',
            'shelf_code' => 'RAK-E1',
        ])->assertRedirect(route('admin.categories.index'));

        $newCat = Category::where('shelf_code', 'RAK-E1')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $newCat))->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $newCat->id]);
    }
}
