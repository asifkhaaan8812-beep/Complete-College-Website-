<?php
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin.php');
    exit;
}

// ============================================
// TEACHER MANAGEMENT
// ============================================

// Approve Teacher
if (isset($_GET['approve_teacher'])) {
    $id = $_GET['approve_teacher'];
    $stmt = $pdo->prepare("UPDATE teachers SET is_approved = TRUE, approval_date = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: admin_dashboard.php?msg=approved');
    exit;
}

// Reset Password
if (isset($_POST['reset_teacher_password'])) {
    $teacher_id = $_POST['teacher_id'];
    $new_password = password_hash('college@123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE teachers SET password = ? WHERE id = ?");
    $stmt->execute([$new_password, $teacher_id]);
    header('Location: admin_dashboard.php?msg=reset');
    exit;
}

// Delete Teacher
if (isset($_GET['delete_teacher'])) {
    $id = $_GET['delete_teacher'];
    
    // Delete teacher's notes files first
    $stmt = $pdo->prepare("SELECT file_path FROM notes WHERE teacher_id = ?");
    $stmt->execute([$id]);
    $notes = $stmt->fetchAll();
    
    foreach ($notes as $note) {
        if (file_exists($note['file_path'])) {
            unlink($note['file_path']);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: admin_dashboard.php?msg=deleted');
    exit;
}

// Toggle Teacher Status
if (isset($_GET['toggle_teacher'])) {
    $id = $_GET['toggle_teacher'];
    $stmt = $pdo->prepare("UPDATE teachers SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: admin_dashboard.php?msg=toggled');
    exit;
}

// ============================================
// DEPARTMENT MANAGEMENT
// ============================================

// Add Department
if (isset($_POST['add_dept'])) {
    $name = $_POST['name'];
    $icon = $_POST['icon'];
    
    $stmt = $pdo->prepare("INSERT INTO departments (name, icon) VALUES (?, ?)");
    $stmt->execute([$name, $icon]);
    $dept_id = $pdo->lastInsertId();
    
    for($i = 1; $i <= 8; $i++) {
        $stmt = $pdo->prepare("INSERT INTO semesters (department_id, name) VALUES (?, ?)");
        $stmt->execute([$dept_id, "Semester $i"]);
    }
    header('Location: admin_dashboard.php?msg=dept_added');
    exit;
}

// Delete Department
if (isset($_GET['delete_dept'])) {
    $id = $_GET['delete_dept'];
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: admin_dashboard.php?msg=dept_deleted');
    exit;
}

// ============================================
// SEMESTER MANAGEMENT
// ============================================

// Add Semester
if (isset($_POST['add_sem'])) {
    $dept_id = $_POST['dept_id'];
    $sem_name = $_POST['sem_name'];
    
    $stmt = $pdo->prepare("INSERT INTO semesters (department_id, name) VALUES (?, ?)");
    $stmt->execute([$dept_id, $sem_name]);
    header('Location: admin_dashboard.php?msg=sem_added');
    exit;
}

// ============================================
// AJAX HANDLER FOR DEPARTMENT EDIT
// ============================================
if (isset($_POST['ajax_update_dept'])) {
    header('Content-Type: application/json');
    
    $id = $_POST['id'];
    $name = $_POST['name'];
    $icon = $_POST['icon'];
    
    $stmt = $pdo->prepare("UPDATE departments SET name = ?, icon = ? WHERE id = ?");
    $success = $stmt->execute([$name, $icon, $id]);
    
    echo json_encode(['success' => $success]);
    exit;
}

// ============================================
// GET ALL DATA
// ============================================

// Get all teachers
$teachers = $pdo->query("
    SELECT 
        t.*,
        COUNT(n.id) as total_notes,
        COALESCE(SUM(n.views), 0) as total_views,
        COALESCE(SUM(n.downloads), 0) as total_downloads
    FROM teachers t
    LEFT JOIN notes n ON t.id = n.teacher_id
    GROUP BY t.id
    ORDER BY t.created_at DESC
")->fetchAll();

$pending_count = $pdo->query("SELECT COUNT(*) as total FROM teachers WHERE is_approved = 0")->fetch()['total'];

// Get all departments
$depts = $pdo->query("SELECT * FROM departments ORDER BY id")->fetchAll();

// Get all semesters
$all_sems = $pdo->query("
    SELECT s.*, d.name as dept_name, d.icon 
    FROM semesters s 
    JOIN departments d ON s.department_id = d.id 
    ORDER BY s.department_id, s.id
")->fetchAll();

// Statistics
$stats = [
    'total_teachers' => $pdo->query("SELECT COUNT(*) as total FROM teachers")->fetch()['total'],
    'pending_teachers' => $pending_count,
    'total_departments' => $pdo->query("SELECT COUNT(*) as total FROM departments")->fetch()['total'],
    'total_semesters' => $pdo->query("SELECT COUNT(*) as total FROM semesters")->fetch()['total'],
    'total_notes' => $pdo->query("SELECT COUNT(*) as total FROM notes")->fetch()['total'],
    'total_views' => $pdo->query("SELECT COALESCE(SUM(views), 0) as total FROM notes")->fetch()['total'],
    'total_downloads' => $pdo->query("SELECT COALESCE(SUM(downloads), 0) as total FROM notes")->fetch()['total']
];

// Filter teachers
$filter = $_GET['filter'] ?? 'all';
if ($filter == 'pending') {
    $filtered_teachers = array_filter($teachers, function($t) { return !$t['is_approved']; });
} elseif ($filter == 'approved') {
    $filtered_teachers = array_filter($teachers, function($t) { return $t['is_approved']; });
} else {
    $filtered_teachers = $teachers;
}

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Complete Control</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #0f172a; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        /* Header */
        .header {
            background: linear-gradient(145deg, #1e293b, #0f172a);
            color: white;
            padding: 25px 30px;
            border-radius: 20px 20px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #6366f1;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }
        
        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        /* Stats */
        .stats-grid {
            background: white;
            padding: 30px;
            border-radius: 0 0 20px 20px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }
        
        .stat-card {
            background: #f8fafc;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            border: 1px solid #e2e8f0;
            transition: 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #6366f1;
        }
        
        .stat-icon { font-size: 28px; }
        .stat-number { font-size: 28px; font-weight: 700; color: #0f172a; }
        .stat-pending { font-size: 14px; color: #f59e0b; font-weight: 600; }
        
        /* Cards */
        .card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .card-title {
            font-size: 22px;
            color: #0f172a;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .badge {
            background: #6366f1;
            color: white;
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .badge-pending { background: #f59e0b; }
        .badge-success { background: #10b981; }
        
        /* Grid */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        /* Forms */
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #475569; 
            font-weight: 600; 
        }
        .form-group input, 
        .form-group select {
            width: 100%; 
            padding: 12px 16px;
            border: 2px solid #e2e8f0; 
            border-radius: 12px;
            font-size: 15px;
            transition: 0.3s;
        }
        .form-group input:focus, 
        .form-group select:focus {
            border-color: #6366f1; 
            outline: none;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }
        
        /* Buttons */
        .btn {
            background: #0f172a; 
            color: white; 
            padding: 12px 25px;
            border: none; 
            border-radius: 12px; 
            font-weight: 600;
            cursor: pointer; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .btn-success { background: #10b981; }
        .btn-warning { background: #f59e0b; }
        .btn-danger { background: #ef4444; }
        .btn-primary { background: #6366f1; }
        
        /* Filter Tabs */
        .filter-tabs {
            display: flex; 
            gap: 10px; 
            margin-bottom: 25px; 
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 20px; 
            border-radius: 30px; 
            text-decoration: none;
            color: white; 
            font-weight: 600; 
            font-size: 14px;
            transition: 0.3s;
        }
        .filter-btn:hover {
            transform: translateY(-2px);
        }
        
        /* Tables */
        table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        th { 
            background: #f1f5f9; 
            padding: 15px; 
            text-align: left; 
            font-size: 14px;
            font-weight: 600;
        }
        td { 
            padding: 15px; 
            border-bottom: 1px solid #e2e8f0; 
        }
        tr:hover {
            background: #f8fafc;
        }
        
        /* Action Buttons */
        .action-btn {
            display: inline-block; 
            padding: 8px 12px; 
            border-radius: 8px;
            text-decoration: none; 
            font-size: 14px; 
            margin: 2px;
            color: white; 
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }
        .action-btn:hover {
            transform: translateY(-2px);
        }
        .btn-approve { background: #10b981; }
        .btn-toggle { background: #6366f1; }
        .btn-reset { background: #f59e0b; }
        .btn-delete { background: #ef4444; }
        .btn-edit { background: #6366f1; }
        
        /* Alert */
        .alert {
            background: #d1fae5; 
            color: #065f46; 
            padding: 15px 20px;
            border-radius: 12px; 
            margin-bottom: 20px; 
            border-left: 6px solid #10b981;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Status Badges */
        .status-active { 
            background: #10b981; 
            color: white; 
            padding: 4px 12px; 
            border-radius: 30px; 
            font-size: 12px;
            font-weight: 600;
        }
        .status-inactive { 
            background: #f59e0b; 
            color: white; 
            padding: 4px 12px; 
            border-radius: 30px; 
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { 
            background: #f59e0b; 
            color: white; 
            padding: 4px 12px; 
            border-radius: 30px; 
            font-size: 12px;
            font-weight: 600;
        }
        .status-approved { 
            background: #10b981; 
            color: white; 
            padding: 4px 12px; 
            border-radius: 30px; 
            font-size: 12px;
            font-weight: 600;
        }
        
        /* Inline Edit Styles */
        .editable-field {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .editable-text {
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            transition: 0.2s;
            border: 1px solid transparent;
        }
        
        .editable-text:hover {
            background: #f1f5f9;
            border-color: #6366f1;
        }
        
        .editing-input {
            padding: 6px 10px;
            border: 2px solid #6366f1;
            border-radius: 6px;
            font-size: 14px;
            width: 150px;
        }
        
        .edit-actions {
            display: flex;
            gap: 4px;
        }
        
        .edit-save, .edit-cancel {
            padding: 4px 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        
        .edit-save {
            background: #10b981;
            color: white;
        }
        
        .edit-cancel {
            background: #ef4444;
            color: white;
        }
        
        .icon-edit {
            font-size: 14px;
            opacity: 0.5;
            cursor: pointer;
        }
        
        .icon-edit:hover {
            opacity: 1;
        }
        
        /* ===== CUSTOM CONFIRMATION MODALS ===== */
        .confirm-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(5px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.2s ease;
        }
        
        .confirm-modal.active {
            display: flex;
        }
        
        .confirm-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            max-width: 380px;
            width: 90%;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }
        
        .confirm-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
        }
        
        .confirm-card.approve::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .confirm-card.toggle::before { background: linear-gradient(90deg, #6366f1, #818cf8); }
        .confirm-card.reset::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .confirm-card.delete::before { background: linear-gradient(90deg, #ef4444, #f87171); }
        
        .confirm-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 36px;
        }
        
        .confirm-icon.approve { background: #d1fae5; color: #10b981; border: 3px solid #10b981; }
        .confirm-icon.toggle { background: #e0e7ff; color: #6366f1; border: 3px solid #6366f1; }
        .confirm-icon.reset { background: #fef3c7; color: #f59e0b; border: 3px solid #f59e0b; }
        .confirm-icon.delete { background: #fee2e2; color: #ef4444; border: 3px solid #ef4444; }
        
        .confirm-card h3 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #1e293b;
        }
        
        .confirm-card p {
            color: #475569;
            font-size: 15px;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        
        .teacher-highlight {
            background: #f8fafc;
            padding: 16px;
            border-radius: 16px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid #e2e8f0;
        }
        
        .teacher-avatar-small {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .teacher-details {
            text-align: left;
            flex: 1;
        }
        
        .teacher-details .name {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
            font-size: 16px;
        }
        
        .teacher-details .email {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 4px;
        }
        
        .teacher-details .dept {
            font-size: 12px;
            color: #6366f1;
            font-weight: 600;
        }
        
        .teacher-details .status-text {
            font-size: 12px;
            margin-top: 4px;
            font-weight: 600;
        }
        
        .teacher-details .notes-count {
            font-size: 12px;
            color: #ef4444;
            margin-top: 4px;
            font-weight: 600;
        }
        
        .confirm-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 10px;
        }
        
        .confirm-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        
        .confirm-btn:hover {
            transform: translateY(-2px);
        }
        
        .confirm-btn.approve { background: #10b981; color: white; }
        .confirm-btn.approve:hover { background: #059669; box-shadow: 0 10px 20px -10px #10b981; }
        
        .confirm-btn.toggle { background: #6366f1; color: white; }
        .confirm-btn.toggle:hover { background: #4f46e5; box-shadow: 0 10px 20px -10px #6366f1; }
        
        .confirm-btn.reset { background: #f59e0b; color: white; }
        .confirm-btn.reset:hover { background: #d97706; box-shadow: 0 10px 20px -10px #f59e0b; }
        
        .confirm-btn.delete { background: #ef4444; color: white; }
        .confirm-btn.delete:hover { background: #dc2626; box-shadow: 0 10px 20px -10px #ef4444; }
        
        .confirm-btn.cancel {
            background: white;
            color: #475569;
            border: 2px solid #e2e8f0;
        }
        
        .confirm-btn.cancel:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .header { flex-direction: column; text-align: center; gap: 15px; }
            .teacher-highlight { flex-direction: column; text-align: center; }
            .teacher-details { text-align: center; }
            .confirm-actions { flex-direction: column; }
        }
        
        @media (max-width: 480px) {
            .confirm-card {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <div>
                <h1><span>👑</span> Admin Control Panel</h1>
                <p style="color: #94a3b8; margin-top: 8px;">Complete System Management</p>
            </div>
            <div>
                <button onclick="showLogoutModal()" class="logout-btn">
                    <span>🚪</span> Logout
                </button>
            </div>
        </div>
        
        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👨‍🏫</div>
                <div>Total Teachers</div>
                <div class="stat-number"><?php echo $stats['total_teachers']; ?></div>
                <div class="stat-pending">⏳ <?php echo $stats['pending_teachers']; ?> pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div>Departments</div>
                <div class="stat-number"><?php echo $stats['total_departments']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📖</div>
                <div>Semesters</div>
                <div class="stat-number"><?php echo $stats['total_semesters']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div>Total Notes</div>
                <div class="stat-number"><?php echo $stats['total_notes']; ?></div>
            </div>
        </div>
        
        <!-- MESSAGES -->
        <?php if($msg): ?>
        <div class="alert">
            ✅ 
            <?php 
                if($msg == 'approved') echo 'Teacher approved successfully!';
                elseif($msg == 'reset') echo 'Password reset to college@123';
                elseif($msg == 'deleted') echo 'Teacher deleted successfully!';
                elseif($msg == 'toggled') echo 'Teacher status updated!';
                elseif($msg == 'dept_added') echo 'Department added with 8 semesters!';
                elseif($msg == 'dept_deleted') echo 'Department deleted!';
                elseif($msg == 'sem_added') echo 'Semester added successfully!';
            ?>
        </div>
        <?php endif; ?>
        
        <!-- TEACHER SECTION -->
        <div class="card">
            <div class="card-title">
                <span style="font-size: 28px;">👨‍🏫</span> 
                Teacher Management
                <span class="badge"><?php echo $stats['total_teachers']; ?> Total</span>
                <span class="badge badge-pending">⏳ <?php echo $pending_count; ?> Pending</span>
            </div>
            
            <div class="filter-tabs">
                <a href="?filter=all" class="filter-btn" style="background: <?php echo $filter=='all' ? '#6366f1' : '#64748b'; ?>">👥 All Teachers</a>
                <a href="?filter=pending" class="filter-btn" style="background: <?php echo $filter=='pending' ? '#f59e0b' : '#64748b'; ?>">⏳ Pending Approval</a>
                <a href="?filter=approved" class="filter-btn" style="background: <?php echo $filter=='approved' ? '#10b981' : '#64748b'; ?>">✅ Approved</a>
            </div>
            
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Approval</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($filtered_teachers) > 0): ?>
                            <?php foreach($filtered_teachers as $t): ?>
                            <tr>
                                <td>#<?php echo $t['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($t['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($t['email']); ?></td>
                                <td><?php echo htmlspecialchars($t['department']); ?></td>
                                <td style="text-align: center;"><?php echo $t['total_notes']; ?></td>
                                <td>
                                    <?php if($t['is_active']): ?>
                                        <span class="status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($t['is_approved']): ?>
                                        <span class="status-approved">✅ Approved</span>
                                    <?php else: ?>
                                        <span class="status-pending">⏳ Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d M Y', strtotime($t['created_at'])); ?></td>
                                <td>
                                    <?php if(!$t['is_approved']): ?>
                                        <button onclick='openApproveModal(<?php echo $t['id']; ?>, "<?php echo htmlspecialchars($t['name']); ?>", "<?php echo $t['email']; ?>", "<?php echo htmlspecialchars($t['department']); ?>")' class="action-btn btn-approve" title="Approve Teacher">
                                            ✅
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button onclick='openToggleModal(<?php echo $t['id']; ?>, "<?php echo htmlspecialchars($t['name']); ?>", "<?php echo $t['email']; ?>", "<?php echo htmlspecialchars($t['department']); ?>", "<?php echo $t['is_active']; ?>")' class="action-btn btn-toggle" title="Toggle Status">
                                        🔄
                                    </button>
                                    
                                    <button onclick='openResetModal(<?php echo $t['id']; ?>, "<?php echo htmlspecialchars($t['name']); ?>", "<?php echo $t['email']; ?>", "<?php echo htmlspecialchars($t['department']); ?>")' class="action-btn btn-reset" title="Reset Password">
                                        🔑
                                    </button>
                                    
                                    <button onclick='openDeleteModal(<?php echo $t['id']; ?>, "<?php echo htmlspecialchars($t['name']); ?>", "<?php echo $t['email']; ?>", "<?php echo htmlspecialchars($t['department']); ?>", <?php echo $t['total_notes']; ?>)' class="action-btn btn-delete" title="Delete Teacher">
                                        🗑️
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: #64748b;">
                                    No teachers found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- DEPARTMENT & SEMESTER MANAGEMENT -->
        <div class="grid-2">
            <!-- ADD DEPARTMENT -->
            <div class="card">
                <div class="card-title">
                    <span style="font-size: 28px;">🏛️</span> 
                    Add New Department
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Department Name</label>
                        <input type="text" name="name" required placeholder="e.g. Artificial Intelligence">
                    </div>
                    <div class="form-group">
                        <label>Icon</label>
                        <input type="text" name="icon" required placeholder="🤖, 🧠, 🔬" value="📚">
                    </div>
                    <button type="submit" name="add_dept" class="btn btn-success">
                        ➕ Add Department + 8 Semesters
                    </button>
                </form>
            </div>
            
            <!-- ADD SEMESTER -->
            <div class="card">
                <div class="card-title">
                    <span style="font-size: 28px;">📖</span> 
                    Add Single Semester
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Select Department</label>
                        <select name="dept_id" required>
                            <option value="">Choose Department</option>
                            <?php foreach($depts as $d): ?>
                            <option value="<?php echo $d['id']; ?>">
                                <?php echo $d['icon']; ?> <?php echo htmlspecialchars($d['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Semester Name</label>
                        <input type="text" name="sem_name" required placeholder="e.g. Semester 9, Spring 2026">
                    </div>
                    <button type="submit" name="add_sem" class="btn btn-primary">
                        ➕ Add Semester
                    </button>
                </form>
            </div>
        </div>
        
        <!-- DEPARTMENTS LIST WITH INLINE EDITING -->
        <div class="card">
            <div class="card-title">
                <span style="font-size: 28px;">📋</span> 
                All Departments
                <span class="badge"><?php echo $stats['total_departments']; ?> Total</span>
                <span style="color: #6366f1; font-size: 14px;">(Click on name or icon to edit)</span>
            </div>
            
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Icon</th>
                            <th>Department Name</th>
                            <th>Semesters</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="departments-tbody">
                        <?php foreach($depts as $d): 
                            $sem_count = $pdo->prepare("SELECT COUNT(*) as total FROM semesters WHERE department_id = ?");
                            $sem_count->execute([$d['id']]); 
                            $sem_total = $sem_count->fetch()['total'];
                            
                            $note_count = $pdo->prepare("SELECT COUNT(*) as total FROM notes WHERE dept_id = ?");
                            $note_count->execute([$d['id']]); 
                            $note_total = $note_count->fetch()['total'];
                        ?>
                        <tr id="dept-row-<?php echo $d['id']; ?>">
                            <td>#<?php echo $d['id']; ?></td>
                            <td>
                                <span class="editable-field">
                                    <span class="editable-text" onclick="editField(<?php echo $d['id']; ?>, 'icon', '<?php echo $d['icon']; ?>')" id="icon-<?php echo $d['id']; ?>">
                                        <?php echo $d['icon']; ?>
                                    </span>
                                    <span class="icon-edit" onclick="editField(<?php echo $d['id']; ?>, 'icon', '<?php echo $d['icon']; ?>')">✏️</span>
                                </span>
                            </td>
                            <td>
                                <span class="editable-field">
                                    <span class="editable-text" onclick="editField(<?php echo $d['id']; ?>, 'name', '<?php echo htmlspecialchars($d['name']); ?>')" id="name-<?php echo $d['id']; ?>">
                                        <?php echo htmlspecialchars($d['name']); ?>
                                    </span>
                                    <span class="icon-edit" onclick="editField(<?php echo $d['id']; ?>, 'name', '<?php echo htmlspecialchars($d['name']); ?>')">✏️</span>
                                </span>
                            </td>
                            <td><?php echo $sem_total; ?></td>
                            <td><?php echo $note_total; ?></td>
                            <td>
                                <a href="?delete_dept=<?php echo $d['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this department?')">
                                    🗑️
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- CUSTOM CONFIRMATION MODALS -->
    <!-- ============================================ -->
    
    <!-- APPROVE MODAL -->
    <div id="approveModal" class="confirm-modal">
        <div class="confirm-card approve">
            <div class="confirm-icon approve">✅</div>
            <h3>Approve Teacher?</h3>
            <p>This teacher will be able to login and upload notes after approval.</p>
            
            <div class="teacher-highlight" id="approveTeacherInfo">
                <div class="teacher-avatar-small" id="approveAvatar">AT</div>
                <div class="teacher-details">
                    <div class="name" id="approveName">Teacher Name</div>
                    <div class="email" id="approveEmail">teacher@email.com</div>
                    <div class="dept" id="approveDept">Department</div>
                </div>
            </div>
            
            <div class="confirm-actions">
                <a href="#" id="approveConfirmBtn" class="confirm-btn approve">
                    <span>✅</span> Yes, Approve
                </a>
                <button onclick="closeModal('approveModal')" class="confirm-btn cancel">
                    <span>❌</span> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- TOGGLE MODAL -->
    <div id="toggleModal" class="confirm-modal">
        <div class="confirm-card toggle">
            <div class="confirm-icon toggle">🔄</div>
            <h3 id="toggleTitle">Toggle Teacher Status?</h3>
            <p id="toggleMessage">This will change the teacher's active status.</p>
            
            <div class="teacher-highlight" id="toggleTeacherInfo">
                <div class="teacher-avatar-small" id="toggleAvatar">AT</div>
                <div class="teacher-details">
                    <div class="name" id="toggleName">Teacher Name</div>
                    <div class="email" id="toggleEmail">teacher@email.com</div>
                    <div class="dept" id="toggleDept">Department</div>
                    <div class="status-text" id="toggleStatusText">
                        Current: <span id="currentStatus">Active</span>
                    </div>
                </div>
            </div>
            
            <div class="confirm-actions">
                <a href="#" id="toggleConfirmBtn" class="confirm-btn toggle">
                    <span>🔄</span> <span id="toggleBtnText">Yes, Toggle</span>
                </a>
                <button onclick="closeModal('toggleModal')" class="confirm-btn cancel">
                    <span>❌</span> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- RESET MODAL -->
    <div id="resetModal" class="confirm-modal">
        <div class="confirm-card reset">
            <div class="confirm-icon reset">🔑</div>
            <h3>Reset Password?</h3>
            <p>Teacher's password will be reset to <strong>college@123</strong>. They can change it after login.</p>
            
            <div class="teacher-highlight" id="resetTeacherInfo">
                <div class="teacher-avatar-small" id="resetAvatar">AT</div>
                <div class="teacher-details">
                    <div class="name" id="resetName">Teacher Name</div>
                    <div class="email" id="resetEmail">teacher@email.com</div>
                    <div class="dept" id="resetDept">Department</div>
                </div>
            </div>
            
            <div class="confirm-actions">
                <a href="#" id="resetConfirmBtn" class="confirm-btn reset">
                    <span>🔑</span> Yes, Reset
                </a>
                <button onclick="closeModal('resetModal')" class="confirm-btn cancel">
                    <span>❌</span> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- DELETE MODAL -->
    <div id="deleteModal" class="confirm-modal">
        <div class="confirm-card delete">
            <div class="confirm-icon delete">🗑️</div>
            <h3>Delete Teacher?</h3>
            <p>This action cannot be undone. All notes uploaded by this teacher will also be deleted.</p>
            
            <div class="teacher-highlight" id="deleteTeacherInfo">
                <div class="teacher-avatar-small" id="deleteAvatar">AT</div>
                <div class="teacher-details">
                    <div class="name" id="deleteName">Teacher Name</div>
                    <div class="email" id="deleteEmail">teacher@email.com</div>
                    <div class="dept" id="deleteDept">Department</div>
                    <div class="notes-count" id="deleteNotesCount">Notes: 0</div>
                </div>
            </div>
            
            <div class="confirm-actions">
                <a href="#" id="deleteConfirmBtn" class="confirm-btn delete">
                    <span>🗑️</span> Yes, Delete
                </a>
                <button onclick="closeModal('deleteModal')" class="confirm-btn cancel">
                    <span>❌</span> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- LOGOUT MODAL -->
    <div id="logoutModal" class="confirm-modal">
        <div class="confirm-card delete">
            <div class="confirm-icon delete">🚪</div>
            <h3>Ready to Leave?</h3>
            <p>Your admin session will be ended and you'll need to login again.</p>
            
            <div class="teacher-highlight">
                <div class="teacher-avatar-small">👑</div>
                <div class="teacher-details">
                    <div class="name">Admin Session</div>
                    <div class="email">Active</div>
                </div>
            </div>
            
            <div class="confirm-actions">
                <a href="admin.php?logout=1" class="confirm-btn delete">
                    <span>🚪</span> Yes, Logout
                </a>
                <button onclick="closeModal('logoutModal')" class="confirm-btn cancel">
                    <span>❌</span> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- INLINE EDITING SCRIPT -->
    <script>
    let currentEditing = null;
    
    function editField(id, field, currentValue) {
        if (currentEditing) {
            cancelEdit(currentEditing.id, currentEditing.field);
        }
        
        const cell = document.getElementById(`${field}-${id}`);
        const row = document.getElementById(`dept-row-${id}`);
        
        const input = document.createElement('input');
        input.type = 'text';
        input.value = currentValue;
        input.className = 'editing-input';
        input.id = `input-${field}-${id}`;
        
        const saveBtn = document.createElement('button');
        saveBtn.innerHTML = '✓';
        saveBtn.className = 'edit-save';
        saveBtn.onclick = () => saveEdit(id, field);
        
        const cancelBtn = document.createElement('button');
        cancelBtn.innerHTML = '✗';
        cancelBtn.className = 'edit-cancel';
        cancelBtn.onclick = () => cancelEdit(id, field);
        
        const container = document.createElement('div');
        container.className = 'edit-actions';
        container.appendChild(saveBtn);
        container.appendChild(cancelBtn);
        
        cell.style.display = 'none';
        
        const parent = cell.parentNode;
        parent.insertBefore(input, cell.nextSibling);
        parent.insertBefore(container, input.nextSibling);
        
        currentEditing = { id: id, field: field };
        input.focus();
        
        input.onkeypress = (e) => {
            if (e.key === 'Enter') {
                saveEdit(id, field);
            }
        };
    }
    
    function cancelEdit(id, field) {
        const cell = document.getElementById(`${field}-${id}`);
        const input = document.getElementById(`input-${field}-${id}`);
        const container = document.querySelector(`#dept-row-${id} .edit-actions`);
        
        if (input) input.remove();
        if (container) container.remove();
        
        cell.style.display = 'inline';
        currentEditing = null;
    }
    
    function saveEdit(id, field) {
        const input = document.getElementById(`input-${field}-${id}`);
        const newValue = input.value;
        const cell = document.getElementById(`${field}-${id}`);
        
        const formData = new FormData();
        formData.append('ajax_update_dept', '1');
        formData.append('id', id);
        formData.append('name', field === 'name' ? newValue : document.getElementById(`name-${id}`).textContent);
        formData.append('icon', field === 'icon' ? newValue : document.getElementById(`icon-${id}`).textContent);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cell.textContent = newValue;
                
                const input = document.getElementById(`input-${field}-${id}`);
                const container = document.querySelector(`#dept-row-${id} .edit-actions`);
                
                if (input) input.remove();
                if (container) container.remove();
                
                cell.style.display = 'inline';
                currentEditing = null;
                
                showTemporaryMessage('Department updated successfully!');
            } else {
                alert('Error updating department');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating department');
        });
    }
    
    function showTemporaryMessage(msg) {
        const alert = document.createElement('div');
        alert.className = 'alert';
        alert.innerHTML = '✅ ' + msg;
        alert.style.position = 'fixed';
        alert.style.top = '20px';
        alert.style.right = '20px';
        alert.style.zIndex = '9999';
        alert.style.maxWidth = '300px';
        
        document.body.appendChild(alert);
        
        setTimeout(() => {
            alert.remove();
        }, 2000);
    }
    
    // ============================================
    // CONFIRMATION MODAL FUNCTIONS
    // ============================================
    
    let currentTeacherId = null;
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    function openApproveModal(id, name, email, dept) {
        currentTeacherId = id;
        
        document.getElementById('approveName').textContent = name;
        document.getElementById('approveEmail').textContent = email;
        document.getElementById('approveDept').textContent = dept;
        document.getElementById('approveAvatar').textContent = name.charAt(0).toUpperCase();
        document.getElementById('approveConfirmBtn').href = '?approve_teacher=' + id;
        
        document.getElementById('approveModal').classList.add('active');
    }
    
    function openToggleModal(id, name, email, dept, isActive) {
        currentTeacherId = id;
        
        document.getElementById('toggleName').textContent = name;
        document.getElementById('toggleEmail').textContent = email;
        document.getElementById('toggleDept').textContent = dept;
        document.getElementById('toggleAvatar').textContent = name.charAt(0).toUpperCase();
        
        const statusSpan = document.getElementById('currentStatus');
        const toggleBtnText = document.getElementById('toggleBtnText');
        const toggleTitle = document.getElementById('toggleTitle');
        const toggleMessage = document.getElementById('toggleMessage');
        
        if (isActive == 1) {
            statusSpan.textContent = 'Active';
            statusSpan.style.color = '#10b981';
            toggleBtnText.textContent = 'Yes, Deactivate';
            toggleTitle.textContent = 'Deactivate Teacher?';
            toggleMessage.textContent = 'This teacher will not be able to login until activated again.';
        } else {
            statusSpan.textContent = 'Inactive';
            statusSpan.style.color = '#f59e0b';
            toggleBtnText.textContent = 'Yes, Activate';
            toggleTitle.textContent = 'Activate Teacher?';
            toggleMessage.textContent = 'This teacher will be able to login again.';
        }
        
        document.getElementById('toggleConfirmBtn').href = '?toggle_teacher=' + id;
        document.getElementById('toggleModal').classList.add('active');
    }
    
    function openResetModal(id, name, email, dept) {
        currentTeacherId = id;
        
        document.getElementById('resetName').textContent = name;
        document.getElementById('resetEmail').textContent = email;
        document.getElementById('resetDept').textContent = dept;
        document.getElementById('resetAvatar').textContent = name.charAt(0).toUpperCase();
        
        // Create a hidden form for POST request
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.id = 'resetForm';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'teacher_id';
        input.value = id;
        
        const submit = document.createElement('input');
        submit.type = 'hidden';
        submit.name = 'reset_teacher_password';
        submit.value = '1';
        
        form.appendChild(input);
        form.appendChild(submit);
        document.body.appendChild(form);
        
        document.getElementById('resetConfirmBtn').onclick = function(e) {
            e.preventDefault();
            document.getElementById('resetForm').submit();
        };
        
        document.getElementById('resetModal').classList.add('active');
    }
    
    function openDeleteModal(id, name, email, dept, notes) {
        currentTeacherId = id;
        
        document.getElementById('deleteName').textContent = name;
        document.getElementById('deleteEmail').textContent = email;
        document.getElementById('deleteDept').textContent = dept;
        document.getElementById('deleteAvatar').textContent = name.charAt(0).toUpperCase();
        document.getElementById('deleteNotesCount').textContent = `Notes: ${notes}`;
        document.getElementById('deleteConfirmBtn').href = '?delete_teacher=' + id;
        
        document.getElementById('deleteModal').classList.add('active');
    }
    
    function showLogoutModal() {
        document.getElementById('logoutModal').classList.add('active');
    }
    
    // Close modal on outside click
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('confirm-modal')) {
            event.target.classList.remove('active');
        }
    });
    
    // ESC key to close
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.confirm-modal.active').forEach(modal => {
                modal.classList.remove('active');
            });
        }
    });
    </script>
</body>
</html>