-- Migration: Menambahkan kolom id_mapel ke tabel tb_walas
-- Untuk mendukung guru non-walikelas yang mengajar mata pelajaran tertentu

-- Cek apakah kolom sudah ada, jika belum maka tambahkan
ALTER TABLE `tb_walas` 
ADD COLUMN `id_mapel` INT(11) NULL DEFAULT NULL AFTER `id_kelas`,
ADD INDEX `idx_id_mapel` (`id_mapel`);

-- Update komentar kolom (opsional)
ALTER TABLE `tb_walas` 
MODIFY COLUMN `id_mapel` INT(11) NULL DEFAULT NULL COMMENT 'ID Mata Pelajaran yang diajar (untuk guru non-walikelas)';

