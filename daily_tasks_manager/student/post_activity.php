<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $activity_date = $_POST['activity_date'];
    $user_id = $_SESSION['user_id'];
    
    if (empty($title) || empty($description) || empty($activity_date)) {
        $error = "Please fill all fields!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO activities (user_id, title, description, activity_date) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $title, $description, $activity_date])) {
            $success = "Activity posted successfully!";
        } else {
            $error = "Failed to post activity. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Daily Activity</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="dashboard.php" class="nav-brand">Daily Tasks Manager</a>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="post_activity.php">Post Activity</a>
                <a href="my_activities.php">My Activities</a>
                <a href="view_feedback.php">Feedback</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="auth-box" style="max-width: 600px; margin: 20px auto;">
            <h2>Post Daily Activity</h2>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required placeholder="e.g., Completed PHP Project">
                </div>
                
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="activity_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required placeholder="Describe your activity in detail..."></textarea>
                </div>
                
                <button type="submit" class="btn">Post Activity</button>
            </form>
        </div>
    </div>
</body>
</html>