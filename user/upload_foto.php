<?php
session_start();
include "../config/koneksi.php";

// Cek session
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$task_id = $_GET['id'] ?? 0;

// Cek apakah task milik user ini
$check = mysqli_query($conn, "SELECT * FROM tasks WHERE id = '$task_id' AND user_id = '$user_id'");
if (mysqli_num_rows($check) == 0) {
    header("Location: dashboard.php");
    exit;
}

$task = mysqli_fetch_assoc($check);

// Handle upload foto
$message = '';
if (isset($_POST['upload'])) {
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = $_FILES['foto']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            // Buat folder uploads jika belum ada
            $upload_dir = '../uploads/tasks/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate nama file unik
            $file_ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $file_name = 'task_' . $task_id . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $file_path)) {
                // Update database
                $foto_path = 'uploads/tasks/' . $file_name;
                mysqli_query($conn, 
                    "UPDATE tasks 
                     SET foto_path = '$foto_path', 
                         uploaded_at = NOW(),
                         status = 'completed',
                         admin_verified = 'pending'
                     WHERE id = '$task_id'");
                
                $message = '<div class="alert alert-success">Foto berhasil diupload!</div>';
                
                // Redirect setelah 2 detik
                header("refresh:2;url=dashboard.php");
            } else {
                $message = '<div class="alert alert-danger">Gagal upload foto.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Format file tidak didukung. Gunakan JPG, PNG, atau GIF.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Silakan pilih file foto.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Foto Tugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .upload-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
        }
        .upload-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .task-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
        }
        .upload-area:hover {
            border-color: #0d6efd;
            background: #f8f9ff;
        }
        .upload-area i {
            font-size: 48px;
            color: #0d6efd;
            margin-bottom: 15px;
        }
        .preview-container {
            display: none;
            margin-top: 20px;
        }
        .preview-img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .btn-upload {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            width: 100%;
        }
        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.3);
        }
    </style>
</head>
<body>
    <div class="upload-container">
        <div class="upload-card">
            <div class="text-center mb-4">
                <h3><i class="bi bi-cloud-arrow-up-fill text-primary"></i> Upload Foto Tugas</h3>
                <p class="text-muted">Upload bukti foto untuk tugas yang sudah selesai</p>
            </div>
            
            <?= $message ?>
            
            <div class="task-info">
                <h5>Detail Tugas:</h5>
                <p class="mb-1"><strong>Judul:</strong> <?= htmlspecialchars($task['judul']) ?></p>
                <?php if($task['deadline']): ?>
                    <p class="mb-0"><strong>Deadline:</strong> <?= date('d M Y', strtotime($task['deadline'])) ?></p>
                <?php endif; ?>
            </div>
            
            <form method="post" enctype="multipart/form-data">
                <div class="upload-area" onclick="document.getElementById('fotoInput').click()">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <h5>Klik untuk memilih foto</h5>
                    <p class="text-muted">Format: JPG, PNG, GIF (Max 5MB)</p>
                    <input type="file" name="foto" id="fotoInput" accept="image/*" hidden 
                           onchange="previewImage(event)">
                </div>
                
                <div class="preview-container" id="previewContainer">
                    <h6>Preview:</h6>
                    <img id="imagePreview" class="preview-img">
                </div>
                
                <div class="mt-4">
                    <button type="submit" name="upload" class="btn btn-upload">
                        <i class="bi bi-upload me-2"></i> Upload & Tandai Selesai
                    </button>
                    <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="bi bi-arrow-left me-2"></i> Kembali
                    </a>
                </div>
            </form>
            
            <div class="mt-4">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Catatan:</strong> Setelah upload foto, tugas akan menunggu verifikasi admin.
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(event) {
            const input = event.target;
            const previewContainer = document.getElementById('previewContainer');
            const imagePreview = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Drag and drop functionality
        const uploadArea = document.querySelector('.upload-area');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#0d6efd';
            uploadArea.style.background = '#f8f9ff';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = '#dee2e6';
            uploadArea.style.background = 'transparent';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#dee2e6';
            uploadArea.style.background = 'transparent';
            
            const fileInput = document.getElementById('fotoInput');
            fileInput.files = e.dataTransfer.files;
            
            // Trigger change event
            const event = new Event('change');
            fileInput.dispatchEvent(event);
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>