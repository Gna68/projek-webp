<?php
session_start();
include "../config/koneksi.php";
include "layout/header.php";

$user_id = $_GET['user_id'];

$user = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT username FROM users WHERE id='$user_id'")
);

// Ambil semua tugas user dengan urutan yang sama seperti tasks.php
$tasks = mysqli_query($conn, "
    SELECT tasks.*, users.username 
    FROM tasks 
    JOIN users ON tasks.user_id = users.id 
    WHERE tasks.user_id = '$user_id'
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

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
    .photo-preview {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .photo-preview:hover {
        transform: scale(1.1);
    }
    
    .modal-photo {
        max-width: 100%;
        max-height: 70vh;
        border-radius: 10px;
    }
    
    .user-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .user-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #4361ee, #3a56d4);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 20px;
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <div class="user-header">
                        <div class="user-avatar">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </div>
                        <div>
                            <h3 class="fw-bold mb-1">Tugas milik <?= htmlspecialchars($user['username']) ?></h3>
                            <p class="text-muted mb-0">Daftar tugas yang dibuat oleh user</p>
                        </div>
                    </div>
                </div>
                <a href="tasks.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <div class="card stat-card border-0">
                <div class="card-body p-0">
                    <?php if(mysqli_num_rows($tasks) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Judul Tugas</th>
                                        <th>Foto Bukti</th>
                                        <th>Status</th>
                                        <th>Verifikasi</th>
                                        <th>Deadline</th>
                                        <th>Tanggal Upload</th>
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
                                        
                                        // Tanggal upload
                                        $uploaded_at = '-';
                                        if($t['uploaded_at']) {
                                            $uploaded_at = date('d M Y H:i', strtotime($t['uploaded_at']));
                                        }
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-medium"><?= htmlspecialchars($t['judul']) ?></div>
                                        </td>
                                        <td>
                                            <?php if($t['foto_path'] && file_exists('../' . $t['foto_path'])): ?>
                                                <img src="../<?= $t['foto_path'] ?>" 
                                                     class="photo-preview"
                                                     onclick="viewPhoto('<?= $t['foto_path'] ?>', '<?= htmlspecialchars(addslashes($t['judul'])) ?>')"
                                                     alt="Foto tugas <?= htmlspecialchars($t['judul']) ?>"
                                                     title="Klik untuk melihat foto">
                                                <small class="d-block text-muted mt-1">Ada foto</small>
                                            <?php elseif($t['status'] == 'completed' || $t['status'] == 'verified'): ?>
                                                <span class="badge bg-warning">Tidak ada foto</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Belum upload</span>
                                            <?php endif; ?>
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
                                        <td>
                                            <?= $uploaded_at ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <!-- Tombol lihat foto jika ada -->
                                                <?php if($t['foto_path'] && file_exists('../' . $t['foto_path'])): ?>
                                                    <button type="button" class="btn btn-outline-info"
                                                            onclick="viewPhoto('<?= $t['foto_path'] ?>', '<?= htmlspecialchars(addslashes($t['judul'])) ?>')"
                                                            title="Lihat Foto">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <!-- Tombol verifikasi jika perlu diverifikasi -->
                                                <?php if($t['status'] == 'completed' && $t['admin_verified'] == 'pending'): ?>
                                                    <a href="verifikasi.php" class="btn btn-outline-warning" title="Verifikasi">
                                                        <i class="bi bi-clipboard-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <!-- Tombol hapus -->
                                                <button type="button" class="btn btn-outline-danger"
                                                        onclick="confirmDelete(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')"
                                                        title="Hapus Tugas">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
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
                            <p class="text-muted">User belum membuat tugas.</p>
                            <a href="tasks.php" class="btn btn-primary mt-3">
                                <i class="bi bi-arrow-left me-2"></i> Kembali ke Semua Tugas
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk Preview Foto -->
<div class="modal fade" id="photoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="photoModalTitle">Foto Tugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalPhoto" class="modal-photo">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <a id="downloadPhoto" href="#" class="btn btn-primary" download>
                    <i class="bi bi-download me-2"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Fungsi untuk melihat foto
function viewPhoto(photoPath, taskTitle) {
    if(!photoPath) {
        Swal.fire({
            title: 'Tidak ada foto',
            text: 'Foto belum diupload untuk tugas ini',
            icon: 'warning'
        });
        return;
    }
    
    const modal = new bootstrap.Modal(document.getElementById('photoModal'));
    const modalImg = document.getElementById('modalPhoto');
    const modalTitle = document.getElementById('photoModalTitle');
    const downloadLink = document.getElementById('downloadPhoto');
    
    modalTitle.textContent = 'Foto: ' + taskTitle;
    modalImg.src = '../' + photoPath;
    downloadLink.href = '../' + photoPath;
    
    modal.show();
}

// Confirm delete tugas
function confirmDelete(taskId, taskTitle) {
    Swal.fire({
        title: 'Hapus Tugas?',
        html: `Anda akan menghapus tugas:<br><strong>"${taskTitle}"</strong>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `task_delete.php?id=${taskId}&redirect=tasks_user.php?user_id=<?= $user_id ?>`;
        }
    });
}

// Toast notification
function showToast(title, message, type = 'success') {
    const toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    toast.fire({
        icon: type,
        title: title,
        text: message
    });
}

// Inisialisasi tooltips Bootstrap
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>