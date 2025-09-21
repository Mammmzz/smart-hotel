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
$customer_id = isset($_GET['customer']) ? $_GET['customer'] : '';
$kamar_id = isset($_GET['kamar']) ? $_GET['kamar'] : '';

// Ambil detail pelanggan dan kamar
$customer_data = null;
$room_data = null;

if (!empty($customer_id)) {
    $customer_stmt = $conn->prepare("SELECT * FROM customer WHERE id_customer = ?");
    $customer_stmt->bind_param("i", $customer_id);
    $customer_stmt->execute();
    $customer_result = $customer_stmt->get_result();
    if ($customer_result->num_rows > 0) {
        $customer_data = $customer_result->fetch_assoc();
    }
}

if (!empty($kamar_id)) {
    $room_stmt = $conn->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
    $room_stmt->bind_param("i", $kamar_id);
    $room_stmt->execute();
    $room_result = $room_stmt->get_result();
    if ($room_result->num_rows > 0) {
        $room_data = $room_result->fetch_assoc();
    }
}

// Hitung total pembayaran
$total_nights = 1;
$total_payment = 0;
if ($customer_data && $room_data) {
    $checkin = new DateTime($customer_data['tgl_checkin']);
    $checkout = !empty($customer_data['tgl_checkout']) ? new DateTime($customer_data['tgl_checkout']) : new DateTime($customer_data['tgl_checkin']);
    $checkout->modify('+1 day'); // Tambah 1 hari jika tanggal checkout tidak ditentukan
    
    $interval = $checkin->diff($checkout);
    $total_nights = max(1, $interval->days);
    $total_payment = $room_data['harga'] * $total_nights;
}

// Proses check-in dan pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_amount = $_POST['bayar'];
    $payment_method = $_POST['metode_bayar'];
    
    if (empty($payment_amount) || $payment_amount < $total_payment) {
        $error_message = 'Jumlah pembayaran tidak valid!';
    } else {
        // Buat catatan transaksi
        $kasir_id = $_SESSION['user_id'];
        $tgl_bayar = date('Y-m-d');
        
        // Buat konten struk
        $struk = "SMART HOTEL - BUKTI PEMBAYARAN\n";
        $struk .= "================================\n";
        $struk .= "Tanggal: " . date('d/m/Y H:i:s') . "\n";
        $struk .= "Kasir: " . $_SESSION['nama'] . "\n\n";
        $struk .= "DETAIL CUSTOMER:\n";
        $struk .= "Nama: " . $customer_data['nama'] . "\n";
        $struk .= "No. HP: " . ($customer_data['no_hp'] ?: '-') . "\n\n";
        $struk .= "DETAIL KAMAR:\n";
        $struk .= "No. Kamar: " . $room_data['no_kamar'] . "\n";
        $struk .= "Type: " . $room_data['type_kamar'] . "\n";
        $struk .= "Check-in: " . date('d/m/Y', strtotime($customer_data['tgl_checkin'])) . "\n";
        $struk .= "Check-out: " . ($customer_data['tgl_checkout'] ? date('d/m/Y', strtotime($customer_data['tgl_checkout'])) : 'Belum ditentukan') . "\n";
        $struk .= "Lama: " . $total_nights . " malam\n\n";
        $struk .= "RINCIAN PEMBAYARAN:\n";
        $struk .= "Harga per malam: Rp " . number_format($room_data['harga'], 0, ',', '.') . "\n";
        $struk .= "Total malam: " . $total_nights . "\n";
        $struk .= "Subtotal: Rp " . number_format($total_payment, 0, ',', '.') . "\n";
        $struk .= "Dibayar: Rp " . number_format($payment_amount, 0, ',', '.') . "\n";
        $struk .= "Kembalian: Rp " . number_format($payment_amount - $total_payment, 0, ',', '.') . "\n\n";
        $struk .= "Metode Bayar: " . $payment_method . "\n";
        $struk .= "================================\n";
        $struk .= "Terima kasih atas kunjungan Anda!\n";
        $struk .= "Smart Hotel - " . date('Y') . "\n";
        
        // Masukkan transaksi
        $stmt = $conn->prepare("INSERT INTO transaksi (id_customer, id_kamar, id_kasir, bayar, tgl_bayar, struk, status_transaksi) VALUES (?, ?, ?, ?, ?, ?, 'checkin')");
        $stmt->bind_param("iiisss", $customer_id, $kamar_id, $kasir_id, $payment_amount, $tgl_bayar, $struk);
        
        if ($stmt->execute()) {
            $transaction_id = $conn->insert_id;
            $success_message = 'Check-in berhasil! Transaksi ID: ' . $transaction_id;
            
            // Alihkan ke halaman cetak struk
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'cetak_struk.php?transaksi=" . $transaction_id . "';
                }, 2000);
            </script>";
        } else {
            $error_message = 'Gagal memproses check-in: ' . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in & Pembayaran - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

</head>
<body class="bg-light">
    <!-- Navbar -->
    <?php include '../layout/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <main class="col-12">
                <div class="container mt-4">
                    <!-- Header -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, var(--primary-red), var(--light-red));">
                                <div class="card-body text-white">
                                    <h2 class="mb-1">
                                        <i class="fas fa-sign-in-alt me-2"></i>
                                        Check-in & Pembayaran
                                    </h2>
                                    <p class="mb-0">Proses check-in customer dan pembayaran kamar</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pesan -->
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!$customer_data || !$room_data): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Data customer atau kamar tidak ditemukan. 
                            <a href="tambah_customer.php" class="alert-link">Silakan tambah customer terlebih dahulu</a>.
                        </div>
                    <?php else: ?>

                    <!-- Detail Check-in -->
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Info Pelanggan & Kamar -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="mb-0">
                                                <i class="fas fa-user me-2"></i>
                                                Data Customer
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-2">
                                                <strong>Nama:</strong> <?php echo htmlspecialchars($customer_data['nama']); ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Jenis Kelamin:</strong> <?php echo $customer_data['jenis_kelamin']; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>No. HP:</strong> <?php echo $customer_data['no_hp'] ?: '-'; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Alamat:</strong> <?php echo $customer_data['alamat'] ?: '-'; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Check-in:</strong> <?php echo date('d/m/Y', strtotime($customer_data['tgl_checkin'])); ?>
                                            </div>
                                            <div>
                                                <strong>Check-out:</strong> <?php echo $customer_data['tgl_checkout'] ? date('d/m/Y', strtotime($customer_data['tgl_checkout'])) : 'Belum ditentukan'; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-header bg-success text-white">
                                            <h5 class="mb-0">
                                                <i class="fas fa-bed me-2"></i>
                                                Data Kamar
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-2">
                                                <strong>No. Kamar:</strong> <?php echo $room_data['no_kamar']; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Type:</strong> <?php echo $room_data['type_kamar']; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Harga per malam:</strong> 
                                                <span class="text-success fw-bold">Rp <?php echo number_format($room_data['harga'], 0, ',', '.'); ?></span>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Lama menginap:</strong> <?php echo $total_nights; ?> malam
                                            </div>
                                            <?php if (!empty($room_data['fasilitas'])): ?>
                                                <div>
                                                    <strong>Fasilitas:</strong>
                                                    <small class="text-muted d-block"><?php echo $room_data['fasilitas']; ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Formulir Pembayaran -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0">
                                        <i class="fas fa-credit-card me-2"></i>
                                        Pembayaran
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="total_tagihan" class="form-label">Total Tagihan</label>
                                                <input type="text" class="form-control" id="total_tagihan" 
                                                       value="Rp <?php echo number_format($total_payment, 0, ',', '.'); ?>" readonly>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="metode_bayar" class="form-label">Metode Pembayaran</label>
                                                <select class="form-control" id="metode_bayar" name="metode_bayar" required>
                                                    <option value="Tunai">Tunai</option>
                                                    <option value="Transfer">Transfer Bank</option>
                                                    <option value="Kartu Kredit">Kartu Kredit</option>
                                                    <option value="Kartu Debit">Kartu Debit</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="bayar" class="form-label">Jumlah Dibayar</label>
                                                <input type="number" class="form-control" id="bayar" name="bayar" 
                                                       min="<?php echo $total_payment; ?>" 
                                                       value="<?php echo $total_payment; ?>" required>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="kembalian" class="form-label">Kembalian</label>
                                                <input type="text" class="form-control" id="kembalian" readonly>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                            <a href="tambah_customer.php" class="btn btn-secondary me-md-2">
                                                <i class="fas fa-arrow-left me-1"></i>Kembali
                                            </a>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-check me-1"></i>Proses Check-in & Bayar
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sidebar Ringkasan -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-receipt me-2"></i>
                                        Ringkasan Transaksi
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Harga per malam:</span>
                                            <span>Rp <?php echo number_format($room_data['harga'], 0, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Jumlah malam:</span>
                                            <span><?php echo $total_nights; ?> malam</span>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <strong>Total Pembayaran:</strong>
                                            <strong class="text-success">Rp <?php echo number_format($total_payment, 0, ',', '.'); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Setelah pembayaran berhasil, struk akan otomatis dicetak.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../layout/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
    
    <script>
        // Hitung kembalian secara otomatis
        document.getElementById('bayar').addEventListener('input', function() {
            const totalPayment = <?php echo $total_payment; ?>;
            const paidAmount = parseInt(this.value) || 0;
            const change = paidAmount - totalPayment;
            
            document.getElementById('kembalian').value = change >= 0 ? 
                'Rp ' + change.toLocaleString('id-ID') : 'Kurang bayar';
        });
        
        // Picu perhitungan kembalian saat halaman dimuat
        document.getElementById('bayar').dispatchEvent(new Event('input'));
    </script>
</body>
</html>
