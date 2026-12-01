-- ============================================================
-- PERTEMUAN 12 : Tabel tambahan untuk Checkout & Histori Pesanan
-- Jalankan file ini SETELAH database utama (pwb_2422500019.sql)
-- di-import. Cara: phpMyAdmin > pilih database pwb_2422500019
-- > tab Import / SQL > jalankan isi file ini.
-- ============================================================

USE `pwb_2422500019`;

-- ------------------------------------------------------------
-- 1. Tabel pesanan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id_pesanan` int(11) NOT NULL AUTO_INCREMENT,
  `pelanggan_id` int(11) NOT NULL,
  `total_pesanan` int(11) NOT NULL,
  `tanggal_pesanan` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_pesanan`),
  KEY `idx_pesanan_pelanggan_id` (`pelanggan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel pesanan_produk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesanan_produk` (
  `id_pesanan_produk` int(11) NOT NULL AUTO_INCREMENT,
  `pesanan_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `jumlah` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_pesanan_produk`),
  KEY `idx_pesanan_produk_pesanan_id` (`pesanan_id`),
  KEY `idx_pesanan_produk_produk_id` (`produk_id`),
  CONSTRAINT `fk_pesanan_produk_pesanan`
    FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id_pesanan`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
