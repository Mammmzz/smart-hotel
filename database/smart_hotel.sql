-- Smart Hotel Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS smart_hotel;
USE smart_hotel;

-- Table: kasir
CREATE TABLE kasir (
    id_kasir INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: manager
CREATE TABLE manager (
    id_manager INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: kamar
CREATE TABLE kamar (
    id_kamar INT AUTO_INCREMENT PRIMARY KEY,
    type_kamar VARCHAR(50) NOT NULL,
    no_kamar VARCHAR(10) NOT NULL UNIQUE,
    harga INT NOT NULL,
    status ENUM('kosong','terisi') DEFAULT 'kosong',
    gambar VARCHAR(255),
    fasilitas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: customer
CREATE TABLE customer (
    id_customer INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki','Perempuan') NOT NULL,
    no_hp VARCHAR(15),
    alamat TEXT,
    tgl_checkin DATE NOT NULL,
    tgl_checkout DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: transaksi
CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    id_kamar INT NOT NULL,
    id_kasir INT NOT NULL,
    bayar INT NOT NULL,
    tgl_bayar DATE NOT NULL,
    struk TEXT,
    status_transaksi ENUM('checkin','checkout','lunas') DEFAULT 'checkin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer),
    FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar),
    FOREIGN KEY (id_kasir) REFERENCES kasir(id_kasir)
);

-- Table: laporan
CREATE TABLE laporan (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    jenis_laporan VARCHAR(50) NOT NULL,
    periode VARCHAR(50) NOT NULL,
    isi_data TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data

-- Sample kasir
INSERT INTO kasir (username, password, nama) VALUES
('kasir1', 'kasir123', 'Ahmad Kasir'),
('kasir2', 'kasir123', 'Siti Kasir');

-- Sample manager
INSERT INTO manager (username, password, nama) VALUES
('manager1', 'manager123', 'Budi Manager'),
('admin', 'admin123', 'Administrator');

-- Sample kamar with images
INSERT INTO kamar (type_kamar, no_kamar, harga, status, gambar, fasilitas) VALUES
('Standard', '101', 250000, 'kosong', 'kamar1.jpg', 'AC, TV, WiFi, Kamar Mandi Dalam'),
('Standard', '102', 250000, 'kosong', 'kamar2.jpg', 'AC, TV, WiFi, Kamar Mandi Dalam'),
('Standard', '103', 250000, 'terisi', 'kamar3.jpg', 'AC, TV, WiFi, Kamar Mandi Dalam'),
('Deluxe', '201', 350000, 'kosong', 'kamar4.jpg', 'AC, TV LCD, WiFi, Kamar Mandi Dalam, Kulkas'),
('Deluxe', '202', 350000, 'kosong', 'kamar1.jpg', 'AC, TV LCD, WiFi, Kamar Mandi Dalam, Kulkas'),
('Suite', '301', 500000, 'kosong', 'kamar2.jpg', 'AC, TV LCD, WiFi, Kamar Mandi Dalam, Kulkas, Balkon'),
('Suite', '302', 500000, 'terisi', 'kamar3.jpg', 'AC, TV LCD, WiFi, Kamar Mandi Dalam, Kulkas, Balkon'),
('Presidential', '401', 750000, 'kosong', 'kamar4.jpg', 'AC, TV LCD 55", WiFi, Jacuzzi, Kulkas, Balkon, Ruang Tamu');

-- Sample customer
INSERT INTO customer (nama, jenis_kelamin, no_hp, alamat, tgl_checkin, tgl_checkout) VALUES
('John Doe', 'Laki-laki', '081234567890', 'Jakarta', '2024-01-15', '2024-01-17'),
('Jane Smith', 'Perempuan', '081987654321', 'Bandung', '2024-01-16', NULL);

-- Sample transaksi
INSERT INTO transaksi (id_customer, id_kamar, id_kasir, bayar, tgl_bayar, status_transaksi) VALUES
(1, 3, 1, 500000, '2024-01-15', 'checkout'),
(2, 7, 1, 500000, '2024-01-16', 'checkin'); 