-- ==================================================
-- WARKOP PALUGADA DATABASE SYSTEM
-- Database Name: db_warkop_palugada_v2
-- Compatible with MySQL 5.7+ / 8.0+ & MariaDB
-- ==================================================

CREATE DATABASE IF NOT EXISTS db_warkop_palugada_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_warkop_palugada_v2;

-- --------------------------------------------------
-- Drop existing tables
-- --------------------------------------------------
DROP TABLE IF EXISTS transaksi_detail;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS resep_menu;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS stok_masuk;
DROP TABLE IF EXISTS stok_keluar;
DROP TABLE IF EXISTS bahan;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS users;

-- --------------------------------------------------
-- 1. Table: users
-- --------------------------------------------------
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Kasir') NOT NULL DEFAULT 'Kasir',
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default initial admin user (admin / admin123)
INSERT INTO users (id_user, nama_lengkap, username, password, role, status, created_at) VALUES
(1, 'Administrator System', 'admin', '$2y$10$RJqnmuzz2Jt0yMt/2zCEvusGdcVzxc761U0PH.LBafnKVU/wvw/nu', 'Admin', 'Aktif', NOW());

-- --------------------------------------------------
-- 2. Table: kategori (No status field)
-- --------------------------------------------------
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-coffee',
    deskripsi TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 3. Table: menu (No status field)
-- --------------------------------------------------
CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    nama_menu VARCHAR(100) NOT NULL,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stok INT NOT NULL DEFAULT 0,
    foto VARCHAR(255) DEFAULT NULL,
    deskripsi TEXT,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 4. Table: bahan (No status field)
-- --------------------------------------------------
CREATE TABLE bahan (
    id_bahan INT AUTO_INCREMENT PRIMARY KEY,
    nama_bahan VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    stok DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 5. Table: resep_menu
-- --------------------------------------------------
CREATE TABLE resep_menu (
    id_resep INT AUTO_INCREMENT PRIMARY KEY,
    id_menu INT NOT NULL,
    id_bahan INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL DEFAULT 1.00,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 6. Table: transaksi
-- --------------------------------------------------
CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(50) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    bayar DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    metode_pembayaran ENUM('Cash', 'QRIS') NOT NULL DEFAULT 'Cash',
    status ENUM('Selesai', 'Batal') NOT NULL DEFAULT 'Selesai',
    catatan TEXT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 7. Table: transaksi_detail
-- --------------------------------------------------
CREATE TABLE transaksi_detail (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_menu INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 8. Table: stok_masuk
-- --------------------------------------------------
CREATE TABLE stok_masuk (
    id_stok_masuk INT AUTO_INCREMENT PRIMARY KEY,
    id_bahan INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,
    FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 9. Table: stok_keluar
-- --------------------------------------------------
CREATE TABLE stok_keluar (
    id_stok_keluar INT AUTO_INCREMENT PRIMARY KEY,
    id_bahan INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,
    FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------
-- 10. Table: pengaturan
-- --------------------------------------------------
CREATE TABLE pengaturan (
    id_setting INT AUTO_INCREMENT PRIMARY KEY,
    nama_merchant VARCHAR(100) DEFAULT 'Warkop Palugada',
    foto_qris VARCHAR(255) DEFAULT NULL,
    status_qris ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    alamat_warkop TEXT,
    no_telepon VARCHAR(30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO pengaturan (id_setting, nama_merchant, foto_qris, status_qris, alamat_warkop, no_telepon) VALUES
(1, 'Warkop Palugada', 'qris-dummy.svg', 'Aktif', 'Jl. Street Coffee No. 26, Jakarta', '0812-3456-7890');

INSERT INTO kategori VALUES
(1, 'Minuman Warkop', 'fa-mug-hot', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(2, 'Mie & Indomie', 'fa-bowl-food', 'Solusi lapar tengah malam.'),
(3, 'Cemilan', 'fa-utensils', 'Buat nemenin ngobrol sampai lupa waktu.'),
(4, 'Makan Besar', 'fa-drumstick-bite', 'Bukan cuma ngopi. Kalau lapar, gas makan.');

INSERT INTO menu VALUES
(1, 1, 'Nutrisari Jeruk Nipis', 6000, 50, 'menu/nutrisari-jeruk-nipis.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(2, 1, 'Nutrisari Sweet Orange', 6000, 50, 'menu/nutrisari-sweet-orange.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(3, 1, 'Chocolatos Matcha', 8000, 50, 'menu/chocolatos-matcha.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(4, 1, 'Nutrisari Lychee Tea', 6000, 50, 'menu/nutrisari-lychee-tea.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(5, 1, 'Anget Sari Susu Jahe', 5000, 50, 'menu/anget-sari-susu-jahe.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(6, 1, 'Jahe Merah AMH', 4000, 50, 'menu/jahe-merah-amh.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(7, 1, 'Es Milo', 8000, 50, 'menu/es-milo.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(8, 1, 'Chocolatos Coklat', 8000, 50, 'menu/chocolatos-coklat.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(9, 1, 'Es Teh', 5000, 50, 'menu/es-teh.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(10, 1, 'Nutrisari Mangga', 6000, 50, 'menu/nutrisari-mangga.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(11, 1, 'Dancow Putih', 8000, 50, 'menu/dancow-putih.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(12, 1, 'Dancow Coklat', 8000, 50, 'menu/dancow-coklat.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(13, 1, 'Energen Putih', 6000, 50, 'menu/energen-putih.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(14, 1, 'Energen Coklat', 6000, 50, 'menu/energen-coklat.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(15, 1, 'Good Day Moccacino', 8000, 50, 'menu/good-day-moccacino.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(16, 1, 'Good Day Cappucino', 8000, 50, 'menu/good-day-cappucino.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(17, 1, 'ABC Klepon', 8000, 50, 'menu/abc-klepon.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(18, 1, 'Good Day Freeze', 8000, 50, 'menu/good-day-freeze.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(19, 1, 'Nutri Sari Blewah', 6000, 50, 'menu/nutri-sari-blewah.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(20, 1, 'Drink Beng Beng', 8000, 50, 'menu/drink-beng-beng.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(21, 1, 'Nutrisari Cincau', 6000, 50, 'menu/nutrisari-cincau.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(22, 1, 'Nutrisari Leci', 6000, 50, 'menu/nutrisari-leci.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(23, 1, 'Coffee Beer', 15000, 50, 'menu/coffee-beer.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(24, 1, 'Ice Cokelat', 16000, 50, 'menu/ice-cokelat.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(25, 1, 'Strawberry Milkshake', 16000, 50, 'menu/strawberry-milkshake.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(26, 1, 'Red Velvet Milkshake', 16000, 50, 'menu/red-velvet-milkshake.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(27, 1, 'Taro Milkshake', 16000, 50, 'menu/taro-milkshake.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(28, 1, 'Caramel Milk', 16000, 50, 'menu/caramel-milk.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(29, 1, 'Vanilla Milk', 16000, 50, 'menu/vanilla-milk.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(30, 1, 'Tiramisu Latte', 16000, 50, 'menu/tiramisu-latte.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(31, 1, 'Cappucino Hot', 12000, 50, 'menu/cappucino-hot.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(32, 1, 'Cappucino Ice', 15000, 50, 'menu/cappucino-ice.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(33, 1, 'Kopi Susu Gula Aren', 16000, 50, 'menu/kopi-susu-gula-aren.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(34, 1, 'Banana Creamy Latte', 18000, 50, 'menu/banana-creamy-latte.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(35, 1, 'Butterscotch Coffee', 18000, 50, 'menu/butterscotch-coffee.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(36, 1, 'Avocado Coffee', 18000, 50, 'menu/avocado-coffee.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(37, 1, 'Red Velvet Latte', 15000, 50, 'menu/red-velvet-latte.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(38, 1, 'Matcha Latte', 18000, 50, 'menu/matcha-latte.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(39, 1, 'Caramel Latte', 18000, 50, 'menu/caramel-latte.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(40, 1, 'Kapal Api Es', 6000, 50, 'menu/kapal-api-es.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(41, 1, 'Kapal Api Tanpa Es', 4000, 50, 'menu/kapal-api-tanpa-es.jpg', 'Teman nongkrong, dari yang manis sampai yang anget.'),
(42, 2, 'Indomie Goreng + Telur', 15000, 50, 'menu/indomie-goreng-telur.jpg', 'Pilihan Original, Rendang, Aceh, dll.'),
(43, 2, 'Indomie Goreng Tanpa Telur', 10000, 50, 'menu/indomie-goreng-tanpa-telur.jpg', 'Pilihan Original, Rendang, Aceh, dll.'),
(44, 2, 'Indomie Kuah + Telur', 15000, 50, 'menu/indomie-kuah-telur.jpg', 'Pilihan Kari Ayam, Ayam Bawang, Soto.'),
(45, 2, 'Indomie Kuah Tanpa Telur', 10000, 50, 'menu/indomie-kuah-tanpa-telur.jpg', 'Pilihan Kari Ayam, Ayam Bawang, Soto.'),
(46, 2, 'Mie Nyemek Biasa', 17000, 50, 'menu/mie-nyemek-biasa.jpg', 'Mi nyemek biasa.'),
(47, 2, 'Mie Nyemek Spesial', 20000, 50, 'menu/mie-nyemek-spesial.jpg', 'Mi nyemek dengan sosis dan bakso.'),
(48, 3, 'Mix Platter', 20000, 50, 'menu/mix-platter.jpg', 'Nugget, kentang, otak-otak, dan sosis.'),
(49, 3, 'Kentang Goreng Biasa', 15000, 50, 'menu/kentang-goreng-biasa.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(50, 3, 'Kentang Goreng Balado', 17000, 50, 'menu/kentang-goreng-balado.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(51, 3, 'Roti Bakar Coklat Seres', 10000, 50, 'menu/roti-bakar-coklat-seres.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(52, 3, 'Roti Bakar Coklat Lumer', 12000, 50, 'menu/roti-bakar-coklat-lumer.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(53, 3, 'Roti Bakar Coklat Keju', 13000, 50, 'menu/roti-bakar-coklat-keju.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(54, 3, 'Pisang Nugget Coklat', 12000, 50, 'menu/pisang-nugget-coklat.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(55, 3, 'Pisang Nugget Keju', 13000, 50, 'menu/pisang-nugget-keju.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(56, 3, 'Pisang Nugget Coklat Keju', 18000, 50, 'menu/pisang-nugget-coklat-keju.jpg', 'Buat nemenin ngobrol sampai lupa waktu.'),
(57, 4, 'Nasi Ayam Daun Jeruk', 17000, 50, 'menu/nasi-ayam-daun-jeruk.jpg', 'Bukan cuma ngopi. Kalau lapar, gas makan.'),
(58, 4, 'Nasi Katsu', 15000, 50, 'menu/nasi-katsu.jpg', 'Bukan cuma ngopi. Kalau lapar, gas makan.');

INSERT INTO bahan VALUES
(1, 'Nutrisari Jeruk Nipis', 'sachet', 120, 1800),
(2, 'Air minum', 'ml', 15000, 1),
(3, 'Nutrisari Sweet Orange', 'sachet', 120, 1800),
(4, 'Chocolatos Matcha', 'sachet', 120, 1800),
(5, 'Nutrisari Lychee Tea', 'sachet', 120, 1800),
(6, 'Anget Sari Susu Jahe', 'sachet', 120, 1800),
(7, 'Jahe Merah AMH', 'sachet', 120, 1800),
(8, 'Es Milo', 'sachet', 120, 1800),
(9, 'Chocolatos Coklat', 'sachet', 120, 1800),
(10, 'Es Teh', 'sachet', 120, 1800),
(11, 'Nutrisari Mangga', 'sachet', 120, 1800),
(12, 'Dancow Putih', 'sachet', 120, 1800),
(13, 'Dancow Coklat', 'sachet', 120, 1800),
(14, 'Energen Putih', 'sachet', 120, 1800),
(15, 'Energen Coklat', 'sachet', 120, 1800),
(16, 'Good Day Moccacino', 'sachet', 120, 1800),
(17, 'Good Day Cappucino', 'sachet', 120, 1800),
(18, 'ABC Klepon', 'sachet', 120, 1800),
(19, 'Good Day Freeze', 'sachet', 120, 1800),
(20, 'Nutri Sari Blewah', 'sachet', 120, 1800),
(21, 'Drink Beng Beng', 'sachet', 120, 1800),
(22, 'Nutrisari Cincau', 'sachet', 120, 1800),
(23, 'Nutrisari Leci', 'sachet', 120, 1800),
(24, 'Coffee Beer', 'botol', 120, 6500),
(25, 'Susu UHT', 'ml', 15000, 17),
(26, 'Basis Ice Cokelat', 'g', 15000, 100),
(27, 'Basis Strawberry Milkshake', 'g', 15000, 100),
(28, 'Basis Red Velvet Milkshake', 'g', 15000, 100),
(29, 'Basis Taro Milkshake', 'g', 15000, 100),
(30, 'Basis Caramel Milk', 'g', 15000, 100),
(31, 'Basis Vanilla Milk', 'g', 15000, 100),
(32, 'Basis Tiramisu Latte', 'g', 15000, 100),
(33, 'Basis Cappucino Hot', 'g', 15000, 100),
(34, 'Basis Cappucino Ice', 'g', 15000, 100),
(35, 'Basis Kopi Susu Gula Aren', 'g', 15000, 100),
(36, 'Basis Banana Creamy Latte', 'g', 15000, 100),
(37, 'Basis Butterscotch Coffee', 'g', 15000, 100),
(38, 'Basis Avocado Coffee', 'g', 15000, 100),
(39, 'Basis Red Velvet Latte', 'g', 15000, 100),
(40, 'Basis Matcha Latte', 'g', 15000, 100),
(41, 'Basis Caramel Latte', 'g', 15000, 100),
(42, 'Kopi Kapal Api', 'sachet', 120, 1800),
(43, 'Mi instan goreng', 'bungkus', 120, 3000),
(44, 'Telur', 'butir', 5, 1800),
(45, 'Mi instan kuah', 'bungkus', 120, 3000),
(46, 'Sosis', 'buah', 5, 900),
(47, 'Bakso', 'buah', 120, 500),
(48, 'Kentang', 'g', 15000, 24),
(49, 'Minyak goreng', 'ml', 15000, 18),
(50, 'Nugget', 'buah', 120, 900),
(51, 'Otak-otak', 'buah', 120, 900),
(52, 'Bumbu balado', 'g', 15000, 80),
(53, 'Roti tawar', 'potong', 120, 800),
(54, 'Seres', 'g', 15000, 60),
(55, 'Coklat leleh', 'g', 15000, 60),
(56, 'Keju', 'g', 15000, 95),
(57, 'Pisang nugget', 'potong', 120, 800),
(58, 'Beras', 'g', 15000, 15),
(59, 'Ayam', 'g', 15000, 45),
(60, 'Daun jeruk', 'g', 15000, 60),
(61, 'Tepung roti', 'g', 15000, 23);

INSERT INTO resep_menu VALUES
(1, 1, 1, 1),
(2, 1, 2, 180),
(3, 2, 3, 1),
(4, 2, 2, 180),
(5, 3, 4, 1),
(6, 3, 2, 180),
(7, 4, 5, 1),
(8, 4, 2, 180),
(9, 5, 6, 1),
(10, 5, 2, 180),
(11, 6, 7, 1),
(12, 6, 2, 180),
(13, 7, 8, 1),
(14, 7, 2, 180),
(15, 8, 9, 1),
(16, 8, 2, 180),
(17, 9, 10, 1),
(18, 9, 2, 180),
(19, 10, 11, 1),
(20, 10, 2, 180),
(21, 11, 12, 1),
(22, 11, 2, 180),
(23, 12, 13, 1),
(24, 12, 2, 180),
(25, 13, 14, 1),
(26, 13, 2, 180),
(27, 14, 15, 1),
(28, 14, 2, 180),
(29, 15, 16, 1),
(30, 15, 2, 180),
(31, 16, 17, 1),
(32, 16, 2, 180),
(33, 17, 18, 1),
(34, 17, 2, 180),
(35, 18, 19, 1),
(36, 18, 2, 180),
(37, 19, 20, 1),
(38, 19, 2, 180),
(39, 20, 21, 1),
(40, 20, 2, 180),
(41, 21, 22, 1),
(42, 21, 2, 180),
(43, 22, 23, 1),
(44, 22, 2, 180),
(45, 23, 24, 1),
(46, 24, 25, 130),
(47, 24, 26, 15),
(48, 25, 25, 130),
(49, 25, 27, 15),
(50, 26, 25, 130),
(51, 26, 28, 15),
(52, 27, 25, 130),
(53, 27, 29, 15),
(54, 28, 25, 130),
(55, 28, 30, 15),
(56, 29, 25, 130),
(57, 29, 31, 15),
(58, 30, 25, 130),
(59, 30, 32, 15),
(60, 31, 25, 130),
(61, 31, 33, 15),
(62, 32, 25, 130),
(63, 32, 34, 15),
(64, 33, 25, 130),
(65, 33, 35, 15),
(66, 34, 25, 130),
(67, 34, 36, 15),
(68, 35, 25, 130),
(69, 35, 37, 15),
(70, 36, 25, 130),
(71, 36, 38, 15),
(72, 37, 25, 130),
(73, 37, 39, 15),
(74, 38, 25, 130),
(75, 38, 40, 15),
(76, 39, 25, 130),
(77, 39, 41, 15),
(78, 40, 42, 1),
(79, 40, 2, 180),
(80, 41, 42, 1),
(81, 41, 2, 180),
(82, 42, 43, 1),
(83, 42, 44, 1),
(84, 43, 43, 1),
(85, 44, 45, 1),
(86, 44, 44, 1),
(87, 45, 45, 1),
(88, 46, 45, 1),
(89, 46, 44, 1),
(90, 47, 45, 1),
(91, 47, 44, 1),
(92, 47, 46, 1),
(93, 47, 47, 2),
(94, 48, 48, 80),
(95, 48, 49, 12),
(96, 48, 50, 2),
(97, 48, 51, 2),
(98, 48, 46, 2),
(99, 49, 48, 140),
(100, 49, 49, 12),
(101, 50, 48, 140),
(102, 50, 49, 12),
(103, 50, 52, 4),
(104, 51, 53, 2),
(105, 51, 54, 12),
(106, 52, 53, 2),
(107, 52, 55, 12),
(108, 53, 53, 2),
(109, 53, 55, 12),
(110, 53, 56, 14),
(111, 54, 57, 4),
(112, 54, 55, 12),
(113, 55, 57, 4),
(114, 55, 56, 14),
(115, 56, 57, 4),
(116, 56, 55, 12),
(117, 56, 56, 14),
(118, 57, 58, 85),
(119, 57, 59, 95),
(120, 57, 60, 2),
(121, 58, 58, 85),
(122, 58, 59, 95),
(123, 58, 61, 20);

INSERT INTO transaksi VALUES (1, 'DEMO-001', 1, DATE_SUB(CURDATE(), INTERVAL 0 DAY) + INTERVAL 0 HOUR, 32000, 32000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (1, 1, 33, 2, 16000, 32000);

INSERT INTO transaksi VALUES (2, 'DEMO-002', 1, DATE_SUB(CURDATE(), INTERVAL 0 DAY) + INTERVAL 4 HOUR, 51000, 51000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (2, 2, 57, 3, 17000, 51000);

INSERT INTO transaksi VALUES (3, 'DEMO-003', 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 0 HOUR, 15000, 15000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (3, 3, 42, 1, 15000, 15000);

INSERT INTO transaksi VALUES (4, 'DEMO-004', 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 4 HOUR, 40000, 40000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (4, 4, 48, 2, 20000, 40000);

INSERT INTO transaksi VALUES (5, 'DEMO-005', 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 0 HOUR, 51000, 51000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (5, 5, 57, 3, 17000, 51000);

INSERT INTO transaksi VALUES (6, 'DEMO-006', 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 4 HOUR, 8000, 8000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (6, 6, 18, 1, 8000, 8000);

INSERT INTO transaksi VALUES (7, 'DEMO-007', 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 0 HOUR, 40000, 40000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (7, 7, 48, 2, 20000, 40000);

INSERT INTO transaksi VALUES (8, 'DEMO-008', 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 4 HOUR, 36000, 36000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (8, 8, 54, 3, 12000, 36000);

INSERT INTO transaksi VALUES (9, 'DEMO-009', 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 0 HOUR, 8000, 8000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (9, 9, 18, 1, 8000, 8000);

INSERT INTO transaksi VALUES (10, 'DEMO-010', 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 4 HOUR, 30000, 30000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (10, 10, 58, 2, 15000, 30000);

INSERT INTO transaksi VALUES (11, 'DEMO-011', 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 0 HOUR, 36000, 36000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (11, 11, 54, 3, 12000, 36000);

INSERT INTO transaksi VALUES (12, 'DEMO-012', 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 4 HOUR, 16000, 16000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (12, 12, 33, 1, 16000, 16000);

INSERT INTO transaksi VALUES (13, 'DEMO-013', 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 0 HOUR, 30000, 30000, 0, 'Cash', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (13, 13, 58, 2, 15000, 30000);

INSERT INTO transaksi VALUES (14, 'DEMO-014', 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 4 HOUR, 45000, 45000, 0, 'QRIS', 'Selesai', 'Transaksi contoh');
INSERT INTO transaksi_detail VALUES (14, 14, 42, 3, 15000, 45000);
