<?php
// Smart Hotel - File Indeks Utama
// Alihkan ke halaman login

session_start();

// Periksa apakah pengguna sudah login
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $role = $_SESSION['role'];
    
    // Alihkan ke dasbor yang sesuai
    if ($role == 'kasir') {
        header('Location: kasir/dashboard.php');
    } else if ($role == 'manager') {
        header('Location: manager/dashboard.php');
    }
    exit();
} else {
    // Alihkan ke halaman login
    header('Location: login.php');
    exit();
}
?>
