<?php
session_start();
include "../config/koneksi.php";

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if(!isset($_GET['id']) || !isset($_GET['action'])) {
    header("Location: verifikasi.php");
    exit;
}

$id = $_GET['id'];
$action = $_GET['action'];

// Validasi ID
$id = mysqli_real_escape_string($conn, $id);

// Cek apakah tugas ada
$check = mysqli_query($conn, "SELECT * FROM tasks WHERE id = '$id'");
if(mysqli_num_rows($check) == 0) {
    header("Location: verifikasi.php");
    exit;
}

$task = mysqli_fetch_assoc($check);

if($action == 'approve') {
    // Setujui tugas (ubah menjadi verified)
    mysqli_query($conn, "UPDATE tasks 
                         SET status = 'verified', 
                             admin_verified = 'approved',
                             updated_at = NOW()
                         WHERE id = '$id'");
    
    header("Location: verifikasi.php?msg=approved");
} elseif($action == 'reject') {
    // Tolak tugas (kembalikan ke pending, hapus foto)
    $foto_path = $task['foto_path'];
    if($foto_path && file_exists('../' . $foto_path)) {
        unlink('../' . $foto_path); // Hapus file foto
    }
    
    mysqli_query($conn, "UPDATE tasks 
                         SET status = 'pending', 
                             admin_verified = 'pending',
                             foto_path = NULL,
                             uploaded_at = NULL,
                             updated_at = NOW()
                         WHERE id = '$id'");
    
    header("Location: verifikasi.php?msg=rejected");
} else {
    header("Location: verifikasi.php");
}
exit;
?>