CREATE TABLE IF NOT EXISTS `tb_guru_mapel_kelas` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_walas` INT(11) NOT NULL,
  `id_mapel` INT(11) NOT NULL,
  `id_kelas` INT(11) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_guru_mapel_kelas` (`id_walas`, `id_mapel`, `id_kelas`),
  KEY `idx_id_walas` (`id_walas`),
  KEY `idx_id_mapel` (`id_mapel`),
  KEY `idx_id_kelas` (`id_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

