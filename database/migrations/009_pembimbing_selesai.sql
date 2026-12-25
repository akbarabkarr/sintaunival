-- =====================================================================
-- Migrasi 009 - penyelesaian bimbingan per dosen pembimbing
--
-- Setiap baris pembimbing (Dospem 1 / Dospem 2 pada satu pengajuan)
-- menyimpan waktu dan identitas dosen yang menyatakan bimbingan
-- selesai. Status penyelesaian diturunkan dari kolom ini dan jumlah
-- sesi disetujui pada penugasan tersebut; tanpa status duplikat.
-- =====================================================================

ALTER TABLE pembimbing
    ADD COLUMN selesai_at DATETIME NULL AFTER dilepas_oleh,
    ADD COLUMN selesai_oleh BIGINT UNSIGNED NULL AFTER selesai_at,
    ADD KEY idx_pembimbing_penyelesai (selesai_oleh),
    ADD CONSTRAINT fk_pembimbing_penyelesai FOREIGN KEY (selesai_oleh) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;
