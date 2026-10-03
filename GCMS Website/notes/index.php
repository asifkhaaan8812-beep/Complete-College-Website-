<?php
require_once 'config.php';

$depts = $pdo->query("SELECT * FROM departments ORDER BY id")->fetchAll();
$sems = $pdo->query("SELECT * FROM semesters ORDER BY department_id, id")->fetchAll();

$grouped_sems = [];
foreach ($sems as $sem) {
    $grouped_sems[$sem['department_id']][] = $sem;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>College Notes System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f0f2f5; }
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        .nav-links a {
            text-decoration: none;
            color: #333;
            margin-left: 2rem;
            font-weight: 500;
        }
        .nav-links a:hover { color: #667eea; }
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
        }
        .hero h1 { font-size: 3rem; margin-bottom: 1rem; }
        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .departments {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .dept-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: 0.3s;
        }
        .dept-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        .dept-icon { font-size: 3rem; margin-bottom: 1rem; }
        .dept-name { font-size: 1.5rem; font-weight: 600; color: #333; }
        .semester-section { display: none; margin-bottom: 3rem; }
        .semester-section.active { display: block; }
        .section-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .semester-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        .sem-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            position: relative;
            transition: 0.3s;
        }
        .sem-card:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sem-number { font-size: 2rem; font-weight: bold; margin-bottom: 0.5rem; }
        .hover-options {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(102, 126, 234, 0.95);
            border-radius: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            opacity: 0;
            transition: 0.3s;
        }
        .sem-card:hover .hover-options { opacity: 1; }
        .option-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .view-btn { background: white; color: #667eea; }
        .download-btn { background: #4cc9f0; color: white; }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            padding: 2rem;
            position: relative;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        .modal-title { font-size: 1.5rem; color: #333; }
        .close {
            font-size: 2rem;
            cursor: pointer;
            color: #999;
        }
        .close:hover { color: #f72585; }
        .loader {
            display: none;
            text-align: center;
            padding: 2rem;
        }
        .loader.active { display: block; }
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .notes-list { display: flex; flex-direction: column; gap: 1rem; }
        .note-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .note-item:hover {
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .note-info h4 { color: #333; margin-bottom: 0.5rem; }
        .note-info p { color: #666; font-size: 0.9rem; margin-bottom: 0.5rem; }
        .note-meta {
            display: flex;
            gap: 1rem;
            color: #999;
            font-size: 0.8rem;
        }
        .note-actions { display: flex; gap: 0.8rem; }
        .note-action-btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: white;
        }
        .view-note { background: #667eea; }
        .download-note { background: #4cc9f0; }
        .teacher-panel-link { color: #f72585 !important; }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 1rem; }
            .hero h1 { font-size: 2rem; }
            .note-item { flex-direction: column; text-align: center; gap: 1rem; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="../index.html" class="logo">📚 College Network</a>
      <div class="nav-links">
    <a href="../index.html">Home</a>
    <a href="../about.html">About</a>
    <a href="index.php">Notes</a>
    <a href="contact.php">Contact</a>
    <a href="teacher_login.php">👨‍🏫 Teacher</a>
    <a href="admin.php" style="color: #f72585;">👑 Admin</a>
</div>
    </nav>

    <section class="hero">
        <h1>📚 College Notes System</h1>
        <p>Professional Edition - All Department Notes in One Place</p>
    </section>

    <div class="container">
        <h2 style="font-size: 1.8rem; margin-bottom: 1.5rem;">📋 Select Department</h2>
        <div class="departments">
            <?php foreach($depts as $dept): ?>
            <div class="dept-card" onclick="showSemesters(<?php echo $dept['id']; ?>)">
                <div class="dept-icon"><?php echo $dept['icon']; ?></div>
                <div class="dept-name"><?php echo htmlspecialchars($dept['name']); ?></div>
                <?php
                $count = $pdo->prepare("SELECT COUNT(*) as total FROM notes WHERE dept_id = ?");
                $count->execute([$dept['id']]);
                $total = $count->fetch();
                ?>
                <div style="color: #666; font-size: 0.9rem;"><?php echo $total['total']; ?> Notes</div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php foreach($depts as $dept): ?>
        <div id="sem-section-<?php echo $dept['id']; ?>" class="semester-section">
            <div class="section-title">
                <span><?php echo $dept['icon']; ?></span>
                <span><?php echo htmlspecialchars($dept['name']); ?> - Semesters</span>
            </div>
            
            <div class="semester-grid">
                <?php if(isset($grouped_sems[$dept['id']])): ?>
                    <?php foreach($grouped_sems[$dept['id']] as $sem): ?>
                    <div class="sem-card">
                        <div class="sem-number"><?php echo $sem['id']; ?></div>
                        <div style="font-size: 1.1rem;"><?php echo htmlspecialchars($sem['name']); ?></div>
                        <div class="hover-options">
                            <button onclick="viewNotes(<?php echo $dept['id']; ?>, <?php echo $sem['id']; ?>)" class="option-btn view-btn">
                                <span>👁️</span> View
                            </button>
                            <a href="download_all.php?dept=<?php echo $dept['id']; ?>&sem=<?php echo $sem['id']; ?>" class="option-btn download-btn">
                                <span>📥</span> Download All
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div id="notesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Notes</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div id="loader" class="loader">
                <div class="spinner"></div>
                <p>Loading notes...</p>
            </div>
            <div id="notesContainer" class="notes-list"></div>
        </div>
    </div>

   <script>
    function showSemesters(deptId) {
        // Hide all semester sections
        document.querySelectorAll('.semester-section').forEach(section => {
            section.classList.remove('active');
        });
        
        // Show selected department's semesters
        const section = document.getElementById('sem-section-' + deptId);
        if (section) {
            section.classList.add('active');
            
            // Smooth scroll to the section
            setTimeout(() => {
                section.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }, 100);
        }
    }

    function viewNotes(deptId, semId) {
        const modal = document.getElementById('notesModal');
        const loader = document.getElementById('loader');
        const container = document.getElementById('notesContainer');
        
        modal.classList.add('active');
        loader.classList.add('active');
        container.innerHTML = '';
        
        fetch('fetch_notes.php?dept_id=' + deptId + '&sem_id=' + semId)
            .then(response => response.json())
            .then(data => {
                loader.classList.remove('active');
                
                if (data.success && data.notes.length > 0) {
                    let html = '';
                    data.notes.forEach(note => {
                        html += `
                            <div class="note-item">
                                <div class="note-info">
                                    <h4>${note.title}</h4>
                                    <p>${note.description}</p>
                                    <div class="note-meta">
                                        <span>👨‍🏫 ${note.teacher_name}</span>
                                        <span>📅 ${note.uploaded_at}</span>
                                        <span>👁️ ${note.views}</span>
                                        <span>📥 ${note.downloads}</span>
                                    </div>
                                </div>
                                <div class="note-actions">
                                    <a href="view_note.php?id=${note.id}" target="_blank" class="note-action-btn view-note">
                                        <span>👁️</span> View
                                    </a>
                                    <a href="download_note.php?id=${note.id}" class="note-action-btn download-note">
                                        <span>📥</span> Download
                                    </a>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p style="text-align: center; padding: 2rem;">No notes available for this semester.</p>';
                }
            })
            .catch(error => {
                loader.classList.remove('active');
                container.innerHTML = '<p style="text-align: center; padding: 2rem; color: #f72585;">Error loading notes.</p>';
            });
    }

    function closeModal() {
        document.getElementById('notesModal').classList.remove('active');
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('notesModal');
        if (event.target == modal) {
            closeModal();
        }
    }

    // Load first department on page load
    <?php if(!empty($depts)): ?>
    window.onload = function() {
        showSemesters(<?php echo $depts[0]['id']; ?>);
    }
    <?php endif; ?>
</script>
</body>
</html>