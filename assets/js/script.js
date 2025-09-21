/**
 * Smart Hotel - Berkas JavaScript Utama
 */

// Fungsi untuk mengubah visibilitas password pada halaman login
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('passwordIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        passwordIcon.classList.remove('fa-eye');
        passwordIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        passwordIcon.classList.remove('fa-eye-slash');
        passwordIcon.classList.add('fa-eye');
    }
}

// Fungsi untuk menampilkan informasi pendaftaran
function showRegisterInfo() {
    alert('Silahkan hubungi admin untuk membuat akun baru.');
}

// Fungsi saat dokumen siap
document.addEventListener('DOMContentLoaded', function() {
    console.log('Smart Hotel JS loaded');
    
    // Initialize any components that need it
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    if (tooltipTriggerList.length > 0) {
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
});
