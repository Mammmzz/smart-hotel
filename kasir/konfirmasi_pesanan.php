<?php
session_start();
require_once '../config/db.php';

// Aktifkan logging kesalahan
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ini_set('error_log', '../error_log.txt');

// Debug sesi
error_log('Halaman Konfirmasi - Data Sesi: ' . print_r($_SESSION, true));
error_log('Halaman Konfirmasi - Data GET: ' . print_r($_GET, true));

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    error_log('Halaman Konfirmasi - Pengguna belum login atau bukan kasir. Sesi: ' . print_r($_SESSION, true));
    header('Location: ../login.php');
    exit();
}

// Dapatkan transaksi terbaru jika tidak ada ID yang diberikan
if (isset($_GET['id_transaksi'])) {
    $id_transaksi = intval($_GET['id_transaksi']);
    error_log('Halaman Konfirmasi - Menggunakan ID transaksi yang diberikan: ' . $id_transaksi);
} else {
    // Dapatkan transaksi terbaru
    $query_latest = "SELECT id_transaksi FROM transaksi ORDER BY created_at DESC LIMIT 1";
    error_log('Halaman Konfirmasi - Tidak ada ID yang diberikan, mengambil transaksi terbaru: ' . $query_latest);
    $result_latest = mysqli_query($conn, $query_latest);
    if ($result_latest && mysqli_num_rows($result_latest) > 0) {
        $row_latest = mysqli_fetch_assoc($result_latest);
        $id_transaksi = $row_latest['id_transaksi'];
        error_log('Halaman Konfirmasi - Menemukan ID transaksi terbaru: ' . $id_transaksi);
    } else {
        // Tidak ada transaksi yang ditemukan
        error_log('Halaman Konfirmasi - Tidak ada transaksi yang ditemukan');
        header('Location: cek_kamar.php?error=No+transactions+found');
        exit();
    }
}

// Dapatkan detail transaksi
$query = "SELECT t.*, c.nama, c.no_hp, c.alamat, c.tgl_checkin, c.tgl_checkout, 
          k.no_kamar, k.type_kamar, k.harga, k.gambar, k.fasilitas";

// Coba tambahkan bidang email jika ada
$check_email = mysqli_query($conn, "SHOW COLUMNS FROM customer LIKE 'email'");
if (mysqli_num_rows($check_email) > 0) {
    $query .= ", c.email";
}

$query .= " FROM transaksi t
          JOIN customer c ON t.id_customer = c.id_customer
          JOIN kamar k ON t.id_kamar = k.id_kamar
          WHERE t.id_transaksi = $id_transaksi";

error_log('Halaman Konfirmasi - Kueri transaksi: ' . $query);
$result = mysqli_query($conn, $query);

if (!$result) {
    error_log('Halaman Konfirmasi - Kesalahan kueri: ' . mysqli_error($conn));
    header('Location: cek_kamar.php?error=Query+error');
    exit();
}

if (mysqli_num_rows($result) == 0) {
    error_log('Halaman Konfirmasi - Transaksi tidak ditemukan untuk ID: ' . $id_transaksi);
    header('Location: cek_kamar.php?error=Transaction+not+found');
    exit();
}

$transaction = mysqli_fetch_assoc($result);
error_log('Halaman Konfirmasi - Data transaksi: ' . print_r($transaction, true));

// Format tanggal
function formatDate($date) {
    if (!$date) return '';
    return date('d-m-y', strtotime($date));
}

// Hitung jumlah malam
$check_in = new DateTime($transaction['tgl_checkin']);
$check_out = new DateTime($transaction['tgl_checkout']);
$interval = $check_in->diff($check_out);
$nights = $interval->days;
if ($nights == 0) $nights = 1; // Minimal 1 malam

// Hitung total harga
$total_price = $transaction['harga'] * $nights;

// Perbarui transaksi dengan total harga jika belum diatur
if ($transaction['bayar'] == 0) {
    $update_query = "UPDATE transaksi SET bayar = $total_price WHERE id_transaksi = $id_transaksi";
    mysqli_query($conn, $update_query);
    $transaction['bayar'] = $total_price;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pemesanan - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: Arial, sans-serif;
        }
        .confirmation-container {
            max-width: 700px;
            margin: 30px auto;
            background-color: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .confirmation-header {
            background-color: #800000;
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
        }
        .confirmation-title {
            text-align: center;
            margin: 20px 0;
            font-size: 18px;
            font-weight: bold;
        }
        .confirmation-content {
            padding: 20px 30px;
        }
        .success-message {
            margin-bottom: 20px;
            text-align: center;
        }
        .success-icon {
            color: #28a745;
            font-size: 48px;
            margin-bottom: 15px;
        }
        .reservation-info {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .reservation-info p {
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
        }
        .reservation-info p strong {
            color: #555;
        }
        .reservation-details {
            margin-top: 20px;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        .detail-table th {
            background-color: #800000;
            color: white;
            text-align: left;
            padding: 12px;
        }
        .detail-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        .detail-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .print-button {
            background-color: #800000;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            display: inline-block;
            text-decoration: none;
            transition: all 0.3s;
        }
        .print-button:hover {
            background-color: #600000;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            color: white;
        }
        .back-button {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            display: inline-block;
            text-decoration: none;
            margin-right: 10px;
            transition: all 0.3s;
        }
        .back-button:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            color: white;
        }
        .confirmation-footer {
            background-color: #800000;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 14px;
        }
        .room-info {
            display: flex;
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            align-items: center;
        }
        .room-image {
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 20px;
        }
        .room-details {
            flex: 1;
        }
        .room-type {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 5px;
        }
        .room-number {
            color: #666;
            margin-bottom: 10px;
        }
        .price-summary {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .price-total {
            font-weight: bold;
            font-size: 18px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }
        @media print {
            .print-button, .back-button, .confirmation-footer {
                display: none;
            }
            .confirmation-container {
                box-shadow: none;
                margin: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-header">
            SMART HOTEL
        </div>
        
        <div class="confirmation-title">
            Konfirmasi Pemesanan Kamar
        </div>
        
        <div class="confirmation-content">
            <div class="success-message">
                <i class="fas fa-check-circle success-icon"></i>
                <h4>Selamat Pemesanan Anda Berhasil</h4>
            </div>
            
            <div class="room-info">
                <img src="../assets/img/<?= htmlspecialchars($transaction['gambar'] ?: 'kamar1.jpg') ?>" alt="<?= htmlspecialchars($transaction['type_kamar']) ?>" class="room-image">
                <div class="room-details">
                    <div class="room-type"><?= htmlspecialchars($transaction['type_kamar']) ?></div>
                    <div class="room-number">Kamar <?= htmlspecialchars($transaction['no_kamar']) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars(substr($transaction['fasilitas'], 0, 100)) ?><?= strlen($transaction['fasilitas']) > 100 ? '...' : '' ?></div>
                </div>
            </div>
            
            <div class="reservation-info">
                <p><strong>No Reservasi:</strong> <span><?= str_pad($transaction['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></span></p>
                <p><strong>Nama:</strong> <span><?= htmlspecialchars($transaction['nama']) ?></span></p>
                <p><strong>Telepon:</strong> <span><?= htmlspecialchars($transaction['no_hp']) ?></span></p>
                <p><strong>Alamat:</strong> <span><?= htmlspecialchars($transaction['alamat'] ?: '-') ?></span></p>
                <?php if (isset($transaction['email'])): ?>
                <p><strong>Email:</strong> <span><?= htmlspecialchars($transaction['email'] ?: '-') ?></span></p>
                <?php endif; ?>
            </div>
            
            <div class="price-summary">
                <div class="price-row">
                    <span>Harga per malam:</span>
                    <span>Rp <?= number_format($transaction['harga'], 0, ',', '.') ?></span>
                </div>
                <div class="price-row">
                    <span>Jumlah malam:</span>
                    <span><?= $nights ?> malam</span>
                </div>
                <div class="price-row">
                    <span>Check-in:</span>
                    <span><?= formatDate($transaction['tgl_checkin']) ?></span>
                </div>
                <div class="price-row">
                    <span>Check-out:</span>
                    <span><?= formatDate($transaction['tgl_checkout']) ?></span>
                </div>
                <div class="price-row price-total">
                    <span>Total:</span>
                    <span>Rp <?= number_format($transaction['bayar'], 0, ',', '.') ?></span>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="cek_kamar.php" class="back-button">
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
                <a href="cetak_struk.php?id=<?= $transaction['id_transaksi'] ?>" class="print-button">
                    <i class="fas fa-print me-2"></i> Cetak Bukti Pesanan
                </a>
            </div>
        </div>
        
        <div class="confirmation-footer">
            Create by Smart Hotel
        </div>
    </div>
</body>
</html> 