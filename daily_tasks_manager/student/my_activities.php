<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Delete activity
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: my_activities.php");
    exit();
}

$activities = $pdo->prepare("
    SELECT a.*, 
           (SELECT feedback_text FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as latest_feedback,
           (SELECT rating FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as rating
    FROM activities a 
    WHERE a.user_id = ? 
    ORDER BY a.activity_date DESC
");
$activities->execute([$user_id]);
$activities = $activities->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Activities</title>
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
        <h1>My All Activities</h1>
        
        <div class="activities-grid">
            <?php foreach($activities as $activity): ?>
                <div class="activity-card">
                    <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                    <div class="activity-date">Date: <?php echo $activity['activity_date']; ?></div>
                    <div class="activity-desc"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></div>
                    <span class="status status-<?php echo $activity['status']; ?>"><?php echo $activity['status']; ?></span>
                    
                    <?php if($activity['latest_feedback']): ?>
                        <div class="feedback">
                            <strong>Feedback:</strong> <?php echo htmlspecialchars($activity['latest_feedback']); ?><br>
                            <strong>Rating:</strong> <?php echo str_repeat('⭐', $activity['rating']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <a href="?delete=<?php echo $activity['id']; ?>" onclick="return confirm('Are you sure?')" class="btn" style="background:#dc3545; margin-top:10px;">Delete</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>