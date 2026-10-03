<?php
require_once 'config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $message = trim($_POST['message']);
    
    if (empty($name) || empty($email) || empty($phone) || empty($message)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (!preg_match('/^[0-9+\-\s]+$/', $phone)) {
        $error = "Invalid phone number!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, message) VALUES (?, ?, ?, ?)");
        
        if ($stmt->execute([$name, $email, $phone, $message])) {
            $success = "Your message has been sent successfully!";
            $_POST = array();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - College Notes System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Animated Background */
        .bg-shape {
            position: fixed;
            width: 600px;
            height: 600px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            top: -200px;
            right: -200px;
            animation: float 25s infinite;
        }
        
        .bg-shape-2 {
            position: fixed;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 50%;
            bottom: -100px;
            left: -100px;
            animation: float 20s infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, 30px) rotate(5deg); }
            66% { transform: translate(-20px, 20px) rotate(-5deg); }
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }
        
        /* Header / Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 50px;
            padding: 15px 30px;
            margin-bottom: 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            font-size: 24px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo span {
            background: rgba(255, 255, 255, 0.2);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 30px;
            transition: 0.3s;
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Contact Card */
        .contact-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 40px;
            padding: 50px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: fadeInUp 0.8s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .contact-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .contact-header h1 {
            font-size: 42px;
            color: #1e293b;
            margin-bottom: 15px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .contact-header p {
            color: #475569;
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 50px;
            align-items: start;
        }
        
        /* Contact Info Cards */
        .info-cards {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .info-card {
            background: white;
            padding: 25px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            transition: 0.3s;
        }
        
        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.1);
            border-color: #667eea;
        }
        
        .info-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            flex-shrink: 0;
        }
        
        .info-content h3 {
            color: #1e293b;
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .info-content p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .info-content a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .info-content a:hover {
            text-decoration: underline;
        }
        
        /* Contact Form */
        .contact-form {
            background: white;
            padding: 35px;
            border-radius: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }
        
        .form-title {
            font-size: 24px;
            color: #1e293b;
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-title span {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-weight: 600;
            font-size: 14px;
        }
        
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-icon {
            position: absolute;
            left: 16px;
            color: #94a3b8;
            font-size: 18px;
            pointer-events: none;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 16px 20px 16px 50px;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 15px;
            transition: 0.3s;
            background: #f8fafc;
        }
        
        .form-group textarea {
            padding-left: 50px;
            resize: vertical;
            min-height: 150px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            background: white;
        }
        
        .phone-input {
            display: flex;
            gap: 10px;
        }
        
        .phone-code {
            width: 100px;
            padding: 16px;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 18px 35px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            transition: 0.3s;
            margin-top: 10px;
        }
        
        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 30px -10px rgba(102, 126, 234, 0.5);
        }
        
        .submit-btn i {
            font-size: 20px;
        }
        
        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.5s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border-left: 6px solid #10b981;
        }
        
        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 6px solid #ef4444;
        }
        
        .alert-icon {
            font-size: 20px;
        }
        
        /* Social Links */
        .social-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .social-link {
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            font-size: 20px;
            transition: 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .social-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
        }
        
        /* Footer */
        .footer {
            text-align: center;
            margin-top: 50px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }
        
        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        .footer a:hover {
            text-decoration: underline;
        }
        
        /* Responsive */
        @media (max-width: 968px) {
            .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .navbar {
                flex-direction: column;
                gap: 15px;
                border-radius: 30px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .contact-card {
                padding: 30px 20px;
            }
            
            .contact-header h1 {
                font-size: 32px;
            }
        }
        
        @media (max-width: 480px) {
            .info-card {
                flex-direction: column;
                text-align: center;
            }
            
            .phone-input {
                flex-direction: column;
            }
            
            .phone-code {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-shape"></div>
    <div class="bg-shape-2"></div>
    
    <div class="container">
        <!-- Navigation Bar -->
        <nav class="navbar">
            <a href="../index.html" class="logo">
                <span>📚</span> College Network
            </a>
            <div class="nav-links">
                <a href="../index.html">Home</a>
                <a href="../about.html">About</a>
                <a href="index.php">Notes</a>
                <a href="contact.php" class="active">Contact</a>
                <a href="teacher_login.php">Teacher</a>
                <a href="admin.php">Admin</a>
            </div>
        </nav>
        
        <!-- Contact Card -->
        <div class="contact-card">
            <div class="contact-header">
                <h1>📬 Get In Touch</h1>
                <p>Have questions about notes, departments, or anything else? We're here to help! Send us a message and we'll respond within 24 hours.</p>
            </div>
            
            <!-- Success/Error Messages -->
            <?php if($success): ?>
                <div class="alert success">
                    <span class="alert-icon">✅</span>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert error">
                    <span class="alert-icon">⚠️</span>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Contact Grid -->
            <div class="contact-grid">
                <!-- Left Side - Info Cards -->
                <div class="info-cards">
                    <!-- Name Card -->
                    <div class="info-card">
                        <div class="info-icon">👤</div>
                        <div class="info-content">
                            <h3>Your Name</h3>
                            <p>Tell us who you are</p>
                        </div>
                    </div>
                    
                    <!-- Email Card -->
                    <div class="info-card">
                        <div class="info-icon">📧</div>
                        <div class="info-content">
                            <h3>Email Address</h3>
                            <p>We'll reply to this email</p>
                        </div>
                    </div>
                    
                    <!-- Phone Card -->
                    <div class="info-card">
                        <div class="info-icon">📞</div>
                        <div class="info-content">
                            <h3>Phone Number</h3>
                            <p>Optional but helpful</p>
                        </div>
                    </div>
                    
                    <!-- Message Card -->
                    <div class="info-card">
                        <div class="info-icon">💬</div>
                        <div class="info-content">
                            <h3>Your Message</h3>
                            <p>Tell us everything</p>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="info-card" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                        <div class="info-icon" style="background: white; color: #667eea;">📊</div>
                        <div class="info-content">
                            <h3 style="color: white;">Quick Response</h3>
                            <p style="color: rgba(255,255,255,0.9);">Average reply time: 2 hours</p>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side - Contact Form -->
                <div class="contact-form">
                    <div class="form-title">
                        <span>✍️</span>
                        Send Message
                    </div>
                    
                    <form method="POST">
                        <!-- Name Field -->
                        <div class="form-group">
                            <label>👤 Full Name</label>
                            <div class="input-wrapper">
                                <span class="input-icon">👤</span>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="Your Name" required>
                            </div>
                        </div>
                        
                        <!-- Email Field -->
                        <div class="form-group">
                            <label>📧 Email Address</label>
                            <div class="input-wrapper">
                                <span class="input-icon">📧</span>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="john@example.com" required>
                            </div>
                        </div>
                        
                        <!-- Phone Field -->
                        <div class="form-group">
                            <label>📞 Phone Number</label>
                            <div class="phone-input">
                                <select class="phone-code">
                                    <option value="+92">🇵🇰 +92</option>
                                    <option value="+1">🇺🇸 +1</option>
                                    <option value="+44">🇬🇧 +44</option>
                                    <option value="+91">🇮🇳 +91</option>
                                    <option value="+86">🇨🇳 +86</option>
                                </select>
                                <div style="flex: 1; position: relative;">
                                    <span class="input-icon" style="left: 16px;">📞</span>
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="300 1234567" required style="padding-left: 50px;">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Message Field (Large Box) -->
                        <div class="form-group">
                            <label>💬 Your Message</label>
                            <div class="input-wrapper">
                                <span class="input-icon" style="top: 16px;">💬</span>
                                <textarea name="message" rows="6" placeholder="Write your message here..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" name="submit" class="submit-btn">
                            <span>📤</span>
                            Send Message
                            <span>→</span>
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Social Links (Your Link Here) -->
             
            <!-- <div class="social-links">
                <a href="#" class="social-link">📘</a>
                <a href="#" class="social-link">🐦</a>
                <a href="#" class="social-link">📷</a>
                <a href="#" class="social-link">💼</a>
                <a href="#" class="social-link">▶️</a>
            </div> -->
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2026 College Notes System. All rights reserved. | <a href="#">Privacy Policy</a> | <a href="#">Terms of Service</a></p>
        </div>
    </div>
</body>
</html>