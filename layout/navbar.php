<!-- Tautan ke CSS navbar -->
<link rel="stylesheet" href="../assets/css/navbar.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<!-- Navigasi Atas - Desain Sederhana -->
<div class="top-navbar-photo">
    <div class="navbar-container">
        <!-- Kiri: Merek Hotel -->
        <div class="brand-section">
            <a href="dashboard.php" class="brand-text">SMART HOTEL</a>
        </div>
        
        <!-- Tengah: Navigasi Utama -->
        <nav class="main-navigation">
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="cek_kamar.php" class="nav-link">Kamar</a>
                </li>
                <li class="nav-item">
                    <a href="fasilitas.php" class="nav-link">Fasilitas</a>
                </li>
            </ul>
        </nav>
        
        <!-- Kanan: Info Akun Pengguna -->
        <div class="account-section">
                <div class="account-info">
                    <span class="account-role">
                    <?php if (isset($_SESSION['role'])): ?>
                        <i class="fas fa-<?= $_SESSION['role'] == 'kasir' ? 'cash-register' : 'user-tie' ?>"></i>
                        KASIR
                    <?php endif; ?>
                    </span>
                    <span class="account-name">
                        <?php echo isset($_SESSION['nama']) ? htmlspecialchars($_SESSION['nama']) : 'User'; ?>
                    </span>
                </div>
                <a href="../logout.php" class="logout-link">
                    <i class="fas fa-sign-out-alt"></i> Log-out
                </a>
        </div>
    </div>
</div>