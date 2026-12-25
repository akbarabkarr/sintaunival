-- =====================================================================
-- Migrasi 005 - Revisi, dokumen akhir, verifikasi, dan arsip digital.
-- Untuk instalasi yang sudah memakai schema.sql lama. Instalasi baru
-- cukup mengimpor schema.sql terbaru.
-- =====================================================================

SET NAMES utf8mb4;

-- Status penyelesaian TA terpisah dari status pengajuan judul.
ALTER TABLE pengajuan_judul
    ADD COLUMN status_penyelesaian VARCHAR(20) NOT NULL DEFAULT 'berjalan' AFTER status,
    ADD COLUMN selesai_at DATETIME NULL AFTER status_penyelesaian,
    ADD KEY idx_pengajuan_penyelesaian (status_penyelesaian);

-- Judul catatan revisi dan pembuatnya.
ALTER TABLE revisi
    ADD COLUMN judul VARCHAR(200) NOT NULL DEFAULT '' AFTER sidang_id,
    ADD COLUMN dibuat_oleh BIGINT UNSIGNED NULL AFTER catatan,
    ADD KEY idx_revisi_pembuat (dibuat_oleh),
    ADD CONSTRAINT fk_revisi_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;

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

-- Jejak verifikasi dokumen akhir.
ALTER TABLE dokumen_akhir
    ADD COLUMN catatan_verifikasi TEXT NULL AFTER status,
    ADD COLUMN diverifikasi_oleh BIGINT UNSIGNED NULL AFTER catatan_verifikasi,
    ADD COLUMN diverifikasi_at DATETIME NULL AFTER diverifikasi_oleh,
    ADD KEY idx_dokumen_akhir_verifikator (diverifikasi_oleh),
    ADD CONSTRAINT fk_dokumen_akhir_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Kategori arsip (mis. naskah, laporan, produk).
ALTER TABLE arsip_ta
    ADD COLUMN kategori VARCHAR(50) NULL AFTER nomor_arsip;

-- Nilai awal kebijakan dokumen dan revisi. Dapat diubah melalui menu
-- Pengaturan Tugas Akhir tanpa mengubah kode.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.revisi_maks_hari', '30', 'integer', 'tugas_akhir');
