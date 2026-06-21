<?php
session_start();
include "../config/koneksi.php";
include "layout/header.php";

$user = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM users"));
$task = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tasks"));
$pending = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) total FROM tasks WHERE status='pending'")
);
$completed = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) total FROM tasks WHERE status='completed'")
);
$verified = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) total FROM tasks WHERE status='verified'")
);
$need_verify = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) total FROM tasks WHERE status='completed' AND admin_verified='pending'")
);
?>

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

<style>
.stat-card {
    border-radius: 15px;
    border: none;
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-3px);
}
.stat-card .icon {
    line-height: 1;
}
</style>

<div class="container-fluid py-4">
<div class="row g-4">

    <!-- SIDEBAR -->
    <div class="col-md-3">
        <?php include "layout/sidebar.php"; ?>
    </div>

    <!-- CONTENT -->
    <div class="col-md-9">
        <div class="mb-4">
            <h3 class="fw-bold mb-1">Admin Dashboard</h3>
            <p class="text-muted mb-0">Overview sistem manajemen tugas</p>
        </div>

        <div class="row g-4">

            <!-- TOTAL USER -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Total User</small>
                            <h2 class="fw-bold text-primary">
                                <?= $user['total'] ?>
                            </h2>
                            <small><?= ($user['total'] - 1) ?> user aktif</small>
                        </div>
                        <div class="icon fs-1 text-primary opacity-75">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOTAL TASK -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Total Task</small>
                            <h2 class="fw-bold text-success">
                                <?= $task['total'] ?>
                            </h2>
                            <small>Semua tugas</small>
                        </div>
                        <div class="icon fs-1 text-success opacity-75">
                            <i class="bi bi-list-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PERLU VERIFIKASI -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Perlu Verifikasi</small>
                            <h2 class="fw-bold text-warning">
                                <?= $need_verify['total'] ?>
                            </h2>
                            <small>Tugas menunggu konfirmasi</small>
                        </div>
                        <div class="icon fs-1 text-warning opacity-75">
                            <i class="bi bi-clipboard-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TASK PENDING -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Task Pending</small>
                            <h2 class="fw-bold text-secondary">
                                <?= $pending['total'] ?>
                            </h2>
                            <small>Belum dikerjakan</small>
                        </div>
                        <div class="icon fs-1 text-secondary opacity-75">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TASK COMPLETED -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Task Selesai</small>
                            <h2 class="fw-bold text-info">
                                <?= $completed['total'] ?>
                            </h2>
                            <small>Menunggu verifikasi</small>
                        </div>
                        <div class="icon fs-1 text-info opacity-75">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TASK VERIFIED -->
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted">Task Terverifikasi</small>
                            <h2 class="fw-bold text-success">
                                <?= $verified['total'] ?>
                            </h2>
                            <small>Sudah disetujui</small>
                        </div>
                        <div class="icon fs-1 text-success opacity-75">
                            <i class="bi bi-shield-check"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card stat-card">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Quick Actions</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="verifikasi.php" class="btn btn-primary">
                                <i class="bi bi-clipboard-check me-2"></i> Verifikasi Tugas
                                <?php if($need_verify['total'] > 0): ?>
                                    <span class="badge bg-white text-primary ms-2"><?= $need_verify['total'] ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="tasks.php" class="btn btn-outline-primary">
                                <i class="bi bi-list-check me-2"></i> Lihat Semua Tugas
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
</div>

</body>
</html>