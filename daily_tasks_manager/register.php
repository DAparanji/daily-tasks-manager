<?php
require_once 'config/database.php';

$error = '';
$success = '';
$selected_role = 'student';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $password, $role]);
        $success = "Registration successful! You can now login.";
    } catch(PDOException $e) {
        $error = "Username or email already exists!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Daily Tasks Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>✨ Join Us</h2>
            <h3>Create New Account</h3>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?> <a href="login.php" style="color:#155724; font-weight:600;">Login here</a></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="role-buttons">
                    <button type="button" class="role-btn <?php echo $selected_role == 'student' ? 'active' : ''; ?>" onclick="setRole('student')">
                        🎓 Register as Student
                    </button>
                    <button type="button" class="role-btn <?php echo $selected_role == 'admin' ? 'active' : ''; ?>" onclick="setRole('admin')">
                        👑 Register as Admin
                    </button>
                </div>
                
                <input type="hidden" name="role" id="role" value="<?php echo $selected_role; ?>">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Choose a username">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="Enter your email">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Create a password">
                </div>
                
                <button type="submit" class="btn">Register →</button>
            </form>
            
            <p style="text-align:center; margin-top:25px;">
                Already have an account? <a href="login.php" style="color:#667eea; text-decoration:none; font-weight:600;">Login here</a>
            </p>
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