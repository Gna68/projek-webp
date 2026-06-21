<?php
include "../config/koneksi.php";

if (isset($_POST['register'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Password dan konfirmasi password tidak sama";
    } else {
        $password = md5($password);
        $role = 'user';

        $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username sudah digunakan";
        } else {
            mysqli_query($conn, "INSERT INTO users (username, password, role)
                                  VALUES ('$username','$password','$role')");

            header("Location: login.php?register=success");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg,#43cea2,#185a9d);
}
.register-card {
    background: rgba(255,255,255,.95);
    border-radius: 16px;
}
</style>
</head>
<body>

<div class="container vh-100 d-flex justify-content-center align-items-center">
    <div class="col-md-4">
        <div class="register-card shadow-lg p-4">
            <h3 class="text-center fw-bold mb-3">Register</h3>

            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <input type="text" name="username"
                           class="form-control form-control-lg"
                           placeholder="Username" required>
                </div>

                <div class="mb-3">
                    <input type="password" name="password"
                           class="form-control form-control-lg"
                           placeholder="Password" required>
                </div>

                <div class="mb-3">
                    <input type="password" name="confirm_password"
                           class="form-control form-control-lg"
                           placeholder="Konfirmasi Password" required>
                </div>

                <button name="register" class="btn btn-success w-100 btn-lg">
                    Daftar
                </button>
            </form>

            <div class="text-center mt-3">
                <small>Sudah punya akun?
                    <a href="login.php">Login</a>
                </small>
            </div>
        </div>
    </div>
</div>

</body>
</html>
