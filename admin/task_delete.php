<?php
session_start();
include "../config/koneksi.php";

if ($_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_GET['id'];
$redirect = $_GET['redirect'] ?? 'dashboard_admin.php';

mysqli_query($conn,"DELETE FROM tasks WHERE id='$id'");

// Redirect ke halaman yang sesuai
header("Location: $redirect");
exit;
?>