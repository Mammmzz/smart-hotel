<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Atur ke tahun saat ini jika tidak ada tahun yang dipilih
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$start_of_year = $selected_year . '-01-01';
$end_of_year = $selected_year . '-12-31';

// Dapatkan tahun sebelumnya dan berikutnya untuk navigasi
$prev_year = $selected_year - 1;
$next_year = $selected_year + 1;

// Ambil pendapatan tahunan
$yearly_revenue = $conn->query("
    SELECT 
        COALESCE(SUM(bayar), 0) as total_revenue,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT id_customer) as total_customers
    FROM transaksi 
    WHERE tgl_bayar BETWEEN '$start_of_year' AND '$end_of_year'
")->fetch_assoc();

// Ambil rincian bulanan untuk tahun ini
$monthly_data = [];
for ($month = 1; $month <= 12; $month++) {
    $month_start = sprintf('%s-%02d-01', $selected_year, $month);
    $month_end = date('Y-m-t', strtotime($month_start));
    
    $monthly_result = $conn->query("
        SELECT 
            COALESCE(SUM(bayar), 0) as revenue,
            COUNT(*) as transactions,
            COUNT(DISTINCT id_customer) as customers
        FROM transaksi
        WHERE tgl_bayar BETWEEN '$month_start' AND '$month_end'
    ")->fetch_assoc();
    
    $monthly_data[] = [
        'month' => date('M', strtotime($month_start)),
        'month_num' => $month,
        'revenue' => $monthly_result['revenue'],
        'transactions' => $monthly_result['transactions'],
        'customers' => $monthly_result['customers']
    ];
}

// Ambil data check-in dan check-out untuk tahun ini
$checkins = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE YEAR(tgl_checkin) = '$selected_year'
")->fetch_assoc()['total'];

$checkouts = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE YEAR(tgl_checkout) = '$selected_year'
")->fetch_assoc()['total'];

// Ambil rata-rata durasi menginap untuk tahun ini
$avg_stay = $conn->query("
    SELECT AVG(DATEDIFF(tgl_checkout, tgl_checkin)) as avg_stay
    FROM customer
    WHERE YEAR(tgl_checkin) = '$selected_year'
")->fetch_assoc()['avg_stay'];

// Ambil tipe kamar paling populer untuk tahun ini
$popular_rooms = $conn->query("
    SELECT 
        k.type_kamar,
        COUNT(*) as bookings,
        SUM(t.bayar) as revenue
    FROM transaksi t
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE YEAR(t.tgl_bayar) = '$selected_year'
    GROUP BY k.type_kamar
    ORDER BY bookings DESC
");

// Ambil 5 bulan teratas berdasarkan pendapatan
$top_months = $conn->query("
    SELECT 
        MONTH(tgl_bayar) as month,
        COUNT(*) as transactions,
        SUM(bayar) as revenue
    FROM transaksi
    WHERE YEAR(tgl_bayar) = '$selected_year'
    GROUP BY MONTH(tgl_bayar)
    ORDER BY revenue DESC
    LIMIT 5
");

// Hitung pertumbuhan tahun-ke-tahun jika data tahun sebelumnya ada
$prev_year_revenue = $conn->query("
    SELECT COALESCE(SUM(bayar), 0) as total_revenue
    FROM transaksi 
    WHERE YEAR(tgl_bayar) = '$prev_year'
")->fetch_assoc()['total_revenue'];

$growth_percentage = 0;
if ($prev_year_revenue > 0) {
    $growth_percentage = (($yearly_revenue['total_revenue'] - $prev_year_revenue) / $prev_year_revenue) * 100;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tahunan - Smart Hotel</title>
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
        .year-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .year-nav .btn {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }
        .year-nav .btn:hover {
            background-color: var(--light-red);
            border-color: var(--light-red);
        }
        .year-display {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .stat-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
        }
        .growth-indicator {
            font-size: 1rem;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 10px;
        }
        .growth-positive {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
        }
        .growth-negative {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        .month-bar {
            height: 30px;
            background-color: var(--primary-red);
            margin-bottom: 5px;
            border-radius: 3px;
            transition: width 1s ease-in-out;
        }
        .month-label {
            font-weight: 500;
        }
        .month-value {
            font-size: 0.9rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Sertakan Sidebar -->
    <?php include '../layout/sidebar.php'; ?>

    <!-- Konten Utama dengan Sidebar -->
    <div class="content-with-sidebar">
        <div class="container-fluid">
            <!-- Header Halaman -->
            <div class="page-header">
                <h2><i class="fas fa-calendar me-2"></i>Laporan Tahunan</h2>
            </div>
            
            <!-- Navigasi Tahun -->
            <div class="year-nav">
                <a href="?year=<?= $prev_year ?>" class="btn btn-primary">
                    <i class="fas fa-chevron-left"></i> Tahun <?= $prev_year ?>
                </a>
                <div class="year-display">
                    Tahun <?= $selected_year ?>
                </div>
                <a href="?year=<?= $next_year ?>" class="btn btn-primary">
                    Tahun <?= $next_year ?> <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            
            <!-- Ringkasan Tahunan -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value text-success">
                                Rp <?= number_format($yearly_revenue['total_revenue'], 0, ',', '.') ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pendapatan Tahun <?= $selected_year ?>
                            </div>
                            <?php if ($prev_year_revenue > 0): ?>
                                <div class="growth-indicator <?= $growth_percentage >= 0 ? 'growth-positive' : 'growth-negative' ?>">
                                    <i class="fas fa-<?= $growth_percentage >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                                    <?= abs(round($growth_percentage, 1)) ?>% dari <?= $prev_year ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <div class="stat-value text-primary">
                                <?= $yearly_revenue['total_transactions'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Transaksi Tahun <?= $selected_year ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-info">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-value text-info">
                                <?= $yearly_revenue['total_customers'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pelanggan Tahun <?= $selected_year ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-bed"></i>
                            </div>
                            <div class="stat-value text-warning">
                                <?= round($avg_stay, 1) ?> hari
                            </div>
                            <div class="stat-label text-muted">
                                Rata-rata Lama Menginap
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Ringkasan Check-in/Check-out -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-door-open me-2"></i>
                                Check-in & Check-out Tahun <?= $selected_year ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 text-center">
                                    <div class="p-3">
                                        <div class="text-info mb-2">
                                            <i class="fas fa-sign-in-alt fa-3x"></i>
                                        </div>
                                        <h3 class="text-info"><?= $checkins ?></h3>
                                        <p class="text-muted mb-0">Total Check-in Tahun <?= $selected_year ?></p>
                                    </div>
                                </div>
                                <div class="col-md-6 text-center">
                                    <div class="p-3">
                                        <div class="text-warning mb-2">
                                            <i class="fas fa-sign-out-alt fa-3x"></i>
                                        </div>
                                        <h3 class="text-warning"><?= $checkouts ?></h3>
                                        <p class="text-muted mb-0">Total Check-out Tahun <?= $selected_year ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Rincian Pendapatan Bulanan -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-bar me-2"></i>
                                Pendapatan Bulanan Tahun <?= $selected_year ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php
                            // Cari pendapatan maksimal untuk penskalaan
                            $max_revenue = 1; // Avoid division by zero
                            foreach ($monthly_data as $month) {
                                if ($month['revenue'] > $max_revenue) {
                                    $max_revenue = $month['revenue'];
                                }
                            }
                            ?>
                            
                            <div class="row">
                                <?php foreach ($monthly_data as $month): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="month-label"><?= $month['month'] ?></span>
                                        <span class="month-value">Rp <?= number_format($month['revenue'], 0, ',', '.') ?></span>
                                    </div>
                                    <div class="month-bar" style="width: <?= ($month['revenue'] / $max_revenue) * 100 ?>%"></div>
                                    <div class="d-flex justify-content-between">
                                        <small class="text-muted"><?= $month['transactions'] ?> transaksi</small>
                                        <small class="text-muted"><?= $month['customers'] ?> pelanggan</small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bulan Teratas & Tipe Kamar -->
            <div class="row mb-4">
                <div class="col-lg-6 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-trophy me-2"></i>
                                Top 5 Bulan Terbaik
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($top_months->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Bulan</th>
                                                <th class="text-center">Transaksi</th>
                                                <th class="text-end">Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($month = $top_months->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= date('F', mktime(0, 0, 0, $month['month'], 10)) ?></td>
                                                <td class="text-center"><?= $month['transactions'] ?></td>
                                                <td class="text-end">Rp <?= number_format($month['revenue'], 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted my-3">Tidak ada data transaksi untuk tahun ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-star me-2"></i>
                                Tipe Kamar Terpopuler
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($popular_rooms->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Tipe Kamar</th>
                                                <th class="text-center">Booking</th>
                                                <th class="text-end">Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($room = $popular_rooms->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($room['type_kamar']) ?></td>
                                                <td class="text-center"><?= $room['bookings'] ?></td>
                                                <td class="text-end">Rp <?= number_format($room['revenue'], 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted my-3">Tidak ada data booking untuk tahun ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Print Report Button -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <a href="cetak_laporan_tahunan.php?year=<?= $selected_year ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-print me-2"></i> Cetak Laporan Tahunan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html> 