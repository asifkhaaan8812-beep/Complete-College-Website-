<?php
require_once 'config.php';

if (isset($_GET['logout'])) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: admin.php');
    exit;
}

$admin_password = 'admin@123';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_dashboard.php');
    exit;
}

if (isset($_POST['admin_login'])) {
    if ($_POST['password'] === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin_dashboard.php');
        exit;
    } else {
        $login_error = "Wrong password!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { 
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
        }
        .login-card { 
            background: rgba(255,255,255,0.95); 
            backdrop-filter: blur(20px); 
            border-radius: 32px; 
            padding: 40px; 
            max-width: 450px; 
            width: 100%; 
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); 
        }
        .icon-circle { 
            width: 100px; height: 100px; 
            background: linear-gradient(145deg, #667eea, #764ba2); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin: 0 auto 20px; 
        }
        .icon-circle span { font-size: 48px; }
        h2 { text-align: center; color: #0f172a; margin-bottom: 8px; }
        .badge { 
            background: rgba(102,126,234,0.1); 
            color: #475569; 
            padding: 6px 16px; 
            border-radius: 100px; 
            display: inline-block; 
            margin: 0 auto 20px; 
            text-align: center; 
            width: fit-content; 
        }
        .form-group { margin-bottom: 24px; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-icon { position: absolute; left: 16px; color: #94a3b8; font-size: 18px; }
        input { 
            width: 100%; padding: 16px 20px 16px 50px; 
            border: 2px solid #e2e8f0; border-radius: 16px; 
            font-size: 15px; background: #f8fafc; 
        }
        input:focus { border-color: #667eea; outline: none; }
        .password-toggle { 
            position: absolute; right: 16px; 
            cursor: pointer; background: none; border: none; 
            font-size: 18px; color: #64748b; 
        }
        .login-btn { 
            width: 100%; padding: 16px; 
            background: linear-gradient(145deg, #0f172a, #1e293b); 
            color: white; border: none; border-radius: 16px; 
            font-size: 18px; font-weight: 700; cursor: pointer; 
            display: flex; align-items: center; justify-content: center; gap: 12px; 
        }
        .login-btn:hover { transform: translateY(-2px); }
        .error { 
            background: #fef2f2; border-left: 6px solid #ef4444; 
            padding: 16px; border-radius: 16px; margin-bottom: 24px; 
            color: #991b1b; display: flex; align-items: center; gap: 12px; 
        }
        .footer { text-align: center; margin-top: 30px; color: #64748b; }
        .footer a { color: #667eea; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="icon-circle"><span>👑</span></div>
        <h2>Admin Panel</h2>
        <div style="text-align: center;"><span class="badge">🔐 Developer Access Only</span></div>
        
        <div style="text-align: center; margin: 24px 0;">
            <h3 style="color: #0f172a;">✨ Welcome Back!</h3>
            <p style="color: #475569;">Enter your secret password.</p>
        </div>
        
        <?php if(isset($login_error)): ?>
        <div class="error"><span>⚠️</span> <?php echo $login_error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; color: #1e293b; font-weight: 600;">🔑 Password</label>
                <div class="input-wrapper">
                    <span class="input-icon">🔒</span>
                    <input type="password" name="password" id="password" placeholder="Enter admin password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                </div>
            </div>
            <button type="submit" name="admin_login" class="login-btn">
                <span>🚪</span> Access Admin Panel
            </button>
        </form>
        
        <div class="footer">
            <a href="index.php">📚 Notes</a> • 
            <a href="teacher_login.php">👨‍🏫 Teacher</a>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const btn = document.querySelector('.password-toggle');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                btn.textContent = '🔒';
            } else {
                pwd.type = 'password';
                btn.textContent = '👁️';
            }
        }
    </script>
</body>
</html>