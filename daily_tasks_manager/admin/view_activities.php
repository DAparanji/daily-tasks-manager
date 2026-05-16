<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_GET['user_id'] ?? 0;
$student = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$student->execute([$user_id]);
$student = $student->fetch();

if (!$student) {
    header("Location: manage_students.php");
    exit();
}

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $activity_id = $_POST['activity_id'];
    $feedback_text = $_POST['feedback_text'];
    $rating = $_POST['rating'];
    
    $stmt = $pdo->prepare("INSERT INTO feedbacks (activity_id, admin_id, feedback_text, rating) VALUES (?, ?, ?, ?)");
    $stmt->execute([$activity_id, $_SESSION['user_id'], $feedback_text, $rating]);
    $success = "Feedback submitted successfully!";
}

// Handle status update
if (isset($_POST['update_status'])) {
    $activity_id = $_POST['activity_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE activities SET status = ? WHERE id = ?");
    $stmt->execute([$status, $activity_id]);
    $success = "Status updated successfully!";
}

$activities = $pdo->prepare("
    SELECT a.*, 
           (SELECT feedback_text FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as latest_feedback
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
    <title>Student Activities - <?php echo $student['username']; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="dashboard.php" class="nav-brand">Daily Tasks Manager - Admin</a>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="manage_students.php">Manage Students</a>
                <a href="calendar_view.php">Calendar View</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <h1>Activities of <?php echo htmlspecialchars($student['username']); ?></h1>
        
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="activities-grid">
            <?php foreach($activities as $activity): ?>
                <div class="activity-card">
                    <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                    <div class="activity-date">Date: <?php echo $activity['activity_date']; ?></div>
                    <div class="activity-desc"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></div>
                    
                    <form method="POST" style="margin-top: 10px;">
                        <input type="hidden" name="activity_id" value="<?php echo $activity['id']; ?>">
                        <select name="status" onchange="this.form.submit()">
                            <option value="pending" <?php echo $activity['status']=='pending'?'selected':''; ?>>Pending</option>
                            <option value="completed" <?php echo $activity['status']=='completed'?'selected':''; ?>>Completed</option>
                        </select>
                        <input type="hidden" name="update_status" value="1">
                    </form>
                    
                    <form method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="activity_id" value="<?php echo $activity['id']; ?>">
                        <textarea name="feedback_text" rows="3" placeholder="Write feedback..." style="width:100%; padding:5px;"><?php echo htmlspecialchars($activity['latest_feedback'] ?? ''); ?></textarea>
                        <select name="rating" style="margin-top: 5px; width:100%; padding:5px;">
                            <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                            <option value="4">⭐⭐⭐⭐ Good</option>
                            <option value="3">⭐⭐⭐ Average</option>
                            <option value="2">⭐⭐ Poor</option>
                            <option value="1">⭐ Very Poor</option>
                        </select>
                        <button type="submit" name="submit_feedback" class="btn" style="margin-top: 5px;">Submit Feedback</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>