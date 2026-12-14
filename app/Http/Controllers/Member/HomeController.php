<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $stats = [
            'books' => Book::count(),
            'copies' => BookCopy::where('condition', '!=', 'lost')->count(),
            'categories' => Category::count(),
        ];

        $membershipPlans = [
            [
                'name' => 'Member Pelajar & Mahasiswa',
                'badge' => 'Hemat Pelajar',
                'price' => 75000,
                'period' => 'per tahun',
                'popular' => false,
                'description' => 'Ideal untuk siswa SMA/SMK dan mahasiswa yang membutuhkan referensi belajar rutin.',
                'features' => [
                    'Pinjam hingga 3 buku aktif sekaligus (7 hari)',
                    'Akses penuh ruang baca utama ber-AC & Wi-Fi',
                    'Fitur antrean reservasi buku online 24 jam',
                    'Kartu anggota digital dengan kode barcode',
                ],
            ],
            [
                'name' => 'Member Umum / Reguler',
                'badge' => 'Paling Populer',
                'price' => 120000,
                'period' => 'per tahun',
                'popular' => true,
                'description' => 'Pilihan terbaik untuk pembaca aktif, profesional, dan peneliti mandiri.',
                'features' => [
                    'Pinjam hingga 3 buku aktif sekaligus (7 hari)',
                    'Akses ruang baca utama & ruang diskusi co-working',
                    'Prioritas antrean reservasi buku populer',
                    'Akses komputer katalog & pojok baca digital',
                    'Bebas biaya pendaftaran kartu anggota baru',
                ],
            ],
            [
                'name' => 'Member Keluarga / Premium',
                'badge' => 'Akses Lengkap',
                'price' => 200000,
                'period' => 'per tahun',
                'popular' => false,
                'description' => 'Cocok untuk keluarga atau komunitas pembaca yang menginginkan fasilitas maksimal.',
                'features' => [
                    'Seluruh manfaat Member Umum / Reguler',
                    'Booking ruang diskusi privat hingga 4 jam/minggu',
                    'Akses koleksi arsip & referensi langka di tempat',
                    'Undangan eksklusif bedah buku & workshop bulanan',
                ],
            ],
        ];

        $facilities = $this->resolveLocalFacilities();

        $featuredBooks = Book::query()
            ->with('category')
            ->withCount([
                'copies as total_copies_count',
                'copies as available_copies_count' => function ($query) {
                    $query->where('status', 'available')->where('condition', 'good');
                },
            ])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('member.home', compact('stats', 'membershipPlans', 'facilities', 'featuredBooks'));
    }

    /**
     * Memindai folder lokal public/images/fasilitas/ agar pengguna cukup menaruh
     * file foto (.jpg/.jpeg/.png/.webp) secara lokal tanpa mengubah kode.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveLocalFacilities(): array
    {
        $dir = public_path('images/fasilitas');
        $extensions = ['jpg', 'jpeg', 'png', 'webp'];

        $defaults = [
            [
                'slug' => 'fasilitas-1',
                'title' => 'Ruang Baca Utama Ber-AC',
                'caption' => 'Area baca tenang dengan pencahayaan alami, meja luas, dan stopkontak di setiap kursi.',
                'icon' => 'armchair',
                'gradient' => 'from-[#1E3A8A] to-[#172554]',
            ],
            [
                'slug' => 'fasilitas-2',
                'title' => 'Ruang Diskusi & Co-Working',
                'caption' => 'Ruang kolaborasi kelompok lengkap dengan papan tulis dan koneksi Wi-Fi berkecepatan tinggi.',
                'icon' => 'users',
                'gradient' => 'from-[#0F766E] to-[#134E4A]',
            ],
            [
                'slug' => 'fasilitas-3',
                'title' => 'Pojok Digital & Katalog Mandiri',
                'caption' => 'Stasiun komputer untuk pencarian katalog cepat, e-journal, dan akses referensi digital.',
                'icon' => 'monitor',
                'gradient' => 'from-[#312E81] to-[#1E1B4B]',
            ],
            [
                'slug' => 'fasilitas-4',
                'title' => 'Area Rak Koleksi Terstruktur',
                'caption' => 'Ribuan eksemplar tersusun rapi berdasarkan kode rak (RAK-A1 s.d. RAK-D3) dan barcode.',
                'icon' => 'library',
                'gradient' => 'from-[#334155] to-[#0F172A]',
            ],
        ];

        $usedFiles = [];
        $items = [];

        foreach ($defaults as $slot) {
            $foundUrl = null;
            foreach ($extensions as $ext) {
                $filename = $slot['slug'].'.'.$ext;
                if (File::exists($dir.DIRECTORY_SEPARATOR.$filename)) {
                    $foundUrl = asset('images/fasilitas/'.$filename);
                    $usedFiles[] = strtolower($filename);
                    break;
                }
            }

            $items[] = [
                'title' => $slot['title'],
                'caption' => $slot['caption'],
                'icon' => $slot['icon'],
                'gradient' => $slot['gradient'],
                'image_url' => $foundUrl,
                'expected_file' => 'public/images/fasilitas/'.$slot['slug'].'.jpg',
            ];
        }

        // Otomatis tampilkan juga foto tambahan apa pun yang ditaruh di public/images/fasilitas/
        if (File::isDirectory($dir)) {
            foreach (File::files($dir) as $file) {
                $ext = strtolower($file->getExtension());
                $filename = $file->getFilename();

                if (! in_array($ext, $extensions, true) || in_array(strtolower($filename), $usedFiles, true)) {
                    continue;
                }

                $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
                $items[] = [
                    'title' => Str::headline(str_replace(['-', '_'], ' ', $nameWithoutExt)),
                    'caption' => 'Fasilitas PerpusNusantara — foto koleksi lokal.',
                    'icon' => 'image',
                    'gradient' => 'from-[#1E3A8A] to-[#0D9488]',
                    'image_url' => asset('images/fasilitas/'.$filename),
                    'expected_file' => 'public/images/fasilitas/'.$filename,
                ];
            }
        }

        return $items;
    }
}
