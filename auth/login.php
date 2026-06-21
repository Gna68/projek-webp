<?php
session_start();
include "../config/koneksi.php";

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    $data = mysqli_fetch_assoc($q);

    if ($data) {
        $_SESSION['login'] = true;
        $_SESSION['role'] = $data['role'];
        $_SESSION['user_id'] = $data['id'];
        $_SESSION['username'] = $data['username'];

        // Redirect berdasarkan role - DIPERBAIKI
        if ($data['role'] == 'admin') {
            header("Location: ../admin/dashboard_admin.php");
        } else {
            header("Location: ../user/dashboard.php");
        }
        exit;
    } else {
        $error = "Username atau password salah";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg,#667eea,#764ba2);
}
.login-card {
    backdrop-filter: blur(10px);
    background: rgba(255,255,255,.95);
    border-radius: 16px;
}
</style>
</head>
<body>

<div class="container vh-100 d-flex justify-content-center align-items-center">
    <div class="col-md-4">
        <div class="login-card shadow-lg p-4">
            <h3 class="text-center mb-4 fw-bold">menejemen tugas</h3>

            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <input type="text" name="username" class="form-control form-control-lg" placeholder="Username" required>
                </div>
                <div class="mb-3">
                    <input type="password" name="password" class="form-control form-control-lg" placeholder="Password" required>
                </div>
                <button name="login" class="btn btn-primary w-100 btn-lg">Login</button>
            </form>

            <!-- TAMBAHAN PENTING -->
            <div class="text-center mt-3">
                <small class="text-muted">
                    Belum punya akun?
                    <a href="register.php" class="fw-semibold">Daftar di sini</a>
                </small>
            </div>

        </div>
    </div>
</div>

</body>
</html>