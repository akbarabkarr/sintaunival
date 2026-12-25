<?php

declare(strict_types=1);

/**
 * Kompatibilitas PHP Built-in Development Server.
 *
 * Jalankan dari akar proyek:
 *   php -S localhost:8000
 *
 * Berkas ini hanya meneruskan permintaan ke front controller yang sudah ada
 * di public/index.php. Tidak ada bootstrap, route, atau controller kedua.
 * Untuk produksi, document root tetap diarahkan ke folder public/.
 */

require __DIR__ . '/public/index.php';
