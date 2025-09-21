<?php
session_start();
require_once '../config/db.php';

// Autentikasi Manager
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

// Buat fungsi untuk mendapatkan detail transaksi berdasarkan ID
function getTransactionDetails($id) {
    global $conn;
    
    $id = (int)$id; // Pastikan itu adalah integer untuk keamanan
    
    $sql = "
        SELECT 
            t.id_transaksi,
            c.nama AS nama_customer,
            k.no_kamar,
            k.type_kamar,
            ks.nama AS nama_kasir,
            t.tgl_bayar,
            c.tgl_checkin,
            c.tgl_checkout,
            t.bayar,
            t.status_transaksi
        FROM transaksi t
        JOIN customer c ON t.id_customer = c.id_customer
        JOIN kamar k ON t.id_kamar = k.id_kamar
        JOIN kasir ks ON t.id_kasir = ks.id_kasir
        WHERE t.id_transaksi = $id
    ";
    
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}

// Tangani permintaan AJAX jika transaction_id disediakan
if (isset($_GET['get_transaction']) && isset($_GET['id'])) {
    $transaction_id = (int)$_GET['id'];
    $transaction = getTransactionDetails($transaction_id);
    
    if ($transaction) {
        // Kembalikan respons JSON
        header('Content-Type: application/json');
        echo json_encode($transaction);
        exit;
    } else {
        // Kembalikan error
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Transaction not found']);
        exit;
    }
}

// Logika Paginasi
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Logika pencarian
$search_keyword = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// --- Ambil total data untuk paginasi ---
$total_query_sql = "SELECT COUNT(*) FROM transaksi t JOIN customer c ON t.id_customer = c.id_customer JOIN kamar k ON t.id_kamar = k.id_kamar";
if (!empty($search_keyword)) {
    $total_query_sql .= " WHERE c.nama LIKE '%$search_keyword%' OR k.no_kamar LIKE '%$search_keyword%' OR t.status_transaksi LIKE '%$search_keyword%'";
}
$total_result = mysqli_query($conn, $total_query_sql);
$total_records = mysqli_fetch_array($total_result)[0];
$total_pages = ceil($total_records / $records_per_page);
// --- Akhir dari total data ---


// Query untuk mengambil riwayat transaksi dengan LIMIT dan OFFSET
$query = "
    SELECT 
        t.id_transaksi,
        c.nama AS nama_customer,
        k.no_kamar,
        k.type_kamar,
        ks.nama AS nama_kasir,
        t.tgl_bayar,
        c.tgl_checkin,
        c.tgl_checkout,
        t.bayar,
        t.status_transaksi
    FROM transaksi t
    JOIN customer c ON t.id_customer = c.id_customer
    JOIN kamar k ON t.id_kamar = k.id_kamar
    JOIN kasir ks ON t.id_kasir = ks.id_kasir
";

if (!empty($search_keyword)) {
    $query .= " WHERE c.nama LIKE '%$search_keyword%' OR k.no_kamar LIKE '%$search_keyword%' OR t.status_transaksi LIKE '%$search_keyword%'";
}

$query .= " ORDER BY t.tgl_bayar DESC, t.id_transaksi DESC LIMIT $offset, $records_per_page";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($conn));
}

// Fungsi untuk mendapatkan kelas badge berdasarkan status
function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'checkin':
            return 'bg-info';
        case 'checkout':
            return 'bg-warning text-dark';
        case 'lunas':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemesanan - Manager Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/riwayat-pemesanan.css">
    <style>
        /* Perbaikan untuk sidebar yang tumpang tindih */
        body {
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }
        
        .main-content {
            margin-left: 225px;
            padding: 20px;
            transition: margin-left 0.3s;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sertakan Sidebar -->
    <?php require_once '../layout/sidebar.php'; ?>
    
    <!-- Konten Utama -->
    <div class="main-content">
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Riwayat Pemesanan</h1>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <i class="fas fa-filter me-2"></i>Filter Pencarian
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Cari berdasarkan Nama Customer, No. Kamar, atau Status..." value="<?= htmlspecialchars($search_keyword) ?>">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Cari</button>
                            <a href="riwayat_pemesanan.php" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                 <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-history me-2"></i>Daftar Transaksi</span>
                    <div class="d-flex gap-2">
                         <button class="btn btn-dark btn-sm" data-bs-dismiss="modal">Tutup</button>
                         <button class="btn btn-danger btn-sm" id="printButton" disabled><i class="fas fa-print me-1"></i> Cetak Struk</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <div class="list-group-item list-group-item-action transaction-item-container" data-id="<?= $row['id_transaksi'] ?>">
                                    <div class="transaction-item">
                                        <span class="fw-bold">#<?= $row['id_transaksi'] ?></span>
                                        <span class="customer-name"><?= htmlspecialchars($row['nama_customer']) ?></span>
                                        <span class="text-muted room-info"><?= htmlspecialchars($row['type_kamar']) ?> (<?= htmlspecialchars($row['no_kamar']) ?>)</span>
                                        <span class="date-info"><i class="fas fa-calendar-check me-1"></i> <?= date('d/m/Y', strtotime($row['tgl_checkin'])) ?></span>
                                        <span class="date-info"><i class="fas fa-calendar-times me-1"></i> <?= $row['tgl_checkout'] ? date('d/m/Y', strtotime($row['tgl_checkout'])) : '-' ?></span>
                                        <span class="fw-bold text-success price-info"><i class="fas fa-money-bill-wave me-1"></i> Rp <?= number_format($row['bayar'], 0, ',', '.') ?></span>
                                        <span class="badge <?= getStatusBadgeClass($row['status_transaksi']) ?> ms-auto"><?= htmlspecialchars(ucfirst($row['status_transaksi'])) ?></span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-center">Tidak ada data transaksi ditemukan.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <nav aria-label="Page navigation">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <span class="text-muted mb-2 mb-md-0">Menampilkan <strong><?= mysqli_num_rows($result) ?></strong> dari <strong><?= $total_records ?></strong> data</span>
                            <ul class="pagination mb-0">
                                <?php if ($page > 1): ?>
                                    <li class="page-item"><a class="page-link" href="?page=1&search=<?= urlencode($search_keyword) ?>">«</a></li>
                                    <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search_keyword) ?>">‹</a></li>
                                <?php endif; ?>

                                <?php 
                                // Logic for displaying pagination links
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);

                                if ($start > 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }

                                for ($i = $start; $i <= $end; $i++): 
                                ?>
                                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search_keyword) ?>"><?= $i ?></a></li>
                                <?php 
                                endfor; 

                                if ($end < $total_pages) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                ?>

                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search_keyword) ?>">›</a></li>
                                    <li class="page-item"><a class="page-link" href="?page=<?= $total_pages ?>&search=<?= urlencode($search_keyword) ?>">»</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Transaksi -->
    <div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalLabel">Detail Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="transactionModalBody">
                    <div class="text-center p-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Memuat data...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="#" class="btn btn-primary" id="printReceiptBtn" target="_blank">
                        <i class="fas fa-print me-1"></i> Cetak Struk
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const transactionItems = document.querySelectorAll('.transaction-item-container');
    const modalElement = document.getElementById('transactionModal');
    const transactionModal = new bootstrap.Modal(modalElement);
    const modalBody = document.getElementById('transactionModalBody');
    const printReceiptBtn = document.getElementById('printReceiptBtn');
    const modalLabel = document.getElementById('transactionModalLabel');

    const loadingSpinner = `
        <div class="text-center p-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Memuat data...</p>
        </div>`;

    transactionItems.forEach(item => {
        item.addEventListener('click', function() {
            const transactionId = this.getAttribute('data-id');

            // Atur judul modal dan tampilkan spinner pemuatan segera
            modalLabel.textContent = `Detail Transaksi #${transactionId}`;
            modalBody.innerHTML = loadingSpinner;
            printReceiptBtn.href = `cetak_struk.php?id=${transactionId}`;
            transactionModal.show();

            // Ambil detail transaksi lengkap dari server
            function getStatusBadgeClass(status) {
                switch (status.toLowerCase()) {
                    case 'checkin':
                        return 'bg-info';
                    case 'checkout':
                        return 'bg-warning text-dark';
                    case 'lunas':
                        return 'bg-success';
                    default:
                        return 'bg-secondary';
                }
            }

            fetch(`riwayat_pemesanan.php?get_transaction=1&id=${transactionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        modalBody.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                        return;
                    }

                    const statusBadgeClass = getStatusBadgeClass(data.status_transaksi);
                    
                    // Format tanggal dan mata uang
                    const checkinDate = new Date(data.tgl_checkin).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
                    const checkoutDate = data.tgl_checkout ? new Date(data.tgl_checkout).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';
                    const paymentDate = data.tgl_bayar ? new Date(data.tgl_bayar).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';
                    const paymentAmount = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(data.bayar);

                    // Perbarui konten modal dengan data yang diambil
                    modalBody.innerHTML = `
                        <div class="transaction-detail">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-user-circle me-2"></i>Informasi Tamu</h5>
                                    <p><strong>Nama:</strong> ${data.nama_customer}</p>
                                    <p><strong>Kamar:</strong> ${data.type_kamar} (${data.no_kamar})</p>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-file-invoice-dollar me-2"></i>Informasi Transaksi</h5>
                                    <p><strong>ID Transaksi:</strong> #${data.id_transaksi}</p>
                                    <p><strong>Status:</strong> <span class="badge ${statusBadgeClass}">${data.status_transaksi}</span></p>
                                    <p><strong>Total Bayar:</strong> ${paymentAmount}</p>
                                </div>
                            </div>
                             <div class="row">
                                <div class="col-md-6">
                                     <h5 class="mb-3"><i class="fas fa-calendar-alt me-2"></i>Tanggal</h5>
                                     <p><strong>Tgl. Check-in:</strong> ${checkinDate}</p>
                                     <p><strong>Tgl. Check-out:</strong> ${checkoutDate}</p>
                                </div>
                                <div class="col-md-6">
                                     <h5 class="mb-3"><i class="fas fa-cash-register me-2"></i>Info Pembayaran</h5>
                                     <p><strong>Diproses oleh (Kasir):</strong> ${data.nama_kasir}</p>
                                     <p><strong>Tgl. Bayar:</strong> ${paymentDate}</p>
                                </div>
                            </div>
                        </div>
                    `;
                })
                .catch(error => {
                    console.error('Error fetching transaction details:', error);
                    modalBody.innerHTML = `<div class="alert alert-danger">Gagal memuat data. Silakan coba lagi.</div>`;
                });
        });
    });
});
</script>
</body>
</html>