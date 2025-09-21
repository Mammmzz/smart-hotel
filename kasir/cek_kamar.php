<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan kasir
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'kasir') {
    header('Location: ../login.php');
    exit();
}

// Inisialisasi variabel
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type_kamar']) ? $_GET['type_kamar'] : 'all';

// Gambar default jika tidak ada yang ditemukan
$default_image = '../assets/img/kamar1.jpg';

// Kueri dasar
$query = "SELECT * FROM kamar";

// Bangun klausa WHERE berdasarkan filter
$where_clauses = [];
if ($status_filter == 'ready') {
    $where_clauses[] = "status = 'kosong'";
} elseif ($status_filter == 'booked') {
    $where_clauses[] = "status = 'terisi'";
}

if ($type_filter != 'all') {
    // Sanitasi input untuk keamanan
    $safe_type_filter = mysqli_real_escape_string($conn, $type_filter);
    $where_clauses[] = "type_kamar = '{$safe_type_filter}'";
}

// Tambahkan klausa WHERE jika ada filter yang aktif
if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(' AND ', $where_clauses);
}

// Tambahkan pengurutan
$query .= " ORDER BY no_kamar ASC";

// Jalankan kueri
$result = mysqli_query($conn, $query);

// Periksa kesalahan kueri
if (!$result) {
    die("Query Error: " . mysqli_error($conn) . "<br>Query: " . $query);
}

$rooms = [];
while ($row = $result->fetch_assoc()) {
    $rooms[] = $row;
}

// Untuk info filter
$total_rooms = count($rooms);
$ready_rooms = 0;
foreach ($rooms as $r) {
    if ($r['status'] == 'kosong') {
        $ready_rooms++;
    }
}
$booked_rooms = $total_rooms - $ready_rooms;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Kamar - Smart Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasir-dashboard.css">
    <link rel="stylesheet" href="../assets/css/cek-kamar.css">
</head>
<body>
    <?php require_once '../layout/navbar.php'; ?>

    <!-- Konten Utama -->
    <div class="room-gallery">
        <!-- Judul Halaman -->
        <h1 class="page-title">
            KAMI MENYEDIAKAN KAMAR DENGAN FASILITAS<br>
            SEPERTI YANG ADA DI BAWAH
        </h1>
        
        <!-- Bagian Filter -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="status" class="filter-label">
                            <i class="fas fa-filter"></i> Filter Status
                        </label>
                        <select name="status" id="status" class="filter-select">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="ready" <?php echo $status_filter == 'ready' ? 'selected' : ''; ?>>Ready</option>
                            <option value="booked" <?php echo $status_filter == 'booked' ? 'selected' : ''; ?>>Booked</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="type" class="filter-label">
                            <i class="fas fa-filter"></i> Filter Tipe Kamar
                        </label>
                        <select name="type_kamar" id="type" class="filter-select">
                            <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>Semua Tipe Kamar</option>
                            <option value="Standard" <?php echo $type_filter == 'Standard' ? 'selected' : ''; ?>>Standard</option>
                            <option value="Deluxe" <?php echo $type_filter == 'Deluxe' ? 'selected' : ''; ?>>Deluxe</option>
                            <option value="Suite" <?php echo $type_filter == 'Suite' ? 'selected' : ''; ?>>Suite</option>
                            <option value="Presidential" <?php echo $type_filter == 'Presidential' ? 'selected' : ''; ?>>Presidential</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="filter-btn primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="cek_kamar.php" class="filter-btn secondary">
                            <i class="fas fa-refresh"></i> Reset
                        </a>
                    </div>
                </div>
                
                <!-- Info Hasil Filter -->
                <div class="filter-info">
                    <span class="info-text">
                        <i class="fas fa-info-circle"></i>
                        Menampilkan <?php echo $total_rooms; ?> kamar
                        <?php if ($status_filter != 'all' || $type_filter != 'all'): ?>
                            (Filtered)
                        <?php endif; ?>
                    </span>
                    <div class="status-summary">
                        <span class="status-item ready">
                            <i class="fas fa-check-circle"></i> <?php echo $ready_rooms; ?> Ready
                        </span>
                        <span class="status-item booked">
                            <i class="fas fa-times-circle"></i> <?php echo $booked_rooms; ?> Booked
                        </span>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Grid Kamar -->
        <div class="row">
        <?php if (empty($rooms)) : ?>
            <div class="col-12">
                <div class="alert alert-warning text-center" role="alert">
                    Tidak ada kamar yang ditemukan sesuai kriteria Anda.
                </div>
            </div>
        <?php else : ?>
            <?php foreach ($rooms as $room) : ?>
                <?php
                $is_ready = $room['status'] == 'kosong';
                $card_border_class = $is_ready ? 'border-success' : 'border-danger';
                $status_badge_class = $is_ready ? 'bg-success' : 'bg-danger';
                $status_text = $is_ready ? 'READY' : 'BOOKED';
                $image_url = $room['gambar'] ? '../assets/img/' . $room['gambar'] : $default_image;
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card room-card h-100 <?= $card_border_class ?>">
                        <img src="<?= htmlspecialchars($image_url) ?>" class="card-img-top" alt="<?= htmlspecialchars($room['type_kamar']) ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="room-title-container">
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($room['type_kamar']) ?></h5>
                                    <p class="room-number mb-0">Kamar No: <strong><?= htmlspecialchars($room['no_kamar']) ?></strong></p>
                                </div>
                                <span class="badge <?= $status_badge_class ?>"><?= $status_text ?></span>
                            </div>
                            <div class="facilities-container mb-3">
                                <h6 class="facilities-title mb-2">Fasilitas:</h6>
                                <div>
                                    <?php 
                                    $facilities = explode(',', $room['fasilitas']);
                                    foreach ($facilities as $facility) : 
                                        if (!empty(trim($facility))) :
                                    ?>
                                        <span class="badge bg-light text-dark me-1 mb-1 facility-badge">
                                            <i class="fas fa-check text-success me-1"></i><?= htmlspecialchars(trim($facility)) ?>
                                        </span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            </div>
                            <div class="mt-auto">
                                <p class="card-text price">Rp <?= number_format($room['harga'], 0, ',', '.') ?> / malam</p>
                                <?php if ($is_ready) : ?>
                                    <a href="tambah_customer.php?id_kamar=<?= $room['id_kamar'] ?>" class="btn btn-primary w-100">Order Now</a>
                                <?php else : ?>
                                    <button class="btn btn-secondary w-100" disabled>BOOKED</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
    
    <?php require_once '../layout/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
    <script>
    function orderRoom(roomName) {
        alert('Booking request for ' + roomName + ' has been submitted!');
        // Di sini Anda dapat menambahkan logika pemesanan yang sebenarnya
    }
    </script>
</body>
</html>
