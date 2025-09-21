<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    header('Location: ../login.php');
    exit();
}

$success_message = '';
$error_message = '';

// Proses checkout jika formulir dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $id_transaksi = $_POST['id_transaksi'];
    $id_kamar = $_POST['id_kamar'];
    
    // Mulai transaksi
    mysqli_begin_transaction($conn);
    
    try {
        // Perbarui status kamar menjadi 'kosong'
        $update_kamar = "UPDATE kamar SET status = 'kosong' WHERE id_kamar = ?";
        $stmt_kamar = $conn->prepare($update_kamar);
        $stmt_kamar->bind_param("i", $id_kamar);
        $stmt_kamar->execute();
        
        // Perbarui status transaksi menjadi 'checkout'
        $update_transaksi = "UPDATE transaksi SET status_transaksi = 'checkout' WHERE id_transaksi = ?";
        $stmt_transaksi = $conn->prepare($update_transaksi);
        $stmt_transaksi->bind_param("i", $id_transaksi);
        $stmt_transaksi->execute();
        
        // Lakukan commit transaksi
        mysqli_commit($conn);
        
        $success_message = "Checkout berhasil! Kamar telah tersedia kembali.";
    } catch (Exception $e) {
        // Lakukan rollback jika terjadi kesalahan
        mysqli_rollback($conn);
        $error_message = "Error: " . $e->getMessage();
    }
}

// Ambil semua kamar yang terisi beserta informasi pelanggan
$query = "SELECT t.id_transaksi, t.id_customer, t.id_kamar, t.id_kasir, t.bayar, t.tgl_bayar, t.status_transaksi, 
                 c.nama as nama_customer, c.no_hp, c.tgl_checkin, c.tgl_checkout,
                 k.no_kamar, k.type_kamar, k.harga, k.gambar
          FROM transaksi t
          JOIN customer c ON t.id_customer = c.id_customer
          JOIN kamar k ON t.id_kamar = k.id_kamar
          WHERE k.status = 'terisi' AND t.status_transaksi = 'checkin'
          ORDER BY c.tgl_checkin DESC";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($conn));
}

$occupied_rooms = [];
while ($row = mysqli_fetch_assoc($result)) {
    $occupied_rooms[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
    <style>
        .checkout-container {
            padding: 30px 0;
        }
        .page-header {
            background-color: #800000;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .checkout-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s;
        }
        .checkout-card:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background-color: #800000;
            color: white;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .room-image {
            height: 180px;
            object-fit: cover;
        }
        .customer-info {
            padding: 15px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .info-label {
            font-weight: 600;
            color: #555;
        }
        .checkout-btn {
            background-color: #800000;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .checkout-btn:hover {
            background-color: #600000;
            transform: translateY(-2px);
        }
        .no-rooms {
            text-align: center;
            padding: 50px 0;
            background-color: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .checkout-actions {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .stay-duration {
            background-color: #f0f0f0;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            color: #555;
        }
        .badge-room-type {
            background-color: #e0e0e0;
            color: #333;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php require_once '../layout/navbar.php'; ?>

    <div class="container checkout-container">
        <div class="page-header">
            <h2><i class="fas fa-door-open me-2"></i> Checkout Tamu</h2>
            <p class="mb-0">Kelola checkout tamu dari kamar yang sedang terisi</p>
        </div>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($occupied_rooms)): ?>
            <div class="no-rooms">
                <i class="fas fa-bed fa-3x mb-3 text-muted"></i>
                <h3>Tidak ada kamar yang terisi</h3>
                <p class="text-muted">Semua kamar saat ini dalam keadaan kosong.</p>
                <a href="cek_kamar.php" class="btn btn-primary mt-3">
                    <i class="fas fa-search me-2"></i> Cek Kamar
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($occupied_rooms as $room): ?>
                    <?php
                    // Hitung durasi menginap
                    $checkin_date = new DateTime($room['tgl_checkin']);
                    $checkout_date = isset($room['tgl_checkout']) ? new DateTime($room['tgl_checkout']) : new DateTime('now');
                    $interval = $checkin_date->diff($checkout_date);
                    $days = $interval->days;
                    if ($days == 0) $days = 1; // Minimal 1 hari
                    
                    // Hitung total harga
                    $total_price = $room['harga'] * $days;
                    
                    // Path gambar
                    $image_path = '../assets/img/' . ($room['gambar'] ?: 'kamar1.jpg');
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="checkout-card">
                            <div class="card-header">
                                <span>Kamar <?= htmlspecialchars($room['no_kamar']) ?></span>
                                <span class="badge-room-type"><?= htmlspecialchars($room['type_kamar']) ?></span>
                            </div>
                            
                            <img src="<?= htmlspecialchars($image_path) ?>" class="room-image w-100" alt="Room Image">
                            
                            <div class="customer-info">
                                <div class="info-row">
                                    <div class="info-label">Nama Tamu:</div>
                                    <div><?= htmlspecialchars($room['nama_customer']) ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">No. Telepon:</div>
                                    <div><?= htmlspecialchars($room['no_hp']) ?: '-' ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Check-in:</div>
                                    <div><?= date('d M Y', strtotime($room['tgl_checkin'])) ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Harga Kamar:</div>
                                    <div>Rp <?= number_format($room['harga'], 0, ',', '.') ?>/malam</div>
                                </div>
                            </div>
                            
                            <div class="checkout-actions">
                                <span class="stay-duration">
                                    <i class="fas fa-clock me-1"></i> <?= $days ?> malam
                                </span>
                                
                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin melakukan checkout untuk kamar ini?');">
                                    <input type="hidden" name="id_transaksi" value="<?= $room['id_transaksi'] ?>">
                                    <input type="hidden" name="id_kamar" value="<?= $room['id_kamar'] ?>">
                                    <button type="submit" name="checkout" class="checkout-btn">
                                        <i class="fas fa-sign-out-alt me-2"></i> Checkout
                                    </button>
                                </form>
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
    <script>
        // Jika checkout berhasil, izinkan untuk mencetak struk
        <?php if (!empty($success_message)): ?>
        setTimeout(function() {
            if (confirm('Checkout berhasil! Apakah Anda ingin mencetak struk?')) {
                window.location.href = 'cetak_struk.php';
            }
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html> 