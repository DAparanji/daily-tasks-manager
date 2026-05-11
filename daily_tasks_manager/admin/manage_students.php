<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$students = $pdo->query("
    SELECT u.*, 
           COUNT(a.id) as total_activities,
           SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) as completed_tasks
    FROM users u 
    LEFT JOIN activities a ON u.id = a.user_id 
    WHERE u.role='student' 
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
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
        <h1>Manage Students</h1>
        
        <div class="activities-grid">
            <?php foreach($students as $student): ?>
                <div class="activity-card">
                    <div class="activity-title"><?php echo htmlspecialchars($student['username']); ?></div>
                    <div class="activity-date">Email: <?php echo $student['email']; ?></div>
                    <div class="activity-desc">
                        Total Activities: <?php echo $student['total_activities']; ?><br>
                        Completed Tasks: <?php echo $student['completed_tasks']; ?>
                    </div>
                    <a href="view_activities.php?user_id=<?php echo $student['id']; ?>" class="btn" style="display:inline-block; text-align:center; text-decoration:none;">View Activities</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>