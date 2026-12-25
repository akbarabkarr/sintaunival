-- =====================================================================
-- Migrasi 010 - deskripsi dan kelompok komponen penilaian sidang
-- Kolom tambahan bersifat opsional; bobot tetap diatur administrator
-- mengikuti ketentuan resmi universitas.
-- =====================================================================

ALTER TABLE komponen_penilaian
    ADD COLUMN deskripsi VARCHAR(255) NULL AFTER nama,
    ADD COLUMN kelompok VARCHAR(100) NULL AFTER deskripsi;
