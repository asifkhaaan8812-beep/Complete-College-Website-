<?php
require_once 'config.php';

if (isset($_SESSION['teacher_id'])) {
    header('Location: teacher_dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Email and password are required!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM teachers WHERE email = ?");
        $stmt->execute([$email]);
        $teacher = $stmt->fetch();
        
        if ($teacher) {
            if (!$teacher['is_approved']) {
                $error = "⏳ Your account is pending admin approval.";
            } elseif (!$teacher['is_active']) {
                $error = "❌ Your account has been deactivated. Contact admin.";
            } elseif (password_verify($password, $teacher['password'])) {
                $_SESSION['teacher_id'] = $teacher['id'];
                $_SESSION['teacher_name'] = $teacher['name'];
                $_SESSION['teacher_email'] = $teacher['email'];
                $_SESSION['teacher_department'] = $teacher['department'];
                
                $update = $pdo->prepare("UPDATE teachers SET last_login = NOW() WHERE id = ?");
                $update->execute([$teacher['id']]);
                
                header('Location: teacher_dashboard.php');
                exit;
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            $error = "Invalid email or password!";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login</title>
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
            max-width: 450px; 
            width: 100%; 
            background: white; 
            border-radius: 20px; 
            padding: 40px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); 
        }
        h1 { color: #333; margin-bottom: 10px; font-size: 28px; }
        .form-group { margin-bottom: 25px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        input { 
            width: 100%; padding: 14px; 
            border: 2px solid #e0e0e0; border-radius: 10px; 
            font-size: 15px; transition: 0.3s; 
        }
        input:focus { border-color: #667eea; outline: none; }
        .btn { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; padding: 14px; border: none; 
            border-radius: 10px; font-size: 16px; font-weight: 600; 
            cursor: pointer; width: 100%; 
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(102,126,234,0.4); }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #721c24; }
        .link { text-align: center; margin-top: 20px; }
        .link a { color: #667eea; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <h1>👨‍🏫 Teacher Login</h1>
        <p style="color: #666; margin-bottom: 30px;">Enter your credentials</p>
        
        <?php if($error): ?>
            <div class="alert"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="teacher@college.edu">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" name="login" class="btn">Login</button>
        </form>
        
        <div class="link">
            Don't have an account? <a href="teacher_register.php">Register here</a>
        </div>
    </div>
</body>
</html>