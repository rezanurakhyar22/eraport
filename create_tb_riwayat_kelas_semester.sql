-- Migration: Membuat tabel riwayat kelas dan semester siswa
-- Untuk menyimpan riwayat perubahan kelas dan semester siswa

CREATE TABLE IF NOT EXISTS `tb_riwayat_kelas_semester` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` INT(11) NOT NULL,
  `id_kelas` INT(11) NOT NULL,
  `semester` VARCHAR(10) NOT NULL,
  `tahun_pelajaran` VARCHAR(20) NULL DEFAULT NULL,
  `tanggal_mulai` DATE NULL DEFAULT NULL,
  `tanggal_selesai` DATE NULL DEFAULT NULL,
  `status` ENUM('aktif', 'selesai') DEFAULT 'aktif',
  `keterangan` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_id_siswa` (`id_siswa`),
  KEY `idx_id_kelas` (`id_kelas`),
  KEY `idx_status` (`status`),
  KEY `idx_tanggal` (`tanggal_mulai`, `tanggal_selesai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

