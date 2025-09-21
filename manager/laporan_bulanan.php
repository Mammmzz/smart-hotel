<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Atur ke bulan saat ini jika tidak ada bulan yang dipilih
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$start_of_month = date('Y-m-01', strtotime($selected_month));
$end_of_month = date('Y-m-t', strtotime($selected_month));

// Dapatkan bulan sebelumnya dan berikutnya untuk navigasi
$prev_month = date('Y-m', strtotime('-1 month', strtotime($start_of_month)));
$next_month = date('Y-m', strtotime('+1 month', strtotime($start_of_month)));

// Format bulan untuk ditampilkan
$formatted_month = date('F Y', strtotime($start_of_month));

// Ambil pendapatan bulanan
$monthly_revenue = $conn->query("
    SELECT 
        COALESCE(SUM(bayar), 0) as total_revenue,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT id_customer) as total_customers
    FROM transaksi 
    WHERE tgl_bayar BETWEEN '$start_of_month' AND '$end_of_month'
")->fetch_assoc();

// Ambil rincian harian untuk bulan ini
$daily_data = [];
$current_date = $start_of_month;
while ($current_date <= $end_of_month) {
    $daily_revenue = $conn->query("
        SELECT 
            COALESCE(SUM(bayar), 0) as revenue,
            COUNT(*) as transactions
        FROM transaksi 
        WHERE DATE(tgl_bayar) = '$current_date'
    ")->fetch_assoc();
    
    $daily_data[] = [
        'date' => date('d', strtotime($current_date)),
        'day' => date('D', strtotime($current_date)),
        'revenue' => $daily_revenue['revenue'],
        'transactions' => $daily_revenue['transactions']
    ];
    
    $current_date = date('Y-m-d', strtotime('+1 day', strtotime($current_date)));
}

// Ambil data check-in dan check-out untuk bulan ini
$checkins = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE DATE(tgl_checkin) BETWEEN '$start_of_month' AND '$end_of_month'
")->fetch_assoc()['total'];

$checkouts = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE DATE(tgl_checkout) BETWEEN '$start_of_month' AND '$end_of_month'
")->fetch_assoc()['total'];

// Ambil rata-rata durasi menginap untuk bulan ini
$avg_stay = $conn->query("
    SELECT AVG(DATEDIFF(tgl_checkout, tgl_checkin)) as avg_stay
    FROM customer
    WHERE tgl_checkin BETWEEN '$start_of_month' AND '$end_of_month'
")->fetch_assoc()['avg_stay'];

// Ambil tipe kamar paling populer untuk bulan ini
$popular_rooms = $conn->query("
    SELECT 
        k.type_kamar,
        COUNT(*) as bookings,
        SUM(t.bayar) as revenue
    FROM transaksi t
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE t.tgl_bayar BETWEEN '$start_of_month' AND '$end_of_month'
    GROUP BY k.type_kamar
    ORDER BY bookings DESC
");

// Ambil 5 hari teratas berdasarkan pendapatan
$top_days = $conn->query("
    SELECT 
        DATE(tgl_bayar) as date,
        COUNT(*) as transactions,
        SUM(bayar) as revenue
    FROM transaksi
    WHERE tgl_bayar BETWEEN '$start_of_month' AND '$end_of_month'
    GROUP BY DATE(tgl_bayar)
    ORDER BY revenue DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - Smart Hotel</title>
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
        .month-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .month-nav .btn {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }
        .month-nav .btn:hover {
            background-color: var(--light-red);
            border-color: var(--light-red);
        }
        .month-display {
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
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
        .calendar-header {
            text-align: center;
            font-weight: bold;
            padding: 10px;
            background-color: #f8f9fa;
        }
        .calendar-day {
            padding: 10px;
            border-radius: 5px;
            background-color: white;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        .calendar-day.has-data {
            background-color: rgba(128, 0, 0, 0.1);
        }
        .day-number {
            font-size: 1.2rem;
            font-weight: bold;
        }
        .day-revenue {
            font-size: 0.8rem;
            color: #198754;
        }
        .day-transactions {
            font-size: 0.8rem;
            color: #0d6efd;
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
                <h2><i class="fas fa-calendar-alt me-2"></i>Laporan Bulanan</h2>
            </div>
            
            <!-- Navigasi Bulan -->
            <div class="month-nav">
                <a href="?month=<?= $prev_month ?>" class="btn btn-primary">
                    <i class="fas fa-chevron-left"></i> Bulan Sebelumnya
                </a>
                <div class="month-display">
                    <?= $formatted_month ?>
                </div>
                <a href="?month=<?= $next_month ?>" class="btn btn-primary">
                    Bulan Berikutnya <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            
            <!-- Ringkasan Bulanan -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value text-success">
                                Rp <?= number_format($monthly_revenue['total_revenue'], 0, ',', '.') ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pendapatan Bulan Ini
                            </div>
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
                                <?= $monthly_revenue['total_transactions'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Transaksi Bulan Ini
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
                                <?= $monthly_revenue['total_customers'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pelanggan Bulan Ini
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
                                Check-in & Check-out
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
                                        <p class="text-muted mb-0">Total Check-in Bulan Ini</p>
                                    </div>
                                </div>
                                <div class="col-md-6 text-center">
                                    <div class="p-3">
                                        <div class="text-warning mb-2">
                                            <i class="fas fa-sign-out-alt fa-3x"></i>
                                        </div>
                                        <h3 class="text-warning"><?= $checkouts ?></h3>
                                        <p class="text-muted mb-0">Total Check-out Bulan Ini</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Kalender Bulanan -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar me-2"></i>
                                Kalender Transaksi Bulan <?= $formatted_month ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="calendar-grid">
                                <!-- Header kalender (nama hari) -->
                                <div class="calendar-header">Min</div>
                                <div class="calendar-header">Sen</div>
                                <div class="calendar-header">Sel</div>
                                <div class="calendar-header">Rab</div>
                                <div class="calendar-header">Kam</div>
                                <div class="calendar-header">Jum</div>
                                <div class="calendar-header">Sab</div>
                                
                                <?php
                                // Tambahkan sel kosong untuk hari sebelum awal bulan
                                $first_day_of_week = date('w', strtotime($start_of_month)); // 0 (Sunday) to 6 (Saturday)
                                for ($i = 0; $i < $first_day_of_week; $i++) {
                                    echo '<div class="calendar-day" style="visibility: hidden;"></div>';
                                }
                                
                                // Tambahkan sel untuk setiap hari dalam sebulan
                                foreach ($daily_data as $day) {
                                    $has_data = $day['transactions'] > 0;
                                    echo '<div class="calendar-day ' . ($has_data ? 'has-data' : '') . '">';
                                    echo '<div class="day-number">' . $day['date'] . '</div>';
                                    if ($has_data) {
                                        echo '<div class="day-revenue">Rp ' . number_format($day['revenue'], 0, ',', '.') . '</div>';
                                        echo '<div class="day-transactions">' . $day['transactions'] . ' trx</div>';
                                    }
                                    echo '</div>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Hari Teratas & Tipe Kamar -->
            <div class="row mb-4">
                <div class="col-lg-6 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-trophy me-2"></i>
                                Top 5 Hari Terbaik
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($top_days->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th class="text-center">Transaksi</th>
                                                <th class="text-end">Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($day = $top_days->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= date('d F Y (D)', strtotime($day['date'])) ?></td>
                                                <td class="text-center"><?= $day['transactions'] ?></td>
                                                <td class="text-end">Rp <?= number_format($day['revenue'], 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted my-3">Tidak ada data transaksi untuk bulan ini</p>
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
                                <p class="text-center text-muted my-3">Tidak ada data booking untuk bulan ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Print Report Button -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <a href="cetak_laporan_bulanan.php?month=<?= $selected_month ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-print me-2"></i> Cetak Laporan Bulanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html> 