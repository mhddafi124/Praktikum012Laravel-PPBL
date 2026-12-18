<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;

class PraktikumDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Data contoh saja, tidak mengganti data buku yang sudah ada.
        $books = [
            ['judul' => 'Dasar Pemrograman Flutter', 'penulis' => 'Tim Praktikum', 'penerbit' => 'Perpustakaan Kampus', 'tahun_terbit' => 2026, 'stok' => 5],
            ['judul' => 'Pengenalan REST API', 'penulis' => 'Tim Praktikum', 'penerbit' => 'Perpustakaan Kampus', 'tahun_terbit' => 2025, 'stok' => 3],
            ['judul' => 'Pengembangan Aplikasi Laravel', 'penulis' => 'Tim Praktikum', 'penerbit' => 'Perpustakaan Kampus', 'tahun_terbit' => 2026, 'stok' => 4],
        ];

        foreach ($books as $book) {
            Book::firstOrCreate(['judul' => $book['judul']], $book);
        }
    }
}
