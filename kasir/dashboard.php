<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    header('Location: ../login.php');
    exit();
}

// Ambil statistik dasbor
$total_kamar = $conn->query("SELECT COUNT(*) as total FROM kamar")->fetch_assoc()['total'];
$kamar_kosong = $conn->query("SELECT COUNT(*) as total FROM kamar WHERE status = 'kosong'")->fetch_assoc()['total'];
$kamar_terisi = $conn->query("SELECT COUNT(*) as total FROM kamar WHERE status = 'terisi'")->fetch_assoc()['total'];
$total_customer = $conn->query("SELECT COUNT(*) as total FROM customer")->fetch_assoc()['total'];
$transaksi_hari_ini = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE DATE(tgl_bayar) = CURDATE()")->fetch_assoc()['total'];
$pendapatan_hari_ini = $conn->query("SELECT COALESCE(SUM(bayar), 0) as total FROM transaksi WHERE DATE(tgl_bayar) = CURDATE()")->fetch_assoc()['total'];

// Ambil tipe kamar untuk ditampilkan
$room_types = $conn->query("SELECT DISTINCT type_kamar, harga, COUNT(*) as jumlah FROM kamar GROUP BY type_kamar, harga ORDER BY harga ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
    <link rel="stylesheet" href="../assets/css/dashboard-components.css">
</head>
<body>

    <?php require_once '../layout/navbar.php'; ?>

    <!-- Bagian Hero - Gaya Foto Persis -->
    <div class="hero-section">
        <img src="https://images.unsplash.com/photo-1549294413-26f195200c16?ixlib=rb-4.0.3&auto=format&fit=crop&w=1964&q=80" 
             alt="Smart Hotel" class="hero-image" />
    </div>

    <!-- Konten Utama -->
    <div class="content-section">
        <!-- Bagian Selamat Datang -->
        <h1 class="welcome-title">WELCOME TO SMART HOTEL</h1>
        
        <!-- Deskripsi Hotel -->
        <div class="hotel-description">
            <strong>Smart Hotel:</strong><br>
            Smart hotel adalah hotel yang menggunakan teknologi terdepan yang lengkap sejaran efisien, 
            dari pengalaman tamu. Dengan memanfaatkan Internet of Things (IoT), kecerdasan buatan (AI), dan sistem 
            otomatisasi, smart hotel menciptakan lingkungan yang lebih responsif terhadap kebutuhan dan preferensi 
            Smart hotel bukan hanya tentang teknologi, tetapi juga tentang menciptakan pengalaman menginap yang lebih 
            canggih, nyaman, dan efisien melalui teknologi ini memungkinkan hotel untuk lebih responsif terhadap 
            kebutuhan tamu, sambil meningkatkan pengalaman yang lebih efisien dan ramah lingkungan.
        </div>

        <!-- Panel Kontrol Kasir -->
        <div class="kasir-controls">
            <h3 style="color: #1565c0; margin-bottom: 20px;">Panel Kontrol Kasir - <?php echo htmlspecialchars($_SESSION['nama']); ?></h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_kamar; ?></div>
                    <div class="stat-label">Total Kamar</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $kamar_kosong; ?></div>
                    <div class="stat-label">Kamar Kosong</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $kamar_terisi; ?></div>
                    <div class="stat-label">Kamar Terisi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $transaksi_hari_ini; ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
            </div>
            <div>
                <a href="cek_kamar.php" class="kasir-button">🔍 CEK KAMAR</a>
                <a href="tambah_customer.php" class="kasir-button">👥 CUSTOMER BARU</a>
                <a href="checkin.php" class="kasir-button">💳 CHECK IN</a>
                <a href="checkout.php" class="kasir-button">🚪 CHECK OUT</a>
                <a href="cetak_struk.php" class="kasir-button">🖨️ CETAK STRUK</a>
            </div>
        </div>

        <!-- Bagian Lokasi -->
        <div class="location-section">
            <h2 class="location-title">KAMI BERADA DI:</h2>
            <p>Jl. Luxuria Megamendung No KM.5, Tempel Cahayatunggal<br>
            Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta</p>
        </div>

        <!-- Bagian Galeri -->
        <div class="gallery-section">
            <h3 class="section-title">
                <i class="fas fa-images"></i> Galeri Kamar
            </h3>
            <div class="gallery-grid">
                <?php 
                $room_types->data_seek(0);
                $room_icons = ['fas fa-bed', 'fas fa-star', 'fas fa-crown'];
                $room_colors = ['primary', 'success', 'warning'];
                $i = 0;
                while ($room = $room_types->fetch_assoc()):
                    if ($i >= 3) break;
                ?>
                <div class="room-card <?php echo $room_colors[$i]; ?>">
                    <div class="room-header">
                        <div class="room-icon">
                            <i class="<?php echo $room_icons[$i]; ?>"></i>
                        </div>
                        <div class="room-badge">Tersedia</div>
                    </div>
                    <div class="room-content">
                        <h4 class="room-type"><?php echo htmlspecialchars($room['type_kamar']); ?></h4>
                        <div class="room-price">
                            <span class="currency">Rp</span>
                            <span class="amount"><?php echo number_format($room['harga'], 0, ',', '.'); ?></span>
                            <span class="period">/malam</span>
                        </div>
                        <a href="cek_kamar.php?type=<?php echo urlencode($room['type_kamar']); ?>" class="room-btn">
                            <i class="fas fa-eye"></i> Lihat Detail
                        </a>
                    </div>
                </div>
                <?php 
                $i++; 
                endwhile; 
                ?>
            </div>
        </div>
    </div>

    <?php require_once '../layout/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>