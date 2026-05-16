<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$feedbacks = $pdo->prepare("
    SELECT f.*, a.title as activity_title, a.activity_date, a.description 
    FROM feedbacks f 
    JOIN activities a ON f.activity_id = a.id 
    WHERE a.user_id = ? 
    ORDER BY f.created_at DESC
");
$feedbacks->execute([$user_id]);
$feedbacks = $feedbacks->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Feedbacks</title>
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
        <h1>All Feedbacks from Admin</h1>
        
        <?php if(count($feedbacks) > 0): ?>
            <div class="activities-grid">
                <?php foreach($feedbacks as $feedback): ?>
                    <div class="activity-card">
                        <div class="activity-title">Activity: <?php echo htmlspecialchars($feedback['activity_title']); ?></div>
                        <div class="activity-date">Date: <?php echo $feedback['activity_date']; ?></div>
                        <div class="activity-desc">
                            <strong>Your Activity:</strong><br>
                            <?php echo nl2br(htmlspecialchars($feedback['description'])); ?>
                        </div>
                        <div class="feedback">
                            <strong>Admin Feedback:</strong><br>
                            <?php echo nl2br(htmlspecialchars($feedback['feedback_text'])); ?><br>
                            <strong>Rating:</strong> <?php echo str_repeat('⭐', $feedback['rating']); ?>
                        </div>
                        <div style="font-size: 12px; color: #666; margin-top: 10px;">
                            Received on: <?php echo date('F j, Y g:i A', strtotime($feedback['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-error">No feedback received yet.</div>
        <?php endif; ?>
    </div>
</body>
</html>