<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Atur ke tanggal saat ini jika tidak ada tanggal yang dipilih
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$prev_day = date('Y-m-d', strtotime('-1 day', strtotime($selected_date)));
$next_day = date('Y-m-d', strtotime('+1 day', strtotime($selected_date)));

// Format tanggal untuk ditampilkan
$formatted_date = date('d F Y', strtotime($selected_date));

// Ambil pendapatan harian
$daily_revenue = $conn->query("
    SELECT 
        COALESCE(SUM(bayar), 0) as total_revenue,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT id_customer) as total_customers
    FROM transaksi 
    WHERE DATE(tgl_bayar) = '$selected_date'
")->fetch_assoc();

// Ambil data check-in dan check-out hari ini
$checkins = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE DATE(tgl_checkin) = '$selected_date'
")->fetch_assoc()['total'];

$checkouts = $conn->query("
    SELECT COUNT(*) as total
    FROM customer
    WHERE DATE(tgl_checkout) = '$selected_date'
")->fetch_assoc()['total'];

// Ambil data hunian kamar hari ini
$room_status = $conn->query("
    SELECT 
        status,
        COUNT(*) as total
    FROM kamar
    GROUP BY status
");

$room_data = [
    'terisi' => 0,
    'kosong' => 0
];

while ($row = $room_status->fetch_assoc()) {
    $room_data[$row['status']] = $row['total'];
}

$total_rooms = $room_data['terisi'] + $room_data['kosong'];
$occupancy_rate = $total_rooms > 0 ? round(($room_data['terisi'] / $total_rooms) * 100, 1) : 0;

// Ambil data transaksi hari ini
$transactions = $conn->query("
    SELECT 
        t.id_transaksi,
        c.nama as customer_name,
        k.type_kamar,
        k.no_kamar,
        t.bayar,
        t.tgl_bayar,
        c.tgl_checkin,
        c.tgl_checkout,
        DATEDIFF(c.tgl_checkout, c.tgl_checkin) as nights
    FROM transaksi t
    JOIN customer c ON t.id_customer = c.id_customer
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE DATE(t.tgl_bayar) = '$selected_date'
    ORDER BY t.tgl_bayar DESC
");

// Ambil rincian per jam
$hourly_data = [];
for ($hour = 0; $hour < 24; $hour++) {
    $start_hour = sprintf('%02d:00:00', $hour);
    $end_hour = sprintf('%02d:59:59', $hour);
    
    $hourly_result = $conn->query("
        SELECT 
            COUNT(*) as transactions,
            COALESCE(SUM(bayar), 0) as revenue
        FROM transaksi
        WHERE DATE(tgl_bayar) = '$selected_date'
        AND TIME(tgl_bayar) BETWEEN '$start_hour' AND '$end_hour'
    ")->fetch_assoc();
    
    $hourly_data[] = [
        'hour' => sprintf('%02d:00', $hour),
        'transactions' => $hourly_result['transactions'],
        'revenue' => $hourly_result['revenue']
    ];
}

// Ambil rincian tipe kamar
$room_types = $conn->query("
    SELECT 
        k.type_kamar,
        COUNT(*) as bookings,
        SUM(t.bayar) as revenue
    FROM transaksi t
    JOIN kamar k ON t.id_kamar = k.id_kamar
    WHERE DATE(t.tgl_bayar) = '$selected_date'
    GROUP BY k.type_kamar
    ORDER BY bookings DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Harian - Smart Hotel</title>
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
        .hourly-chart {
            height: 300px;
            margin-bottom: 30px;
        }
        .table-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        .hour-cell {
            font-weight: 500;
        }
        .hour-active {
            background-color: rgba(128, 0, 0, 0.1);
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
                <h2><i class="fas fa-calendar-day me-2"></i>Laporan Harian</h2>
            </div>
            
            <!-- Navigasi Tanggal -->
            <div class="date-nav">
                <a href="?date=<?= $prev_day ?>" class="btn btn-primary">
                    <i class="fas fa-chevron-left"></i> Hari Sebelumnya
                </a>
                <div class="date-display">
                    <?= $formatted_date ?>
                </div>
                <a href="?date=<?= $next_day ?>" class="btn btn-primary">
                    Hari Berikutnya <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            
            <!-- Ringkasan Harian -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value text-success">
                                Rp <?= number_format($daily_revenue['total_revenue'], 0, ',', '.') ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Pendapatan Hari Ini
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
                                <?= $daily_revenue['total_transactions'] ?>
                            </div>
                            <div class="stat-label text-muted">
                                Total Transaksi Hari Ini
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-info">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="stat-value text-info">
                                <?= $checkins ?>
                            </div>
                            <div class="stat-label text-muted">
                                Check-in Hari Ini
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card stat-card bg-white border-0">
                        <div class="card-body text-center">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-sign-out-alt"></i>
                            </div>
                            <div class="stat-value text-warning">
                                <?= $checkouts ?>
                            </div>
                            <div class="stat-label text-muted">
                                Check-out Hari Ini
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Status Kamar -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-bed me-2"></i>
                                Status Kamar
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-4 text-center">
                                    <div class="p-3">
                                        <h3 class="text-primary"><?= $total_rooms ?></h3>
                                        <p class="text-muted mb-0">Total Kamar</p>
                                    </div>
                                </div>
                                <div class="col-lg-4 text-center">
                                    <div class="p-3">
                                        <h3 class="text-danger"><?= $room_data['terisi'] ?></h3>
                                        <p class="text-muted mb-0">Kamar Terisi</p>
                                    </div>
                                </div>
                                <div class="col-lg-4 text-center">
                                    <div class="p-3">
                                        <h3 class="text-success"><?= $room_data['kosong'] ?></h3>
                                        <p class="text-muted mb-0">Kamar Kosong</p>
                                    </div>
                                </div>
                            </div>
                            <div class="progress mt-3" style="height: 25px;">
                                <div class="progress-bar bg-danger" role="progressbar" 
                                     style="width: <?= $occupancy_rate ?>%;" 
                                     aria-valuenow="<?= $occupancy_rate ?>" aria-valuemin="0" aria-valuemax="100">
                                    <?= $occupancy_rate ?>% Terisi
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Rincian Per Jam -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-clock me-2"></i>
                                Transaksi Per Jam
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Jam</th>
                                            <th class="text-center">Transaksi</th>
                                            <th class="text-end">Pendapatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $current_hour = date('H');
                                        foreach ($hourly_data as $hour_data): 
                                            $is_current_hour = (date('H:00', strtotime($hour_data['hour'])) == $current_hour.':00') && ($selected_date == date('Y-m-d'));
                                        ?>
                                        <tr class="<?= $is_current_hour ? 'hour-active' : '' ?>">
                                            <td class="hour-cell"><?= $hour_data['hour'] ?></td>
                                            <td class="text-center"><?= $hour_data['transactions'] ?></td>
                                            <td class="text-end">Rp <?= number_format($hour_data['revenue'], 0, ',', '.') ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th>Total Hari Ini</th>
                                            <th class="text-center"><?= $daily_revenue['total_transactions'] ?></th>
                                            <th class="text-end">Rp <?= number_format($daily_revenue['total_revenue'], 0, ',', '.') ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Rincian Tipe Kamar & Transaksi -->
            <div class="row mb-4">
                <div class="col-lg-5 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">
                                <i class="fas fa-star me-2"></i>
                                Tipe Kamar
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($room_types->num_rows > 0): ?>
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
                                            <?php while ($room = $room_types->fetch_assoc()): ?>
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
                                <p class="text-center text-muted my-3">Tidak ada data booking untuk hari ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7 mb-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-receipt me-2"></i>
                                Transaksi Hari Ini
                            </h5>
                            <a href="cetak_laporan_harian.php?date=<?= $selected_date ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-print me-1"></i> Cetak Laporan
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if ($transactions->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Pelanggan</th>
                                                <th>Kamar</th>
                                                <th>Malam</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($transaction = $transactions->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $transaction['id_transaksi'] ?></td>
                                                <td><?= htmlspecialchars($transaction['customer_name']) ?></td>
                                                <td><?= htmlspecialchars($transaction['type_kamar']) ?> (<?= $transaction['no_kamar'] ?>)</td>
                                                <td><?= $transaction['nights'] ?></td>
                                                <td class="text-end">Rp <?= number_format($transaction['bayar'], 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted my-3">Tidak ada transaksi untuk hari ini</p>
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