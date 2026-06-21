<?php
session_start();
include "../config/koneksi.php";

if ($_SESSION['role']!='user') {
    header("Location: ../auth/login.php"); exit;
}

$user_id = $_SESSION['user_id'];
mysqli_query($conn, "DELETE FROM tasks WHERE user_id='$user_id' AND status='selesai'");

header("Location: dashboard.php?filter=aktif");
exit;
?>