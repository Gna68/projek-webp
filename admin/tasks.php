<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
include "../config/koneksi.php";
include "layout/header.php";

// Query untuk mengambil semua tugas dengan join ke users
$tasks = mysqli_query($conn, "
    SELECT tasks.*, users.username 
    FROM tasks 
    JOIN users ON tasks.user_id = users.id 
    ORDER BY 
        CASE tasks.status
            WHEN 'pending' THEN 1
            WHEN 'completed' THEN 2
            WHEN 'verified' THEN 3
        END,
        tasks.deadline ASC,
        tasks.id DESC
");
?>

<div class="container-fluid py-4">
    <div class="row g-4">
        
        <!-- SIDEBAR -->
        <div class="col-md-3">
            <?php include "layout/sidebar.php"; ?>
        </div>

        <!-- CONTENT -->
        <div class="col-md-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Semua Tugas</h3>
                    <p class="text-muted mb-0">Kelola semua tugas dari semua user</p>
                </div>
                <a href="verifikasi.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-clipboard-check me-1"></i> Verifikasi Tugas
                </a>
            </div>

            <div class="card stat-card border-0">
                <div class="card-body p-0">
                    <?php if(mysqli_num_rows($tasks) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">User</th>
                                        <th>Judul Tugas</th>
                                        <th>Status</th>
                                        <th>Verifikasi</th>
                                        <th>Deadline</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($t = mysqli_fetch_assoc($tasks)): 
                                        // Tentukan badge status
                                        $status_badge = '';
                                        $status_text = '';
                                        
                                        if($t['status'] == 'verified') {
                                            $status_badge = 'bg-success';
                                            $status_text = '✓ Diverifikasi';
                                        } elseif($t['status'] == 'completed') {
                                            $status_badge = 'bg-warning';
                                            $status_text = 'Selesai';
                                        } else {
                                            $status_badge = 'bg-secondary';
                                            $status_text = 'Belum Selesai';
                                        }
                                        
                                        // Tentukan badge verifikasi
                                        $verifikasi_badge = '';
                                        $verifikasi_text = '';
                                        
                                        if($t['admin_verified'] == 'approved') {
                                            $verifikasi_badge = 'bg-success';
                                            $verifikasi_text = '✓ Disetujui';
                                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending') {
                                            $verifikasi_badge = 'bg-info';
                                            $verifikasi_text = 'Perlu Verifikasi';
                                        } else {
                                            $verifikasi_badge = 'bg-secondary';
                                            $verifikasi_text = '-';
                                        }
                                        
                                        // Tentukan warna deadline
                                        $deadline_text = '-';
                                        if($t['deadline']) {
                                            $deadline_text = date('d M Y', strtotime($t['deadline']));
                                            $today = date('Y-m-d');
                                            if($t['deadline'] < $today && $t['status'] != 'verified') {
                                                $deadline_text .= ' <span class="badge bg-danger ms-1">Terlambat</span>';
                                            }
                                        }
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                     style="width: 32px; height: 32px; font-size: 14px; margin-right: 10px;">
                                                    <?= strtoupper(substr($t['username'], 0, 1)) ?>
                                                </div>
                                                <?= htmlspecialchars($t['username']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium"><?= htmlspecialchars($t['judul']) ?></div>
                                            <small class="text-muted">ID: <?= $t['id'] ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?= $status_badge ?>">
                                                <?= $status_text ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($t['status'] == 'completed' && $t['admin_verified'] == 'pending'): ?>
                                                <a href="verifikasi.php" class="badge <?= $verifikasi_badge ?> text-decoration-none">
                                                    <?= $verifikasi_text ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge <?= $verifikasi_badge ?>">
                                                    <?= $verifikasi_text ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $deadline_text ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="task_delete.php?id=<?= $t['id'] ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Hapus tugas ini?')">
                                               <i class="bi bi-trash"></i> Hapus
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-clipboard text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3">Tidak ada tugas</h4>
                            <p class="text-muted">Belum ada user yang membuat tugas.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>