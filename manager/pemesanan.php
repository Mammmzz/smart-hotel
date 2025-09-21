<?php
session_start();
require_once '../config/db.php';

// Periksa apakah pengguna sudah login dan merupakan manajer
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Pengaturan paginasi
$records_per_page = 6; // Tampilkan lebih sedikit data per halaman untuk tampilan kartu
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Tangani parameter aksi untuk menyetujui atau menolak pemesanan
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_transaksi = $_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        // Perbarui status transaksi menjadi disetujui
        $conn->query("UPDATE transaksi SET status_transaksi = 'approved' WHERE id_transaksi = $id_transaksi");
        $success_message = "Pemesanan dengan ID $id_transaksi telah disetujui.";
    } elseif ($action === 'reject') {
        // Perbarui status transaksi menjadi ditolak
        $conn->query("UPDATE transaksi SET status_transaksi = 'rejected' WHERE id_transaksi = $id_transaksi");
        
        // Dapatkan ID kamar yang terkait dengan transaksi ini
        $kamar_result = $conn->query("SELECT id_kamar FROM transaksi WHERE id_transaksi = $id_transaksi");
        if ($kamar_result->num_rows > 0) {
            $kamar_id = $kamar_result->fetch_assoc()['id_kamar'];
            
            // Perbarui status kamar menjadi tersedia
            $conn->query("UPDATE kamar SET status = 'kosong' WHERE id_kamar = $kamar_id");
        }
        
        $success_message = "Pemesanan dengan ID $id_transaksi telah ditolak.";
    }
}

// Ambil parameter filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Bangun query SQL berdasarkan filter
$sql_base = "FROM transaksi t
        JOIN customer c ON t.id_customer = c.id_customer
        JOIN kamar k ON t.id_kamar = k.id_kamar
        WHERE 1=1";

if ($status_filter !== 'all') {
    $sql_base .= " AND t.status_transaksi = '$status_filter'";
}

if (!empty($date_filter)) {
    $sql_base .= " AND (DATE(c.tgl_checkin) = '$date_filter' OR DATE(c.tgl_checkout) = '$date_filter')";
}

if (!empty($search_query)) {
    $sql_base .= " AND (c.nama LIKE '%$search_query%' OR k.type_kamar LIKE '%$search_query%' OR k.no_kamar LIKE '%$search_query%')";
}

// Hitung total data untuk paginasi
$count_sql = "SELECT COUNT(*) as total " . $sql_base;
$total_records = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Query akhir dengan paginasi
$sql = "SELECT t.*, c.nama, c.no_hp, c.email, c.tgl_checkin, c.tgl_checkout, 
               k.type_kamar, k.no_kamar, k.harga, k.gambar " . 
       $sql_base . " ORDER BY c.tgl_checkin DESC LIMIT $offset, $records_per_page";

$result = $conn->query($sql);

// Bangun URL paginasi
function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pemesanan - Smart Hotel</title>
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
        .filter-section {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .booking-card {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .booking-card:hover {
            transform: translateY(-5px);
        }
        .booking-header {
            padding: 15px;
            color: white;
            font-weight: bold;
        }
        .status-pending {
            background-color: #ffc107;
        }
        .status-approved {
            background-color: #198754;
        }
        .status-checkin {
            background-color: #0d6efd;
        }
        .status-checkout {
            background-color: #6c757d;
        }
        .status-rejected {
            background-color: #dc3545;
        }
        .booking-body {
            padding: 20px;
            background-color: white;
        }
        .room-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
        }
        .customer-info {
            padding-left: 20px;
        }
        .booking-actions {
            padding: 15px;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        .date-badge {
            background-color: #e9ecef;
            color: #495057;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-right: 10px;
        }
        .empty-state {
            text-align: center;
            padding: 50px 0;
            color: #6c757d;
        }
        
        /* Gaya tambahan agar sesuai dengan halaman lain */
        .btn-primary {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }
        
        .btn-primary:hover {
            background-color: var(--light-red);
            border-color: var(--light-red);
        }
        
        .btn-success {
            background-color: #198754;
            border-color: #198754;
        }
        
        .btn-success:hover {
            background-color: #157347;
            border-color: #157347;
        }
        
        .btn-outline-danger:hover {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .pagination-container {
            border-top: 1px solid #dee2e6;
            border-radius: 0 0 10px 10px;
        }

        .pagination .page-link {
            color: var(--primary-red);
            border-color: #dee2e6;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
            color: white;
        }

        .pagination .page-link:hover {
            background-color: #f8f9fa;
            color: var(--light-red);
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
                <h2><i class="fas fa-calendar-check me-2"></i>Manajemen Pemesanan</h2>
            </div>
            
            <!-- Pesan Sukses -->
            <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Bagian Filter -->
            <div class="filter-section mb-4">
                <form action="" method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="approved" <?= $status_filter == 'approved' ? 'selected' : '' ?>>Disetujui</option>
                            <option value="checkin" <?= $status_filter == 'checkin' ? 'selected' : '' ?>>Check-in</option>
                            <option value="checkout" <?= $status_filter == 'checkout' ? 'selected' : '' ?>>Check-out</option>
                            <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="date" class="form-label">Tanggal Check-in/out</label>
                        <input type="date" name="date" id="date" class="form-control" value="<?= $date_filter ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="search" class="form-label">Cari</label>
                        <input type="text" name="search" id="search" class="form-control" placeholder="Nama tamu, tipe kamar, no kamar..." value="<?= $search_query ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Daftar Pemesanan -->
            <?php if ($result->num_rows > 0): ?>
                <div class="row">
                    <?php while ($booking = $result->fetch_assoc()): 
                        // Hitung jumlah malam
                        $checkin_date = new DateTime($booking['tgl_checkin']);
                        $checkout_date = new DateTime($booking['tgl_checkout']);
                        $interval = $checkin_date->diff($checkout_date);
                        $nights = $interval->days;
                        
                        // Tentukan kelas status
                        $status_class = '';
                        switch ($booking['status_transaksi']) {
                            case 'pending':
                                $status_class = 'status-pending';
                                $status_text = 'Menunggu Persetujuan';
                                break;
                            case 'approved':
                                $status_class = 'status-approved';
                                $status_text = 'Disetujui';
                                break;
                            case 'checkin':
                                $status_class = 'status-checkin';
                                $status_text = 'Check-in';
                                break;
                            case 'checkout':
                                $status_class = 'status-checkout';
                                $status_text = 'Check-out';
                                break;
                            case 'rejected':
                                $status_class = 'status-rejected';
                                $status_text = 'Ditolak';
                                break;
                            default:
                                $status_class = '';
                                $status_text = 'Unknown';
                        }
                    ?>
                    <div class="col-lg-6">
                        <div class="booking-card">
                            <div class="booking-header <?= $status_class ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-bookmark me-2"></i>
                                        Booking #<?= $booking['id_transaksi'] ?>
                                    </div>
                                    <div>
                                        <?= $status_text ?>
                                    </div>
                                </div>
                            </div>
                            <div class="booking-body">
                                <div class="row">
                                    <div class="col-md-5">
                                        <img src="../assets/img/<?= $booking['gambar'] ?>" alt="<?= $booking['type_kamar'] ?>" class="room-image">
                                        <div class="mt-2">
                                            <h5><?= $booking['type_kamar'] ?></h5>
                                            <p class="mb-1">Kamar No: <?= $booking['no_kamar'] ?></p>
                                            <p class="mb-1">Harga: Rp <?= number_format($booking['harga'], 0, ',', '.') ?>/malam</p>
                                            <p class="mb-0">Total: Rp <?= number_format($booking['bayar'], 0, ',', '.') ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-7 customer-info">
                                        <h5><?= htmlspecialchars($booking['nama']) ?></h5>
                                        <p class="mb-1"><i class="fas fa-phone me-2"></i><?= $booking['no_hp'] ?></p>
                                        <?php if (!empty($booking['email'])): ?>
                                            <p class="mb-1"><i class="fas fa-envelope me-2"></i><?= $booking['email'] ?></p>
                                        <?php endif; ?>
                                        <div class="mt-3">
                                            <span class="date-badge">
                                                <i class="fas fa-calendar-plus me-1"></i>
                                                Check-in: <?= date('d M Y', strtotime($booking['tgl_checkin'])) ?>
                                            </span>
                                            <span class="date-badge">
                                                <i class="fas fa-calendar-minus me-1"></i>
                                                Check-out: <?= date('d M Y', strtotime($booking['tgl_checkout'])) ?>
                                            </span>
                                        </div>
                                        <p class="mt-2 mb-0">
                                            <i class="fas fa-moon me-2"></i>
                                            <?= $nights ?> malam
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php if ($booking['status_transaksi'] === 'pending'): ?>
                            <div class="booking-actions">
                                <div class="d-flex justify-content-end">
                                    <a href="?action=reject&id=<?= $booking['id_transaksi'] ?>" class="btn btn-outline-danger me-2" onclick="return confirm('Apakah Anda yakin ingin menolak pemesanan ini?')">
                                        <i class="fas fa-times me-1"></i> Tolak
                                    </a>
                                    <a href="?action=approve&id=<?= $booking['id_transaksi'] ?>" class="btn btn-success">
                                        <i class="fas fa-check me-1"></i> Setujui
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <!-- Paginasi -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination-container bg-white p-3 mt-4 rounded">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= buildPaginationUrl(1) ?>" aria-label="First">
                                    <span aria-hidden="true">&laquo;&laquo;</span>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?= buildPaginationUrl($page - 1) ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php
                            // Tentukan rentang nomor halaman yang akan ditampilkan
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $start_page + 4);
                            
                            if ($end_page - $start_page < 4) {
                                $start_page = max(1, $end_page - 4);
                            }
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                            ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= buildPaginationUrl($i) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= buildPaginationUrl($page + 1) ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?= buildPaginationUrl($total_pages) ?>" aria-label="Last">
                                    <span aria-hidden="true">&raquo;&raquo;</span>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <div class="text-center mt-2 text-muted">
                        <small>Menampilkan <?= min($total_records, $offset + 1) ?>-<?= min($total_records, $offset + $records_per_page) ?> dari <?= $total_records ?> data</small>
                    </div>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times fa-4x mb-3"></i>
                    <h4>Tidak ada pemesanan ditemukan</h4>
                    <p>Tidak ada pemesanan yang sesuai dengan filter yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html> 