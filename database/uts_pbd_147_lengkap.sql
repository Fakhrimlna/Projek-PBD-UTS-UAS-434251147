-- =====================================================================
-- FILE SQL GABUNGAN LENGKAP - UTS / UAS PBD (Project: uts_laravel)
-- Database : uts_pbd_147
-- Urutan   : Database -> 15 Tabel -> 6 View -> 1 Function -> 7 SP
--            -> 2 Trigger -> Data Awal & Simulasi -> Query Pengecekan
-- =====================================================================

-- =====================================================================
-- BAGIAN 1: PEMBUATAN & PEMILIHAN DATABASE
-- [Penunjuk] Membuat database uts_pbd_147 jika belum ada dan mengaktifkannya.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS uts_pbd_147;
SHOW DATABASES;
USE uts_pbd_147;
SELECT DATABASE();

-- =====================================================================
-- BAGIAN 2: STRUKTUR 15 TABEL (6 MASTER + 9 TRANSAKSI/STOK)
-- =====================================================================

-- [Penunjuk] Tabel master hak akses pengguna (Admin, Kasir, Staff Gudang) -> RoleController
CREATE TABLE IF NOT EXISTS `role` (
    `idrole` INT NOT NULL AUTO_INCREMENT,
    `nama_role` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`idrole`)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel master pengguna/petugas aplikasi -> UserController
CREATE TABLE IF NOT EXISTS user (
    iduser INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(45) NOT NULL,
    password VARCHAR(100) NOT NULL,
    idrole INT NOT NULL,
    PRIMARY KEY (iduser),
    UNIQUE KEY uq_user_username (username),
    FOREIGN KEY (idrole) REFERENCES `role`(idrole)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel master satuan barang (Pcs, Box, Dus, dll) -> SatuanController
CREATE TABLE IF NOT EXISTS satuan (
    idsatuan INT NOT NULL AUTO_INCREMENT,
    nama_satuan VARCHAR(45) NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (idsatuan)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel master pemasok/vendor barang -> VendorController
-- status: 'A' = Aktif, lainnya = Nonaktif; badan_hukum: 'P'/'C'/'U'
CREATE TABLE IF NOT EXISTS vendor (
    idvendor INT NOT NULL AUTO_INCREMENT,
    nama_vendor VARCHAR(100) NOT NULL,
    badan_hukum CHAR(1) NOT NULL,
    status CHAR(1) NOT NULL,
    PRIMARY KEY (idvendor)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel master barang beserta harga dasar dan status aktif (1/0) -> BarangController
CREATE TABLE IF NOT EXISTS barang (
    idbarang INT NOT NULL AUTO_INCREMENT,
    jenis CHAR(1) NOT NULL,
    nama VARCHAR(45) NOT NULL,
    idsatuan INT NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    harga INT NOT NULL,
    PRIMARY KEY (idbarang),
    FOREIGN KEY (idsatuan) REFERENCES satuan(idsatuan)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel master persentase margin keuntungan penjualan -> MarginController
CREATE TABLE IF NOT EXISTS margin_penjualan (
    idmargin_penjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    persen DOUBLE NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    iduser INT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (idmargin_penjualan),
    FOREIGN KEY (iduser) REFERENCES user(iduser)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel header pengadaan (pemesanan barang ke vendor) -> PengadaanController
-- status: 'P' = Dipesan, 'B' = Diterima Sebagian, 'S' = Selesai
CREATE TABLE IF NOT EXISTS pengadaan (
    idpengadaan BIGINT NOT NULL AUTO_INCREMENT,
    timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_iduser INT NOT NULL,
    status CHAR(1) NOT NULL,
    vendor_idvendor INT NOT NULL,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    PRIMARY KEY (idpengadaan),
    FOREIGN KEY (user_iduser) REFERENCES user(iduser),
    FOREIGN KEY (vendor_idvendor) REFERENCES vendor(idvendor)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel detail item barang yang dipesan pada tiap pengadaan -> diisi lewat sp_tambah_detail_pengadaan
CREATE TABLE IF NOT EXISTS detail_pengadaan (
    iddetail_pengadaan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    sub_total INT NOT NULL,
    idbarang INT NOT NULL,
    idpengadaan BIGINT NOT NULL,
    PRIMARY KEY (iddetail_pengadaan),
    FOREIGN KEY (idbarang) REFERENCES barang(idbarang),
    FOREIGN KEY (idpengadaan) REFERENCES pengadaan(idpengadaan)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel header penerimaan barang dari pengadaan (bisa parsial/penuh) -> PenerimaanController
-- status: 'B' = Sebagian, 'S' = Selesai
CREATE TABLE IF NOT EXISTS penerimaan (
    idpenerimaan BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status CHAR(1) NOT NULL,
    idpengadaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    PRIMARY KEY (idpenerimaan),
    FOREIGN KEY (idpengadaan) REFERENCES pengadaan(idpengadaan),
    FOREIGN KEY (iduser) REFERENCES user(iduser)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel detail barang yang diterima; INSERT ke tabel ini memicu trigger trg_tambah_stok
CREATE TABLE IF NOT EXISTS detail_penerimaan (
    iddetail_penerimaan BIGINT NOT NULL AUTO_INCREMENT,
    idpenerimaan BIGINT NOT NULL,
    barang_idbarang INT NOT NULL,
    jumlah_terima INT NOT NULL,
    harga_satuan_terima INT NOT NULL,
    sub_total_terima INT NOT NULL,
    PRIMARY KEY (iddetail_penerimaan),
    FOREIGN KEY (idpenerimaan) REFERENCES penerimaan(idpenerimaan),
    FOREIGN KEY (barang_idbarang) REFERENCES barang(idbarang)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel header retur barang atas penerimaan (struktur tersedia di database)
CREATE TABLE IF NOT EXISTS `retur` (
    idretur BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idpenerimaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    PRIMARY KEY (idretur),
    FOREIGN KEY (idpenerimaan) REFERENCES penerimaan(idpenerimaan),
    FOREIGN KEY (iduser) REFERENCES user(iduser)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel header transaksi penjualan ke pelanggan -> StokController (/stok)
CREATE TABLE IF NOT EXISTS penjualan (
    idpenjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    iduser INT NOT NULL,
    idmargin_penjualan INT NOT NULL,
    PRIMARY KEY (idpenjualan),
    FOREIGN KEY (iduser) REFERENCES user(iduser),
    FOREIGN KEY (idmargin_penjualan) REFERENCES margin_penjualan(idmargin_penjualan)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel detail item retur barang atas detail_penerimaan
CREATE TABLE IF NOT EXISTS detail_retur (
    iddetail_retur INT NOT NULL AUTO_INCREMENT,
    jumlah INT NOT NULL,
    alasan VARCHAR(200) NOT NULL,
    idretur BIGINT NOT NULL,
    iddetail_penerimaan BIGINT NOT NULL,
    PRIMARY KEY (iddetail_retur),
    FOREIGN KEY (idretur) REFERENCES `retur`(idretur),
    FOREIGN KEY (iddetail_penerimaan) REFERENCES detail_penerimaan(iddetail_penerimaan)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel detail barang yang dijual; INSERT ke tabel ini memicu trigger trg_kurangi_stok
CREATE TABLE IF NOT EXISTS detail_penjualan (
    iddetail_penjualan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    penjualan_idpenjualan INT NOT NULL,
    idbarang INT NOT NULL,
    PRIMARY KEY (iddetail_penjualan),
    FOREIGN KEY (penjualan_idpenjualan) REFERENCES penjualan(idpenjualan),
    FOREIGN KEY (idbarang) REFERENCES barang(idbarang)
) ENGINE = InnoDB;

-- [Penunjuk] Tabel log mutasi keluar-masuk stok barang -> diisi otomatis oleh trigger & dibaca fn_stok_barang / sp_kartu_stok_barang
-- jenis_transaksi: 'P' = Penerimaan (masuk), 'J' = Penjualan (keluar)
CREATE TABLE IF NOT EXISTS kartu_stok (
    idkartu_stok BIGINT NOT NULL AUTO_INCREMENT,
    jenis_transaksi CHAR(1) NOT NULL,
    masuk INT NOT NULL DEFAULT 0,
    keluar INT NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idtransaksi INT NOT NULL,
    idbarang INT NOT NULL,
    PRIMARY KEY (idkartu_stok),
    FOREIGN KEY (idbarang) REFERENCES barang(idbarang)
) ENGINE = InnoDB;

-- =====================================================================
-- BAGIAN 3: VIEWS (6 VIEW: 5 MASTER + 1 KARTU STOK)
-- =====================================================================

-- [Penunjuk] View daftar barang + nama satuannya (JOIN s.idsatuan = b.idsatuan)
CREATE OR REPLACE VIEW v_barang AS
SELECT b.jenis, b.nama, s.nama_satuan, b.harga
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan;

-- [Penunjuk] View daftar user + nama rolenya
CREATE OR REPLACE VIEW v_user AS
SELECT u.username, r.nama_role
FROM user u
JOIN `role` r ON r.idrole = u.idrole;

-- [Penunjuk] View daftar margin penjualan + username pembuat
CREATE OR REPLACE VIEW v_margin AS
SELECT m.idmargin_penjualan, m.persen, m.status, u.username AS dibuat_oleh, m.created_at
FROM margin_penjualan m
JOIN user u ON u.iduser = m.iduser;

-- [Penunjuk] View daftar vendor
CREATE OR REPLACE VIEW v_vendor AS
SELECT idvendor, nama_vendor, badan_hukum, status
FROM vendor;

-- [Penunjuk] View daftar satuan
CREATE OR REPLACE VIEW v_satuan AS
SELECT idsatuan, nama_satuan, status
FROM satuan;

-- [Penunjuk] View riwayat mutasi kartu stok lengkap (JOIN barang & satuan)
CREATE OR REPLACE VIEW v_kartu_stok AS
SELECT k.idkartu_stok,
       k.idbarang,
       b.nama AS nama_barang,
       s.nama_satuan,
       k.jenis_transaksi,
       CASE k.jenis_transaksi
           WHEN 'P' THEN 'Penerimaan (Masuk)'
           WHEN 'J' THEN 'Penjualan (Keluar)'
           ELSE k.jenis_transaksi
       END AS keterangan_transaksi,
       k.idtransaksi,
       k.masuk,
       k.keluar,
       k.stock,
       k.created_at
FROM kartu_stok k
JOIN barang b ON b.idbarang = k.idbarang
JOIN satuan s ON s.idsatuan = b.idsatuan
ORDER BY k.idkartu_stok;

-- =====================================================================
-- BAGIAN 4: STORED FUNCTION (1 FUNCTION)
-- =====================================================================

-- [Penunjuk] Mengambil stok terakhir barang dari kartu_stok (default 0 jika belum ada mutasi)
-- Dipakai di: KartuStokController, PengadaanController, StokController, & Trigger stok
DROP FUNCTION IF EXISTS fn_stok_barang;
DELIMITER $$
CREATE FUNCTION fn_stok_barang(p_idbarang INT) RETURNS INT
READS SQL DATA
BEGIN
    RETURN COALESCE(
        (SELECT stock FROM kartu_stok
         WHERE idbarang = p_idbarang
         ORDER BY idkartu_stok DESC
         LIMIT 1), 0
    );
END$$
DELIMITER ;

-- =====================================================================
-- BAGIAN 5: STORED PROCEDURES (7 SP)
-- =====================================================================

-- [Penunjuk] SP 1 (PengadaanController): Tambah item ke pengadaan, otomatis ambil harga barang & hitung PPN 11%
DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_sub INT DEFAULT 0;
    DECLARE v_ppn INT DEFAULT 0;

    IF p_jumlah > 0 THEN
        INSERT INTO detail_pengadaan (harga_satuan, jumlah, sub_total, idbarang, idpengadaan)
        SELECT harga, p_jumlah, harga * p_jumlah, idbarang, p_idpengadaan
        FROM barang
        WHERE idbarang = p_idbarang AND status = 1;

        SELECT COALESCE(SUM(sub_total), 0)
        INTO v_sub
        FROM detail_pengadaan
        WHERE idpengadaan = p_idpengadaan;

        SET v_ppn = ROUND(v_sub * 0.11);

        UPDATE pengadaan
        SET subtotal_nilai = v_sub,
            ppn = v_ppn,
            total_nilai = v_sub + v_ppn
        WHERE idpengadaan = p_idpengadaan;
    END IF;
END$$
DELIMITER ;

-- [Penunjuk] SP 2 (PenerimaanController): Buat header penerimaan baru dengan status awal 'B' (Sebagian)
DROP PROCEDURE IF EXISTS sp_buat_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_buat_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT
)
BEGIN
    INSERT INTO penerimaan (status, idpengadaan, iduser)
    VALUES ('B', p_idpengadaan, p_iduser);

    SELECT LAST_INSERT_ID() AS idpenerimaan;
END$$
DELIMITER ;

-- [Penunjuk] SP 3 (PenerimaanController): Tambah item penerimaan (harga diambil dari detail_pengadaan) -> memicu trg_tambah_stok
DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah_terima INT
)
BEGIN
    DECLARE v_harga_beli INT DEFAULT NULL;

    SELECT harga_satuan
    INTO v_harga_beli
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan AND idbarang = p_idbarang
    ORDER BY iddetail_pengadaan DESC
    LIMIT 1;

    IF v_harga_beli IS NOT NULL AND p_jumlah_terima > 0 THEN
        INSERT INTO detail_penerimaan (
            idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima
        )
        VALUES (
            p_idpenerimaan, p_idbarang, p_jumlah_terima, v_harga_beli, v_harga_beli * p_jumlah_terima
        );
    END IF;
END$$
DELIMITER ;

-- [Penunjuk] SP 4 (PenerimaanController): Cek total terima vs total pesan, ubah status pengadaan & penerimaan ('S' jika lunas, 'B' jika sebagian)
DROP PROCEDURE IF EXISTS sp_selesaikan_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_selesaikan_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_idpenerimaan BIGINT
)
BEGIN
    DECLARE v_total_pesan INT DEFAULT 0;
    DECLARE v_total_terima INT DEFAULT 0;

    SELECT COALESCE(SUM(jumlah), 0)
    INTO v_total_pesan
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan;

    SELECT COALESCE(SUM(dp.jumlah_terima), 0)
    INTO v_total_terima
    FROM detail_penerimaan dp
    JOIN penerimaan pr ON pr.idpenerimaan = dp.idpenerimaan
    WHERE pr.idpengadaan = p_idpengadaan;

    IF v_total_terima >= v_total_pesan AND v_total_pesan > 0 THEN
        UPDATE pengadaan SET status = 'S' WHERE idpengadaan = p_idpengadaan;
        UPDATE penerimaan SET status = 'S' WHERE idpenerimaan = p_idpenerimaan;
    ELSE
        UPDATE pengadaan SET status = 'B' WHERE idpengadaan = p_idpengadaan;
        UPDATE penerimaan SET status = 'B' WHERE idpenerimaan = p_idpenerimaan;
    END IF;
END$$
DELIMITER ;

-- [Penunjuk] SP 5 (Alternatif penerimaan penuh sekaligus via SQL): Salin semua detail pengadaan -> memicu trg_tambah_stok
DROP PROCEDURE IF EXISTS sp_terima_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_terima_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT
)
BEGIN
    DECLARE v_idpenerimaan_baru BIGINT;
    DECLARE v_status CHAR(1) DEFAULT NULL;

    SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = p_idpengadaan LIMIT 1;

    IF v_status = 'P' THEN
        INSERT INTO penerimaan (status, idpengadaan, iduser)
        VALUES ('S', p_idpengadaan, p_iduser);
        SET v_idpenerimaan_baru = LAST_INSERT_ID();

        INSERT INTO detail_penerimaan (idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
        SELECT v_idpenerimaan_baru, idbarang, jumlah, harga_satuan, sub_total
        FROM detail_pengadaan
        WHERE idpengadaan = p_idpengadaan;

        UPDATE pengadaan SET status = 'S' WHERE idpengadaan = p_idpengadaan;
    END IF;
END$$
DELIMITER ;

-- [Penunjuk] SP 6 (StokController): Tambah detail penjualan (cek stok via fn_stok_barang, hitung subtotal + margin ke total_nilai) -> memicu trg_kurangi_stok
DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penjualan(
    IN p_idpenjualan INT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_subtotal INT DEFAULT 0;
    DECLARE v_persen DOUBLE DEFAULT 0;
    DECLARE v_margin INT DEFAULT 0;

    IF p_jumlah > 0 AND fn_stok_barang(p_idbarang) >= p_jumlah THEN
        INSERT INTO detail_penjualan
            (harga_satuan, jumlah, subtotal, penjualan_idpenjualan, idbarang)
        SELECT harga, p_jumlah, harga * p_jumlah, p_idpenjualan, idbarang
        FROM barang
        WHERE idbarang = p_idbarang AND status = 1;

        SELECT COALESCE(SUM(subtotal), 0)
        INTO v_subtotal
        FROM detail_penjualan
        WHERE penjualan_idpenjualan = p_idpenjualan;

        SELECT COALESCE(m.persen, 0)
        INTO v_persen
        FROM penjualan p
        LEFT JOIN margin_penjualan m ON m.idmargin_penjualan = p.idmargin_penjualan
        WHERE p.idpenjualan = p_idpenjualan;

        SET v_margin = ROUND(v_subtotal * v_persen / 100);

        UPDATE penjualan
        SET subtotal_nilai = v_subtotal,
            total_nilai = v_subtotal + v_margin + ppn
        WHERE idpenjualan = p_idpenjualan;
    END IF;
END$$
DELIMITER ;

-- [Penunjuk] SP 7 (KartuStokController): Menampilkan riwayat keluar-masuk kartu stok per barang
DROP PROCEDURE IF EXISTS sp_kartu_stok_barang;
DELIMITER $$
CREATE PROCEDURE sp_kartu_stok_barang(IN p_idbarang INT)
BEGIN
    SELECT k.idkartu_stok, b.nama, k.jenis_transaksi, k.idtransaksi,
           k.masuk, k.keluar, k.stock, k.created_at
    FROM kartu_stok k
    JOIN barang b ON b.idbarang = k.idbarang
    WHERE k.idbarang = p_idbarang
    ORDER BY k.idkartu_stok;
END$$
DELIMITER ;

-- =====================================================================
-- BAGIAN 6: TRIGGERS (2 TRIGGER OTOMATIS KARTU STOK)
-- =====================================================================

-- [Penunjuk] Trigger 1: Otomatis menambah stok di kartu_stok ('P') setiap ada INSERT ke detail_penerimaan
DROP TRIGGER IF EXISTS trg_tambah_stok;
DELIMITER $$
CREATE TRIGGER trg_tambah_stok
AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok_sebelum INT DEFAULT 0;
    SET v_stok_sebelum = fn_stok_barang(NEW.barang_idbarang);

    INSERT INTO kartu_stok (jenis_transaksi, masuk, keluar, stock, idtransaksi, idbarang)
    VALUES ('P', NEW.jumlah_terima, 0, v_stok_sebelum + NEW.jumlah_terima, NEW.idpenerimaan, NEW.barang_idbarang);
END$$
DELIMITER ;

-- [Penunjuk] Trigger 2: Otomatis mengurangi stok di kartu_stok ('J') setiap ada INSERT ke detail_penjualan
DROP TRIGGER IF EXISTS trg_kurangi_stok;
DELIMITER $$
CREATE TRIGGER trg_kurangi_stok
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;
    SET v_stok_terakhir = fn_stok_barang(NEW.idbarang);

    INSERT INTO kartu_stok (jenis_transaksi, masuk, keluar, stock, idtransaksi, idbarang)
    VALUES ('J', 0, NEW.jumlah, v_stok_terakhir - NEW.jumlah, NEW.penjualan_idpenjualan, NEW.idbarang);
END$$
DELIMITER ;

-- =====================================================================
-- BAGIAN 7: DATA AWAL (SEED MASTER & STOK AWAL KARTU STOK)
-- [Penunjuk] Jalankan bagian ini jika database masih kosong / baru dibuat.
-- =====================================================================

-- 7.1 Seed tabel role (jika belum ada)
INSERT INTO `role` (nama_role)
SELECT 'Admin' WHERE NOT EXISTS (SELECT 1 FROM `role` WHERE nama_role = 'Admin');
INSERT INTO `role` (nama_role)
SELECT 'Kasir' WHERE NOT EXISTS (SELECT 1 FROM `role` WHERE nama_role = 'Kasir');
INSERT INTO `role` (nama_role)
SELECT 'Staff Gudang' WHERE NOT EXISTS (SELECT 1 FROM `role` WHERE nama_role = 'Staff Gudang');

-- 7.2 Seed tabel user (pakai INSERT IGNORE karena username bersifat UNIQUE)
INSERT IGNORE INTO user (username, password, idrole) VALUES
('admin', 'admin123', (SELECT idrole FROM `role` WHERE nama_role = 'Admin' LIMIT 1)),
('kasir', 'kasir123', (SELECT idrole FROM `role` WHERE nama_role = 'Kasir' LIMIT 1)),
('gudang', 'gudang123', (SELECT idrole FROM `role` WHERE nama_role = 'Staff Gudang' LIMIT 1));

-- 7.3 Seed tabel satuan (jika masih kosong)
INSERT INTO satuan (nama_satuan, status)
SELECT 'Pcs', 1 WHERE NOT EXISTS (SELECT 1 FROM satuan);
INSERT INTO satuan (nama_satuan, status)
SELECT 'Box', 1 WHERE NOT EXISTS (SELECT 1 FROM satuan WHERE nama_satuan = 'Box');
INSERT INTO satuan (nama_satuan, status)
SELECT 'Dus', 1 WHERE NOT EXISTS (SELECT 1 FROM satuan WHERE nama_satuan = 'Dus');

-- 7.4 Seed tabel vendor (jika masih kosong)
INSERT INTO vendor (nama_vendor, badan_hukum, status)
SELECT 'PT Sumber Makmur', 'P', 'A' WHERE NOT EXISTS (SELECT 1 FROM vendor);
INSERT INTO vendor (nama_vendor, badan_hukum, status)
SELECT 'CV Jaya Abadi', 'C', 'A' WHERE NOT EXISTS (SELECT 1 FROM vendor WHERE nama_vendor = 'CV Jaya Abadi');
INSERT INTO vendor (nama_vendor, badan_hukum, status)
SELECT 'UD Maju Bersama', 'U', 'A' WHERE NOT EXISTS (SELECT 1 FROM vendor WHERE nama_vendor = 'UD Maju Bersama');

-- 7.5 Seed tabel barang (jika masih kosong)
INSERT INTO barang (jenis, nama, idsatuan, status, harga)
SELECT 'A', 'Kertas HVS A4', (SELECT idsatuan FROM satuan WHERE nama_satuan = 'Pcs' LIMIT 1), 1, 65000
WHERE NOT EXISTS (SELECT 1 FROM barang WHERE nama = 'Kertas HVS A4');
INSERT INTO barang (jenis, nama, idsatuan, status, harga)
SELECT 'A', 'Pulpen Hitam', (SELECT idsatuan FROM satuan WHERE nama_satuan = 'Pcs' LIMIT 1), 1, 3000
WHERE NOT EXISTS (SELECT 1 FROM barang WHERE nama = 'Pulpen Hitam');
INSERT INTO barang (jenis, nama, idsatuan, status, harga)
SELECT 'A', 'Map Plastik', (SELECT idsatuan FROM satuan WHERE nama_satuan = 'Box' LIMIT 1), 1, 25000
WHERE NOT EXISTS (SELECT 1 FROM barang WHERE nama = 'Map Plastik');

-- 7.6 Seed tabel margin_penjualan (jika masih kosong)
INSERT INTO margin_penjualan (persen, status, iduser)
SELECT 10, 0, (SELECT iduser FROM user WHERE username = 'admin' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM margin_penjualan);
INSERT INTO margin_penjualan (persen, status, iduser)
SELECT 15, 1, (SELECT iduser FROM user WHERE username = 'kasir' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM margin_penjualan WHERE persen = 15);
INSERT INTO margin_penjualan (persen, status, iduser)
SELECT 5, 0, (SELECT iduser FROM user WHERE username = 'gudang' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM margin_penjualan WHERE persen = 5);

-- 7.7 Seed stok awal = 50 ke kartu_stok untuk barang yang belum punya riwayat stok
INSERT INTO kartu_stok (jenis_transaksi, masuk, keluar, stock, idtransaksi, idbarang)
SELECT 'P', 50, 0, 50, 0, b.idbarang
FROM barang b
WHERE NOT EXISTS (SELECT 1 FROM kartu_stok k WHERE k.idbarang = b.idbarang);

-- =====================================================================
-- BAGIAN 8: CONTOH SIMULASI TRANSAKSI PENJUALAN (OPSIONAL / REFERENSI)
-- [Penunjuk] Contoh pemanggilan SP penjualan (otomatis memicu trg_kurangi_stok).
-- Hapus komentar (/* ... */) di bawah jika ingin menjalankan simulasi manual.
-- =====================================================================
/*
-- Transaksi contoh 1 (kasir)
INSERT INTO penjualan (iduser, idmargin_penjualan)
VALUES (
    (SELECT iduser FROM user WHERE username = 'kasir' LIMIT 1),
    COALESCE((SELECT idmargin_penjualan FROM margin_penjualan WHERE status = 1 LIMIT 1),
             (SELECT MIN(idmargin_penjualan) FROM margin_penjualan))
);
SET @nota2 = LAST_INSERT_ID();
CALL sp_tambah_detail_penjualan(@nota2, 2, 3);   -- Pulpen Hitam x3
CALL sp_tambah_detail_penjualan(@nota2, 3, 2);   -- Map Plastik x2

-- Transaksi contoh 2 (admin)
INSERT INTO penjualan (iduser, idmargin_penjualan)
VALUES (
    (SELECT iduser FROM user WHERE username = 'admin' LIMIT 1),
    COALESCE((SELECT idmargin_penjualan FROM margin_penjualan WHERE status = 1 LIMIT 1),
             (SELECT MIN(idmargin_penjualan) FROM margin_penjualan))
);
SET @nota3 = LAST_INSERT_ID();
CALL sp_tambah_detail_penjualan(@nota3, 1, 4);   -- Kertas HVS A4 x4
CALL sp_tambah_detail_penjualan(@nota3, 2, 2);   -- Pulpen Hitam x2
CALL sp_tambah_detail_penjualan(@nota3, 3, 5);   -- Map Plastik x5

-- Cek hasil transaksi penjualan
SELECT p.idpenjualan, p.created_at, p.subtotal_nilai, p.total_nilai,
       b.nama, d.jumlah, d.subtotal
FROM penjualan p
JOIN detail_penjualan d ON d.penjualan_idpenjualan = p.idpenjualan
JOIN barang b ON b.idbarang = d.idbarang
ORDER BY p.idpenjualan, d.iddetail_penjualan;
*/

-- =====================================================================
-- BAGIAN 9: QUERY PENGECEKAN / DETEKSI SAAT UJIAN
-- [Penunjuk] Jalankan perintah di bawah untuk membuktikan keberadaan
--            Tabel, View, Function, Stored Procedure, dan Trigger.
-- =====================================================================
SHOW FULL TABLES FROM uts_pbd_147;
SHOW TRIGGERS FROM uts_pbd_147;
SHOW PROCEDURE STATUS WHERE Db = 'uts_pbd_147';
SHOW FUNCTION STATUS WHERE Db = 'uts_pbd_147';

SELECT * FROM v_barang;
SELECT * FROM v_user;
SELECT * FROM v_margin;
SELECT * FROM v_vendor;
SELECT * FROM v_satuan;
SELECT * FROM v_kartu_stok;
