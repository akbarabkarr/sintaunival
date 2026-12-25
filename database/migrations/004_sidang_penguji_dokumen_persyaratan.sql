-- =====================================================================
-- Migrasi 004 - Pendaftaran sidang, penugasan penguji, dan dokumen
-- persyaratan sidang. Untuk instalasi yang sudah memakai schema.sql lama.
-- Instalasi baru cukup mengimpor schema.sql terbaru.
-- =====================================================================

SET NAMES utf8mb4;

-- Riwayat penugasan penguji: satu sidang dapat memiliki lebih dari satu
-- baris untuk urutan yang sama sepanjang hanya satu yang berstatus
-- 'aktif'. Keunikan penugasan aktif diperiksa aplikasi.
ALTER TABLE penguji
    DROP INDEX uq_penguji_dosen,
    DROP INDEX uq_penguji_urutan,
    ADD COLUMN status         VARCHAR(20) NOT NULL DEFAULT 'aktif',
    ADD COLUMN catatan        VARCHAR(255) NULL,
    ADD COLUMN ditetapkan_at DATETIME NULL,
    ADD COLUMN ditetapkan_oleh BIGINT UNSIGNED NULL,
    ADD COLUMN dilepas_at    DATETIME NULL,
    ADD COLUMN dilepas_oleh BIGINT UNSIGNED NULL,
    ADD KEY idx_penguji_pengajuan (sidang_id, status, urutan),
    ADD KEY idx_penguji_penetap (ditetapkan_oleh),
    ADD KEY idx_penguji_pelepas (dilepas_oleh),
    ADD CONSTRAINT fk_penguji_penetap FOREIGN KEY (ditetapkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_penguji_pelepas FOREIGN KEY (dilepas_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;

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
    CONSTRAINT fk_dokumen_persyaratan_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
