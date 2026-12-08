-- ============================================================
-- PERTEMUAN 13 : Tabel pembayaran (Upload Bukti & Cetak Struk)
-- Jalankan SETELAH pwb_2422500019.sql dan database/pesanan_tables.sql
-- ============================================================

USE `pwb_2422500019`;

CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT,
  `pesanan_id` int(11) NOT NULL,
  `total_bayar` int(11) NOT NULL,
  `bukti_bayar` varchar(100) NOT NULL,
  `status` enum('Bayar','Menunggu Pembayaran') DEFAULT NULL,
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uk_pembayaran_pesanan_id` (`pesanan_id`),
  CONSTRAINT `fk_pembayaran_pesanan`
    FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id_pesanan`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
