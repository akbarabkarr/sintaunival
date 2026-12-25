# SINTA WEB

Sistem Informasi Tugas Akhir Universitas Al-Khairiyah. Repositori ini berisi
fondasi aplikasi dan **Tahap 2: autentikasi, RBAC lima role, serta Design System**
yang siap dikembangkan menjadi tujuh tahap.

- PHP Native 8.2+ (tanpa framework dan tanpa ORM)
- MySQL + PDO prepared statements
- HTML5, Tailwind CSS, Vanilla JavaScript, Fetch API, Lucide Icons

## Yang sudah tersedia

- Kernel aplikasi modular: routing, autoloader, konfigurasi, session, error handler.
- Autentikasi login/logout dengan `password_hash()` / `password_verify()`,
  regenerasi session, dan pembatasan percobaan login.
- RBAC lima role (admin, mahasiswa, dosen, kaprodi, dekan) berbasis permission.
- Dasbor berbeda per role, termasuk cakupan program studi (Kaprodi) dan fakultas (Dekan).
- Master data: fakultas, program studi, tahun akademik, periode akademik.
- Pengelolaan akun lima role beserta profil mahasiswa/dosen/kaprodi/dekan.
- Profil Saya dan penggantian kata sandi untuk seluruh pengguna.
- Notifikasi terintegrasi: pengajuan judul, keputusan, pembimbing, bimbingan,
  sidang, penguji, hasil sidang, revisi, verifikasi dokumen, dan pengarsipan.
  Tersedia lonceng notifikasi, pusat notifikasi, dan penandaan sudah dibaca.
- Laporan akademik untuk Admin, Kaprodi, dan Dekan: mahasiswa TA, pengajuan,
  bimbingan, sidang, hasil sidang, revisi, penyelesaian TA, dan aktivitas dosen,
  dengan filter fakultas/program studi/tahun akademik serta ekspor CSV.
- Design System: token warna navy/blue, Plus Jakarta Sans, dark mode, komponen global
  (topbar, breadcrumb, edge navigation, overlay sidebar, dropdown, toast, dialog,
  empty state, loading skeleton).
- Login split-screen dengan ilustrasi liquid gray `login-sidebar.png`.
- Skema database lengkap untuk seluruh cakupan SINTA, plus view nilai sidang.
- Fondasi keamanan: CSRF, escaping output, validasi input, password hashing,
  session hardening, proteksi direktori, security header.

## Struktur proyek

```
.
├── app/
│   ├── bootstrap.php          # Titik awal: autoloader, env, config, error handler
│   ├── Config/                # app.php, database.php, routes.php, rbac.php
│   ├── Controllers/           # Auth, Dashboard, Profil, Notifikasi, Admin/*
│   ├── Core/                   # Kernel, Router, Database, Model, View, Auth, dll.
│   ├── Helpers/functions.php  # Helper global (e, url, asset, old, can, format tanggal)
│   ├── Middleware/            # Auth, Guest, Permission (RBAC), Role
│   ├── Models/                # Satu model per tabel
│   └── Views/
│       ├── components/        # head, topbar, breadcrumb, sidebar, dropdown, toast,
│       │                      # confirm dialog, theme switcher, empty state, skeleton
│       ├── layouts/           # app, auth (split-screen), error
│       ├── auth/              # login
│       ├── dashboard/         # bento dashboard per role
│       ├── profile/           # profil + ubah kata sandi
│       ├── admin/             # master data & pengguna
│       └── errors/
├── bin/hash-password.php      # Pembuat hash kata sandi (CLI)
├── bin/check-requirements.php # Pemeriksaan kebutuhan server produksi
├── database/
│   ├── schema.sql             # Struktur lengkap + view nilai sidang
│   ├── seed.sql               # Role dasar + akun administrator
│   └── seed-cutover.sql       # Data awal cutover (akun operasional awal)
├── public/                    # Satu-satunya direktori yang dapat diakses web
│   ├── index.php              # Front controller
│   ├── .htaccess
│   └── assets/                # css, js, img/login-sidebar.png
├── storage/                   # logs, framework/throttle, uploads (privat)
├── index.php                  # Jembatan PHP built-in server ke public/index.php
├── .env.example
├── .env.production.example    # Templat konfigurasi produksi
├── DEPLOYMENT.md              # Panduan shared hosting
├── .htaccess                  # Rewrite ke public bila document root di akar proyek
└── README.md
```

## Instalasi

1. Pastikan PHP 8.2+ dengan ekstensi `pdo_mysql` dan MySQL 8 tersedia.
2. Salin konfigurasi lingkungan:
   ```bash
   cp .env.example .env
   ```
   Sesuaikan `APP_URL`, kredensial database, dan `APP_DEBUG` (gunakan `false` di produksi).
3. Buat database `sinta_web`, lalu impor:
   ```bash
   mysql -u root -p sinta_web < database/schema.sql
   mysql -u root -p sinta_web < database/seed.sql
   ```

   Untuk cutover operasional, impor data awal (5 mahasiswa, 6 dosen,
   1 kaprodi, 1 dekan, 1 admin):
   ```bash
   mysql -u root -p sinta_web < database/seed-cutover.sql
   ```
   Kredensial awal hanya dicantumkan sebagai komentar di dalam berkas
   tersebut untuk administrator, tidak ditampilkan pada halaman login,
   dan wajib diganti setelah login pertama.
   Atau gunakan tab Import pada phpMyAdmin.

   **Instalasi yang sudah berjalan pada Tahap 1** cukup menjalankan migrasi role:
   ```bash
   mysql -u root -p sinta_web < database/migrations/002_rbac_roles.sql
   ```
   Migrasi ini hanya menambahkan role `kaprodi` dan `dekan`; tidak mengubah data lain.
   Instalasi yang sudah berjalan juga menjalankan
   `database/migrations/006_drop_users_username.sql` untuk menghapus kolom
   `username`; login kemudian hanya memakai email dan NIM.
4. Pastikan folder `storage/logs`, `storage/framework/throttle`, dan `storage/uploads`
   dapat ditulis oleh web server.
5. Arahkan document root ke folder `public/`. Bila hosting tidak mengizinkan,
   berkas `.htaccess` di akar proyek akan mengarahkan permintaan ke `public/`.
6. Jalankan server pengembangan dari akar proyek:
   ```bash
   php -S localhost:8000
   ```
   Root `index.php` meneruskan permintaan ke `public/index.php`, sehingga `/`
   langsung menuju halaman login. Alternatif dengan document root `public/`:
   ```bash
   php -S localhost:8000 -t public
   ```
7. Masuk dengan akun awal:
   - Email: `admin@alkhairiyah.ac.id` (mahasiswa juga dapat memakai NIM)
   - Kata sandi: `Admin#12345`

   **Segera ganti kata sandi melalui menu Profil Saya.** Alternatif CLI:
   `php bin/hash-password.php "KataSandiBaru"`, lalu perbarui kolom `password`
   pada tabel `users`.

8. Untuk membuat akun Kaprodi atau Dekan, lengkapi fakultas dan program studi
   terlebih dahulu, lalu buat pengguna dengan role tersebut. Sistem otomatis
   membuat profil dosen agar yang bersangkutan dapat ditugaskan sebagai
   pembimbing maupun penguji.

## Routing

Rute didefinisikan pada `app/Config/routes.php`:

```php
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);
$router->post('/admin/fakultas', [FakultasController::class, 'store'], $adminOnly);
```

- Parameter dinamis: `/api/notifikasi/{id}/baca`.
- Middleware dapat menerima parameter: `RoleMiddleware::class . ':admin'`.
- CSRF diperiksa otomatis untuk POST/PUT/PATCH/DELETE. Form HTML memakai
  `csrf_field()`, sedangkan Fetch API mengirim header `X-CSRF-TOKEN`.

## Role dan kewenangan

| Role | Fokus akses |
| --- | --- |
| `admin` | Seluruh master data, pengguna, dan konfigurasi. |
| `mahasiswa` | Dasbor dan data tugas akhir milik sendiri. |
| `dosen` | Bimbingan, pengujian, dan penilaian. |
| `kaprodi` | Verifikasi TA, penetapan pembimbing, penjadwalan sidang, monitoring prodi. |
| `dekan` | Persetujuan TA, monitoring fakultas, dan laporan. |

Matriks role-permission berada di `app/Config/rbac.php` dan diperiksa oleh
`PermissionMiddleware` melalui `Auth::can()`. Rute admin memakai permission
`master-data.manage` dan `users.manage`.

Kaprodi dan Dekan **tidak memerlukan role login tambahan** untuk menjadi
pembimbing/penguji. Keduanya memiliki profil `dosen`, dan tabel `pembimbing`
serta `penguji` tetap mereferensikan `dosen.id`. Permission bimbingan/pengujian
diberikan langsung kepada role tersebut.

## Design System

- **Warna:** Primary Navy `#142B4A`, Secondary Navy `#1E3A5F`, Accent Blue `#3B82F6`,
  Background `#F5F7FB`, Surface `#FFFFFF`.
- **Tipografi:** Plus Jakarta Sans (fallback Inter/system).
- **Ikon:** Lucide.
- **Bentuk:** card `ui-card`, border lembut, shadow minimalis, sudut 1rem.
- **Komponen reusable:** `head`, `topbar`, `breadcrumb`, `floating-edge`,
  `sidebar`, `profile-dropdown`, `notification-dropdown`, `theme-switcher`,
  `toast`, `confirm-dialog`, `empty-state`, `skeleton`, `stat-card`, `page-header`.
- **Tema:** Light, Dark, dan System. Preferensi disimpan di `localStorage`
  (`sinta-theme`) dan diterapkan sebelum paint untuk mencegah flash.
- **Sidebar:** garis vertikal di tepi kiri membuka panel overlay dengan animasi
  slide, backdrop blur, dan tombol X.
- **Toast:** hijau (success), merah (error), kuning (warning), biru (info).
- **Login:** split-screen; panel kiri memakai `public/assets/img/login-sidebar.png`
  dengan object-fit terkontrol, latar liquid gray, dan overlay kaca lembut.

## Keamanan

- Seluruh query memakai PDO prepared statement; `ATTR_EMULATE_PREPARES = false`.
- Password disimpan dengan `password_hash()` (Argon2id bila tersedia, selain itu
  bcrypt), diverifikasi dengan `password_verify()`, dan dapat diganti melalui
  Profil Saya setelah verifikasi kata sandi lama.
- Session: cookie `HttpOnly` + `SameSite=Lax`, `use_strict_mode`, regenerasi ID
  berkala, dan batas idle.
- CSRF token per session dengan `hash_equals()`.
- Output selalu melewati helper `e()` (htmlspecialchars).
- Validasi input terpusat pada `App\Core\Validator`.
- Percobaan login dibatasi per kombinasi IP dan akun.
- Direktori `app/`, `database/`, dan `storage/` ditolak oleh aturan Apache.
- Error ditampilkan generik saat `APP_DEBUG=false`; detail hanya masuk log.

> Catatan: Tailwind dan Lucide dimuat melalui CDN agar kompatibel dengan shared
> hosting tanpa langkah build. Untuk produksi yang sepenuhnya offline, kompilasi
> Tailwind dan simpan aset di `public/assets/`.

## Deployment

Panduan lengkap untuk shared hosting tersedia di [`DEPLOYMENT.md`](DEPLOYMENT.md),
meliputi document root `public/`, konfigurasi `.env` produksi, impor database,
izin `storage/`, HTTPS, log produksi, dan checklist setelah deploy.

## Database

| Tabel | Fungsi |
| --- | --- |
| `roles`, `users`, `user_roles` | Pengguna dan role (many-to-many). |
| `fakultas`, `program_studi` | Struktur akademik. |
| `tahun_akademik`, `periode_akademik` | Kalender akademik dan semester. |
| `mahasiswa`, `dosen` | Profil terhubung satu-satu ke `users`. |
| `pengajuan_judul`, `pembimbing` | Pengajuan judul dan penetapan pembimbing. |
| `bimbingan` | Aktivitas bimbingan per pembimbing. |
| `sidang`, `penguji` | Pendaftaran/jadwal sidang dan dosen penguji. |
| `komponen_penilaian`, `penilaian` | Nilai per komponen; bobot diatur admin. |
| `revisi`, `dokumen_akhir`, `arsip_ta` | Revisi, dokumen akhir, dan arsip. |
| `notifikasi`, `log_aktivitas`, `pengaturan` | Notifikasi, audit trail, konfigurasi. |

Prinsip desain:

- Primary key `BIGINT UNSIGNED`, foreign key dengan `ON DELETE`/`ON UPDATE` eksplisit.
- Indeks pada kolom pencarian dan relasi yang sering dipakai.
- Tidak ada data akademik yang diduplikasi; nilai sidang dihitung melalui view.
- Ketentuan akademik (bobot, jenis sidang, status kelulusan) tidak ditanam di kode.
  Status proses disimpan sebagai `VARCHAR` agar alur dapat disesuaikan tanpa migrasi besar.

## Roadmap tujuh tahap

1. **Fondasi** - struktur MVC, database, keamanan, master data. *(selesai)*
2. **Autentikasi, RBAC & Design System** - lima role, login split-screen, tema,
   komponen global, profil, dan ubah kata sandi. *(selesai)*
3. **Pengajuan judul** - pengajuan mahasiswa, verifikasi, penetapan pembimbing.
4. **Bimbingan** - pencatatan, verifikasi, riwayat bimbingan.
5. **Sidang** - pendaftaran, penjadwalan, penetapan penguji.
6. **Penilaian, revisi & dokumen akhir** - komponen nilai, revisi, versi dokumen.
7. **Arsip & pelaporan** - arsip TA, notifikasi lanjutan, laporan dan audit.

## Konvensi penamaan

- Tabel dan kolom: `snake_case` (bahasa Indonesia).
- Kelas: `PascalCase`; satu model per tabel (`PengajuanJudul` → `pengajuan_judul`).
- Controller di `App\Controllers`, controller admin di `App\Controllers\Admin`.
- View: `folder/nama.php`, layout di `app/Views/layouts`.
- Method controller: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`.
