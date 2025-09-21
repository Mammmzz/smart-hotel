<?php
// Ambil nama file halaman saat ini
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="profile-image">
            <img src="../assets/img/profile-placeholder.png" alt="Profile Image">
        </div>
        <div class="sidebar-title">Dashboard</div>
    </div>
    
    <div class="sidebar-menu">
        <a href="dashboard.php" class="sidebar-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="pemesanan.php" class="sidebar-item <?= $current_page == 'pemesanan.php' ? 'active' : '' ?>">
            <i class="fas fa-calendar-check"></i> Pemesanan
        </a>
        <a href="riwayat_pemesanan.php" class="sidebar-item <?= $current_page == 'riwayat_pemesanan.php' ? 'active' : '' ?>">
            <i class="fas fa-history"></i> Riwayat Pemesanan
        </a>
        
        <!-- Bagian Laporan dengan Dropdown -->
        <div class="sidebar-dropdown">
            <div class="sidebar-dropdown-header <?= in_array($current_page, ['laporan_harian.php', 'laporan_mingguan.php', 'laporan_bulanan.php', 'laporan_tahunan.php']) ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Laporan
                <i class="fas fa-chevron-down dropdown-icon"></i>
            </div>
            <div class="sidebar-dropdown-content">
                <a href="laporan_harian.php" class="sidebar-item <?= $current_page == 'laporan_harian.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-day"></i> Laporan Harian
                </a>
                <a href="laporan_mingguan.php" class="sidebar-item <?= $current_page == 'laporan_mingguan.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-week"></i> Laporan Mingguan
                </a>
                <a href="laporan_bulanan.php" class="sidebar-item <?= $current_page == 'laporan_bulanan.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-alt"></i> Laporan Bulanan
                </a>
                <a href="laporan_tahunan.php" class="sidebar-item <?= $current_page == 'laporan_tahunan.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar"></i> Laporan Tahunan
                </a>
            </div>
        </div>
        
        <a href="../logout.php" class="sidebar-item">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </a>
    </div>
</div>

<style>
:root {
    --sidebar-bg: #800000;
    --sidebar-hover: #600000;
    --sidebar-active: #500000;
    --sidebar-text: #ffffff;
    --sidebar-icon: #ffcccc;
}

.sidebar {
    width: 225px;
    height: 100vh;
    background-color: var(--sidebar-bg);
    color: var(--sidebar-text);
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    z-index: 1000;
}

.sidebar-header {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.profile-image {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    overflow: hidden;
    margin: 0 auto 15px;
    background-color: #ffffff;
    padding: 3px;
}

.profile-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.sidebar-title {
    font-size: 18px;
    font-weight: bold;
    margin-top: 10px;
}

.sidebar-menu {
    padding: 20px 0;
    flex-grow: 1;
    overflow-y: auto;
}

.sidebar-item {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: var(--sidebar-text);
    text-decoration: none;
    transition: background-color 0.3s;
}

.sidebar-item:hover {
    background-color: var(--sidebar-hover);
    color: var(--sidebar-text);
}

.sidebar-item.active {
    background-color: var(--sidebar-active);
    border-left: 4px solid #ffffff;
}

.sidebar-item i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
    color: var(--sidebar-icon);
}

/* Gaya dropdown */
.sidebar-dropdown {
    margin-bottom: 5px;
}

.sidebar-dropdown-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px;
    color: var(--sidebar-text);
    cursor: pointer;
    transition: background-color 0.3s;
}

.sidebar-dropdown-header:hover {
    background-color: var(--sidebar-hover);
}

.sidebar-dropdown-header.active {
    background-color: var(--sidebar-active);
    border-left: 4px solid #ffffff;
}

.sidebar-dropdown-header i:first-child {
    margin-right: 10px;
    width: 20px;
    text-align: center;
    color: var(--sidebar-icon);
}

.dropdown-icon {
    transition: transform 0.3s;
}

.sidebar-dropdown-header.active .dropdown-icon {
    transform: rotate(180deg);
}

.sidebar-dropdown-content {
    display: none;
    background-color: rgba(0, 0, 0, 0.1);
}

.sidebar-dropdown-header.active + .sidebar-dropdown-content {
    display: block;
}

.sidebar-dropdown-content .sidebar-item {
    padding-left: 50px;
}

.sidebar-dropdown-content .sidebar-item.active {
    background-color: var(--sidebar-active);
    border-left: none;
}

/* Pembungkus konten untuk halaman dengan sidebar */
.content-with-sidebar {
    margin-left: 225px;
    padding: 20px;
    min-height: 100vh;
}

/* Penyesuaian responsif */
@media (max-width: 768px) {
    .sidebar {
        width: 70px;
    }
    
    .sidebar-title, .profile-image {
        display: none;
    }
    
    .sidebar-item span, .sidebar-dropdown-header span {
        display: none;
    }
    
    .sidebar-item i, .sidebar-dropdown-header i:first-child {
        margin-right: 0;
        font-size: 1.2rem;
    }
    
    .dropdown-icon {
        display: none;
    }
    
    .sidebar-dropdown-content .sidebar-item {
        padding-left: 20px;
    }
    
    .content-with-sidebar {
        margin-left: 70px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownHeaders = document.querySelectorAll('.sidebar-dropdown-header');
    
    dropdownHeaders.forEach(header => {
        header.addEventListener('click', function() {
            this.classList.toggle('active');
        });
        
        // Auto-expand dropdown if a child item is active
        const dropdownContent = header.nextElementSibling;
        const activeItem = dropdownContent.querySelector('.sidebar-item.active');
        
        if (activeItem) {
            header.classList.add('active');
        }
    });
});
</script> 