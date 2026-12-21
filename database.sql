-- ============================================================
-- Database Aplikasi Gudang Pratama (db_gudang)
-- Import file ini di phpMyAdmin (XAMPP/Laragon) atau:
--   mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_gudang
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_gudang;

-- ------------------------------------------------------------
-- Pengguna (login + hak akses admin/staff_gudang)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengguna (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama         VARCHAR(100) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL DEFAULT '',
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL, -- hash password_hash()
    role         ENUM('admin','staff_gudang') NOT NULL DEFAULT 'staff_gudang',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Kategori barang
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    keterangan    VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Supplier
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS supplier (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_supplier VARCHAR(20)  NOT NULL UNIQUE,
    nama_supplier VARCHAR(150) NOT NULL,
    kontak        VARCHAR(100) NOT NULL DEFAULT '',
    telepon       VARCHAR(30)  NOT NULL DEFAULT '',
    email         VARCHAR(150) NOT NULL DEFAULT '',
    alamat        TEXT         NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Master barang
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS barang (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_barang  VARCHAR(50)   NOT NULL UNIQUE,
    nama_barang  VARCHAR(150)  NOT NULL,
    kategori_id  INT UNSIGNED  NOT NULL,
    supplier_id  INT UNSIGNED  NULL,
    satuan       VARCHAR(30)   NOT NULL DEFAULT 'pcs',
    stok         INT           NOT NULL DEFAULT 0,
    stok_minimum INT           NOT NULL DEFAULT 0,
    harga_satuan DECIMAL(15,2) NOT NULL DEFAULT 0,
    harga_beli   DECIMAL(15,2) NOT NULL DEFAULT 0,
    harga_jual   DECIMAL(15,2) NOT NULL DEFAULT 0,
    lokasi_rak   VARCHAR(50)   NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_barang_kategori FOREIGN KEY (kategori_id)
        REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_barang_supplier FOREIGN KEY (supplier_id)
        REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Transaksi barang masuk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transaksi_masuk (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(50)  NOT NULL UNIQUE,
    barang_id      INT UNSIGNED NOT NULL,
    supplier_id    INT UNSIGNED NOT NULL,
    pengguna_id    INT UNSIGNED NOT NULL,
    jumlah         INT          NOT NULL,
    tanggal_masuk  DATE         NOT NULL,
    keterangan     VARCHAR(255) NOT NULL DEFAULT '',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_masuk_barang   FOREIGN KEY (barang_id)   REFERENCES barang(id)   ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_masuk_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_masuk_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Transaksi barang keluar
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transaksi_keluar (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi  VARCHAR(50)  NOT NULL UNIQUE,
    barang_id       INT UNSIGNED NOT NULL,
    pengguna_id     INT UNSIGNED NOT NULL,
    jumlah          INT          NOT NULL,
    tanggal_keluar  DATE         NOT NULL,
    tujuan          VARCHAR(150) NOT NULL DEFAULT '',
    keterangan      VARCHAR(255) NOT NULL DEFAULT '',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_keluar_barang   FOREIGN KEY (barang_id)   REFERENCES barang(id)   ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_keluar_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- Data awal (seed)
-- Akun uji sesuai halaman login & DOKUMEN_PENGUJIAN.md:
--   admin / admin123   (Administrator)
--   staff / staff123   (Staff Gudang)
-- Password tersimpan sebagai hash bcrypt (password_hash).
-- GANTI password ini sebelum dipakai di luar pengujian!
-- ============================================================
INSERT IGNORE INTO pengguna (nama, nama_lengkap, username, password, role) VALUES
    ('Administrator', 'Administrator', 'admin', '$2y$10$sTtl0UGhHcHmrGApHwcGquLFOY5QorJWOlW9T.JGUkHMM9WBBqLXm', 'admin'),
    ('Staff Gudang',  'Staff Gudang',  'staff', '$2y$10$LcO7wBftNwFx0mXLrfAuCerKTKM.XFWwGAD7DYYK/9GKYswi8.U5W', 'staff_gudang');

INSERT IGNORE INTO kategori (nama_kategori, keterangan) VALUES
    ('Elektronik', 'Perangkat dan aksesoris elektronik');

INSERT IGNORE INTO supplier (kode_supplier, nama_supplier, kontak, telepon, email, alamat) VALUES
    ('SPL-001', 'PT Sumber Jaya', '', '', '', '');

INSERT IGNORE INTO barang
    (kode_barang, nama_barang, kategori_id, supplier_id, satuan, stok, stok_minimum, harga_satuan, harga_beli, harga_jual, lokasi_rak)
SELECT 'BRG-001', 'Keyboard USB', k.id, s.id, 'pcs', 10, 5, 150000, 150000, 150000, 'A1'
FROM kategori k, supplier s
WHERE k.nama_kategori = 'Elektronik' AND s.kode_supplier = 'SPL-001'
  AND NOT EXISTS (SELECT 1 FROM barang WHERE kode_barang = 'BRG-001');
