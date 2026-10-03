<?php
require_once 'config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['teacher_id'])) {
    header('Location: teacher_login.php');
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];
$teacher_department = $_SESSION['teacher_department'];

$success = '';
$error = '';

// ============================================
// UPLOAD NOTE - COMPLETELY FIXED
// ============================================
if (isset($_POST['upload'])) {
    // Get form data
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $dept_id = intval($_POST['dept_id']);
    $sem_id = intval($_POST['sem_id']);
    
    // Validate form data
    if (empty($title) || empty($description) || empty($dept_id) || empty($sem_id)) {
        $error = "All fields are required!";
    } 
    // Check if file was uploaded
    elseif (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] == 4) {
        $error = "Please select a file to upload!";
    }
    else {
        $file = $_FILES['note_file'];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => "File exceeds upload_max_filesize in php.ini",
                UPLOAD_ERR_FORM_SIZE => "File exceeds MAX_FILE_SIZE in form",
                UPLOAD_ERR_PARTIAL => "File was only partially uploaded",
                UPLOAD_ERR_NO_FILE => "No file was uploaded",
                UPLOAD_ERR_NO_TMP_DIR => "Missing temporary folder",
                UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                UPLOAD_ERR_EXTENSION => "File upload stopped by extension"
            ];
            $error = "Upload error: " . ($upload_errors[$file['error']] ?? "Unknown error");
        }
        else {
            // File validation
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt'];
            $max_size = 10 * 1024 * 1024; // 10MB
            
            if (!in_array($ext, $allowed)) {
                $error = "Only PDF, DOC, DOCX, PPT, TXT files are allowed!";
            }
            elseif ($file['size'] > $max_size) {
                $error = "File size must be less than 10MB!";
            }
            else {
                // Create unique filename
                $file_name = time() . '_' . $teacher_id . '_' . uniqid() . '.' . $ext;
                $file_path = UPLOAD_PATH . $file_name;
                
                // Create uploads directory if not exists
                if (!file_exists(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0777, true);
                }
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    // Insert into database
                    $stmt = $pdo->prepare("INSERT INTO notes (teacher_id, dept_id, sem_id, title, description, file_name, file_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    
                    $params = [$teacher_id, $dept_id, $sem_id, $title, $description, $file_name, $file_path];
                    
                    if ($stmt->execute($params)) {
                        $success = "✅ Note uploaded successfully!";
                        // Clear form data
                        $_POST = array();
                    } else {
                        $error = "❌ Database error: " . implode(", ", $stmt->errorInfo());
                        // Delete file if database insert fails
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                } else {
                    $error = "❌ Failed to move uploaded file. Check folder permissions.";
                }
            }
        }
    }
}

// ============================================
// DELETE NOTE
// ============================================
if (isset($_GET['delete'])) {
    $note_id = intval($_GET['delete']);
    
    // Check if note belongs to this teacher
    $check = $pdo->prepare("SELECT file_path FROM notes WHERE id = ? AND teacher_id = ?");
    $check->execute([$note_id, $teacher_id]);
    $note = $check->fetch();
    
    if ($note) {
        // Delete file
        if (file_exists($note['file_path'])) {
            unlink($note['file_path']);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ? AND teacher_id = ?");
        if ($stmt->execute([$note_id, $teacher_id])) {
            $success = "✅ Note deleted successfully!";
        } else {
            $error = "❌ Failed to delete note from database.";
        }
    } else {
        $error = "❌ You don't have permission to delete this note!";
    }
}

// ============================================
// LOGOUT
// ============================================
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: teacher_login.php');
    exit;
}

// ============================================
// GET DEPARTMENTS
// ============================================
$depts = $pdo->query("SELECT * FROM departments ORDER BY id")->fetchAll();

// ============================================
// GET TEACHER'S NOTES
// ============================================
$my_notes = $pdo->prepare("
    SELECT n.*, d.name as dept_name, s.name as sem_name 
    FROM notes n 
    JOIN departments d ON n.dept_id = d.id 
    JOIN semesters s ON n.sem_id = s.id 
    WHERE n.teacher_id = ? 
    ORDER BY n.uploaded_at DESC 
    LIMIT 50
");
$my_notes->execute([$teacher_id]);
$my_notes = $my_notes->fetchAll();

// ============================================
// GET SEMESTERS FOR DROPDOWN
// ============================================
$sems = $pdo->query("SELECT * FROM semesters ORDER BY department_id, id")->fetchAll();

// ============================================
// STATISTICS
// ============================================
$stats = [];

// Total notes
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$stats['total_notes'] = $stmt->fetch()['total'];

// Total views
$stmt = $pdo->prepare("SELECT COALESCE(SUM(views), 0) as total FROM notes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$stats['total_views'] = $stmt->fetch()['total'];

// Total downloads
$stmt = $pdo->prepare("SELECT COALESCE(SUM(downloads), 0) as total FROM notes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$stats['total_downloads'] = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f0f2f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .teacher-info {
            background: rgba(255,255,255,0.1);
            padding: 10px 20px;
            border-radius: 8px;
        }
        
        .logout-btn {
            background: #f72585;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .stat-icon { font-size: 32px; }
        .stat-number { font-size: 32px; font-weight: 700; color: #667eea; margin: 10px 0; }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .card h2 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102,126,234,0.4);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .notes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .notes-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
        }
        
        .notes-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .badge {
            background: #4cc9f0;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .delete-btn {
            background: #f72585;
            color: white;
            padding: 6px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <div>
                <h1>👨‍🏫 Teacher Dashboard</h1>
                <p style="margin-top: 5px;">Welcome back, <?php echo htmlspecialchars($teacher_name); ?>!</p>
            </div>
            <div class="teacher-info">
                <div>📧 <?php echo htmlspecialchars($_SESSION['teacher_email']); ?></div>
                <div>📚 <?php echo htmlspecialchars($teacher_department); ?></div>
                <div style="margin-top: 10px;">
                    <a href="?logout=1" class="logout-btn">🚪 Logout</a>
                </div>
            </div>
        </div>
        
        <!-- STATS CARDS -->
        <div style="background: white; padding: 30px; border-radius: 0 0 15px 15px; margin-bottom: 30px;">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📝</div>
                    <div>Total Notes</div>
                    <div class="stat-number"><?php echo $stats['total_notes']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👁️</div>
                    <div>Total Views</div>
                    <div class="stat-number"><?php echo $stats['total_views']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📥</div>
                    <div>Total Downloads</div>
                    <div class="stat-number"><?php echo $stats['total_downloads']; ?></div>
                </div>
            </div>
        </div>
        
        <!-- UPLOAD FORM -->
        <div class="card">
            <h2>📤 Upload New Note</h2>
            
            <?php if($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div>
                        <div class="form-group">
                            <label>📌 Note Title</label>
                            <input type="text" name="title" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required placeholder="e.g. Chapter 3 - Solutions">
                        </div>
                        
                        <div class="form-group">
                            <label>📚 Department</label>
                            <select name="dept_id" id="dept_id" required>
                                <option value="">Select Department</option>
                                <?php foreach($depts as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo ($dept['name'] == $teacher_department) ? 'selected' : ''; ?>>
                                    <?php echo $dept['icon'] . ' ' . htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>📖 Semester</label>
                            <select name="sem_id" id="sem_id" required>
                                <option value="">First select department</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <div class="form-group">
                            <label>📝 Description</label>
                            <textarea name="description" rows="5" required placeholder="Write note description..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>📎 Select File</label>
                            <input type="file" name="note_file" id="note_file" required>
                            <p style="font-size: 12px; color: #999; margin-top: 5px;">
                                Allowed: PDF, DOC, DOCX, PPT, TXT (Max 10MB)
                            </p>
                            <div id="file-info" style="font-size: 12px; margin-top: 5px;"></div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="upload" class="btn">📤 Upload Note</button>
            </form>
        </div>
        
        <!-- MY NOTES -->
        <div class="card">
            <h2>📋 My Notes</h2>
            
            <?php if(count($my_notes) > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="notes-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Semester</th>
                                <th>Date</th>
                                <th>Views</th>
                                <th>Downloads</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($my_notes as $note): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($note['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($note['dept_name']); ?></td>
                                <td><span class="badge"><?php echo htmlspecialchars($note['sem_name']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($note['uploaded_at'])); ?></td>
                                <td style="text-align: center;"><?php echo $note['views']; ?></td>
                                <td style="text-align: center;"><?php echo $note['downloads']; ?></td>
                                <td>
                                    <a href="?delete=<?php echo $note['id']; ?>" class="delete-btn" onclick="return confirm('Delete this note?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #999;">
                    📭 You haven't uploaded any notes yet.<br>
                    Use the form above to upload your first note!
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // File info display
        document.getElementById('note_file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const info = document.getElementById('file-info');
            
            if (file) {
                const size = (file.size / 1024).toFixed(2);
                info.innerHTML = `📁 Selected: ${file.name} (${size} KB)`;
                info.style.color = '#667eea';
            } else {
                info.innerHTML = '';
            }
        });
        
        // Dynamic semester dropdown
        document.getElementById('dept_id').addEventListener('change', function() {
            const deptId = this.value;
            const semSelect = document.getElementById('sem_id');
            semSelect.innerHTML = '<option value="">Select Semester</option>';
            
            <?php foreach($sems as $sem): ?>
                if (deptId == <?php echo $sem['department_id']; ?>) {
                    const opt = document.createElement('option');
                    opt.value = <?php echo $sem['id']; ?>;
                    opt.textContent = '<?php echo $sem['name']; ?>';
                    semSelect.appendChild(opt);
                }
            <?php endforeach; ?>
        });
        
        // Trigger change to load semesters if department already selected
        window.onload = function() {
            const deptSelect = document.getElementById('dept_id');
            if (deptSelect.value) {
                deptSelect.dispatchEvent(new Event('change'));
            }
        }
    </script>
</body>
</html>