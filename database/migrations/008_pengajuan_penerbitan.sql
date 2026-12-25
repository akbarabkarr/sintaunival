-- =====================================================================
-- Migrasi 008 - status penerbitan hasil persetujuan pengajuan judul
--
-- Status keputusan (status) dipisahkan dari status penerbitan:
-- hasil persetujuan beserta penetapan Dosen Pembimbing 1 dan 2 baru
-- dapat dilihat mahasiswa setelah diterbitkan oleh Kaprodi.
-- =====================================================================

ALTER TABLE pengajuan_judul
    ADD COLUMN diterbitkan_at DATETIME NULL AFTER diputuskan_oleh,
    ADD COLUMN diterbitkan_oleh BIGINT UNSIGNED NULL AFTER diterbitkan_at,
    ADD KEY idx_pengajuan_diterbitkan_oleh (diterbitkan_oleh),
    ADD CONSTRAINT fk_pengajuan_penerbit FOREIGN KEY (diterbitkan_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;
