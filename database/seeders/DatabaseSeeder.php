<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Users (1 Admin + 3 Members)
        $admin = User::create([
            'member_code' => 'ADM-2026-001',
            'name' => 'Rina Kusuma, S.IP.',
            'email' => 'admin@perpus.id',
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        $member1 = User::create([
            'member_code' => 'LIB-2026-001',
            'name' => 'Budi Santoso',
            'email' => 'budi@perpus.id',
            'password' => $password,
            'role' => 'member',
            'is_active' => true,
        ]);

        $member2 = User::create([
            'member_code' => 'LIB-2026-002',
            'name' => 'Siti Rahmawati',
            'email' => 'siti@perpus.id',
            'password' => $password,
            'role' => 'member',
            'is_active' => true,
        ]);

        $member3 = User::create([
            'member_code' => 'LIB-2026-003',
            'name' => 'Andi Pratama',
            'email' => 'andi@perpus.id',
            'password' => $password,
            'role' => 'member',
            'is_active' => true,
        ]);

        // 2. Categories (4 Kategori)
        $catSastra = Category::create([
            'name' => 'Sastra & Fiksi Indonesia',
            'shelf_code' => 'RAK-A1',
        ]);

        $catTeknologi = Category::create([
            'name' => 'Teknologi & Pemrograman',
            'shelf_code' => 'RAK-B2',
        ]);

        $catSejarah = Category::create([
            'name' => 'Sejarah & Kebudayaan',
            'shelf_code' => 'RAK-C1',
        ]);

        $catPengembangan = Category::create([
            'name' => 'Filsafat & Pengembangan Diri',
            'shelf_code' => 'RAK-D3',
        ]);

        // 3. Books (8 Judul Buku Indonesia)
        $booksData = [
            [
                'category_id' => $catSastra->id,
                'isbn' => '978-979-3062-79-2',
                'title' => 'Laskar Pelangi',
                'author' => 'Andrea Hirata',
                'publisher' => 'Bentang Pustaka',
                'publish_year' => 2005,
                'synopsis' => 'Kisah inspiratif sepuluh anak Melayu Belitong yang berjuang mempertahankan sekolah Muhammadiyah yang hampir ditutup demi meraih cita-cita mereka.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0001-01', 'condition' => 'good', 'status' => 'borrowed'],
                    ['barcode' => 'BK-0001-02', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0001-03', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catSastra->id,
                'isbn' => '978-979-9731-23-4',
                'title' => 'Bumi Manusia',
                'author' => 'Pramoedya Ananta Toer',
                'publisher' => 'Lentera Dipantara',
                'publish_year' => 2005,
                'synopsis' => 'Tetralogi Buru pertama yang mengisahkan perjalanan Minke, seorang pribumi terpelajar di era kolonial Hindia Belanda, yang memperjuangkan martabat manusia.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0002-01', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0002-02', 'condition' => 'damaged', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catSastra->id,
                'isbn' => '978-602-4246-94-5',
                'title' => 'Laut Bercerita',
                'author' => 'Leila S. Chudori',
                'publisher' => 'Kepustakaan Populer Gramedia',
                'publish_year' => 2017,
                'synopsis' => 'Novel sejarah yang memotret persahabatan, cinta, keluarga, dan rasa kehilangan di balik peristiwa penghilangan paksa aktivis mahasiswa tahun 1998.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0003-01', 'condition' => 'good', 'status' => 'borrowed'],
                    ['barcode' => 'BK-0003-02', 'condition' => 'good', 'status' => 'borrowed'],
                ],
            ],
            [
                'category_id' => $catPengembangan->id,
                'isbn' => '978-602-4125-18-9',
                'title' => 'Filosofi Teras: Filsafat Yunani-Romawi Kuno untuk Mental Tangguh Masa Kini',
                'author' => 'Henry Manampiring',
                'publisher' => 'Penerbit Buku Kompas',
                'publish_year' => 2018,
                'synopsis' => 'Pengantar praktis filsafat Stoisisme yang relevan untuk mengatasi kecemasan, overthinking, dan emosi negatif dalam kehidupan modern sehari-hari.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0004-01', 'condition' => 'good', 'status' => 'reserved'],
                    ['barcode' => 'BK-0004-02', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0004-03', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catTeknologi->id,
                'isbn' => '978-623-0012-45-1',
                'title' => 'Rekayasa Perangkat Lunak Modern dengan Laravel & MySQL',
                'author' => 'Dr. Ir. Eko Kurniawan',
                'publisher' => 'Informatika Bandung',
                'publish_year' => 2024,
                'synopsis' => 'Panduan komprehensif membangun aplikasi web skala produksi menggunakan arsitektur MVC, Service Layer, transaksi basis data ACID, dan pengujian otomatis.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0005-01', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0005-02', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catTeknologi->id,
                'isbn' => '978-623-0041-88-8',
                'title' => 'Algoritma & Struktur Data: Pendekatan Praktis untuk Insinyur Perangkat Lunak',
                'author' => 'Rinaldi Munir',
                'publisher' => 'Penerbit ITB',
                'publish_year' => 2022,
                'synopsis' => 'Pembahasan mendalam tentang kompleksitas waktu, pohon pencarian, graf, pemrograman dinamis, dan penerapan algoritma pada sistem informasi berskala besar.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0006-01', 'condition' => 'good', 'status' => 'borrowed'],
                    ['barcode' => 'BK-0006-02', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catSejarah->id,
                'isbn' => '978-602-0385-62-4',
                'title' => 'Nusantara: Sejarah Indonesia',
                'author' => 'Bernard H. M. Vlekke',
                'publisher' => 'Kepustakaan Populer Gramedia',
                'publish_year' => 2016,
                'synopsis' => 'Catatan kronologis perjalanan kepulauan Nusantara sejak masa kerajaan Hindu-Buddha, Kesultanan Islam, kolonialisme, hingga lahirnya Republik Indonesia.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0007-01', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0007-02', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
            [
                'category_id' => $catPengembangan->id,
                'isbn' => '978-602-0633-17-6',
                'title' => 'Atomic Habits: Perubahan Kecil yang Memberikan Hasil Luar Biasa',
                'author' => 'James Clear',
                'publisher' => 'Gramedia Pustaka Utama',
                'publish_year' => 2019,
                'synopsis' => 'Kerangka kerja ilmiah untuk membentuk kebiasaan baik dan menghilangkan kebiasaan buruk melalui peningkatan 1% secara konsisten setiap hari.',
                'cover_url' => null,
                'copies' => [
                    ['barcode' => 'BK-0008-01', 'condition' => 'good', 'status' => 'available'],
                    ['barcode' => 'BK-0008-02', 'condition' => 'good', 'status' => 'available'],
                ],
            ],
        ];

        $copiesByBarcode = [];
        $booksByIsbn = [];

        foreach ($booksData as $data) {
            $copies = $data['copies'];
            unset($data['copies']);

            $book = Book::create($data);
            $booksByIsbn[$book->isbn] = $book;

            foreach ($copies as $copyData) {
                $copy = BookCopy::create([
                    'book_id' => $book->id,
                    'barcode' => $copyData['barcode'],
                    'condition' => $copyData['condition'],
                    'status' => $copyData['status'],
                ]);
                $copiesByBarcode[$copy->barcode] = $copy;
            }
        }

        // 4. Loans & Loan Items
        // Active loan for Budi Santoso (due in 5 days) - BK-0001-01 (Laskar Pelangi)
        $loan1 = Loan::create([
            'loan_code' => 'TRX-202612-001',
            'member_id' => $member1->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(2),
            'due_date' => now()->addDays(5),
        ]);

        LoanItem::create([
            'loan_id' => $loan1->id,
            'copy_id' => $copiesByBarcode['BK-0001-01']->id,
            'status' => 'borrowed',
        ]);

        // Active loan for Siti Rahmawati (due TODAY) - BK-0003-01 (Laut Bercerita)
        $loan2 = Loan::create([
            'loan_code' => 'TRX-202612-002',
            'member_id' => $member2->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(7),
            'due_date' => now()->endOfDay(),
        ]);

        LoanItem::create([
            'loan_id' => $loan2->id,
            'copy_id' => $copiesByBarcode['BK-0003-01']->id,
            'status' => 'borrowed',
        ]);

        // Overdue loan for Siti Rahmawati (overdue by 3 days) - BK-0003-02 (Laut Bercerita) & BK-0006-01 (Algoritma)
        $loan3 = Loan::create([
            'loan_code' => 'TRX-202612-003',
            'member_id' => $member2->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(3),
        ]);

        LoanItem::create([
            'loan_id' => $loan3->id,
            'copy_id' => $copiesByBarcode['BK-0003-02']->id,
            'status' => 'overdue',
        ]);

        LoanItem::create([
            'loan_id' => $loan3->id,
            'copy_id' => $copiesByBarcode['BK-0006-01']->id,
            'status' => 'overdue',
        ]);

        // Returned overdue loan for Andi Pratama (has an UNPAID fine so admin can test fine lock & payment)
        $loan4 = Loan::create([
            'loan_code' => 'TRX-202611-014',
            'member_id' => $member3->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(18),
            'due_date' => now()->subDays(11),
        ]);

        $returnedLateItem = LoanItem::create([
            'loan_id' => $loan4->id,
            'copy_id' => $copiesByBarcode['BK-0007-01']->id,
            'returned_at' => now()->subDays(7),
            'return_condition' => 'good',
            'status' => 'returned',
        ]);

        Fine::create([
            'loan_item_id' => $returnedLateItem->id,
            'member_id' => $member3->id,
            'reason' => 'late',
            'amount' => 8000, // 4 hari x Rp2.000
            'is_paid' => false,
            'paid_at' => null,
        ]);

        // Returned on-time historical loan for Budi Santoso (with a paid historical fine for report testing)
        $loan5 = Loan::create([
            'loan_code' => 'TRX-202611-009',
            'member_id' => $member1->id,
            'admin_id' => $admin->id,
            'borrowed_at' => now()->subDays(25),
            'due_date' => now()->subDays(18),
        ]);

        $returnedPaidItem = LoanItem::create([
            'loan_id' => $loan5->id,
            'copy_id' => $copiesByBarcode['BK-0008-01']->id,
            'returned_at' => now()->subDays(16),
            'return_condition' => 'good',
            'status' => 'returned',
        ]);

        Fine::create([
            'loan_item_id' => $returnedPaidItem->id,
            'member_id' => $member1->id,
            'reason' => 'late',
            'amount' => 4000, // 2 hari x Rp2.000
            'is_paid' => true,
            'paid_at' => now()->subDays(15),
        ]);

        // 5. Reservations
        // Waiting reservation for Budi Santoso on "Laut Bercerita" (0 available copies, both borrowed by Siti)
        Reservation::create([
            'book_id' => $booksByIsbn['978-602-4246-94-5']->id,
            'member_id' => $member1->id,
            'reserved_at' => now()->subHours(5),
            'expires_at' => null,
            'status' => 'waiting',
        ]);

        // Ready reservation for Budi Santoso on "Filosofi Teras" (BK-0004-01 is reserved and ready for pickup)
        Reservation::create([
            'book_id' => $booksByIsbn['978-602-4125-18-9']->id,
            'member_id' => $member1->id,
            'reserved_at' => now()->subDay(),
            'expires_at' => now()->addHours(18),
            'status' => 'ready',
        ]);
    }
}
