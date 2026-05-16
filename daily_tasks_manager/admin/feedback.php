<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$feedbacks = $pdo->query("
    SELECT f.*, a.title as activity_title, u.username as student_name, a.activity_date
    FROM feedbacks f
    JOIN activities a ON f.activity_id = a.id
    JOIN users u ON a.user_id = u.id
    ORDER BY f.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Feedbacks - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>✨ TaskManager</h2>
                <p>Admin Panel</p>
            </div>
            <div class="sidebar-menu">
                <div class="menu-item">
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                </div>
                <div class="menu-item">
                    <a href="manage_students.php"><i class="fas fa-users"></i><span>Manage Students</span></a>
                </div>
                <div class="menu-item">
                    <a href="calendar_view.php"><i class="fas fa-calendar-alt"></i><span>Calendar View</span></a>
                </div>
                <div class="menu-item active">
                    <a href="feedback.php"><i class="fas fa-comment-dots"></i><span>All Feedbacks</span></a>
                </div>
            </div>
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="user-role">Administrator</div>
                    </div>
                </div>
                <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="glass-card fade-in-up">
                <h1><i class="fas fa-comment-dots"></i> All Student Feedbacks</h1>
                <p style="margin-top: 10px; color: var(--gray);">Review all feedbacks given to students</p>
            </div>
            
            <div class="activities-grid">
                <?php foreach($feedbacks as $feedback): ?>
                    <div class="activity-card">
                        <div class="activity-title"><?php echo htmlspecialchars($feedback['activity_title']); ?></div>
                        <div class="activity-meta">
                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($feedback['student_name']); ?></span>
                            <span><i class="far fa-calendar"></i> <?php echo $feedback['activity_date']; ?></span>
                        </div>
                        <div class="feedback">
                            <strong>Feedback:</strong> <?php echo htmlspecialchars($feedback['feedback_text']); ?>
                        </div>
                        <div style="margin-top: 10px;">
                            Rating: <?php echo str_repeat('⭐', $feedback['rating']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>