<?php
$users = mysqli_query($conn,"SELECT id, username FROM users WHERE role='user'");

// Hitung tugas yang perlu diverifikasi
$verifikasi_count = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) as count FROM tasks WHERE status='completed' AND admin_verified='pending'")
)['count'];
?>

<!-- SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="sidebar p-3 vh-100">
    <h5 class="fw-bold mb-3">Admin Panel</h5>

    <div class="list-group list-group-flush mb-4">
        <a href="dashboard_admin.php" class="list-group-item">🏠 Dashboard</a>
        <a href="tasks.php" class="list-group-item">📋 Semua Task</a>
        <a href="verifikasi.php" class="list-group-item d-flex justify-content-between align-items-center">
            <span>✅ Verifikasi Task</span>
            <?php if($verifikasi_count > 0): ?>
                <span class="badge bg-danger rounded-pill"><?= $verifikasi_count ?></span>
            <?php endif; ?>
        </a>
    </div>

    <small class="text-muted fw-bold">USER</small>
    <div class="list-group list-group-flush mt-2">
        <?php while($u = mysqli_fetch_assoc($users)): ?>
            <a href="tasks_user.php?user_id=<?= $u['id'] ?>" class="list-group-item">
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 32px; height: 32px; font-size: 14px; margin-right: 10px;">
                        <?= strtoupper(substr($u['username'], 0, 1)) ?>
                    </div>
                    <div class="fw-medium"><?= htmlspecialchars($u['username']) ?></div>
                </div>
            </a>
        <?php endwhile; ?>
    </div>

    <hr>
    <a href="../auth/logout.php"
       class="list-group-item text-danger fw-bold"
       onclick="confirmLogout(event)">
        🚪 Logout
    </a>
</div>

<script>
function confirmLogout(e) {
    e.preventDefault();

    Swal.fire({
        title: 'Yakin mau logout?',
        text: 'Kamu akan keluar dari akun admin',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, logout',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "../auth/logout.php";
        }
    });
}
</script>