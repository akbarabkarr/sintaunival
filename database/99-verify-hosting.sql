-- =====================================================================
-- SINTA WEB - verifikasi struktur database hosting
--
-- Jalankan di phpMyAdmin pada database sintauni_sintapp (tab SQL).
-- Tidak mengubah data apa pun.
--
-- Bagian 1: setiap tabel wajib punya PRIMARY KEY dan kolom id
--           AUTO_INCREMENT. Baris dengan ada_primary_key = 0 atau
--           ada_auto_increment = 0 adalah penyebab error 500
--           "Field 'id' doesn't have a default value".
-- Bagian 2: kolom id tidak boleh 0 atau ganda.
-- =====================================================================

-- 1. Kelengkapan PRIMARY KEY dan AUTO_INCREMENT per tabel.
SELECT
    t.TABLE_NAME                              AS tabel,
    MAX(c.COLUMN_KEY = 'PRI')                 AS ada_primary_key,
    MAX(c.EXTRA LIKE '%auto_increment%')      AS ada_auto_increment
FROM information_schema.TABLES t
INNER JOIN information_schema.COLUMNS c
        ON c.TABLE_SCHEMA = t.TABLE_SCHEMA
       AND c.TABLE_NAME   = t.TABLE_NAME
WHERE t.TABLE_SCHEMA = DATABASE()
  AND t.TABLE_TYPE   = 'BASE TABLE'
  -- Tabel tanpa kolom id (mis. user_roles) memakai primary key gabungan.
  AND EXISTS (
      SELECT 1 FROM information_schema.COLUMNS ic
      WHERE ic.TABLE_SCHEMA = t.TABLE_SCHEMA
        AND ic.TABLE_NAME   = t.TABLE_NAME
        AND ic.COLUMN_NAME  = 'id'
  )
GROUP BY t.TABLE_NAME
ORDER BY ada_primary_key ASC, ada_auto_increment ASC, t.TABLE_NAME ASC;

-- 2. Cek id 0 atau ganda pada tabel utama.
--    Semua kueri harus mengembalikan 0 baris.
SELECT 'users' AS tabel, id, COUNT(*) AS jumlah
FROM users GROUP BY id HAVING id = 0 OR COUNT(*) > 1
UNION ALL
SELECT 'mahasiswa', id, COUNT(*) FROM mahasiswa GROUP BY id HAVING id = 0 OR COUNT(*) > 1
UNION ALL
SELECT 'dosen', id, COUNT(*) FROM dosen GROUP BY id HAVING id = 0 OR COUNT(*) > 1
UNION ALL
SELECT 'pengajuan_judul', id, COUNT(*) FROM pengajuan_judul GROUP BY id HAVING id = 0 OR COUNT(*) > 1
UNION ALL
SELECT 'pembimbing', id, COUNT(*) FROM pembimbing GROUP BY id HAVING id = 0 OR COUNT(*) > 1
UNION ALL
SELECT 'bimbingan', id, COUNT(*) FROM bimbingan GROUP BY id HAVING id = 0 OR COUNT(*) > 1;
