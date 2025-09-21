<?php
session_start();
require_once '../config/db.php';

// Aktifkan logging kesalahan
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ini_set('error_log', '../error_log.txt');

// Debug sesi
error_log('Session data: ' . print_r($_SESSION, true));

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    error_log('User not logged in or not kasir. Session: ' . print_r($_SESSION, true));
    header('Location: ../login.php');
    exit();
}

// Periksa apakah ID kamar disediakan
if (!isset($_GET['id_kamar']) || empty($_GET['id_kamar'])) {
    error_log('No room ID provided');
    header('Location: cek_kamar.php?error=No+room+selected');
    exit();
}

$id_kamar = $_GET['id_kamar'];
error_log('Room ID: ' . $id_kamar);

// Ambil detail kamar dari database menggunakan gaya prosedural
$safe_id_kamar = mysqli_real_escape_string($conn, $id_kamar);
$query_room = "SELECT * FROM kamar WHERE id_kamar = '{$safe_id_kamar}'";
$result_room = mysqli_query($conn, $query_room);

if (mysqli_num_rows($result_room) === 0) {
    error_log('Room not found for ID: ' . $id_kamar);
    header('Location: cek_kamar.php?error=Room+not+found');
    exit();
}

$room = mysqli_fetch_assoc($result_room);
error_log('Room data: ' . print_r($room, true));

$errors = [];
$success_message = '';
// Tangani pengiriman formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('Form submitted. POST data: ' . print_r($_POST, true));
    
    // 1. Validasi dan sanitasi input
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $check_in = mysqli_real_escape_string($conn, $_POST['check_in']);
    $check_out = mysqli_real_escape_string($conn, $_POST['check_out']);
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
    $id_kasir = $_SESSION['user_id']; // Menggunakan nama variabel sesi yang benar

    // Validasi dasar
    if (empty($nama)) $errors[] = "Nama lengkap wajib diisi.";
    if (empty($jenis_kelamin)) $errors[] = "Jenis kelamin wajib dipilih.";
    if (empty($check_in)) $errors[] = "Tanggal check-in wajib diisi.";
    if (empty($check_out)) $errors[] = "Tanggal check-out wajib diisi.";

    if (empty($errors)) {
        mysqli_begin_transaction($conn);

        try {
            // 2. Masukkan pelanggan baru
            // Periksa apakah kolom email ada
            $check_email = mysqli_query($conn, "SHOW COLUMNS FROM customer LIKE 'email'");
            $has_email_column = mysqli_num_rows($check_email) > 0;
            
            if ($has_email_column) {
                $insert_customer_query = "INSERT INTO customer (nama, jenis_kelamin, no_hp, alamat, email, tgl_checkin, tgl_checkout) VALUES ('$nama', '$jenis_kelamin', '$no_hp', '$alamat', '$email', '$check_in', '$check_out')";
            } else {
            $insert_customer_query = "INSERT INTO customer (nama, jenis_kelamin, no_hp, alamat, tgl_checkin, tgl_checkout) VALUES ('$nama', '$jenis_kelamin', '$no_hp', '$alamat', '$check_in', '$check_out')";
            }
            error_log('Customer insert query: ' . $insert_customer_query);
            
            if (!mysqli_query($conn, $insert_customer_query)) {
                error_log('Failed to insert customer: ' . mysqli_error($conn));
                throw new Exception('Gagal menyimpan data customer: ' . mysqli_error($conn));
            }
            $id_customer = mysqli_insert_id($conn);
            error_log('Customer inserted with ID: ' . $id_customer);

            // 3. Buat catatan transaksi baru
            $tgl_bayar = date('Y-m-d');
            $query_insert_transaksi = "INSERT INTO transaksi (id_customer, id_kamar, id_kasir, bayar, tgl_bayar, status_transaksi) VALUES ('{$id_customer}', '{$id_kamar}', '{$id_kasir}', 0, '{$tgl_bayar}', 'checkin')";
            error_log('Transaction insert query: ' . $query_insert_transaksi);
            
            if (!mysqli_query($conn, $query_insert_transaksi)) {
                error_log('Failed to insert transaction: ' . mysqli_error($conn));
                throw new Exception('Gagal menyimpan data transaksi: ' . mysqli_error($conn));
            }
            $id_transaksi = mysqli_insert_id($conn);
            error_log('Transaction inserted with ID: ' . $id_transaksi);

            // 4. Perbarui status kamar menjadi 'terisi'
            $query_update_kamar = "UPDATE kamar SET status = 'terisi' WHERE id_kamar = '{$id_kamar}'";
            error_log('Room update query: ' . $query_update_kamar);
            
            if (!mysqli_query($conn, $query_update_kamar)) {
                error_log('Failed to update room status: ' . mysqli_error($conn));
                throw new Exception('Gagal mengupdate status kamar: ' . mysqli_error($conn));
            }

            mysqli_commit($conn);
            error_log('Transaction committed successfully');

            // Alihkan ke halaman konfirmasi alih-alih menampilkan pesan sukses
            $redirect_url = "konfirmasi_pesanan.php?id_transaksi=$id_transaksi";
            error_log('Redirecting to: ' . $redirect_url);
            header("Location: $redirect_url");
            exit();

        } catch (Exception $e) {
            error_log('Exception caught: ' . $e->getMessage());
            mysqli_rollback($conn);
            $errors[] = $e->getMessage();
        }
    } else {
        error_log('Validation errors: ' . print_r($errors, true));
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pemesanan - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
<link rel="stylesheet" href="../assets/css/tambah-customer.css">
    <style>
        .booking-form-container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .form-header {
            background-color: #800000;
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
        }
        
        .form-title {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }
        
        .form-subtitle {
            font-size: 18px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-content {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 5px;
            padding: 10px 15px;
            border: 1px solid #ddd;
        }
        
        .form-control:focus {
            border-color: #800000;
            box-shadow: 0 0 0 0.25rem rgba(128, 0, 0, 0.25);
        }
        
        .booking-illustration {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            object-fit: cover;
            max-height: 300px;
            width: 100%;
        }
        
        .room-info {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .facilities h6 {
            font-weight: 600;
            margin-bottom: 15px;
            color: #800000;
        }
        
        .submit-btn {
            background-color: #800000;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: bold;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s;
        }
        
        .submit-btn:hover {
            background-color: #600000;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-footer {
            background-color: #800000;
            color: white;
            padding: 15px;
            text-align: center;
        }
        
        .price-summary {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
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
    </style>
</head>
<body>
    <?php require_once '../layout/navbar.php'; ?>

    <div class="container booking-form-container">
        <div class="form-header">
            SMART HOTEL
                </div>
        
        <div class="form-content">
            <h2 class="form-title">Form Pemesanan</h2>
            <h3 class="form-subtitle">Kamar Smart Hotel</h3>
            
                <?php if (!empty($errors)) : ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Terjadi Kesalahan:</strong>
                    <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error) : ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <img src="../assets/img/<?= htmlspecialchars($room['gambar'] ?: 'kamar1.jpg') ?>" alt="<?= htmlspecialchars($room['type_kamar']) ?>" class="booking-illustration">
                    
                    <div class="room-info mt-4">
                        <h5 class="mb-3"><?= htmlspecialchars($room['type_kamar']) ?> - Kamar <?= htmlspecialchars($room['no_kamar']) ?></h5>
                        <div class="facilities mb-3">
                            <h6>Fasilitas:</h6>
                            <div class="row">
                                <?php 
                                $fasilitas_array = explode(',', $room['fasilitas']);
                                foreach ($fasilitas_array as $fasilitas) :
                                    $fasilitas = trim($fasilitas);
                                    if (!empty($fasilitas)):
                                ?>
                                <div class="col-6 mb-2">
                                    <span class="small text-muted">
                                        <i class="fas fa-check-circle text-success me-1"></i> 
                                        <?= htmlspecialchars($fasilitas) ?>
                                    </span>
                                </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                            <form method="POST" action="tambah_customer.php?id_kamar=<?= htmlspecialchars($id_kamar) ?>" class="needs-validation" novalidate>
                        <div class="form-group">
                                        <label for="nama" class="form-label">Nama Lengkap</label>
                                        <input type="text" class="form-control" name="nama" id="nama" placeholder="Masukkan nama lengkap" required>
                                    </div>
                        
                        <div class="form-group">
                            <label for="telepon" class="form-label">Telepon</label>
                            <input type="tel" class="form-control" name="no_hp" id="telepon" placeholder="Masukkan nomor telepon" 
                                   pattern="[0-9]+" inputmode="numeric" onkeypress="return isNumberKey(event)" required>
                                </div>
                                
                        <div class="form-group">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" class="form-control" name="email" id="email" placeholder="Masukkan email">
                                </div>

                        <div class="form-group">
                                    <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" id="alamat" rows="2" placeholder="Masukkan alamat lengkap"></textarea>
                                </div>

                        <div class="form-group">
                            <label for="check_in" class="form-label">Check In</label>
                                        <input type="date" class="form-control" name="check_in" id="check_in" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                        
                        <div class="form-group">
                            <label for="check_out" class="form-label">Check Out</label>
                                        <input type="date" class="form-control" name="check_out" id="check_out" required>
                                </div>

                        <div class="form-group">
                            <label for="jenis_kelamin" class="form-label">Jenis Kamar</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($room['type_kamar']) ?>" readonly>
                            <input type="hidden" name="jenis_kelamin" value="Laki-laki">
                        </div>

                        <div class="price-summary">
                            <div class="price-row">
                                <span>Harga per malam:</span>
                                <span>Rp <?= number_format($room['harga'], 0, ',', '.') ?></span>
                                </div>
                            <div class="price-row">
                                <span>Jumlah malam:</span>
                                <span id="total-nights">1 malam</span>
                                </div>
                            <div class="price-row price-total">
                                <span>Total:</span>
                                <span id="total-price">Rp <?= number_format($room['harga'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn">Pesan Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="form-footer">
            Create by Smart Hotel
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Atur tanggal check-out secara otomatis ke hari berikutnya saat tanggal check-in berubah
        document.getElementById('check_in').addEventListener('change', function() {
            const checkinDate = new Date(this.value);
            const checkoutDate = new Date(checkinDate);
            checkoutDate.setDate(checkoutDate.getDate() + 1);
            
            const checkoutInput = document.getElementById('check_out');
            if (!checkoutInput.value) {
                checkoutInput.value = checkoutDate.toISOString().split('T')[0];
            }
            checkoutInput.min = checkoutDate.toISOString().split('T')[0];
            
            // Perbarui perhitungan harga
            calculatePrice();
        });
        
        // Calculate price when checkout date changes
        document.getElementById('check_out').addEventListener('change', function() {
            calculatePrice();
        });
        
        // Initialize checkout date and price calculation
        document.addEventListener('DOMContentLoaded', function() {
            const checkinInput = document.getElementById('check_in');
            if (checkinInput.value) {
                const checkinDate = new Date(checkinInput.value);
                const checkoutDate = new Date(checkinDate);
                checkoutDate.setDate(checkoutDate.getDate() + 1);
                
                const checkoutInput = document.getElementById('check_out');
                if (!checkoutInput.value) {
                    checkoutInput.value = checkoutDate.toISOString().split('T')[0];
                }
                checkoutInput.min = checkoutDate.toISOString().split('T')[0];
            }
            
            // Initial price calculation
            calculatePrice();
        });
        
        // Calculate price based on check-in and check-out dates
        function calculatePrice() {
            const checkinDate = new Date(document.getElementById('check_in').value);
            const checkoutDate = new Date(document.getElementById('check_out').value);
            
            // Calculate number of nights
            const timeDiff = checkoutDate.getTime() - checkinDate.getTime();
            const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
            
            if (nights > 0) {
                // Update nights display
                document.getElementById('total-nights').textContent = nights + ' malam';
                
                // Calculate total price
                const pricePerNight = <?= $room['harga'] ?>;
                const totalPrice = pricePerNight * nights;
                
                // Format and display total price
                document.getElementById('total-price').textContent = 'Rp ' + numberWithCommas(totalPrice);
            }
        }
        
        // Format number with commas
        function numberWithCommas(x) {
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        // Function to allow only numbers in the phone input
        function isNumberKey(evt) {
            var charCode = (evt.which) ? evt.which : evt.keyCode;
            if (charCode > 31 && (charCode < 48 || charCode > 57)) {
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
