<?php
session_start();
require_once 'config/db.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    
    if (empty($username) || empty($password) || empty($role)) {
        $error_message = 'Semua field harus diisi!';
    } else {
        // Periksa login berdasarkan peran
        if ($role == 'kasir') {
            $stmt = $conn->prepare("SELECT id_kasir, username, password, nama FROM kasir WHERE username = ?");
        } else if ($role == 'manager') {
            $stmt = $conn->prepare("SELECT id_manager, username, password, nama FROM manager WHERE username = ?");
        }
        
        if (isset($stmt)) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Verifikasi password sederhana (untuk produksi, disarankan menggunakan password_hash/password_verify)
                if ($password === $user['password']) {
                    // Atur variabel sesi
                    $_SESSION['user_id'] = $role == 'kasir' ? $user['id_kasir'] : $user['id_manager'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['role'] = $role;
                    $_SESSION['logged_in'] = true;
                    
                    // Alihkan ke dasbor yang sesuai
                    if ($role == 'kasir') {
                        header('Location: kasir/dashboard.php');
                    } else {
                        header('Location: manager/dashboard.php');
                    }
                    exit();
                } else {
                    $error_message = 'Username atau password salah!';
                }
            } else {
                $error_message = 'Username atau password salah!';
            }
            $stmt->close();
        } else {
            $error_message = 'Terjadi kesalahan sistem!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Hotel - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Bagian Header -->
            <div class="login-header">
                <h1><i class="fas fa-hotel hotel-icon"></i> SMART HOTEL</h1>
            </div>
            
            <!-- Formulir Login -->
            <div class="container">
                <div class="row">
                <!-- Sisi Ilustrasi -->
                    <div class="col-md-6">
                    <div class="illustration-container">
                            <img src="assets/img/login-illustration.svg" alt="Login Illustration" class="img-fluid">
                    </div>
                </div>
                
                <!-- Sisi Formulir -->
                    <div class="col-md-6">
                    <div class="form-container">
                        <h3 class="login-title">Login Disini :</h3>
                        
                        <!-- Pesan Kesalahan -->
                        <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Formulir Login -->
                        <form method="POST" action="">
                            <!-- Pilihan Peran -->
                            <div class="mb-3">
                                <label for="role" class="form-label">Pilih Role</label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value="">Pilih Role</option>
                                    <option value="kasir" <?php echo (isset($_POST['role']) && $_POST['role'] == 'kasir') ? 'selected' : ''; ?>>Kasir</option>
                                    <option value="manager" <?php echo (isset($_POST['role']) && $_POST['role'] == 'manager') ? 'selected' : ''; ?>>Manager</option>
                                </select>
                            </div>
                            
                            <!-- Nama Pengguna -->
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Masukkan username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                            </div>
                            
                            <!-- Kata Sandi -->
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Masukkan password" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="passwordIcon"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Tombol Login -->
                            <div class="mb-3">
                                <button type="submit" class="btn btn-login">
                                        <i class="fas fa-sign-in-alt me-2"></i> Login
                                </button>
                            </div>
                        </form>
                        
                        <!-- Tautan Daftar -->
                        <div class="register-link">
                            <small>Belum Memiliki Akun? <a href="#" onclick="showRegisterInfo()">Daftar disini</a></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bagian Footer -->
            <div class="login-footer">
                Create by Smart Hotel
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
