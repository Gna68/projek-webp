
<?php
$host = "localhost";
$user = "ghana";
$pass = "12345";
$db   = "menejemen_tugas";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
