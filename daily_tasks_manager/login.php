<?php
require_once 'config/database.php';

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit();
}

$error = '';
$selected_role = 'student'; // Default role

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
    $stmt->execute([$username, $role]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] == 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: student/dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid username or password for selected role!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Daily Tasks Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>✨ Daily Tasks Manager</h2>
            <h3>Welcome Back!</h3>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="role-buttons">
                    <button type="button" class="role-btn <?php echo $selected_role == 'student' ? 'active' : ''; ?>" onclick="setRole('student')">
                        🎓 Student Login
                    </button>
                    <button type="button" class="role-btn <?php echo $selected_role == 'admin' ? 'active' : ''; ?>" onclick="setRole('admin')">
                        👑 Admin Login
                    </button>
                </div>
                
                <input type="hidden" name="role" id="role" value="<?php echo $selected_role; ?>">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Enter your username">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn">Login →</button>
            </form>
            
            <p style="text-align:center; margin-top:25px; color:#666;">
                Don't have an account? <a href="register.php" style="color:#667eea; text-decoration:none; font-weight:600;">Register here</a>
            </p>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 12px;">
                <p style="font-size: 12px; color: #666; margin-bottom: 5px;"><strong>Demo Accounts:</strong></p>
                <p style="font-size: 12px; color: #666;">👑 Admin: username: admin | password: admin123</p>
                <p style="font-size: 12px; color: #666;">🎓 Student: username: john_doe | password: student123</p>
            </div>
        </div>
    </div>
    
    <script>
        function setRole(role) {
            document.getElementById('role').value = role;
            document.querySelectorAll('.role-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }
    </script>
</body>
</html>