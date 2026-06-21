<?php
session_start();
include "../config/koneksi.php";
include "layout/header.php";

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Tangkap pesan notifikasi
$message = '';
if(isset($_GET['msg'])) {
    if($_GET['msg'] == 'approved') {
        $message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>Tugas berhasil disetujui!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif($_GET['msg'] == 'rejected') {
        $message = '<div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>Tugas dikembalikan ke status pending.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}

// Ambil tugas yang perlu diverifikasi (dengan foto)
$tasks = mysqli_query($conn, "
    SELECT t.*, u.username 
    FROM tasks t
    JOIN users u ON t.user_id = u.id
    WHERE t.status = 'completed' AND t.admin_verified = 'pending'
    ORDER BY t.deadline ASC, t.created_at DESC
");

// Hitung jumlah yang perlu diverifikasi
$count_query = mysqli_query($conn, "
    SELECT COUNT(*) as count FROM tasks 
    WHERE status = 'completed' AND admin_verified = 'pending'
");
$count_data = mysqli_fetch_assoc($count_query);
$pending_count = $count_data['count'];
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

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
                    <h3 class="fw-bold mb-1">Verifikasi Tugas</h3>
                    <p class="text-muted mb-0">Verifikasi tugas dan foto bukti dari user</p>
                </div>
                <?php if($pending_count > 0): ?>
                    <span class="badge bg-danger rounded-pill fs-6 px-3 py-2">
                        <i class="bi bi-clock me-1"></i> <?= $pending_count ?> menunggu
                    </span>
                <?php endif; ?>
            </div>
            
            <?= $message ?>
            
            <?php if(mysqli_num_rows($tasks) == 0): ?>
                <div class="card stat-card border-0">
                    <div class="card-body text-center py-5">
                        <div class="mb-3">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="fw-bold text-success">Tidak ada tugas yang perlu diverifikasi</h4>
                        <p class="text-muted">Semua tugas sudah diverifikasi atau belum ada user yang mengupload foto.</p>
                        <a href="tasks.php" class="btn btn-primary mt-3">
                            <i class="bi bi-list-check me-2"></i>Lihat Semua Tugas
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php while($t = mysqli_fetch_assoc($tasks)): 
                        // Tentukan warna deadline
                        $deadline_badge = '';
                        $deadline_text = '-';
                        if($t['deadline']) {
                            $deadline_text = date('d M Y', strtotime($t['deadline']));
                            $today = date('Y-m-d');
                            $deadline_date = $t['deadline'];
                            
                            if($deadline_date < $today) {
                                $deadline_badge = '<span class="badge bg-danger ms-2">Terlambat</span>';
                            } elseif($deadline_date == $today) {
                                $deadline_badge = '<span class="badge bg-warning ms-2">Hari Ini</span>';
                            }
                        }
                    ?>
                    <div class="col-md-6 mb-4">
                        <div class="card stat-card h-100">
                            <div class="card-body">
                                <!-- Header dengan info user -->
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                         style="width: 40px; height: 40px; font-weight: 600; margin-right: 12px;">
                                        <?= strtoupper(substr($t['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($t['username']) ?></h6>
                                        <small class="text-muted">ID: <?= $t['user_id'] ?></small>
                                    </div>
                                </div>
                                
                                <!-- Detail Tugas -->
                                <div class="mb-3">
                                    <h5 class="fw-bold"><?= htmlspecialchars($t['judul']) ?></h5>
                                    <div class="text-muted mb-2">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?= $deadline_text ?>
                                        <?= $deadline_badge ?>
                                    </div>
                                    <div class="text-muted">
                                        <i class="bi bi-clock me-1"></i>
                                        Diupload: <?= $t['uploaded_at'] ? date('d M Y H:i', strtotime($t['uploaded_at'])) : '-' ?>
                                    </div>
                                </div>
                                
                                <!-- Foto Preview -->
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-2">Foto Bukti:</h6>
                                    <?php if($t['foto_path'] && file_exists('../' . $t['foto_path'])): ?>
                                        <div class="text-center">
                                            <img src="../<?= $t['foto_path'] ?>" 
                                                 class="img-fluid rounded" 
                                                 style="max-height: 200px; cursor: pointer;"
                                                 onclick="viewPhoto('<?= $t['foto_path'] ?>', '<?= htmlspecialchars(addslashes($t['judul'])) ?>')"
                                                 alt="Foto tugas <?= htmlspecialchars($t['judul']) ?>">
                                            <small class="text-muted d-block mt-1">Klik untuk memperbesar</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="bi bi-exclamation-triangle me-2"></i>
                                            User belum mengupload foto
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Tombol Aksi -->
                                <div class="d-grid gap-2">
                                    <?php if($t['foto_path']): ?>
                                        <button class="btn btn-success" 
                                                onclick="approveTask(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
                                            <i class="bi bi-check-lg me-2"></i> Setujui Tugas
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-outline-danger" 
                                            onclick="rejectTask(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
                                        <i class="bi bi-x-lg me-2"></i> Tolak
                                    </button>
                                    
                                    <button class="btn btn-outline-secondary" 
                                            onclick="viewPhoto('<?= $t['foto_path'] ?>', '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
                                        <i class="bi bi-zoom-in me-2"></i> Lihat Foto
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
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
                <img id="modalPhoto" class="img-fluid" style="max-height: 70vh;">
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

<script>
function viewPhoto(photoPath, taskTitle) {
    if(!photoPath) {
        alert('Tidak ada foto untuk ditampilkan');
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

function approveTask(taskId, taskTitle) {
    Swal.fire({
        title: 'Setujui Tugas?',
        html: `Anda akan menyetujui tugas:<br><strong>"${taskTitle}"</strong>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#198754',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `verifikasi_action.php?action=approve&id=${taskId}`;
        }
    });
}

function rejectTask(taskId, taskTitle) {
    Swal.fire({
        title: 'Tolak Tugas?',
        html: `Tugas akan dikembalikan ke status pending:<br><strong>"${taskTitle}"</strong>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `verifikasi_action.php?action=reject&id=${taskId}`;
        }
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>