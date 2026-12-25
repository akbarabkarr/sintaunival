# Cutover SINTA WEB — Data Awal Operasional

Dokumen ini berisi data awal untuk peralihan dari lingkungan demo menuju
operasional. Kredensial di bawah hanya dicantumkan di dokumen ini dan di
komentar `database/seed-cutover.sql` untuk administrator. **Ganti seluruh
kata sandi pada login pertama.**

## Langkah Impor

Instalasi baru:

```bash
mysql -u USER -p NAMA_DATABASE < database/schema.sql
mysql -u USER -p NAMA_DATABASE < database/seed.sql
mysql -u USER -p NAMA_DATABASE < database/seed-cutover.sql
```

Instalasi yang sudah berjalan: jalankan migrasi yang belum pernah dijalankan
secara berurutan (`002`–`009` pada folder `database/migrations/`), lalu impor
`database/seed-cutover.sql`. Seluruh pernyataan pada berkas cutover memakai
`INSERT IGNORE` berdasarkan email, NIM, dan NIDN yang unik sehingga aman
dijalankan ulang dan tidak menggandakan data.

Gunakan `.env.production.example` sebagai templat `.env` production
(`APP_ENV=production`, `APP_DEBUG=false`) dan sesuaikan kredensial database
serta `APP_URL`. Panduan lengkap tersedia di `DEPLOYMENT.md`.

## Reset Database Hosting yang Rusak

Gejala: penyimpanan data gagal dengan error 500 dan log mencatat
`SQLSTATE[HY000]: General error: 1364 Field 'id' doesn't have a default value`.
Penyebabnya tabel hasil impor kehilangan `PRIMARY KEY` dan `AUTO_INCREMENT`.
`database/schema.sql` memakai `CREATE TABLE IF NOT EXISTS`, sehingga impor
ulang tidak memperbaiki tabel yang sudah ada. Tabel harus dihapus lebih dulu.

Prosedur di phpMyAdmin (database `sintauni_sintapp`):

1. Tab **Export** → **Go**: cadangkan database terlebih dulu.
2. Tab **Import** → pilih `database/install-hosting-sintauni_sintapp.sql` → **Go**.
   Berkas tunggal ini sudah berisi reset tabel, skema, `seed.sql`, dan
   `seed-cutover.sql`.
3. Tab **SQL** → jalankan `database/99-verify-hosting.sql`. Semua baris harus
   menunjukkan `ada_primary_key = 1` dan `ada_auto_increment = 1`, serta
   bagian kedua mengembalikan 0 baris.
4. Uji kirim bimbingan sebagai mahasiswa.

Bila impor terpisah lebih disukai, urutannya: `database/00-reset-hosting.sql`,
lalu `schema.sql`, `seed.sql`, dan `seed-cutover.sql`.

Bila data hosting ternyata dibutuhkan, jangan pakai prosedur ini. Export
database lokal yang sudah normal (struktur + data) dan import ke hosting
setelah tabel lama dihapus.

## Ringkasan Data Master

| Data Master | Jumlah |
|---|---:|
| Mahasiswa | 5 orang |
| Dosen | 6 orang |
| Kaprodi | 1 orang |
| Dekan | 1 orang |
| Admin | 1 orang |

Profil mahasiswa terhubung ke data mahasiswa (NIM unik). Profil dosen,
kaprodi, dan dekan terhubung ke data dosen (NIDN unik). Seluruh profil
memakai program studi pertama yang sudah ada pada master data; bila tabel
program studi masih kosong, berkas cutover membuat satu fakultas dan satu
program studi cadangan (kode `FTK`/`SI`) yang wajib disesuaikan namanya
dengan struktur akademik resmi.

## Data Master Akademik

`seed-cutover.sql` juga menyiapkan konfigurasi akademik awal berikut:

- Tahun akademik `2026/2027` aktif, dengan periode **Ganjil 2026/2027**
  aktif dan **Genap 2026/2027** nonaktif. Rentang tanggal pada kedua
  periode adalah konfigurasi awal dan wajib disesuaikan dengan kalender
  akademik resmi universitas sebelum operasional penuh.
- Pengaturan TA awal: target minimal bimbingan `8` sesi disetujui per
  dosen pembimbing dan maksimal `2` dosen pembimbing. Keduanya dapat
  dikelola administrator melalui menu Pengaturan Tugas Akhir.
- Komponen penilaian sidang tidak diisi bobot contoh. Administrator
  menambahkan komponen (nama, deskripsi, kelompok, bobot, status aktif)
  melalui menu Komponen Penilaian setelah bobot resmi universitas
  ditetapkan; format SQL contoh tersedia sebagai komentar di
  `seed-cutover.sql`.

## Kredensial Awal

Login mahasiswa menggunakan NIM atau email. Login dosen, kaprodi, dekan,
dan admin menggunakan email. NIDN is identitas akademik dosen dan bukan
identitas login.

| Role | Nama | Email | NIM / NIDN | Kata Sandi Awal |
|---|---|---|---|---|
| Mahasiswa | Ahmad Rizky Pratama | ahmad.rizky@alkhairiyah.ac.id | 2022010001 | `Ahmad#12345` |
| Mahasiswa | Siti Nurhaliza | siti.nurhaliza@alkhairiyah.ac.id | 2022010002 | `Siti#12345` |
| Mahasiswa | Muhammad Fajar Ramadhan | muhammad.fajar@alkhairiyah.ac.id | 2022010003 | `Muhammad#12345` |
| Mahasiswa | Dinda Ayu Lestari | dinda.ayu@alkhairiyah.ac.id | 2022010004 | `Dinda#12345` |
| Mahasiswa | Budi Santoso | budi.santoso@alkhairiyah.ac.id | 2022010005 | `Budi#12345` |
| Dosen | Rina Marlina | rina.marlina@alkhairiyah.ac.id | 10020001 | `Rina#12345` |
| Dosen | Andi Saputra | andi.saputra@alkhairiyah.ac.id | 10020002 | `Andi#12345` |
| Dosen | Dewi Anggraini | dewi.anggraini@alkhairiyah.ac.id | 10020003 | `Dewi#12345` |
| Dosen | Eko Prasetyo | eko.prasetyo@alkhairiyah.ac.id | 10020004 | `Eko#12345` |
| Dosen | Fitri Handayani | fitri.handayani@alkhairiyah.ac.id | 10020005 | `Fitri#12345` |
| Dosen | Ratna Sari | ratna.sari@alkhairiyah.ac.id | 10020006 | `Ratna#12345` |
| Kaprodi | Bambang Sutrisno | bambang.sutrisno@alkhairiyah.ac.id | 10020007 | `Bambang#12345` |
| Dekan | Sri Wahyuni | sri.wahyuni@alkhairiyah.ac.id | 10020008 | `Sri#12345` |
| Admin | Administrator SINTA | admin@alkhairiyah.ac.id | - | `Admin#12345` |

## Checklist Setelah Impor

- [ ] Ganti kata sandi seluruh akun di atas melalui **Profil Saya**.
- [ ] Sesuaikan fakultas dan program studi cadangan dengan struktur
      akademik resmi, lalu pindahkan profil bila perlu melalui master data.
- [ ] Sesuaikan tanggal tahun akademik 2026/2027 dan kedua periodenya
      dengan kalender akademik resmi, lalu aktifkan periode yang berjalan.
- [ ] Periksa kembali role setiap akun pada menu Pengguna.
- [ ] Pada database yang sebelumnya dipakai untuk demo, nonaktifkan atau
      hapus akun demo lama setelah data operasional terverifikasi.
- [ ] Pastikan `.env` production tidak memakai `APP_DEBUG=true`.
