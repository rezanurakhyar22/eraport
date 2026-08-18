-- Migration: Menambahkan kolom kelas dan semester ke tabel tb_ekskul dan tb_absensi
-- Untuk memungkinkan filtering berdasarkan kelas dan semester

-- Tambahkan kolom kelas dan semester ke tb_ekskul
ALTER TABLE `tb_ekskul`
ADD COLUMN `kelas` INT(11) NULL DEFAULT NULL AFTER `nis`,
ADD COLUMN `semester` VARCHAR(10) NULL DEFAULT NULL AFTER `kelas`,
ADD INDEX `idx_kelas` (`kelas`),
ADD INDEX `idx_semester` (`semester`);

-- Tambahkan kolom kelas dan semester ke tb_absensi
ALTER TABLE `tb_absensi`
ADD COLUMN `kelas` INT(11) NULL DEFAULT NULL AFTER `nis`,
ADD COLUMN `semester` VARCHAR(10) NULL DEFAULT NULL AFTER `kelas`,
ADD INDEX `idx_kelas` (`kelas`),
ADD INDEX `idx_semester` (`semester`);

-- Update data yang sudah ada: isi kolom kelas dan semester dari data siswa
UPDATE `tb_ekskul` e
INNER JOIN `siswa` s ON s.id_siswa = e.nis
SET e.kelas = s.kelas, e.semester = s.semester
WHERE e.kelas IS NULL OR e.semester IS NULL;

UPDATE `tb_absensi` a
INNER JOIN `siswa` s ON s.id_siswa = a.nis
SET a.kelas = s.kelas, a.semester = s.semester
WHERE a.kelas IS NULL OR a.semester IS NULL;

