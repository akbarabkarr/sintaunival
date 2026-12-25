-- =====================================================================
-- SINTA WEB - instalasi lengkap database hosting
-- Universitas Al-Khairiyah
--
-- Database tujuan : sintauni_sintapp
-- Isi berkas     : reset tabel + skema + seed dasar + seed cutover
--
-- CARA PAKAI (phpMyAdmin):
--   1. Pilih database sintauni_sintapp di panel kiri.
--   2. Tab Export -> Go untuk mencadangkan data lama.
--   3. Tab Import -> pilih berkas ini -> Go.
--   4. Selesai. Login dengan akun cutover (lihat CUTOVER.md).
--
-- PERINGATAN: berkas ini MENGHAPUS seluruh tabel pada database
-- sintauni_sintapp sebelum membuat ulang. Data lama akan hilang.
-- =====================================================================

SET NAMES utf8mb4;
SET SQL_MODE = '';
USE `sintauni_sintapp`;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- BAGIAN 1. Hapus tabel lama agar PRIMARY KEY dan AUTO_INCREMENT
-- benar-benar dibuat ulang oleh skema di bawah.
-- ---------------------------------------------------------------------
DROP VIEW IF EXISTS v_nilai_sidang;
DROP TABLE IF EXISTS dokumen_persyaratan;
DROP TABLE IF EXISTS dokumen_revisi;
DROP TABLE IF EXISTS revisi_verifikasi;
DROP TABLE IF EXISTS revisi_catatan;
DROP TABLE IF EXISTS revisi;
DROP TABLE IF EXISTS penilaian;
DROP TABLE IF EXISTS penguji;
DROP TABLE IF EXISTS sidang;
DROP TABLE IF EXISTS dokumen_akhir;
DROP TABLE IF EXISTS arsip_ta;
DROP TABLE IF EXISTS dokumen_bimbingan;
DROP TABLE IF EXISTS bimbingan;
DROP TABLE IF EXISTS dokumen_pengajuan;
DROP TABLE IF EXISTS tanggapan_pengajuan;
DROP TABLE IF EXISTS pembimbing;
DROP TABLE IF EXISTS pengajuan_judul;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS dosen;
DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS periode_akademik;
DROP TABLE IF EXISTS tahun_akademik;
DROP TABLE IF EXISTS program_studi;
DROP TABLE IF EXISTS fakultas;
DROP TABLE IF EXISTS komponen_penilaian;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS roles;
-- ---------------------------------------------------------------------
-- BAGIAN 2. Skema tabel (MySQL 8, InnoDB, utf8mb4)
-- ---------------------------------------------------------------------
-- =====================================================================
-- SINTA WEB - Sistem Informasi Tugas Akhir
-- Universitas Al-Khairiyah
--
-- Skema database MySQL 8 (InnoDB, utf8mb4).
-- Seluruh tabel memakai primary key, foreign key, indeks, dan normalisasi.
-- Nilai kebijakan akademik (bobot penilaian, jenis sidang, jenjang) tidak
-- ditanam di dalam kode agar dapat ditetapkan oleh universitas.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Role dan pengguna
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(50)     NOT NULL,
    slug        VARCHAR(50)     NOT NULL,
    deskripsi   VARCHAR(255)    NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_slug (slug),
    UNIQUE KEY uq_roles_nama (nama)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama          VARCHAR(100)    NOT NULL,
    email         VARCHAR(150)    NOT NULL,
    password      VARCHAR(255)    NOT NULL,
    is_active     TINYINT(1)      NOT NULL DEFAULT 1,
    last_login_at DATETIME        NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_active (is_active)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id     BIGINT UNSIGNED NOT NULL,
    role_id     BIGINT UNSIGNED NOT NULL,
    assigned_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    KEY idx_user_roles_role (role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Struktur akademik
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fakultas (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode       VARCHAR(20)     NOT NULL,
    nama       VARCHAR(150)    NOT NULL,
    is_active  TINYINT(1)      NOT NULL DEFAULT 1,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fakultas_kode (kode),
    KEY idx_fakultas_active (is_active)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS program_studi (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fakultas_id BIGINT UNSIGNED NOT NULL,
    kode        VARCHAR(20)     NOT NULL,
    nama        VARCHAR(150)    NOT NULL,
    jenjang     VARCHAR(10)     NOT NULL,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_program_studi_kode (kode),
    KEY idx_program_studi_fakultas (fakultas_id),
    KEY idx_program_studi_active (is_active),
    CONSTRAINT fk_program_studi_fakultas FOREIGN KEY (fakultas_id) REFERENCES fakultas (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tahun_akademik (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode            VARCHAR(15)     NOT NULL,
    tanggal_mulai   DATE            NOT NULL,
    tanggal_selesai DATE            NOT NULL,
    is_active       TINYINT(1)      NOT NULL DEFAULT 0,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tahun_akademik_kode (kode),
    KEY idx_tahun_akademik_active (is_active)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS periode_akademik (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tahun_akademik_id BIGINT UNSIGNED NOT NULL,
    nama              VARCHAR(50)     NOT NULL,
    jenis             VARCHAR(20)     NOT NULL,
    tanggal_mulai     DATE            NOT NULL,
    tanggal_selesai   DATE            NOT NULL,
    is_active         TINYINT(1)      NOT NULL DEFAULT 0,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_periode_akademik_nama (tahun_akademik_id, nama),
    KEY idx_periode_akademik_active (is_active),
    KEY idx_periode_akademik_tanggal (tanggal_mulai, tanggal_selesai),
    CONSTRAINT fk_periode_akademik_tahun FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Profil mahasiswa dan dosen
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mahasiswa (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          BIGINT UNSIGNED NOT NULL,
    program_studi_id BIGINT UNSIGNED NOT NULL,
    nim              VARCHAR(20)     NOT NULL,
    angkatan         SMALLINT UNSIGNED NOT NULL,
    no_hp            VARCHAR(20)     NULL,
    alamat           TEXT            NULL,
    status           VARCHAR(20)     NOT NULL DEFAULT 'aktif',
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mahasiswa_user (user_id),
    UNIQUE KEY uq_mahasiswa_nim (nim),
    KEY idx_mahasiswa_prodi (program_studi_id),
    KEY idx_mahasiswa_angkatan (angkatan),
    KEY idx_mahasiswa_status (status),
    CONSTRAINT fk_mahasiswa_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_mahasiswa_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dosen (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           BIGINT UNSIGNED NOT NULL,
    program_studi_id  BIGINT UNSIGNED NOT NULL,
    nidn              VARCHAR(20)     NULL,
    jabatan_akademik  VARCHAR(50)     NULL,
    is_active         TINYINT(1)      NOT NULL DEFAULT 1,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dosen_user (user_id),
    UNIQUE KEY uq_dosen_nidn (nidn),
    KEY idx_dosen_prodi (program_studi_id),
    KEY idx_dosen_active (is_active),
    CONSTRAINT fk_dosen_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_dosen_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Pengajuan judul dan pembimbing
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengajuan_judul (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    mahasiswa_id        BIGINT UNSIGNED NOT NULL,
    periode_akademik_id BIGINT UNSIGNED NOT NULL,
    judul               VARCHAR(255)    NOT NULL,
    judul_en            VARCHAR(255)    NULL,
    abstrak             TEXT            NULL,
    topik               VARCHAR(100)    NULL,
    topik_en            VARCHAR(100)    NULL,
    status              VARCHAR(20)     NOT NULL DEFAULT 'draft',
    status_penyelesaian VARCHAR(20)     NOT NULL DEFAULT 'berjalan',
    selesai_at          DATETIME        NULL,
    catatan             TEXT            NULL,
    diajukan_at         DATETIME        NULL,
    diputuskan_at       DATETIME        NULL,
    diputuskan_oleh     BIGINT UNSIGNED NULL,
    diterbitkan_at      DATETIME        NULL,
    diterbitkan_oleh    BIGINT UNSIGNED NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pengajuan_mahasiswa (mahasiswa_id, status),
    KEY idx_pengajuan_periode (periode_akademik_id),
    KEY idx_pengajuan_status (status),
    KEY idx_pengajuan_penyelesaian (status_penyelesaian),
    KEY idx_pengajuan_diputuskan_oleh (diputuskan_oleh),
    KEY idx_pengajuan_diterbitkan_oleh (diterbitkan_oleh),
    CONSTRAINT fk_pengajuan_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pengajuan_periode FOREIGN KEY (periode_akademik_id) REFERENCES periode_akademik (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pengajuan_penentu FOREIGN KEY (diputuskan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_pengajuan_penerbit FOREIGN KEY (diterbitkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pembimbing (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id BIGINT UNSIGNED NOT NULL,
    dosen_id           BIGINT UNSIGNED NOT NULL,
    urutan             TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status             VARCHAR(20)     NOT NULL DEFAULT 'aktif',
    catatan            VARCHAR(255)    NULL,
    ditetapkan_at      DATETIME        NULL,
    ditetapkan_oleh    BIGINT UNSIGNED NULL,
    dilepas_at         DATETIME        NULL,
    dilepas_oleh       BIGINT UNSIGNED NULL,
    selesai_at         DATETIME        NULL,
    selesai_oleh       BIGINT UNSIGNED NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pembimbing_pengajuan (pengajuan_judul_id, status, urutan),
    KEY idx_pembimbing_dosen (dosen_id),
    KEY idx_pembimbing_status (status),
    KEY idx_pembimbing_penetap (ditetapkan_oleh),
    KEY idx_pembimbing_pelepas (dilepas_oleh),
    KEY idx_pembimbing_penyelesai (selesai_oleh),
    CONSTRAINT fk_pembimbing_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pembimbing_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pembimbing_penetap FOREIGN KEY (ditetapkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_pembimbing_pelepas FOREIGN KEY (dilepas_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_pembimbing_penyelesai FOREIGN KEY (selesai_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Aktivitas bimbingan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bimbingan (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pembimbing_id    BIGINT UNSIGNED NOT NULL,
    tanggal          DATE            NOT NULL,
    topik            VARCHAR(200)    NOT NULL,
    catatan          TEXT            NULL,
    tanggapan        TEXT            NULL,
    status           VARCHAR(20)     NOT NULL DEFAULT 'diajukan',
    ditanggapi_oleh  BIGINT UNSIGNED NULL,
    ditanggapi_at    DATETIME        NULL,
    diverifikasi_at  DATETIME        NULL,
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bimbingan_pembimbing (pembimbing_id, tanggal),
    KEY idx_bimbingan_status (status),
    KEY idx_bimbingan_penanggap (ditanggapi_oleh),
    CONSTRAINT fk_bimbingan_pembimbing FOREIGN KEY (pembimbing_id) REFERENCES pembimbing (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bimbingan_penanggap FOREIGN KEY (ditanggapi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Dokumen pendukung pengajuan judul dan sesi bimbingan.
CREATE TABLE IF NOT EXISTS dokumen_pengajuan (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id BIGINT UNSIGNED NOT NULL,
    nama_asli          VARCHAR(255)    NOT NULL,
    path               VARCHAR(255)    NOT NULL,
    mime_type          VARCHAR(100)    NULL,
    ukuran             BIGINT UNSIGNED NULL,
    diunggah_oleh      BIGINT UNSIGNED NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dokumen_pengajuan (pengajuan_judul_id),
    KEY idx_dokumen_pengajuan_pengunggah (diunggah_oleh),
    CONSTRAINT fk_dokumen_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_pengajuan_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dokumen_bimbingan (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bimbingan_id  BIGINT UNSIGNED NOT NULL,
    nama_asli     VARCHAR(255)    NOT NULL,
    path          VARCHAR(255)    NOT NULL,
    mime_type     VARCHAR(100)    NULL,
    ukuran        BIGINT UNSIGNED NULL,
    diunggah_oleh BIGINT UNSIGNED NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dokumen_bimbingan (bimbingan_id),
    KEY idx_dokumen_bimbingan_pengunggah (diunggah_oleh),
    CONSTRAINT fk_dokumen_bimbingan FOREIGN KEY (bimbingan_id) REFERENCES bimbingan (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_bimbingan_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Dokumen persyaratan pendaftaran sidang.
CREATE TABLE IF NOT EXISTS dokumen_persyaratan (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sidang_id     BIGINT UNSIGNED NOT NULL,
    nama_asli     VARCHAR(255) NOT NULL,
    path          VARCHAR(255) NOT NULL,
    mime_type     VARCHAR(100) NULL,
    ukuran        BIGINT UNSIGNED NULL,
    diunggah_oleh BIGINT UNSIGNED NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dokumen_persyaratan (sidang_id),
    KEY idx_dokumen_persyaratan_pengunggah (diunggah_oleh),
    CONSTRAINT fk_dokumen_persyaratan FOREIGN KEY (sidang_id) REFERENCES sidang (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_persyaratan_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Tanggapan dosen/verifikator terhadap pengajuan judul.
CREATE TABLE IF NOT EXISTS tanggapan_pengajuan (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id BIGINT UNSIGNED NOT NULL,
    user_id            BIGINT UNSIGNED NULL,
    isi                TEXT            NOT NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tanggapan_pengajuan (pengajuan_judul_id, created_at),
    KEY idx_tanggapan_user (user_id),
    CONSTRAINT fk_tanggapan_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tanggapan_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Sidang dan penguji
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sidang (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id  BIGINT UNSIGNED NOT NULL,
    periode_akademik_id BIGINT UNSIGNED NOT NULL,
    jenis               VARCHAR(50)     NULL,
    tanggal             DATETIME        NULL,
    ruang               VARCHAR(100)    NULL,
    status              VARCHAR(20)     NOT NULL DEFAULT 'didaftarkan',
    catatan             TEXT            NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sidang_pengajuan (pengajuan_judul_id),
    KEY idx_sidang_periode (periode_akademik_id),
    KEY idx_sidang_status (status),
    KEY idx_sidang_tanggal (tanggal),
    CONSTRAINT fk_sidang_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_sidang_periode FOREIGN KEY (periode_akademik_id) REFERENCES periode_akademik (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penguji (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sidang_id  BIGINT UNSIGNED NOT NULL,
    dosen_id   BIGINT UNSIGNED NOT NULL,
    urutan     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status     VARCHAR(20) NOT NULL DEFAULT 'aktif',
    catatan    VARCHAR(255) NULL,
    ditetapkan_at DATETIME NULL,
    ditetapkan_oleh BIGINT UNSIGNED NULL,
    dilepas_at DATETIME NULL,
    dilepas_oleh BIGINT UNSIGNED NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_penguji_pengajuan (sidang_id, status, urutan),
    KEY idx_penguji_penetap (ditetapkan_oleh),
    KEY idx_penguji_pelepas (dilepas_oleh),
    KEY idx_penguji_dosen (dosen_id),
    CONSTRAINT fk_penguji_sidang FOREIGN KEY (sidang_id) REFERENCES sidang (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penguji_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_penguji_penetap FOREIGN KEY (ditetapkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_penguji_pelepas FOREIGN KEY (dilepas_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Penilaian
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS komponen_penilaian (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama       VARCHAR(100)    NOT NULL,
    deskripsi  VARCHAR(255)    NULL,
    kelompok   VARCHAR(100)    NULL,
    bobot      DECIMAL(5, 2)   NOT NULL,
    is_active  TINYINT(1)      NOT NULL DEFAULT 1,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_komponen_penilaian_nama (nama),
    KEY idx_komponen_penilaian_active (is_active)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penilaian (
    id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sidang_id              BIGINT UNSIGNED NOT NULL,
    dosen_id               BIGINT UNSIGNED NOT NULL,
    komponen_penilaian_id  BIGINT UNSIGNED NOT NULL,
    nilai                  DECIMAL(5, 2)   NOT NULL,
    catatan                VARCHAR(255)    NULL,
    dinilai_at             DATETIME        NULL,
    created_at             DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_penilaian_unik (sidang_id, dosen_id, komponen_penilaian_id),
    KEY idx_penilaian_dosen (dosen_id),
    KEY idx_penilaian_komponen (komponen_penilaian_id),
    CONSTRAINT fk_penilaian_sidang FOREIGN KEY (sidang_id) REFERENCES sidang (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penilaian_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_penilaian_komponen FOREIGN KEY (komponen_penilaian_id) REFERENCES komponen_penilaian (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Revisi, dokumen akhir, dan arsip
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS revisi (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sidang_id         BIGINT UNSIGNED NOT NULL,
    judul             VARCHAR(200)    NOT NULL,
    catatan           TEXT            NOT NULL,
    dibuat_oleh       BIGINT UNSIGNED NULL,
    batas_waktu       DATE            NULL,
    status            VARCHAR(20)     NOT NULL DEFAULT 'terbuka',
    diverifikasi_oleh BIGINT UNSIGNED NULL,
    diverifikasi_at   DATETIME        NULL,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_revisi_sidang (sidang_id, status),
    KEY idx_revisi_pembuat (dibuat_oleh),
    KEY idx_revisi_verifikator (diverifikasi_oleh),
    CONSTRAINT fk_revisi_sidang FOREIGN KEY (sidang_id) REFERENCES sidang (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_revisi_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_revisi_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Catatan diskusi dan riwayat perubahan pada sebuah revisi.
CREATE TABLE IF NOT EXISTS revisi_catatan (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    revisi_id  BIGINT UNSIGNED NOT NULL,
    user_id    BIGINT UNSIGNED NULL,
    tipe       VARCHAR(20)     NOT NULL DEFAULT 'catatan',
    isi        TEXT            NOT NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_revisi_catatan (revisi_id, created_at),
    KEY idx_revisi_catatan_user (user_id),
    CONSTRAINT fk_revisi_catatan_revisi FOREIGN KEY (revisi_id) REFERENCES revisi (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_revisi_catatan_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Dokumen revisi yang diunggah mahasiswa beserta versinya.
CREATE TABLE IF NOT EXISTS dokumen_revisi (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    revisi_id          BIGINT UNSIGNED NOT NULL,
    nama_asli          VARCHAR(255)    NOT NULL,
    path               VARCHAR(255)    NOT NULL,
    mime_type          VARCHAR(100)    NULL,
    ukuran             BIGINT UNSIGNED NULL,
    versi              SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    status             VARCHAR(20)     NOT NULL DEFAULT 'menunggu',
    catatan_verifikasi TEXT            NULL,
    diverifikasi_oleh  BIGINT UNSIGNED NULL,
    diverifikasi_at    DATETIME        NULL,
    diunggah_oleh      BIGINT UNSIGNED NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dokumen_revisi (revisi_id, versi),
    KEY idx_dokumen_revisi_status (status),
    KEY idx_dokumen_revisi_pengunggah (diunggah_oleh),
    KEY idx_dokumen_revisi_verifikator (diverifikasi_oleh),
    CONSTRAINT fk_dokumen_revisi_revisi FOREIGN KEY (revisi_id) REFERENCES revisi (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_revisi_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_revisi_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Persetujuan revisi per dosen pembimbing/penguji.
CREATE TABLE IF NOT EXISTS revisi_verifikasi (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    revisi_id  BIGINT UNSIGNED NOT NULL,
    dosen_id   BIGINT UNSIGNED NOT NULL,
    status     VARCHAR(20)     NOT NULL DEFAULT 'menunggu',
    catatan    TEXT            NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_revisi_verifikasi (revisi_id, dosen_id),
    KEY idx_revisi_verifikasi_status (status),
    KEY idx_revisi_verifikasi_dosen (dosen_id),
    CONSTRAINT fk_revisi_verifikasi_revisi FOREIGN KEY (revisi_id) REFERENCES revisi (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_revisi_verifikasi_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dokumen_akhir (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id BIGINT UNSIGNED NOT NULL,
    jenis              VARCHAR(50)     NOT NULL,
    nama_asli          VARCHAR(255)    NOT NULL,
    path               VARCHAR(255)    NOT NULL,
    mime_type          VARCHAR(100)    NULL,
    ukuran             BIGINT UNSIGNED NULL,
    versi              SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    status             VARCHAR(20)     NOT NULL DEFAULT 'draft',
    catatan_verifikasi TEXT            NULL,
    diverifikasi_oleh  BIGINT UNSIGNED NULL,
    diverifikasi_at    DATETIME        NULL,
    diunggah_oleh      BIGINT UNSIGNED NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dokumen_akhir_pengajuan (pengajuan_judul_id, jenis),
    KEY idx_dokumen_akhir_status (status),
    KEY idx_dokumen_akhir_pengunggah (diunggah_oleh),
    KEY idx_dokumen_akhir_verifikator (diverifikasi_oleh),
    CONSTRAINT fk_dokumen_akhir_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_akhir_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_dokumen_akhir_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS arsip_ta (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_judul_id  BIGINT UNSIGNED NOT NULL,
    dokumen_akhir_id    BIGINT UNSIGNED NULL,
    nomor_arsip         VARCHAR(50)     NOT NULL,
    kategori            VARCHAR(50)     NULL,
    tanggal_arsip       DATE            NOT NULL,
    lokasi_penyimpanan  VARCHAR(150)    NULL,
    keterangan          TEXT            NULL,
    diarsipkan_oleh     BIGINT UNSIGNED NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_arsip_pengajuan (pengajuan_judul_id),
    UNIQUE KEY uq_arsip_nomor (nomor_arsip),
    KEY idx_arsip_tanggal (tanggal_arsip),
    KEY idx_arsip_dokumen (dokumen_akhir_id),
    KEY idx_arsip_pengarsip (diarsipkan_oleh),
    CONSTRAINT fk_arsip_pengajuan FOREIGN KEY (pengajuan_judul_id) REFERENCES pengajuan_judul (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_arsip_dokumen FOREIGN KEY (dokumen_akhir_id) REFERENCES dokumen_akhir (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_arsip_pengarsip FOREIGN KEY (diarsipkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. Notifikasi, log aktivitas, dan pengaturan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifikasi (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    judul      VARCHAR(150)    NOT NULL,
    pesan      TEXT            NOT NULL,
    tipe       VARCHAR(30)     NOT NULL DEFAULT 'info',
    tautan     VARCHAR(255)    NULL,
    dibaca_at  DATETIME        NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifikasi_user (user_id, dibaca_at),
    KEY idx_notifikasi_created (created_at),
    CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS log_aktivitas (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NULL,
    aksi        VARCHAR(50)     NOT NULL,
    entitas     VARCHAR(50)     NULL,
    entitas_id  BIGINT UNSIGNED NULL,
    deskripsi   TEXT            NULL,
    ip_address  VARCHAR(45)     NULL,
    user_agent  VARCHAR(255)    NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_user (user_id, created_at),
    KEY idx_log_entitas (entitas, entitas_id),
    KEY idx_log_created (created_at),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengaturan (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kunci      VARCHAR(100)    NOT NULL,
    nilai      TEXT            NULL,
    tipe       VARCHAR(20)     NOT NULL DEFAULT 'string',
    grup       VARCHAR(50)     NULL,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pengaturan_kunci (kunci),
    KEY idx_pengaturan_grup (grup)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 10. View turunan: nilai tertimbang per sidang
-- Nilai dihitung dari komponen penilaian yang bobotnya diatur admin.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_nilai_sidang AS
SELECT
    s.id                        AS sidang_id,
    s.pengajuan_judul_id        AS pengajuan_judul_id,
    COUNT(pn.id)                AS jumlah_penilaian,
    ROUND(
        SUM(pn.nilai * kp.bobot) / NULLIF(SUM(kp.bobot), 0),
        2
    )                           AS nilai_tertimbang
FROM sidang s
LEFT JOIN penilaian pn ON pn.sidang_id = s.id
LEFT JOIN komponen_penilaian kp ON kp.id = pn.komponen_penilaian_id
GROUP BY s.id, s.pengajuan_judul_id;

-- ---------------------------------------------------------------------
-- BAGIAN 3. Seed dasar: role, admin, pengaturan TA
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
-- =====================================================================
-- SINTA WEB - data awal
--
-- Hanya berisi role dasar dan satu akun administrator.
-- Data fakultas, program studi, tahun akademik, periode, serta komponen
-- penilaian sengaja tidak diisi karena ditetapkan oleh universitas.
-- =====================================================================

INSERT IGNORE INTO roles (nama, slug, deskripsi) VALUES
    ('Administrator', 'admin', 'Pengelola data master, akun, dan konfigurasi sistem.'),
    ('Mahasiswa', 'mahasiswa', 'Pengguna yang menempuh tugas akhir.'),
    ('Dosen', 'dosen', 'Dosen pembimbing dan/atau dosen penguji.'),
    ('Kepala Program Studi', 'kaprodi', 'Dosen yang memimpin program studi dan memverifikasi proses tugas akhir.'),
    ('Dekan', 'dekan', 'Dosen yang memimpin fakultas dan menyetujui kebijakan akademik.');

-- Kata sandi awal: Admin#12345
-- WAJIB diganti setelah instalasi. Buat hash baru dengan:
--   php bin/hash-password.php "KataSandiBaru"
INSERT IGNORE INTO users (nama, email, password, is_active)
VALUES (
    'Administrator SINTA',
    'admin@alkhairiyah.ac.id',
    '$2y$10$riFN18aFQNydwScIbpPJnOhiPdnatuXVYwvXQmrbU.myUHX/2kKCu',
    1
);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
INNER JOIN roles r ON r.slug = 'admin'
WHERE u.email = 'admin@alkhairiyah.ac.id';

-- Kebijakan tugas akhir dapat diubah melalui menu Pengaturan Tugas Akhir.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.min_bimbingan', '8', 'integer', 'tugas_akhir'),
    ('ta.maks_pembimbing', '2', 'integer', 'tugas_akhir');

-- ---------------------------------------------------------------------
-- BAGIAN 4. Seed cutover: data akademik dan akun operasional
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
-- =====================================================================
-- SINTA WEB - data awal cutover (operasional)
--
-- Prasyarat: database/schema.sql dan database/seed.sql sudah diimpor
-- (seed.sql menyediakan role dan akun administrator awal dengan email
-- yang sama dengan baris admin di berkas ini, sehingga tidak digandakan).
-- Berkas ini hanya memakai INSERT IGNORE berdasarkan email, NIM, dan
-- NIDN yang unik; aman dijalankan ulang dan tidak menghapus data lain.
-- Profil memakai program studi pertama yang sudah ada pada master data;
-- fakultas/program studi cadangan hanya dibuat bila tabel masih kosong.
--
-- Setelah impor, sesuaikan nama/kode fakultas dan program studi cadangan
-- dengan struktur akademik resmi sebelum digunakan.
--
-- Kredensial awal (WAJIB diganti setelah login pertama):
-- Role      Nama                    Email                              NIM/NIDN     Kata sandi
-- Mahasiswa Ahmad Rizky Pratama     ahmad.rizky@alkhairiyah.ac.id      2022010001   Ahmad#12345
-- Mahasiswa Siti Nurhaliza          siti.nurhaliza@alkhairiyah.ac.id   2022010002   Siti#12345
-- Mahasiswa Muhammad Fajar Ramadhan muhammad.fajar@alkhairiyah.ac.id  2022010003   Muhammad#12345
-- Mahasiswa Dinda Ayu Lestari       dinda.ayu@alkhairiyah.ac.id        2022010004   Dinda#12345
-- Mahasiswa Budi Santoso            budi.santoso@alkhairiyah.ac.id     2022010005   Budi#12345
-- Dosen     Rina Marlina            rina.marlina@alkhairiyah.ac.id     10020001     Rina#12345
-- Dosen     Andi Saputra            andi.saputra@alkhairiyah.ac.id     10020002     Andi#12345
-- Dosen     Dewi Anggraini          dewi.anggraini@alkhairiyah.ac.id   10020003     Dewi#12345
-- Dosen     Eko Prasetyo            eko.prasetyo@alkhairiyah.ac.id     10020004     Eko#12345
-- Dosen     Fitri Handayani         fitri.handayani@alkhairiyah.ac.id  10020005     Fitri#12345
-- Dosen     Ratna Sari              ratna.sari@alkhairiyah.ac.id       10020006     Ratna#12345
-- Kaprodi   Bambang Sutrisno        bambang.sutrisno@alkhairiyah.ac.id 10020007     Bambang#12345
-- Dekan     Sri Wahyuni             sri.wahyuni@alkhairiyah.ac.id      10020008     Sri#12345
-- Admin     Administrator SINTA     admin@alkhairiyah.ac.id            -            Admin#12345
-- =====================================================================

INSERT IGNORE INTO roles (nama, slug, deskripsi) VALUES
    ('Administrator', 'admin', 'Pengelola data master, akun, dan konfigurasi sistem.'),
    ('Mahasiswa', 'mahasiswa', 'Pengguna yang menempuh tugas akhir.'),
    ('Dosen', 'dosen', 'Dosen pembimbing dan/atau dosen penguji.'),
    ('Kepala Program Studi', 'kaprodi', 'Dosen yang memimpin program studi dan memverifikasi proses tugas akhir.'),
    ('Dekan', 'dekan', 'Dosen yang memimpin fakultas dan menyetujui kebijakan akademik.');

-- Struktur akademik cadangan, hanya dibuat bila belum ada program studi.
INSERT IGNORE INTO fakultas (kode, nama, is_active) VALUES
    ('FTK', 'Fakultas Teknik', 1);

INSERT IGNORE INTO program_studi (fakultas_id, kode, nama, jenjang, is_active)
SELECT f.id, 'SI', 'Program Studi Sistem Informasi', 'S1', 1
FROM fakultas f
WHERE f.kode = 'FTK'
  AND NOT EXISTS (SELECT 1 FROM program_studi);

-- Tahun akademik 2026 dan periode semester. Rentang tanggal berikut adalah
-- konfigurasi awal dan WAJIB disesuaikan dengan kalender akademik resmi
-- universitas sebelum operasional penuh. Periode ganjil aktif; genap dibuat
-- nonaktif sampai administrator mengaktifkannya.
INSERT IGNORE INTO tahun_akademik (kode, tanggal_mulai, tanggal_selesai, is_active) VALUES
    ('2026/2027', '2026-01-01', '2026-12-31', 1);

INSERT IGNORE INTO periode_akademik (tahun_akademik_id, nama, jenis, tanggal_mulai, tanggal_selesai, is_active)
SELECT id, 'Ganjil 2026/2027', 'ganjil', '2026-01-01', '2026-06-30', 1
FROM tahun_akademik WHERE kode = '2026/2027';

INSERT IGNORE INTO periode_akademik (tahun_akademik_id, nama, jenis, tanggal_mulai, tanggal_selesai, is_active)
SELECT id, 'Genap 2026/2027', 'genap', '2026-07-01', '2026-12-31', 0
FROM tahun_akademik WHERE kode = '2026/2027';

-- Pengaturan tugas akhir awal yang dikelola administrator.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.min_bimbingan', '8', 'integer', 'tugas_akhir'),
    ('ta.maks_pembimbing', '2', 'integer', 'tugas_akhir');

-- Hash dibuat dengan php bin/hash-password.php "<kata sandi>".
INSERT IGNORE INTO users (nama, email, password, is_active) VALUES
    ('Ahmad Rizky Pratama', 'ahmad.rizky@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$OTZFMXlHdVBrdDZlTFE2dg$4qFISn0DQuRN7zESn2tC2zCEKZAcBKJkgskVk3OSy+M', 1),
    ('Siti Nurhaliza', 'siti.nurhaliza@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$VlVaNGhOUW82a3hCQkdxQg$Y48G7aE6HOoO1SWcbSLYCnmFyQDQdEESmgzqiknOYik', 1),
    ('Muhammad Fajar Ramadhan', 'muhammad.fajar@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$NXdVZm9za2xELzYwSHZldg$XwU84OaRwX10juCerp1ZmTpq2+vxvcwLYckc0UELxgU', 1),
    ('Dinda Ayu Lestari', 'dinda.ayu@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$emRNRXFFN0UwaVlBWWx5VA$0hTRZob78mSlZle63IHLKuDgIi9Lzbsy1or9Nrg2gdA', 1),
    ('Budi Santoso', 'budi.santoso@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$U3FvR0t5UW84bXZXYy5VYg$Rj0+cXG+MXfTUi/xHpcc6CGvSQOlvcwJKdFiH5wmxi4', 1),
    ('Rina Marlina', 'rina.marlina@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$aG9JQ2kyWlVUck05QlY5VQ$fWqvwxSk8XWFV0gieNlYBSYQkQ6uW1ceGcS+qVEM0VY', 1),
    ('Andi Saputra', 'andi.saputra@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$VlBGZVBoNS5wLlJnUW9Mag$/wG+ju9awVUhdwYfxWo8jLwIx9b3HlKU9FoafYF8mpc', 1),
    ('Dewi Anggraini', 'dewi.anggraini@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$V2ROQ051d2RIcndxTnF5Rw$dLixw3wmrxiPsHLWl/vKDBZPgbCcaCpvEggpSLqRQp0', 1),
    ('Eko Prasetyo', 'eko.prasetyo@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$YkZXOUVRR09jZzJmeTNPLw$RpzIwAaHLEEOWMUcmjJlZH3+Mv5TYVdlMadJZ8wYZL4', 1),
    ('Fitri Handayani', 'fitri.handayani@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$R2IuU3VjSGFndDc1SFBIRQ$jWDGtfXqpdTd3cnNkrPYRGNrJZ1TMow3eDo855SqV9c', 1),
    ('Ratna Sari', 'ratna.sari@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$UUpxY0tTekE5SG1MWll0SQ$7QjhOF879Nml2ZDhTX8b43UH27V3dbsNVAH5xy9yxFE', 1),
    ('Bambang Sutrisno', 'bambang.sutrisno@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$d2I5dDAublp6SDR0T2FTeg$6UDgcqPi/YqL285Zqkg94TzTDDuyPItvhX++eC+v5ZA', 1),
    ('Sri Wahyuni', 'sri.wahyuni@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$QUEycGhrMDMzeDJBRnlFNw$ucPnMGpSwgiZCUgsNgLPAY2/B+XOwO/uFG6R5MuEVs0', 1),
    ('Administrator SINTA', 'admin@alkhairiyah.ac.id',
     '$2y$10$riFN18aFQNydwScIbpPJnOhiPdnatuXVYwvXQmrbU.myUHX/2kKCu', 1);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM (
    SELECT 'ahmad.rizky@alkhairiyah.ac.id' AS email, 'mahasiswa' AS slug
    UNION ALL SELECT 'siti.nurhaliza@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'muhammad.fajar@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'dinda.ayu@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'budi.santoso@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'rina.marlina@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'andi.saputra@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'dewi.anggraini@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'eko.prasetyo@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'fitri.handayani@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'ratna.sari@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'bambang.sutrisno@alkhairiyah.ac.id', 'kaprodi'
    UNION ALL SELECT 'sri.wahyuni@alkhairiyah.ac.id', 'dekan'
    UNION ALL SELECT 'admin@alkhairiyah.ac.id', 'admin'
) m
INNER JOIN users u ON u.email = m.email
INNER JOIN roles r ON r.slug = m.slug;

-- Profil mahasiswa pada program studi pertama yang tersedia.
INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010001', 2022, 'aktif'
FROM users u WHERE u.email = 'ahmad.rizky@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010002', 2022, 'aktif'
FROM users u WHERE u.email = 'siti.nurhaliza@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010003', 2023, 'aktif'
FROM users u WHERE u.email = 'muhammad.fajar@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010004', 2023, 'aktif'
FROM users u WHERE u.email = 'dinda.ayu@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010005', 2024, 'aktif'
FROM users u WHERE u.email = 'budi.santoso@alkhairiyah.ac.id';

-- Profil dosen, termasuk kaprodi dan dekan.
INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020001', 'Lektor', 1
FROM users u WHERE u.email = 'rina.marlina@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020002', 'Lektor', 1
FROM users u WHERE u.email = 'andi.saputra@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020003', 'Lektor', 1
FROM users u WHERE u.email = 'dewi.anggraini@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020004', 'Lektor', 1
FROM users u WHERE u.email = 'eko.prasetyo@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020005', 'Lektor', 1
FROM users u WHERE u.email = 'fitri.handayani@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020006', 'Lektor', 1
FROM users u WHERE u.email = 'ratna.sari@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020007', 'Kepala Program Studi', 1
FROM users u WHERE u.email = 'bambang.sutrisno@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020008', 'Dekan', 1
FROM users u WHERE u.email = 'sri.wahyuni@alkhairiyah.ac.id';

-- =====================================================================
-- Komponen penilaian sidang: sengaja TIDAK diisi bobot contoh karena
-- bobot dan rumus mengikuti ketentuan resmi universitas. Setelah
-- ketentuan resmi ditetapkan, administrator menambahkan komponen melalui
-- menu Komponen Penilaian, atau mengaktifkan contoh format berikut
-- dengan bobot resmi (total komponen aktif sebaiknya 100%):
--
-- INSERT IGNORE INTO komponen_penilaian (nama, deskripsi, kelompok, bobot, is_active) VALUES
--     ('Nama komponen', 'Deskripsi komponen', 'Kelompok penilaian', 0, 1);
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Selesai. Verifikasi struktur dengan database/99-verify-hosting.sql.
-- ---------------------------------------------------------------------