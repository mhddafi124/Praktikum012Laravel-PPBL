<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Khusus lingkungan lokal: siapkan database MySQL tanpa menghapus database lama.
Artisan::command('praktikum:database', function () {
    if (!app()->environment('local')) {
        $this->error('Perintah ini hanya boleh digunakan pada APP_ENV=local.');
        return 1;
    }

    if (config('database.default') !== 'mysql') {
        $this->error('Atur DB_CONNECTION=mysql pada .env untuk setup ini.');
        return 1;
    }

    $cfg = config('database.connections.mysql');
    $name = $cfg['database'] ?? '';
    $port = (int) ($cfg['port'] ?? 3306);
    $host = $cfg['host'] ?? '127.0.0.1';

    if (!is_string($name) || !preg_match('/^[A-Za-z0-9_]+$/D', $name)) {
        $this->error('Nama DB_DATABASE harus berupa huruf, angka, dan underscore.');
        return 1;
    }
    if (!is_string($host) || !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        $this->error('Setup otomatis hanya bekerja untuk MySQL lokal.');
        return 1;
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};charset=utf8mb4",
            $cfg['username'] ?? '',
            $cfg['password'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Hanya membuat database jika belum tersedia; tidak DROP/RESET.
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->info("Database {$name} siap.");
        return 0;
    } catch (PDOException $error) {
        $this->error('Gagal menyiapkan MySQL. Pastikan MySQL XAMPP aktif dan konfigurasi .env benar.');
        $this->error('Kode PDO: '.$error->getCode());
        return 1;
    }
})->purpose('Membuat database MySQL lokal untuk praktikum jika belum tersedia');
