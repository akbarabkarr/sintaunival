-- =====================================================================
-- Migrasi 003 - Pengajuan judul, pembimbing, dan bimbingan
-- Jalankan sekali pada instalasi yang sudah memakai schema.sql lama.
-- Instalasi baru cukup mengimpor schema.sql terbaru; berkas ini tidak
-- perlu dijalankan karena kolom dan tabelnya sudah tersedia.
-- =====================================================================

SET NAMES utf8mb4;

-- Riwayat penugasan pembimbing: satu pengajuan dapat memiliki lebih dari
-- satu baris untuk urutan yang sama sepanjang hanya satu yang berstatus
-- 'aktif'. Keunikan penugasan aktif diperiksa aplikasi.
ALTER TABLE pembimbing
    DROP INDEX uq_pembimbing_dosen,
    DROP INDEX uq_pembimbing_urutan,
    ADD COLUMN catatan         VARCHAR(255)    NULL AFTER status,
    ADD COLUMN ditetapkan_oleh BIGINT UNSIGNED NULL AFTER ditetapkan_at,
    ADD COLUMN dilepas_at      DATETIME        NULL AFTER ditetapkan_oleh,
    ADD COLUMN dilepas_oleh    BIGINT UNSIGNED NULL AFTER dilepas_at,
    ADD KEY idx_pembimbing_pengajuan (pengajuan_judul_id, status, urutan),
    ADD KEY idx_pembimbing_penetap (ditetapkan_oleh),
    ADD KEY idx_pembimbing_pelepas (dilepas_oleh),
    ADD CONSTRAINT fk_pembimbing_penetap FOREIGN KEY (ditetapkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_pembimbing_pelepas FOREIGN KEY (dilepas_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Tanggapan dosen dan jejak verifikasi bimbingan.
ALTER TABLE bimbingan
    ADD COLUMN tanggapan       TEXT            NULL AFTER catatan,
    ADD COLUMN ditanggapi_oleh BIGINT UNSIGNED NULL AFTER status,
    ADD COLUMN ditanggapi_at   DATETIME        NULL AFTER ditanggapi_oleh,
    ADD KEY idx_bimbingan_penanggap (ditanggapi_oleh),
    ADD CONSTRAINT fk_bimbingan_penanggap FOREIGN KEY (ditanggapi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;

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

-- Nilai awal kebijakan tugas akhir. Dapat diubah melalui menu
-- Pengaturan Tugas Akhir tanpa mengubah kode.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.min_bimbingan', '8', 'integer', 'tugas_akhir'),
    ('ta.maks_pembimbing', '2', 'integer', 'tugas_akhir');
