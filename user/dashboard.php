<?php
// Enable error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
include "../config/koneksi.php";

// Cek session dan role
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php"); 
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Handle form submission dengan deadline
if(isset($_POST['tambah'])){
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deadline = $_POST['deadline'] ?? null;
    
    if($deadline) {
        mysqli_query($conn,
        "INSERT INTO tasks(user_id, judul, status, deadline, admin_verified) 
         VALUES('$user_id', '$judul', 'pending', '$deadline', 'pending')");
    } else {
        mysqli_query($conn,
        "INSERT INTO tasks(user_id, judul, status, admin_verified) 
         VALUES('$user_id', '$judul', 'pending', 'pending')");
    }
    
    header("Location: dashboard.php");
    exit;
}

// Handle filter
$filter = $_GET['filter'] ?? 'semua';
$filter_condition = "WHERE user_id='$user_id'";

switch($filter) {
    case 'aktif':
        // Tugas aktif = pending DAN deadline >= hari ini ATAU deadline NULL
        $today = date('Y-m-d');
        $filter_condition .= " AND status='pending' AND (deadline >= '$today' OR deadline IS NULL)";
        break;
    case 'selesai':
        $filter_condition .= " AND (status='completed' OR status='verified')";
        break;
    case 'menunggu_verifikasi':
        $filter_condition .= " AND status='completed' AND admin_verified='pending'";
        break;
    case 'terverifikasi':
        $filter_condition .= " AND status='verified'";
        break;
    case 'hari_ini':
        $today = date('Y-m-d');
        $filter_condition .= " AND deadline = '$today'";
        break;
    case 'deadline_dekat':
        $next_week = date('Y-m-d', strtotime('+7 days'));
        $today = date('Y-m-d');
        $filter_condition .= " AND deadline BETWEEN '$today' AND '$next_week' AND status='pending'";
        break;
    case 'terlambat':
        $today = date('Y-m-d');
        $filter_condition .= " AND deadline < '$today' AND status='pending'";
        break;
    default:
        // Semua tugas
        break;
}

$tasks = mysqli_query($conn, "SELECT * FROM tasks $filter_condition ORDER BY 
    CASE 
        WHEN deadline IS NULL THEN 1
        WHEN deadline < CURDATE() AND status='pending' THEN 0
        ELSE 2
    END,
    deadline ASC,
    id DESC");

// Hitung statistik dengan status baru
$total_tasks = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id'"));

// Tugas aktif = pending DAN deadline >= hari ini ATAU deadline NULL
$today = date('Y-m-d');
$active_tasks = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND status='pending' 
     AND (deadline >= '$today' OR deadline IS NULL)"));

// Tugas terlambat tetap dihitung terpisah
$terlambat = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline < '$today' 
     AND status='pending'"));
$completed_tasks = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id' AND (status='completed' OR status='verified')"));
$waiting_verification = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id' AND status='completed' AND admin_verified='pending'"));
$verified_tasks = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id' AND status='verified'"));

// Hitung tugas dengan deadline dekat (7 hari ke depan)
$next_week = date('Y-m-d', strtotime('+7 days'));
$today = date('Y-m-d');
$deadline_dekat = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline BETWEEN '$today' AND '$next_week' 
     AND status='pending'"));

// Hitung tugas terlambat
$terlambat = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline < '$today' 
     AND status='pending'"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Tugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #7C3AED;
            --primary-light: #8B5CF6;
            --primary-dark: #6D28D9;
            --secondary: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
            --info: #3B82F6;
            --success: #10B981;
            --dark: #1F2937;
            --light: #F9FAFB;
            --gray: #6B7280;
            --light-gray: #F3F4F6;
            --border-radius: 12px;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #F8FAFC;
            min-height: 100vh;
        }

        .dashboard-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #E2E8F0;
        }

        .app-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }

        .app-title p {
            color: var(--gray);
            font-size: 14px;
            margin: 5px 0 0 0;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .logout-btn {
            background: white;
            border: 1px solid #E2E8F0;
            color: var(--gray);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .logout-btn:hover {
            background: #FEF2F2;
            color: var(--danger);
            border-color: var(--danger);
        }

        /* Add Task Card dengan Deadline */
        .add-task-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            border: 1px solid #E2E8F0;
        }

        .section-heading {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .task-form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 6px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            height: 48px;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.2s;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .btn-add {
            height: 48px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 15px;
            padding: 0 25px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-add:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(124, 58, 237, 0.2);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary);
            transition: all 0.2s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-card.active {
            border-left-color: var(--info);
        }

        .stat-card.completed {
            border-left-color: var(--secondary);
        }

        .stat-card.waiting {
            border-left-color: var(--warning);
        }

        .stat-card.verified {
            border-left-color: var(--success);
        }

        .stat-card.danger {
            border-left-color: var(--danger);
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--gray);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Filter Tabs */
        .filter-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            border: 1px solid #E2E8F0;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 16px;
            border-radius: 20px;
            background: var(--light);
            color: var(--gray);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            border: 1px solid transparent;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .filter-tab:hover {
            background: #F1F5F9;
            color: var(--dark);
        }

        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .filter-tab.danger {
            background: #FEF2F2;
            color: var(--danger);
            border-color: #FECACA;
        }

        .filter-tab.danger.active {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .filter-tab.warning {
            background: #FEF3C7;
            color: #92400E;
            border-color: #FDE68A;
        }

        .filter-tab.warning.active {
            background: var(--warning);
            color: white;
            border-color: var(--warning);
        }

        .filter-tab.success {
            background: #D1FAE5;
            color: #065F46;
            border-color: #A7F3D0;
        }

        .filter-tab.success.active {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        /* Tasks List dengan Timeline */
        .tasks-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 0;
            box-shadow: var(--card-shadow);
            border: 1px solid #E2E8F0;
            overflow: hidden;
        }

        .tasks-header {
            padding: 20px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .tasks-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .tasks-count {
            background: var(--light);
            color: var(--gray);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .tasks-list {
            padding: 20px;
        }

        .task-item {
            padding: 16px;
            border-radius: 8px;
            background: white;
            margin-bottom: 12px;
            border: 1px solid #E2E8F0;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .task-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transform: translateY(-1px);
        }

        .task-item.completed {
            opacity: 0.8;
            background: #F8FAFC;
        }

        .task-item.verified {
            border-left: 4px solid var(--success);
            background: linear-gradient(to right, #D1FAE5, white);
        }

        .task-item.waiting {
            border-left: 4px solid var(--warning);
            background: linear-gradient(to right, #FEF3C7, white);
        }

        .task-item.overdue {
            border-left: 4px solid var(--danger);
            background: linear-gradient(to right, #FEF2F2, white);
        }

        .task-item.upcoming {
            border-left: 4px solid var(--warning);
            background: linear-gradient(to right, #FEF3C7, white);
        }

        .task-item.on-time {
            border-left: 4px solid var(--secondary);
        }

        .task-checkbox {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 2px solid #CBD5E1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s;
        }

        .task-checkbox.checked {
            background: var(--secondary);
            border-color: var(--secondary);
            color: white;
        }

        .task-content {
            flex: 1;
            min-width: 0;
        }

        .task-title {
            font-weight: 500;
            color: var(--dark);
            font-size: 15px;
            margin-bottom: 4px;
            word-break: break-word;
        }

        .task-title.completed {
            text-decoration: line-through;
            color: var(--gray);
        }

        .task-meta {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .task-date {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: 500;
        }

        .date-normal {
            background: #E0E7FF;
            color: #3730A3;
        }

        .date-warning {
            background: #FEF3C7;
            color: #92400E;
        }

        .date-danger {
            background: #FEE2E2;
            color: #991B1B;
        }

        .date-success {
            background: #D1FAE5;
            color: #065F46;
        }

        .task-status-badge {
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .task-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        .btn-action {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            border: 1px solid #E2E8F0;
            background: white;
            color: var(--gray);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-action:hover {
            background: #F1F5F9;
            transform: translateY(-1px);
        }

        .btn-action.edit:hover {
            color: var(--info);
            border-color: var(--info);
        }

        .btn-action.complete:hover {
            color: var(--secondary);
            border-color: var(--secondary);
        }

        .btn-action.delete:hover {
            color: var(--danger);
            border-color: var(--danger);
        }

        .btn-action.view:hover {
            color: var(--info);
            border-color: var(--info);
        }

        /* Modal untuk Preview Foto */
        .modal-photo-preview {
            max-width: 100%;
            max-height: 70vh;
            border-radius: 8px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
        }

        .empty-state-icon {
            font-size: 48px;
            color: #CBD5E1;
            margin-bottom: 15px;
        }

        .empty-state h4 {
            color: var(--dark);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .empty-state p {
            color: var(--gray);
            font-size: 14px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .task-form-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-add {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .header-section {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .user-profile {
                width: 100%;
                justify-content: space-between;
            }
            
            .filter-tabs {
                overflow-x: auto;
                padding-bottom: 10px;
            }
            
            .task-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            .task-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .task-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Header -->
        <div class="header-section">
            <div class="app-title">
                <h1>Manajemen Tugas</h1>
                <p>Kelola tugas Anda dengan fitur verifikasi admin</p>
            </div>
            
            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($username, 0, 1)) ?>
                </div>
                <div>
                    <div style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($username) ?></div>
                    <small style="color: var(--gray); font-size: 12px;">User</small>
                </div>
                <a href="../auth/logout.php" class="logout-btn" onclick="return confirmLogout()">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <!-- Add Task Form dengan Deadline -->
        <div class="add-task-section">
            <h3 class="section-heading">
                <i class="bi bi-plus-circle"></i> Tugas Baru
            </h3>
            <form method="post" id="addTaskForm">
                <div class="task-form-grid">
                    <div class="form-group">
                        <label class="form-label">TUGAS BARU</label>
                        <input type="text" 
                               name="judul" 
                               class="form-control" 
                               placeholder="Masukkan judul tugas"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">DEADLINE (Opsional)</label>
                        <input type="date" 
                               name="deadline" 
                               class="form-control"
                               min="<?= date('Y-m-d') ?>"
                               id="deadlineInput">
                    </div>
                    
                    <button type="submit" name="tambah" class="btn-add">
                        <i class="bi bi-plus-lg"></i> Tambah Tugas
                    </button>
                </div>
            </form>
        </div>

        <!-- Stats Cards -->
         <!-- Deadline Warning Notifications -->
<?php 
// Hitung tugas yang deadline-nya hari ini dan besok
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$deadline_today = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline = '$today' 
     AND status='pending'"));

$deadline_tomorrow = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline = '$tomorrow' 
     AND status='pending'"));

$overdue_tasks = mysqli_num_rows(mysqli_query($conn, 
    "SELECT * FROM tasks WHERE user_id='$user_id' 
     AND deadline < '$today' 
     AND status='pending'"));
?>

<!-- <?php if($overdue_tasks > 0): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Perhatian!</strong> Anda memiliki <strong><?= $overdue_tasks ?></strong> tugas yang sudah terlambat dan tidak dapat diupload fotonya.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?> -->

<?php if($deadline_today > 0): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-clock-fill me-2"></i>
        <strong>Deadline Hari Ini!</strong> Anda memiliki <strong><?= $deadline_today ?></strong> tugas yang harus diselesaikan hari ini.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if($deadline_tomorrow > 0): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-calendar-day me-2"></i>
        <strong>Deadline Besok!</strong> Anda memiliki <strong><?= $deadline_tomorrow ?></strong> tugas dengan deadline besok.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card" onclick="window.location.href='?filter=semua'">
                <div class="stat-number"><?= $total_tasks ?></div>
                <div class="stat-label">Total Tugas</div>
            </div>
            <div class="stat-card active" onclick="window.location.href='?filter=aktif'">
                <div class="stat-number"><?= $active_tasks ?></div>
                <div class="stat-label">Tugas Aktif</div>
            </div>
            <div class="stat-card completed" onclick="window.location.href='?filter=selesai'">
                <div class="stat-number"><?= $completed_tasks ?></div>
                <div class="stat-label">Tugas Selesai</div>
            </div>
            <div class="stat-card waiting" onclick="window.location.href='?filter=menunggu_verifikasi'">
                <div class="stat-number"><?= $waiting_verification ?></div>
                <div class="stat-label">Menunggu Verifikasi</div>
            </div>
            <div class="stat-card verified" onclick="window.location.href='?filter=terverifikasi'">
                <div class="stat-number"><?= $verified_tasks ?></div>
                <div class="stat-label">Terverifikasi</div>
            </div>
            <div class="stat-card danger" onclick="window.location.href='?filter=terlambat'">
                <div class="stat-number"><?= $terlambat ?></div>
                <div class="stat-label">Terlambat</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-section">
            <div class="filter-tabs">
                <a href="?filter=semua" class="filter-tab <?= $filter == 'semua' ? 'active' : '' ?>">
                    <i class="bi bi-list-check"></i> Semua
                </a>
                <a href="?filter=aktif" class="filter-tab <?= $filter == 'aktif' ? 'active' : '' ?>">
                    <i class="bi bi-circle"></i> Aktif
                </a>
                <a href="?filter=selesai" class="filter-tab <?= $filter == 'selesai' ? 'active' : '' ?>">
                    <i class="bi bi-check-circle"></i> Selesai
                </a>
                <a href="?filter=menunggu_verifikasi" class="filter-tab warning <?= $filter == 'menunggu_verifikasi' ? 'active' : '' ?>">
                    <i class="bi bi-clock"></i> Menunggu Verifikasi
                </a>
                <a href="?filter=terverifikasi" class="filter-tab success <?= $filter == 'terverifikasi' ? 'active' : '' ?>">
                    <i class="bi bi-shield-check"></i> Terverifikasi
                </a>
                <a href="?filter=hari_ini" class="filter-tab <?= $filter == 'hari_ini' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-day"></i> Hari Ini
                </a>
                <a href="?filter=deadline_dekat" class="filter-tab warning <?= $filter == 'deadline_dekat' ? 'active' : '' ?>">
                    <i class="bi bi-alarm"></i> Deadline Dekat
                </a>
                <a href="?filter=terlambat" class="filter-tab danger <?= $filter == 'terlambat' ? 'active' : '' ?>">
                    <i class="bi bi-exclamation-triangle"></i> Terlambat
                </a>
            </div>
        </div>

        <!-- Tasks List -->
        <div class="tasks-container">
            <div class="tasks-header">
                <h3>Timeline Tugas</h3>
                <div class="tasks-count">
                    <?= mysqli_num_rows($tasks) ?> Tugas
                </div>
            </div>
            
            <div class="tasks-list">
                <?php if(mysqli_num_rows($tasks) > 0): ?>
                    <?php 
                    $today = date('Y-m-d');
                    while($t = mysqli_fetch_assoc($tasks)): 
                        $is_completed = $t['status'] == 'completed' || $t['status'] == 'verified';
                        
                        // Tentukan class berdasarkan deadline
                        $date_class = '';
                        $timeline_class = '';
                        
                        if($t['deadline']) {
                            $deadline_date = $t['deadline'];
                            $days_diff = floor((strtotime($deadline_date) - strtotime($today)) / (60 * 60 * 24));
                            
                            if($is_completed) {
                                $date_class = 'date-success';
                                $timeline_class = 'on-time';
                            } elseif($deadline_date < $today) {
                                $date_class = 'date-danger';
                                $timeline_class = 'overdue';
                            } elseif($days_diff <= 3) {
                                $date_class = 'date-warning';
                                $timeline_class = 'upcoming';
                            } else {
                                $date_class = 'date-normal';
                                $timeline_class = 'on-time';
                            }
                        } else {
                            $date_class = 'date-normal';
                        }
                        
                        // Tentukan timeline class berdasarkan status verifikasi
                        if($t['status'] == 'verified') {
                            $timeline_class = 'verified';
                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending') {
                            $timeline_class = 'waiting';
                        }
                    ?>
                    <div class="task-item <?= $is_completed ? 'completed' : '' ?> <?= $timeline_class ?>" id="task-<?= $t['id'] ?>">
                        <div class="task-checkbox <?= $is_completed ? 'checked' : '' ?>" 
                             onclick="toggleTaskStatus(<?= $t['id'] ?>)">
                            <?php if($is_completed): ?>
                                <i class="bi bi-check"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="task-content">
                            <div class="task-title <?= $is_completed ? 'completed' : '' ?>">
                                <?= htmlspecialchars($t['judul']) ?>
                            </div>
                            <div class="task-meta">
                                <!-- STATUS BADGE YANG DIUPDATE -->
                                <div class="task-status-badge" style="background: <?php
                                    if($t['status'] == 'verified') {
                                        echo '#D1FAE5; color: #065F46;';
                                    } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending') {
                                        echo '#FEF3C7; color: #92400E;';
                                    } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'approved') {
                                        echo '#D1FAE5; color: #065F46;';
                                    } else {
                                        echo '#E5E7EB; color: #4B5563;';
                                    }
                                ?>">
                                    <i class="bi <?php
                                        if($t['status'] == 'verified') {
                                            echo 'bi-shield-check';
                                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending') {
                                            echo 'bi-clock';
                                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'approved') {
                                            echo 'bi-check-circle';
                                        } else {
                                            echo 'bi-circle';
                                        }
                                    ?>"></i>
                                    <?php
                                        if($t['status'] == 'verified') {
                                            echo '✓ Dikonfirmasi Admin';
                                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending') {
                                            echo 'Menunggu Konfirmasi';
                                        } elseif($t['status'] == 'completed' && $t['admin_verified'] == 'approved') {
                                            echo '✓ Disetujui';
                                        } else {
                                            echo 'Belum Selesai';
                                        }
                                    ?>
                                </div>
                                
                                <?php if($t['deadline']): ?>
                                <div class="task-date <?= $date_class ?>">
                                    <i class="bi bi-calendar"></i>
                                    <?= date('d M Y', strtotime($t['deadline'])) ?>
                                    <?php if(!$is_completed && $t['deadline'] < $today): ?>
                                        <span style="color: var(--danger);">(Terlambat)</span>
                                    <?php elseif(!$is_completed): 
                                        $days_left = floor((strtotime($t['deadline']) - strtotime($today)) / (60 * 60 * 24));
                                        if($days_left >= 0): ?>
                                            <span style="color: var(--gray);">(<?= $days_left ?> hari lagi)</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="task-actions">
                            <!-- TOMBOL VIEW FOTO JIKA ADA FOTO -->
                            <?php if($t['foto_path'] && file_exists('../' . $t['foto_path'])): ?>
                                <button class="btn-action view" 
                                        title="Lihat Foto"
                                        onclick="viewPhoto('<?= $t['foto_path'] ?>', '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            <?php endif; ?>
                            
                       <!-- TOMBOL UPLOAD/GANTI FOTO - DENGAN CEK DEADLINE -->
<?php 
// Cek apakah tugas terlambat
$is_overdue = false;
$today = date('Y-m-d');
if($t['deadline'] && $t['deadline'] < $today && $t['status'] == 'pending') {
    $is_overdue = true;
}
?>

<?php if($t['status'] == 'pending'): ?>
    <?php if($is_overdue): ?>
        <!-- Tugas terlambat - TOMBOL FOTO TIDAK BISA DIKLIK -->
        <button class="btn-action" 
                title="Tugas terlambat - tidak dapat upload foto"
                style="background: #f3f4f6; color: #9ca3af; cursor: not-allowed; opacity: 0.7;"
                disabled
                onclick="return false;">
            <i class="bi bi-camera-off"></i>
        </button>
    <?php else: ?>
        <!-- Tugas belum terlambat - Tombol upload normal -->
        <button class="btn-action complete" 
                title="Upload foto & tandai selesai"
                onclick="confirmUploadFoto(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
            <i class="bi bi-camera"></i>
        </button>
    <?php endif; ?>
<?php elseif($t['status'] == 'completed' && $t['admin_verified'] == 'pending'): ?>
    <button class="btn-action complete" 
            title="Ganti foto bukti"
            onclick="confirmReplaceFoto(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
        <i class="bi bi-arrow-repeat"></i>
    </button>
<?php endif; ?>
                            
                            <a href="edit.php?id=<?= $t['id'] ?>" class="btn-action edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button class="btn-action delete" 
                                    title="Hapus"
                                    onclick="confirmDelete(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['judul'])) ?>')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="bi bi-clipboard"></i>
                        </div>
                        <h4>Tidak ada tugas</h4>
                        <p>Tambahkan tugas baru untuk memulai</p>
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
                    <img id="modalPhoto" class="modal-photo-preview">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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

        // Confirm upload foto untuk tugas pending
        function confirmUploadFoto(taskId, taskTitle) {
            Swal.fire({
                title: 'Upload Foto Bukti',
                html: `Upload foto untuk tugas:<br><strong>"${taskTitle}"</strong><br><br>Anda akan diarahkan ke halaman upload foto.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Upload Foto',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#10B981',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `selesai.php?id=${taskId}`;
                }
            });
        }

        // Confirm ganti foto untuk tugas yang sudah diupload
        function confirmReplaceFoto(taskId, taskTitle) {
            Swal.fire({
                title: 'Ganti Foto Bukti',
                html: `Foto yang sudah diupload akan diganti:<br><strong>"${taskTitle}"</strong>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Ganti Foto',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#F59E0B',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `selesai.php?id=${taskId}`;
                }
            });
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
                confirmButtonColor: '#EF4444',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `hapus.php?id=${taskId}`;
                }
            });
        }

        // Confirm logout
        function confirmLogout() {
            return Swal.fire({
                title: 'Yakin mau logout?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((result) => {
                return result.isConfirmed;
            });
        }

        // Toggle task status dengan AJAX (untuk checkbox)
        function toggleTaskStatus(taskId) {
            const taskElement = document.getElementById(`task-${taskId}`);
            const checkbox = taskElement.querySelector('.task-checkbox');
            
            const isCompleted = taskElement.classList.contains('completed');
            
            // Jika belum selesai, tampilkan konfirmasi upload foto
            if(!isCompleted) {
                confirmUploadFoto(taskId, taskElement.querySelector('.task-title').textContent);
                return;
            }
            
            // Jika sudah selesai, tampilkan loading dan kirim request
            const originalContent = checkbox.innerHTML;
            checkbox.innerHTML = '<i class="bi bi-hourglass"></i>';
            
            fetch(`selesai.php?id=${taskId}`)
                .then(response => {
                    if(response.ok) {
                        window.location.reload();
                    } else {
                        checkbox.innerHTML = originalContent;
                        Swal.fire({
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan',
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    checkbox.innerHTML = originalContent;
                    Swal.fire({
                        title: 'Error!',
                        text: 'Koneksi terputus',
                        icon: 'error'
                    });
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

        // Inisialisasi deadline input dengan tanggal hari ini
        document.addEventListener('DOMContentLoaded', function() {
            const deadlineInput = document.getElementById('deadlineInput');
            if(deadlineInput) {
                // Set min date ke hari ini
                const today = new Date().toISOString().split('T')[0];
                deadlineInput.min = today;
                
                // Optional: set value untuk 3 hari ke depan
                const threeDaysLater = new Date();
                threeDaysLater.setDate(threeDaysLater.getDate() + 3);
                deadlineInput.value = threeDaysLater.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>