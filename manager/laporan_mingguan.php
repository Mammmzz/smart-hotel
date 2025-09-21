<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Atur ke minggu saat ini jika tidak ada tanggal yang dipilih
$selected_date = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');
$start_of_week = date('Y-m-d', strtotime('monday this week', strtotime($selected_date)));
$end_of_week = date('Y-m-d', strtotime('sunday this week', strtotime($selected_date)));

// Dapatkan minggu sebelumnya dan berikutnya untuk navigasi
$prev_week = date('Y-m-d', strtotime('-1 week', strtotime($start_of_week)));
$next_week = date('Y-m-d', strtotime('+1 week', strtotime($start_of_week)));

// Format tanggal untuk ditampilkan
$formatted_start = date('d M Y', strtotime($start_of_week));
$formatted_end = date('d M Y', strtotime($end_of_week));

// Ambil pendapatan mingguan
$weekly_revenue = $conn->query("
    SELECT 
        COALESCE(SUM(bayar), 0) as total_revenue,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT id_customer) as total_customers
    FROM transaksi 
    WHERE tgl_bayar BETWEEN '$start_of_week' AND '$end_of_week'
")->fetch_assoc();

// Ambil rincian harian untuk minggu ini
$daily_data = [];
$current_date = $start_of_week;
while ($current_date <= $end_of_week) {
    $daily_revenue = $conn->query("
        SELECT 
            COALESCE(SUM(bayar), 0) as revenue,
            COUNT(*) as transactions
        FROM transaksi 
        WHERE DATE(tgl_bayar) = '$current_date'
    ")->fetch_assoc();
    
    $daily_data[] = [
        'date' => date('D, d M', strtotime($current_date)),
        'revenue' => $daily_revenue['revenue'],
        'transactions' => $daily_revenue['transactions']
    ];
    
    $current_date = date('Y-m-d', strtotime('+1 day', strtotime($current_date)));
}

// Ambil data okupansi kamar untuk minggu ini
$room_occupancy = $conn->query("
    SELECT 
        COUNT(*) as total_bookings,
        AVG(DATEDIFF(tgl_checkout, tgl_checkin)) as avg_stay_duration
    FROM transaksi t
    JOIN customer c ON t.id_customer = c.id_customer
    WHERE 
        (c.tgl_checkin BETWEEN '$start_of_week' AND '$end_of_week') OR
        (c.tgl_checkout BETWEEN '$start_of_week' AND '$end_of_week') OR
        (c.tgl_checkin <= '$start_of_week' AND c.tgl_checkout >= '$end_of_week')
")->fetch_assoc();

// Ambil tipe kamar paling populer untuk minggu ini
$popular_rooms = $conn->query("
    SELECT 
        k.type_kamar,
        COUNT(*) as bookings,
        SUM(t.bayar) as revenue
    FROM transaksi t
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE t.tgl_bayar BETWEEN '$start_of_week' AND '$end_of_week'
    GROUP BY k.type_kamar
    ORDER BY bookings DESC
    LIMIT 5
");

// Ambil transaksi terbaru
$recent_transactions = $conn->query("
    SELECT 
        t.id_transaksi,
        c.nama as customer_name,
        k.type_kamar,
        k.no_kamar,
        t.bayar,
        t.tgl_bayar,
        c.tgl_checkin,
        c.tgl_checkout
    FROM transaksi t
    JOIN customer c ON t.id_customer = c.id_customer
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE t.tgl_bayar BETWEEN '$start_of_week' AND '$end_of_week'
    ORDER BY t.tgl_bayar DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Mingguan - Smart Hotel</title>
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
        .date-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .date-nav .btn {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }
        .date-nav .btn:hover {
            background-color: var(--light-red);
            border-color: var(--light-red);
        }
        .date-display {
            font-size: 1.2rem;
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
        .daily-chart {
            height: 300px;
            margin-bottom: 30px;
        }
        .table-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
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
                <h2><i class="fas fa-calendar-week me-2"></i>Laporan Mingguan</h2>
            </div>
            
            <!-- Navigasi Tanggal -->
            <div class="date-nav">
                <a href="?week=<?= $prev_week ?>" class="btn btn-primary">
                    <i class="fas fa-chevron-left"></i> Minggu Sebelumnya
                </a>
                <div class="date-display">
                    <?= $formatted_start ?> - <?= $formatted_end ?>
                </div>
                <a href="?week=<?= $next_week ?>" class="btn btn-primary">
                    Minggu Berikutnya <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            
            <!-- Ringkasan Mingguan -->
            <div class="row mb-4">
                <div class="col-lg-4 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value text-success">
                                Rp <?= number_format($weekly_revenue['total_revenue'], 0, ',', '.') ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pendapatan Minggu Ini
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <div class="stat-value text-primary">
                                <?= $weekly_revenue['total_transactions'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Transaksi Minggu Ini
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-info">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-value text-info">
                                <?= $weekly_revenue['total_customers'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pelanggan Minggu Ini
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Rincian Harian -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-bar me-2"></i>
                                Pendapatan Harian
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Hari</th>
                                            <th class="text-center">Transaksi</th>
                                            <th class="text-end">Pendapatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($daily_data as $day): ?>
                                        <tr>
                                            <td><?= $day['date'] ?></td>
                                            <td class="text-center"><?= $day['transactions'] ?></td>
                                            <td class="text-end">Rp <?= number_format($day['revenue'], 0, ',', '.') ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th>Total Minggu Ini</th>
                                            <th class="text-center"><?= $weekly_revenue['total_transactions'] ?></th>
                                            <th class="text-end">Rp <?= number_format($weekly_revenue['total_revenue'], 0, ',', '.') ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Okupansi Kamar & Tipe Kamar Populer -->
            <div class="row mb-4">
                <div class="col-lg-6 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-bed me-2"></i>
                                Okupansi Kamar
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-around text-center">
                                <div>
                                    <h3 class="text-primary"><?= $room_occupancy['total_bookings'] ?></h3>
                                    <p class="text-muted mb-0">Total Booking</p>
                                </div>
                                <div>
                                    <h3 class="text-success"><?= round($room_occupancy['avg_stay_duration'], 1) ?> hari</h3>
                                    <p class="text-muted mb-0">Rata-rata Lama Menginap</p>
                                </div>
                            </div>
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
                                    <table class="table table-sm">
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
                                <p class="text-center text-muted my-3">Tidak ada data booking untuk minggu ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaksi Terbaru -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-receipt me-2"></i>
                                Transaksi Terbaru
                            </h5>
                            <a href="cetak_laporan_mingguan.php?week=<?= $selected_date ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-print me-1"></i> Cetak Laporan
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if ($recent_transactions->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Pelanggan</th>
                                                <th>Kamar</th>
                                                <th>Check-in</th>
                                                <th>Check-out</th>
                                                <th>Tgl Bayar</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $transaction['id_transaksi'] ?></td>
                                                <td><?= htmlspecialchars($transaction['customer_name']) ?></td>
                                                <td><?= htmlspecialchars($transaction['type_kamar']) ?> (<?= $transaction['no_kamar'] ?>)</td>
                                                <td><?= date('d/m/Y', strtotime($transaction['tgl_checkin'])) ?></td>
                                                <td><?= date('d/m/Y', strtotime($transaction['tgl_checkout'])) ?></td>
                                                <td><?= date('d/m/Y', strtotime($transaction['tgl_bayar'])) ?></td>
                                                <td class="text-end">Rp <?= number_format($transaction['bayar'], 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted my-3">Tidak ada transaksi untuk minggu ini</p>
                            <?php endif; ?>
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