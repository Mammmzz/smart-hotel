<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    header('Location: ../login.php');
    exit();
}

// Jika ID struk diberikan, tampilkan struk
if (isset($_GET['id'])) {
    $id_transaksi = intval($_GET['id']);
    
    // Ambil detail transaksi
    $query = "SELECT t.*, c.nama as customer_name, c.no_hp, c.alamat, c.tgl_checkin, c.tgl_checkout, 
              k.no_kamar, k.type_kamar, k.harga, k.fasilitas, 
              ks.nama as kasir_name
        FROM transaksi t 
        JOIN customer c ON t.id_customer = c.id_customer 
        JOIN kamar k ON t.id_kamar = k.id_kamar 
              JOIN kasir ks ON t.id_kasir = ks.id_kasir
              WHERE t.id_transaksi = $id_transaksi";

    $result = mysqli_query($conn, $query);

    if (!$result || mysqli_num_rows($result) == 0) {
        header('Location: cetak_struk.php?error=Data+transaksi+tidak+ditemukan');
        exit();
    }

    $transaction = mysqli_fetch_assoc($result);

    // Hitung jumlah malam
    $check_in = new DateTime($transaction['tgl_checkin']);
    $check_out = new DateTime($transaction['tgl_checkout']);
    $interval = $check_in->diff($check_out);
    $nights = $interval->days;
    if ($nights == 0) $nights = 1; // Minimal 1 malam

    // Hitung total harga
    $total_price = $transaction['harga'] * $nights;

    // Buat nomor invoice
    $invoice_number = 'INV-' . date('Ymd') . '-' . $id_transaksi;

    // Perbarui transaksi dengan total harga jika belum diatur
    if ($transaction['bayar'] == 0) {
        $update_query = "UPDATE transaksi SET bayar = $total_price WHERE id_transaksi = $id_transaksi";
        mysqli_query($conn, $update_query);
        $transaction['bayar'] = $total_price;
    }
    
    // Format tanggal
    function formatDate($date) {
        return date('d F Y', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
            body {
                background-color: #f5f5f5;
                font-family: Arial, sans-serif;
            }
            .receipt-container {
                max-width: 800px;
                margin: 30px auto;
                background-color: #fff;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
                border-radius: 10px;
                overflow: hidden;
            }
            .receipt-header {
                background-color: #800000;
                color: white;
                padding: 20px;
                text-align: center;
            }
            .receipt-title {
                font-size: 24px;
                font-weight: bold;
                margin: 0;
            }
            .receipt-subtitle {
            font-size: 14px;
                opacity: 0.8;
            }
            .receipt-body {
                padding: 30px;
            }
            .receipt-info {
                margin-bottom: 30px;
            }
            .receipt-info-row {
            display: flex;
            justify-content: space-between;
                margin-bottom: 10px;
            }
            .receipt-info-label {
                font-weight: bold;
                color: #555;
            }
            .receipt-divider {
                border-top: 1px dashed #ddd;
                margin: 20px 0;
            }
            .receipt-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
            }
            .receipt-table th {
                background-color: #f8f9fa;
                padding: 12px;
                text-align: left;
            }
            .receipt-table td {
                padding: 12px;
                border-top: 1px solid #eee;
            }
        .receipt-total {
                font-size: 18px;
            font-weight: bold;
                text-align: right;
                margin-top: 20px;
            }
            .receipt-footer {
                background-color: #f8f9fa;
                padding: 20px;
                text-align: center;
                font-size: 14px;
                color: #666;
                border-top: 1px solid #eee;
            }
            .receipt-actions {
                display: flex;
                justify-content: center;
                margin-top: 20px;
                gap: 10px;
            }
            .btn-print {
                background-color: #800000;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                transition: all 0.3s;
            }
            .btn-print:hover {
                background-color: #600000;
                transform: translateY(-2px);
            }
            .print-only {
                display: none;
            }
            @media print {
                body {
                    background-color: #fff;
                }
                .receipt-container {
                    box-shadow: none;
                    margin: 0;
                    max-width: 100%;
                }
                .no-print {
                    display: none;
                }
                .print-only {
                    display: block;
                }
        }
    </style>
</head>
    <body>
        <div class="container">
            <div class="receipt-container">
                <div class="receipt-header">
                    <h1 class="receipt-title">SMART HOTEL</h1>
                    <p class="receipt-subtitle">Jl. Hotel Pintar No. 123, Kota Pintar</p>
    </div>

                <div class="receipt-body">
                    <div class="receipt-info">
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">No. Invoice:</div>
                            <div><?= $invoice_number ?></div>
                                </div>
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Tanggal:</div>
                            <div><?= date('d F Y') ?></div>
                        </div>
                    </div>

                    <div class="receipt-divider"></div>
                    
                    <div class="receipt-info">
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Nama Tamu:</div>
                            <div><?= htmlspecialchars($transaction['customer_name']) ?></div>
                        </div>
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">No. Telepon:</div>
                            <div><?= htmlspecialchars($transaction['no_hp']) ?></div>
                        </div>
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Check-in:</div>
                            <div><?= formatDate($transaction['tgl_checkin']) ?></div>
                        </div>
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Check-out:</div>
                            <div><?= formatDate($transaction['tgl_checkout']) ?></div>
                        </div>
                    </div>

                    <div class="receipt-divider"></div>
                    
                    <table class="receipt-table">
                        <thead>
                            <tr>
                                <th>Deskripsi</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($transaction['type_kamar']) ?> - Kamar <?= htmlspecialchars($transaction['no_kamar']) ?>
                                    <div class="small text-muted">
                                        <?= formatDate($transaction['tgl_checkin']) ?> s/d <?= formatDate($transaction['tgl_checkout']) ?>
                                </div>
                                </td>
                                <td>Rp <?= number_format($transaction['harga'], 0, ',', '.') ?></td>
                                <td><?= $nights ?> malam</td>
                                <td>Rp <?= number_format($total_price, 0, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="receipt-total">
                        Total Pembayaran: Rp <?= number_format($transaction['bayar'], 0, ',', '.') ?>
                            </div>

                    <div class="receipt-divider"></div>
                    
                    <div class="receipt-info">
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Status Pembayaran:</div>
                            <div><span class="badge bg-success">LUNAS</span></div>
                        </div>
                        <div class="receipt-info-row">
                            <div class="receipt-info-label">Kasir:</div>
                            <div><?= htmlspecialchars($transaction['kasir_name']) ?></div>
                                </div>
                                </div>
                            </div>

                <div class="receipt-footer">
                    <p>Terima kasih telah memilih Smart Hotel untuk kenyamanan menginap Anda.</p>
                    <p class="mb-0">Untuk pertanyaan, hubungi kami di 0812-3456-7890</p>
                            </div>

                <div class="receipt-actions no-print">
                    <button onclick="window.print()" class="btn-print">
                        <i class="fas fa-print me-2"></i> Cetak Struk
                    </button>
                    <a href="cetak_struk.php" class="btn-print">
                        <i class="fas fa-arrow-left me-2"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <!-- Skrip untuk mencetak hanya ketika tombol ditekan -->
        <script>
            // Tidak ada cetak otomatis, hanya saat tombol ditekan
        </script>
    </body>
    </html>
                                <?php
    exit(); // Hentikan eksekusi lebih lanjut
}

// Ambil parameter filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Kueri dasar
$query = "SELECT t.id_transaksi, t.tgl_bayar, t.bayar, t.status_transaksi,
                 c.nama AS nama_customer, c.tgl_checkin, c.tgl_checkout,
                 k.no_kamar, k.type_kamar
          FROM transaksi t
          JOIN customer c ON t.id_customer = c.id_customer
          JOIN kamar k ON t.id_kamar = k.id_kamar
          JOIN kasir ks ON t.id_kasir = ks.id_kasir";

// Tambahkan filter
$where_clauses = [];

if ($status_filter != 'all') {
    $where_clauses[] = "t.status_transaksi = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

if ($date_filter == 'today') {
    $where_clauses[] = "DATE(t.tgl_bayar) = CURDATE()";
} elseif ($date_filter == 'yesterday') {
    $where_clauses[] = "DATE(t.tgl_bayar) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
} elseif ($date_filter == 'this_week') {
    $where_clauses[] = "YEARWEEK(t.tgl_bayar, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($date_filter == 'this_month') {
    $where_clauses[] = "MONTH(t.tgl_bayar) = MONTH(CURDATE()) AND YEAR(t.tgl_bayar) = YEAR(CURDATE())";
}

if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $where_clauses[] = "(c.nama LIKE '%$search_safe%' OR k.no_kamar LIKE '%$search_safe%' OR t.id_transaksi LIKE '%$search_safe%')";
}

// Lengkapi kueri
if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

// Urutkan berdasarkan transaksi terbaru
$query .= " ORDER BY t.tgl_bayar DESC";

// Jalankan kueri
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($conn) . "<br>Query: " . $query);
}

// Ambil data transaksi
$transactions = [];
while ($row = mysqli_fetch_assoc($result)) {
    $transactions[] = $row;
}

// Ambil pesan error jika ada
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Transaksi - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
    <style>
        .transactions-container {
            padding: 30px 0;
        }
        .page-header {
            background-color: #800000;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .filter-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .transaction-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .transaction-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .transaction-header {
            background-color: #800000;
            color: white;
            padding: 15px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .transaction-body {
            padding: 20px;
        }
        .transaction-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: 600;
            color: #555;
        }
        .transaction-footer {
            background-color: #f8f9fa;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #eee;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-checkin {
            background-color: #e1f5fe;
            color: #0288d1;
        }
        .status-checkout {
            background-color: #f9fbe7;
            color: #9e9d24;
        }
        .status-lunas {
            background-color: #e8f5e9;
            color: #388e3c;
        }
        .btn-print-receipt {
            background-color: #800000;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-print-receipt:hover {
            background-color: #600000;
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }
        .no-transactions {
            text-align: center;
            padding: 50px;
            background-color: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php require_once '../layout/navbar.php'; ?>

    <div class="container transactions-container">
        <div class="page-header">
            <h2><i class="fas fa-receipt me-2"></i> Daftar Transaksi</h2>
            <p class="mb-0">Pilih transaksi untuk mencetak struk</p>
                            </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="status" class="form-label">Status Transaksi</label>
                    <select name="status" id="status" class="form-select">
                        <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="checkin" <?= $status_filter == 'checkin' ? 'selected' : '' ?>>Check In</option>
                        <option value="checkout" <?= $status_filter == 'checkout' ? 'selected' : '' ?>>Check Out</option>
                        <option value="lunas" <?= $status_filter == 'lunas' ? 'selected' : '' ?>>Lunas</option>
                    </select>
                                </div>
                <div class="col-md-3">
                    <label for="date" class="form-label">Periode</label>
                    <select name="date" id="date" class="form-select">
                        <option value="all" <?= $date_filter == 'all' ? 'selected' : '' ?>>Semua Waktu</option>
                        <option value="today" <?= $date_filter == 'today' ? 'selected' : '' ?>>Hari Ini</option>
                        <option value="yesterday" <?= $date_filter == 'yesterday' ? 'selected' : '' ?>>Kemarin</option>
                        <option value="this_week" <?= $date_filter == 'this_week' ? 'selected' : '' ?>>Minggu Ini</option>
                        <option value="this_month" <?= $date_filter == 'this_month' ? 'selected' : '' ?>>Bulan Ini</option>
                    </select>
                                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="Nama tamu, nomor kamar..." value="<?= htmlspecialchars($search) ?>">
                                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i> Filter
                    </button>
                                    </div>
            </form>
                                </div>
                                
        <?php if (empty($transactions)): ?>
            <div class="no-transactions">
                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                <h3>Tidak ada transaksi ditemukan</h3>
                <p class="text-muted">Silakan coba dengan filter yang berbeda.</p>
                <a href="cetak_struk.php" class="btn btn-primary mt-3">
                    <i class="fas fa-sync-alt me-2"></i> Reset Filter
                </a>
                                </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($transactions as $transaction): ?>
                    <?php
                    // Determine status badge class
                    $status_class = '';
                    switch($transaction['status_transaksi']) {
                        case 'checkin':
                            $status_class = 'status-checkin';
                            break;
                        case 'checkout':
                            $status_class = 'status-checkout';
                            break;
                        case 'lunas':
                            $status_class = 'status-lunas';
                            break;
                    }
                    
                    // Format date
                    $tgl_bayar = date('d M Y', strtotime($transaction['tgl_bayar']));
                    $tgl_checkin = date('d M Y', strtotime($transaction['tgl_checkin']));
                    $tgl_checkout = !empty($transaction['tgl_checkout']) ? date('d M Y', strtotime($transaction['tgl_checkout'])) : '-';
                    ?>
                    <div class="col-md-6">
                        <div class="transaction-card">
                            <div class="transaction-header">
                                <div>Transaksi #<?= $transaction['id_transaksi'] ?></div>
                                <div>Rp <?= number_format($transaction['bayar'], 0, ',', '.') ?></div>
                            </div>

                            <div class="transaction-body">
                                <div class="transaction-info">
                                    <div class="info-label">Tamu:</div>
                                    <div><?= htmlspecialchars($transaction['nama_customer']) ?></div>
                                </div>
                                <div class="transaction-info">
                                    <div class="info-label">Kamar:</div>
                                    <div><?= htmlspecialchars($transaction['type_kamar']) ?> - <?= htmlspecialchars($transaction['no_kamar']) ?></div>
                                </div>
                                <div class="transaction-info">
                                    <div class="info-label">Check-in:</div>
                                    <div><?= $tgl_checkin ?></div>
                                </div>
                                <div class="transaction-info">
                                    <div class="info-label">Check-out:</div>
                                    <div><?= $tgl_checkout ?></div>
                                </div>
                                <div class="transaction-info">
                                    <div class="info-label">Tanggal Bayar:</div>
                                    <div><?= $tgl_bayar ?></div>
                        </div>
                    </div>

                            <div class="transaction-footer">
                                <span class="status-badge <?= $status_class ?>"><?= ucfirst($transaction['status_transaksi']) ?></span>
                                
                                <a href="cetak_struk.php?id=<?= $transaction['id_transaksi'] ?>" class="btn-print-receipt">
                                    <i class="fas fa-print"></i> Cetak Struk
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
    </div>

            <div class="mt-4">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i> Kembali ke Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php require_once '../layout/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
