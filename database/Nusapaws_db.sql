USE nusapaws_db;

CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nama_admin VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    alamat TEXT,
    id_telepon VARCHAR(20)
);

CREATE TABLE kategori_artikel (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
);

CREATE TABLE outlet (
    id_outlet INT AUTO_INCREMENT PRIMARY KEY,
    nama_outlet VARCHAR(100) NOT NULL,
    alamat_outlet TEXT,
    jam_operasional VARCHAR(50),
    no_telepon_outlet VARCHAR(20)
);

CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    subtotal DECIMAL(12, 2) NOT NULL
);

CREATE TABLE artikel (
    id_artikel INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT,
    id_admin INT,
    judul_artikel VARCHAR(255) NOT NULL,
    isi_artikel TEXT NOT NULL,
    tanggal_publikasi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori_artikel(id_kategori) ON DELETE SET NULL,
    FOREIGN KEY (id_admin) REFERENCES admin(id_admin) ON DELETE SET NULL
);

CREATE TABLE hewan (
    id_hewan INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nama_hewan VARCHAR(100) NOT NULL,
    jenis_hewan VARCHAR(50),
    ras_hewan VARCHAR(50),
    usia INT,
    FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE
);

CREATE TABLE layanan_grooming (
    id_layanan INT AUTO_INCREMENT PRIMARY KEY,
    id_outlet INT NOT NULL,
    nama_layanan VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga_estimasi DECIMAL(12, 2),
    FOREIGN KEY (id_outlet) REFERENCES outlet(id_outlet) ON DELETE CASCADE
);

CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    tanggal_pesanan DATETIME DEFAULT CURRENT_TIMESTAMP,
    alamat_pengiriman TEXT NOT NULL,
    biaya_pengiriman DECIMAL(12, 2) DEFAULT 0,
    total_jumlah DECIMAL(12, 2) NOT NULL,
    status_pesanan VARCHAR(50) DEFAULT 'Pending',
    FOREIGN KEY (id_pengguna) REFERENCES user(id_user) ON DELETE CASCADE
);

CREATE TABLE catatan_harian_hewan_peliharaan (
    id_catatan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_hewan_peliharan INT NOT NULL,
    nama_hewan VARCHAR(100),
    catatan TEXT NOT NULL,
    FOREIGN KEY (id_pengguna) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_hewan_peliharan) REFERENCES hewan(id_hewan) ON DELETE CASCADE
);

CREATE TABLE item (
    id_item INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(12, 2) NOT NULL,
    subtotal DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE RESTRICT
);

CREATE TABLE transaksi_produk (
    id_transaksi_produk INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    total_jumlah DECIMAL(12, 2) NOT NULL,
    metode_pembayaran VARCHAR(50),
    gerbang_pembayaran VARCHAR(50),
    status_pembayaran VARCHAR(50) DEFAULT 'Menunggu Pembayaran',
    kode_pembayaran VARCHAR(100),
    tanggal_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
);

CREATE TABLE booking (
    id_booking INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_hewan INT NOT NULL,
    id_outlet INT NOT NULL,
    id_layanan INT NOT NULL,
    kode_booking VARCHAR(50) UNIQUE NOT NULL,
    jam_booking DATETIME NOT NULL,
    FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_hewan) REFERENCES hewan(id_hewan) ON DELETE CASCADE,
    FOREIGN KEY (id_outlet) REFERENCES outlet(id_outlet) ON DELETE CASCADE,
    FOREIGN KEY (id_layanan) REFERENCES layanan_grooming(id_layanan) ON DELETE CASCADE
);

CREATE TABLE transaksi_perawatan (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    id_booking INT NOT NULL,
    id_admin INT,
    rincian_perawatan TEXT,
    total_biaya DECIMAL(12, 2) NOT NULL,
    metode_bayar VARCHAR(50),
    status_bayar VARCHAR(50) DEFAULT 'Belum Lunas',
    FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE,
    FOREIGN KEY (id_admin) REFERENCES admin(id_admin) ON DELETE SET NULL
);

CREATE TABLE booking_grooming (
    id_pemesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_hewan_peliharaan INT NOT NULL,
    jenis_layanan VARCHAR(100) NOT NULL,
    tanggal DATE NOT NULL,
    waktu TIME NOT NULL,
    catatan TEXT,
    status VARCHAR(50) DEFAULT 'Dijadwalkan',
    waktu_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    waktu_diperbarui TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_hewan_peliharaan) REFERENCES hewan(id_hewan) ON DELETE CASCADE
);

CREATE TABLE transaksi_grooming (
    id_transaksi_grooming INT AUTO_INCREMENT PRIMARY KEY,
    id_pemesanan INT NOT NULL,
    total_jumlah DECIMAL(12, 2) NOT NULL,
    metode_pembayaran VARCHAR(50),
    gerbang_pembayaran VARCHAR(50),
    status_pembayaran VARCHAR(50) DEFAULT 'Menunggu Pembayaran',
    kode_pembayaran VARCHAR(100),
    tanggal_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pemesanan) REFERENCES booking_grooming(id_pemesanan) ON DELETE CASCADE
);nusapaws_db