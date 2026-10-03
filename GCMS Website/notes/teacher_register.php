<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $department = trim($_POST['department']);
    
    // Strong Password Validation
    $password_errors = [];
    if (strlen($password) < 8) $password_errors[] = "at least 8 characters";
    if (!preg_match('/[A-Z]/', $password)) $password_errors[] = "one uppercase letter";
    if (!preg_match('/[a-z]/', $password)) $password_errors[] = "one lowercase letter";
    if (!preg_match('/[0-9]/', $password)) $password_errors[] = "one number";
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) $password_errors[] = "one special character";
    if (preg_match('/\s/', $password)) $password_errors[] = "no spaces allowed";
    
    if (empty($name) || empty($email) || empty($password) || empty($department)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (!empty($password_errors)) {
        $error = "Password must contain: " . implode(", ", $password_errors);
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $check = $pdo->prepare("SELECT id FROM teachers WHERE email = ?");
        $check->execute([$email]);
        
        if ($check->rowCount() > 0) {
            $error = "Email already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $pdo->prepare("INSERT INTO teachers (name, email, password, department, is_approved) VALUES (?, ?, ?, ?, FALSE)");
            
            if ($stmt->execute([$name, $email, $hashed_password, $department])) {
                $success = "Registration successful! Your account is pending admin approval.";
                $_POST = array();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
        }
        .container { 
            max-width: 550px; 
            width: 100%; 
            background: white; 
            border-radius: 20px; 
            padding: 40px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); 
        }
        h1 { color: #333; margin-bottom: 10px; font-size: 28px; display: flex; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        input, select { 
            width: 100%; padding: 14px; 
            border: 2px solid #e0e0e0; border-radius: 10px; 
            font-size: 15px; transition: 0.3s; 
        }
        input:focus, select:focus { 
            border-color: #667eea; outline: none; 
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .btn { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; padding: 16px; border: none; 
            border-radius: 10px; font-size: 16px; font-weight: 600; 
            cursor: pointer; width: 100%; transition: 0.3s; 
        }
        .btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 30px rgba(102,126,234,0.4); 
        }
        .alert { padding: 16px; border-radius: 10px; margin-bottom: 25px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .link { text-align: center; margin-top: 25px; }
        .link a { color: #667eea; text-decoration: none; font-weight: 600; }
        .requirement { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; color: #666; font-size: 13px; }
        .requirement.met { color: #28a745; }
        .pending-badge { background: #f59e0b; color: white; padding: 8px 16px; border-radius: 50px; display: inline-block; font-size: 14px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1><span>👨‍🏫</span> Teacher Registration</h1>
        <p style="color: #666; margin-bottom: 25px;">Create your account. Admin approval required before login.</p>
        
        <?php if($error): ?>
            <div class="alert error">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert success">✅ <?php echo $success; ?></div>
            <div style="text-align: center;"><span class="pending-badge">⏳ Pending Admin Approval</span></div>
        <?php endif; ?>
        
        <?php if(!$success): ?>
        <form method="POST" id="registerForm">
            <div class="form-group">
                <label>👤 Full Name</label>
                <input type="text" name="name" value="<?php echo $_POST['name'] ?? ''; ?>" required placeholder="e.g. Prof. Ahmed Ali">
            </div>
            
            <div class="form-group">
                <label>📧 Email Address</label>
                <input type="email" name="email" value="<?php echo $_POST['email'] ?? ''; ?>" required placeholder="teacher@college.edu">
            </div>
            
            <div class="form-group">
                <label>📚 Department</label>
                <select name="department" required>
                    <option value="">Select Department</option>
                    <option value="Computer Science">💻 Computer Science</option>
                    <option value="Software Engineering">🖥️ Software Engineering</option>
                    <option value="Information Technology">📱 Information Technology</option>
                    <option value="Business Administration">📊 Business Administration</option>
                    <option value="English">📖 English</option>
                    <option value="Urdu">📝 Urdu</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>🔑 Password</label>
                <input type="password" name="password" id="password" required placeholder="Enter strong password">
                <div style="margin-top: 10px;">
                    <div class="requirement" id="req-length">🔸 At least 8 characters</div>
                    <div class="requirement" id="req-uppercase">🔸 One uppercase letter (A-Z)</div>
                    <div class="requirement" id="req-lowercase">🔸 One lowercase letter (a-z)</div>
                    <div class="requirement" id="req-number">🔸 One number (0-9)</div>
                    <div class="requirement" id="req-special">🔸 One special character (!@#$%^&*)</div>
                </div>
            </div>
            
            <div class="form-group">
                <label>🔄 Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-enter password">
                <div id="matchMessage" style="font-size: 13px; margin-top: 5px;"></div>
            </div>
            
            <button type="submit" name="register" class="btn">📝 Register & Send for Approval</button>
        </form>
        
        <div class="link">
            Already have an account? <a href="teacher_login.php">Login here</a>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        
        password.addEventListener('input', function() {
            const pwd = this.value;
            document.getElementById('req-length').className = 'requirement' + (pwd.length >= 8 ? ' met' : '');
            document.getElementById('req-uppercase').className = 'requirement' + (/[A-Z]/.test(pwd) ? ' met' : '');
            document.getElementById('req-lowercase').className = 'requirement' + (/[a-z]/.test(pwd) ? ' met' : '');
            document.getElementById('req-number').className = 'requirement' + (/[0-9]/.test(pwd) ? ' met' : '');
            document.getElementById('req-special').className = 'requirement' + (/[!@#$%^&*(),.?":{}|<>]/.test(pwd) ? ' met' : '');
        });
        
        confirm.addEventListener('input', function() {
            const match = document.getElementById('matchMessage');
            if (this.value === password.value) {
                match.textContent = '✅ Passwords match';
                match.style.color = '#28a745';
            } else {
                match.textContent = '❌ Passwords do not match';
                match.style.color = '#dc3545';
            }
        });
    </script>
</body>
</html>