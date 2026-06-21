<?php
if (!isset($_SESSION)) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#eef2f7,#dbe2ef);
    min-height:100vh;
    font-family: system-ui, -apple-system, BlinkMacSystemFont;
}

/* SIDEBAR */
.sidebar{
    background:#ffffff;
    border-radius:12px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
}
.sidebar .list-group-item{
    border:none;
    border-radius:8px;
    margin-bottom:4px;
}
.sidebar .list-group-item:hover{
    background:#f1f4f9;
}

/* CARD */
.stat-card{
    border:none;
    border-radius:18px;
    box-shadow:0 12px 30px rgba(0,0,0,.08);
}
</style>
</head>
<body>
