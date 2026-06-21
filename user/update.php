<?php
include "../config/koneksi.php";
$id=$_POST['id'];
$judul=$_POST['judul'];
mysqli_query($conn,
"UPDATE tasks SET judul='$judul' WHERE id='$id'");
header("Location: dashboard.php");
?>
