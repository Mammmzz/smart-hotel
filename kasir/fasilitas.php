<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    header('Location: ../login.php');
    exit();
}

// Ambil semua tipe kamar beserta fasilitasnya
$query = "SELECT DISTINCT type_kamar, harga, fasilitas FROM kamar ORDER BY harga ASC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($conn));
}

$room_types = [];
while ($row = mysqli_fetch_assoc($result)) {
    $room_types[] = $row;
}

// Fasilitas Hotel
$hotel_facilities = [
    [
        'name' => 'Restaurant',
        'description' => 'Nikmati hidangan lezat di restoran kami yang menyajikan masakan lokal dan internasional.',
        'icon' => 'fa-utensils',
        'image' => '../assets/img/restaurant.jpg'
    ],
    [
        'name' => 'Swimming Pool',
        'description' => 'Kolam renang outdoor dengan pemandangan indah, sempurna untuk bersantai.',
        'icon' => 'fa-swimming-pool',
        'image' => '../assets/img/pool.jpg'
    ],
    [
        'name' => 'Fitness Center',
        'description' => 'Pusat kebugaran lengkap dengan peralatan modern untuk menjaga kesehatan selama menginap.',
        'icon' => 'fa-dumbbell',
        'image' => '../assets/img/gym.jpg'
    ],
    [
        'name' => 'Spa & Wellness',
        'description' => 'Nikmati perawatan spa yang menenangkan untuk menyegarkan pikiran dan tubuh.',
        'icon' => 'fa-spa',
        'image' => '../assets/img/spa.jpg'
    ],
    [
        'name' => 'Business Center',
        'description' => 'Fasilitas bisnis lengkap dengan ruang meeting dan peralatan presentasi.',
        'icon' => 'fa-briefcase',
        'image' => '../assets/img/business.jpg'
    ],
    [
        'name' => 'Free Wi-Fi',
        'description' => 'Koneksi internet cepat tersedia di seluruh area hotel.',
        'icon' => 'fa-wifi',
        'image' => '../assets/img/wifi.jpg'
    ]
];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fasilitas Hotel - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
    <style>
        .facilities-container {
            padding: 30px 0;
        }
        .page-header {
            background-color: #800000;
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 40px;
            text-align: center;
        }
        .section-title {
            position: relative;
            margin-bottom: 30px;
            padding-bottom: 15px;
            text-align: center;
            font-weight: 700;
        }
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #800000;
        }
        .facility-card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 30px;
            height: 100%;
        }
        .facility-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .facility-img {
            height: 200px;
            object-fit: cover;
        }
        .facility-icon {
            font-size: 2.5rem;
            color: #800000;
            margin-bottom: 20px;
        }
        .room-type-card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }
        .room-type-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .room-type-header {
            background-color: #800000;
            color: white;
            padding: 15px;
            text-align: center;
        }
        .room-type-body {
            padding: 20px;
        }
        .room-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #800000;
            margin-bottom: 15px;
        }
        .facility-badge {
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
            margin-right: 5px;
            margin-bottom: 5px;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        .service-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 10px;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }
        .service-item:hover {
            background-color: #e9ecef;
            transform: translateX(5px);
        }
        .service-icon {
            font-size: 1.5rem;
            color: #800000;
            margin-right: 15px;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #fff;
            border-radius: 50%;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .service-info {
            flex: 1;
        }
        .service-title {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .service-description {
            color: #666;
            margin-bottom: 0;
            font-size: 0.9rem;
        }
        .section-container {
            padding: 40px 0;
        }
        .section-container:nth-child(even) {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php require_once '../layout/navbar.php'; ?>

    <div class="container facilities-container">
        <div class="page-header">
            <h1><i class="fas fa-star me-2"></i> Fasilitas Smart Hotel</h1>
            <p class="lead">Beragam fasilitas dan layanan untuk kenyamanan tamu</p>
        </div>

        <!-- Bagian Tipe Kamar -->
        <div class="section-container">
            <h2 class="section-title">Tipe Kamar</h2>
            <div class="row">
                <?php foreach ($room_types as $room_type): ?>
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="room-type-card">
                            <div class="room-type-header">
                                <h3><?= htmlspecialchars($room_type['type_kamar']) ?></h3>
                            </div>
                            <div class="room-type-body">
                                <div class="room-price">
                                    Rp <?= number_format($room_type['harga'], 0, ',', '.') ?> / malam
                                </div>
                                <h5>Fasilitas:</h5>
                                <div class="mb-3">
                                    <?php 
                                    $facilities = explode(',', $room_type['fasilitas']);
                                    foreach ($facilities as $facility): 
                                        if (!empty(trim($facility))):
                                    ?>
                                        <span class="facility-badge">
                                            <i class="fas fa-check text-success me-1"></i>
                                            <?= htmlspecialchars(trim($facility)) ?>
                                        </span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                                <a href="cek_kamar.php?type_kamar=<?= urlencode($room_type['type_kamar']) ?>" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-search me-1"></i> Cek Ketersediaan
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Bagian Fasilitas Hotel -->
        <div class="section-container">
            <h2 class="section-title">Fasilitas Hotel</h2>
            <div class="row">
                <?php foreach ($hotel_facilities as $facility): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="facility-card">
                            <img src="<?= $facility['image'] ?>" class="card-img-top facility-img" alt="<?= $facility['name'] ?>">
                            <div class="card-body text-center">
                                <div class="facility-icon">
                                    <i class="fas <?= $facility['icon'] ?>"></i>
                                </div>
                                <h4 class="card-title"><?= $facility['name'] ?></h4>
                                <p class="card-text"><?= $facility['description'] ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Informasi untuk Kasir -->
        <div class="section-container">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-info-circle me-2"></i> Informasi untuk Kasir</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Informasi Fasilitas untuk Tamu</h5>
                            <ul class="list-group list-group-flush mb-4">
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i> Semua fasilitas hotel tersedia untuk semua tamu
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i> Akses kolam renang: 07.00 - 21.00 WIB
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i> Akses gym: 06.00 - 22.00 WIB
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i> Sarapan tersedia di restoran: 06.00 - 10.00 WIB
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check-circle text-success me-2"></i> Wi-Fi tersedia di seluruh area hotel
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Panduan untuk Kasir</h5>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-info-circle text-primary me-2"></i> Informasikan semua fasilitas hotel kepada tamu saat check-in
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-info-circle text-primary me-2"></i> Berikan kartu akses fasilitas kepada tamu sesuai tipe kamar
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-info-circle text-primary me-2"></i> Tamu Suite dan Presidential mendapat akses VIP ke spa
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-info-circle text-primary me-2"></i> Untuk pemesanan layanan tambahan, hubungi ext. 777
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-info-circle text-primary me-2"></i> Untuk masalah teknis fasilitas, hubungi maintenance di ext. 888
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i> Kembali ke Dashboard
                    </a>
                    <a href="cek_kamar.php" class="btn btn-success float-end">
                        <i class="fas fa-bed me-2"></i> Cek Kamar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php require_once '../layout/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 