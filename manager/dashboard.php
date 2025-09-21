<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Ambil statistik komprehensif
$total_kamar = $conn->query("SELECT COUNT(*) as total FROM kamar")->fetch_assoc()['total'];
$kamar_kosong = $conn->query("SELECT COUNT(*) as total FROM kamar WHERE status = 'kosong'")->fetch_assoc()['total'];
$kamar_terisi = $conn->query("SELECT COUNT(*) as total FROM kamar WHERE status = 'terisi'")->fetch_assoc()['total'];
$total_customer = $conn->query("SELECT COUNT(*) as total FROM customer")->fetch_assoc()['total'];

// Statistik pendapatan
$pendapatan_hari_ini = $conn->query("SELECT COALESCE(SUM(bayar), 0) as total FROM transaksi WHERE DATE(tgl_bayar) = CURDATE()")->fetch_assoc()['total'];
$pendapatan_bulan_ini = $conn->query("SELECT COALESCE(SUM(bayar), 0) as total FROM transaksi WHERE MONTH(tgl_bayar) = MONTH(CURDATE()) AND YEAR(tgl_bayar) = YEAR(CURDATE())")->fetch_assoc()['total'];
$transaksi_hari_ini = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE DATE(tgl_bayar) = CURDATE()")->fetch_assoc()['total'];
$transaksi_bulan_ini = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE MONTH(tgl_bayar) = MONTH(CURDATE()) AND YEAR(tgl_bayar) = YEAR(CURDATE())")->fetch_assoc()['total'];

// Tingkat hunian
$occupancy_rate = $total_kamar > 0 ? round(($kamar_terisi / $total_kamar) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-red: #800000;
            --light-red: #a52a2a;
        }
        body {
            background-color: #f5f5f5;
        }
        .page-header {
            background-color: #800000;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <!-- Sertakan Sidebar -->
    <?php include '../layout/sidebar.php'; ?>

    <!-- Konten Utama dengan Sidebar -->
    <div class="content-with-sidebar">
    <div class="container-fluid">

                    <!-- Bagian Selamat Datang -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, var(--primary-red), var(--light-red));">
                                <div class="card-body text-white">
                                    <h2 class="mb-1">
                                        <i class="fas fa-chart-line me-2"></i>
                                        Dashboard Manager
                                    </h2>
                                    <p class="mb-0">Selamat datang, <?php echo htmlspecialchars($_SESSION['nama']); ?>! Monitor performa hotel dan analisis bisnis.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistik Pendapatan -->
                    <div class="row mb-4">
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-success mb-3">
                                        <i class="fas fa-money-bill-wave fa-3x"></i>
                                    </div>
                                    <h4 class="card-title text-success">Rp <?php echo number_format($pendapatan_hari_ini, 0, ',', '.'); ?></h4>
                                    <p class="card-text text-muted">Pendapatan Hari Ini</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-primary mb-3">
                                        <i class="fas fa-chart-bar fa-3x"></i>
                                    </div>
                                    <h4 class="card-title text-primary">Rp <?php echo number_format($pendapatan_bulan_ini, 0, ',', '.'); ?></h4>
                                    <p class="card-text text-muted">Pendapatan Bulan Ini</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-warning mb-3">
                                        <i class="fas fa-percentage fa-3x"></i>
                                    </div>
                                    <h4 class="card-title text-warning"><?php echo $occupancy_rate; ?>%</h4>
                                    <p class="card-text text-muted">Tingkat Hunian</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-info mb-3">
                                        <i class="fas fa-users fa-3x"></i>
                                    </div>
                                    <h4 class="card-title text-info"><?php echo $total_customer; ?></h4>
                                    <p class="card-text text-muted">Total Customer</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistik Kamar -->
                    <div class="row mb-4">
                        <div class="col-lg-4 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-primary mb-3">
                                        <i class="fas fa-bed fa-3x"></i>
                                    </div>
                                    <h3 class="card-title text-primary"><?php echo $total_kamar; ?></h3>
                                    <p class="card-text text-muted">Total Kamar</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-success mb-3">
                                        <i class="fas fa-door-open fa-3x"></i>
                                    </div>
                                    <h3 class="card-title text-success"><?php echo $kamar_kosong; ?></h3>
                                    <p class="card-text text-muted">Kamar Tersedia</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 col-md-6 mb-3">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-danger mb-3">
                                        <i class="fas fa-door-closed fa-3x"></i>
                                    </div>
                                    <h3 class="card-title text-danger"><?php echo $kamar_terisi; ?></h3>
                                    <p class="card-text text-muted">Kamar Terisi</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Akses Cepat Laporan -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        Laporan & Analisis
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-4 col-md-6 mb-3">
                                            <a href="laporan_harian.php" class="btn btn-outline-primary w-100 py-3">
                                                <i class="fas fa-calendar-day fa-2x mb-2 d-block"></i>
                                                Laporan Harian
                                            </a>
                                        </div>
                                        <div class="col-lg-4 col-md-6 mb-3">
                                            <a href="laporan_bulanan.php" class="btn btn-outline-success w-100 py-3">
                                                <i class="fas fa-calendar-alt fa-2x mb-2 d-block"></i>
                                                Laporan Bulanan
                                            </a>
                                        </div>
                                        <div class="col-lg-4 col-md-6 mb-3">
                                            <a href="laporan_tahunan.php" class="btn btn-outline-warning w-100 py-3">
                                                <i class="fas fa-calendar fa-2x mb-2 d-block"></i>
                                                Laporan Tahunan
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tinjauan Performa -->
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-line me-2"></i>
                                        Performa Hari Ini
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <h4 class="text-primary"><?php echo $transaksi_hari_ini; ?></h4>
                                            <p class="text-muted mb-0">Transaksi</p>
                                        </div>
                                        <div class="col-6">
                                            <h4 class="text-success">Rp <?php echo number_format($pendapatan_hari_ini, 0, ',', '.'); ?></h4>
                                            <p class="text-muted mb-0">Pendapatan</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-bar me-2"></i>
                                        Performa Bulan Ini
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <h4 class="text-primary"><?php echo $transaksi_bulan_ini; ?></h4>
                                            <p class="text-muted mb-0">Transaksi</p>
                                        </div>
                                        <div class="col-6">
                                            <h4 class="text-success">Rp <?php echo number_format($pendapatan_bulan_ini, 0, ',', '.'); ?></h4>
                                            <p class="text-muted mb-0">Pendapatan</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html>
