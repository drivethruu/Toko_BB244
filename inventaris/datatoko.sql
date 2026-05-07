CREATE DATABASE IF NOT EXISTS inventaris_toko;
USE toko_bb244;


CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jenis ENUM('Laptop', 'Smartphone') NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    harga DECIMAL(15, 2) NOT NULL DEFAULT 0,
    spesifikasi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    jumlah INT NOT NULL,
    keterangan VARCHAR(255),
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);


INSERT INTO products (nama, jenis, stok, harga, spesifikasi) VALUES
('Laptop ASUS VivoBook 15', 'Laptop', 10, 8500000, 'Intel Core i5, RAM 8GB, SSD 512GB'),
('Laptop Lenovo IdeaPad 3', 'Laptop', 3, 7200000, 'AMD Ryzen 5, RAM 8GB, HDD 1TB'),
('Laptop HP Pavilion 14', 'Laptop', 0, 9100000, 'Intel Core i7, RAM 16GB, SSD 512GB'),
('Samsung Galaxy A54', 'Smartphone', 15, 4500000, '6.4 inch, 128GB, 5000mAh'),
('iPhone 14', 'Smartphone', 2, 14000000, '6.1 inch, 128GB, iOS 17');
