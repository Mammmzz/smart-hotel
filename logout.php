<?php
session_start();

// Smart Hotel - Proses Logout semua data sesi
session_unset();
session_destroy();

// Alihkan ke halaman login
header('Location: login.php');
exit();
?>
