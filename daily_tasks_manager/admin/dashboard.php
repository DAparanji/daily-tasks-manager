<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $activity_id = $_POST['activity_id'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("UPDATE activities SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $activity_id])) {
            $success = "Status updated successfully!";
        } else {
            $error = "Failed to update status!";
        }
    }
    
    // Handle Feedback Submission - FIXED VERSION
    if (isset($_POST['submit_feedback'])) {
        $activity_id = $_POST['activity_id'];
        $feedback_text = trim($_POST['feedback_text']);
        $rating = $_POST['rating'];
        $admin_id = $_SESSION['user_id'];
        
        if (empty($feedback_text)) {
            $error = "Please enter feedback text!";
        } else {
            // Check if feedback already exists for this activity
            $check = $pdo->prepare("SELECT id FROM feedbacks WHERE activity_id = ?");
            $check->execute([$activity_id]);
            
            if ($check->rowCount() > 0) {
                // Update existing feedback
                $stmt = $pdo->prepare("UPDATE feedbacks SET feedback_text = ?, rating = ?, admin_id = ?, created_at = NOW() WHERE activity_id = ?");
                $result = $stmt->execute([$feedback_text, $rating, $admin_id, $activity_id]);
            } else {
                // Insert new feedback
                $stmt = $pdo->prepare("INSERT INTO feedbacks (activity_id, admin_id, feedback_text, rating) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$activity_id, $admin_id, $feedback_text, $rating]);
            }
            
            if ($result) {
                $success = "Feedback submitted successfully!";
            } else {
                $error = "Failed to submit feedback!";
            }
        }
    }
}

// Get Statistics
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalActivities = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();
$pendingTasks = $pdo->query("SELECT COUNT(*) FROM activities WHERE status='pending'")->fetchColumn();
$completedTasks = $pdo->query("SELECT COUNT(*) FROM activities WHERE status='completed'")->fetchColumn();

// Get Data for Different Pages
$students = [];
$activities = [];
$calendarData = [];
$allFeedbacks = [];

if ($page == 'manage_students') {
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
}

if ($page == 'view_activities' && isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];
    $stmt = $pdo->prepare("
        SELECT a.*, 
               f.feedback_text as latest_feedback,
               f.rating
        FROM activities a 
        LEFT JOIN feedbacks f ON a.id = f.activity_id
        WHERE a.user_id = ?
        ORDER BY a.activity_date DESC
    ");
    $stmt->execute([$user_id]);
    $activities = $stmt->fetchAll();
    
    $stmt2 = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt2->execute([$user_id]);
    $studentName = $stmt2->fetchColumn();
}

if ($page == 'calendar') {
    $selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT a.*, u.username 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.activity_date = ?
        ORDER BY u.username
    ");
    $stmt->execute([$selected_date]);
    $calendarData = $stmt->fetchAll();
}

if ($page == 'all_feedbacks') {
    $allFeedbacks = $pdo->query("
        SELECT f.*, a.title as activity_title, u.username as student_name, a.activity_date
        FROM feedbacks f
        JOIN activities a ON f.activity_id = a.id
        JOIN users u ON a.user_id = u.id
        ORDER BY f.created_at DESC
    ")->fetchAll();
}

// Get Recent Activities for Dashboard
$recentActivities = $pdo->query("
    SELECT a.*, u.username 
    FROM activities a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 5
")->fetchAll();

// Get Recent Feedbacks for Dashboard
$recentFeedbacks = $pdo->query("
    SELECT f.*, a.title as activity_title, u.username as student_name
    FROM feedbacks f
    JOIN activities a ON f.activity_id = a.id
    JOIN users u ON a.user_id = u.id
    ORDER BY f.created_at DESC
    LIMIT 5
")->fetchAll();

// Get Top Students
$topStudents = $pdo->query("
    SELECT u.username,
           COUNT(a.id) as total,
           SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) as completed
    FROM users u
    LEFT JOIN activities a ON u.id = a.user_id
    WHERE u.role='student'
    GROUP BY u.id
    ORDER BY completed DESC
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TaskFlow</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(10px);
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-header h2 {
            color: white;
            font-size: 26px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 13px;
        }

        .nav-menu {
            padding: 20px 15px;
        }

        .nav-item {
            margin-bottom: 8px;
            list-style: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            gap: 12px;
            font-weight: 500;
        }

        .nav-link i {
            width: 24px;
            font-size: 18px;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-item.active .nav-link {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(26, 26, 46, 0.95);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            margin-bottom: 10px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .user-name {
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #ef476f;
            text-decoration: none;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(239, 71, 111, 0.2);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #333;
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 22px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: #333;
        }

        .stat-label {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background: rgba(102, 126, 234, 0.1);
            font-weight: 600;
            color: #333;
        }

        tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
        }

        .activity-item {
            background: white;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
        }

        .activity-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .activity-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
        }

        .activity-date {
            font-size: 13px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .activity-desc {
            color: #666;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-completed {
            background: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
        }

        .badge-pending {
            background: rgba(255, 159, 28, 0.15);
            color: #ff9f1c;
        }

        .feedback-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 10px;
            margin-top: 12px;
            border-left: 3px solid #667eea;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
            border-left: 4px solid #06d6a0;
        }

        .alert-error {
            background: rgba(239, 71, 111, 0.15);
            color: #ef476f;
            border-left: 4px solid #ef476f;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f0f0f0;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background: #e0e0e0;
        }

        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            height: 6px;
        }

        .progress-fill {
            background: linear-gradient(135deg, #667eea, #764ba2);
            height: 100%;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .nav-link span,
            .user-name,
            .user-role,
            .logout-btn span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>👑 TaskFlow</h2>
                <p>Admin Portal</p>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <a href="?page=dashboard" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'manage_students' ? 'active' : ''; ?>">
                    <a href="?page=manage_students" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Manage Students</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'calendar' ? 'active' : ''; ?>">
                    <a href="?page=calendar" class="nav-link">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Calendar View</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'all_feedbacks' ? 'active' : ''; ?>">
                    <a href="?page=all_feedbacks" class="nav-link">
                        <i class="fas fa-comment-dots"></i>
                        <span>All Feedbacks</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div>
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="user-role">Administrator</div>
                    </div>
                </div>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            
            <?php if($page == 'dashboard'): ?>
                <!-- Dashboard -->
                <div class="card">
                    <h1>Welcome back, Admin <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h1>
                    <p style="color: #666; margin-top: 10px;">Monitor and manage all student activities from one place.</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
                        <div class="stat-value"><?php echo $totalStudents; ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                        <div class="stat-value"><?php echo $totalActivities; ?></div>
                        <div class="stat-label">Total Activities</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo $pendingTasks; ?></div>
                        <div class="stat-label">Pending Tasks</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $completedTasks; ?></div>
                        <div class="stat-label">Completed Tasks</div>
                    </div>
                </div>
                
                <div class="two-columns">
                    <div class="card">
                        <div class="card-header">📋 Recent Activities</div>
                        <?php if(count($recentActivities) > 0): ?>
                            <?php foreach($recentActivities as $act): ?>
                                <div class="activity-item" style="margin-bottom: 15px;">
                                    <div class="activity-title"><?php echo htmlspecialchars($act['title']); ?></div>
                                    <div class="activity-date">👤 <?php echo htmlspecialchars($act['username']); ?> | 📅 <?php echo $act['activity_date']; ?></div>
                                    <span class="badge <?php echo $act['status'] == 'completed' ? 'badge-completed' : 'badge-pending'; ?>">
                                        <?php echo ucfirst($act['status']); ?>
                                    </span>
                                    <a href="?page=view_activities&user_id=<?php echo $act['user_id']; ?>" style="display: inline-block; margin-top: 10px; color: #667eea;">Review →</a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">No activities yet</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">🏆 Top Students</div>
                        <?php foreach($topStudents as $index => $student): ?>
                            <?php 
                            $completionRate = $student['total'] > 0 ? round(($student['completed'] / $student['total']) * 100) : 0;
                            $medals = ['🥇', '🥈', '🥉'];
                            $medal = isset($medals[$index]) ? $medals[$index] : '📋';
                            ?>
                            <div style="margin-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span><?php echo $medal; ?> <strong><?php echo htmlspecialchars($student['username']); ?></strong></span>
                                    <span><?php echo $completionRate; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $completionRate; ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
            <?php elseif($page == 'manage_students'): ?>
                <!-- Manage Students -->
                <div class="card">
                    <div class="card-header">👥 Manage Students</div>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Activities</th>
                                    <th>Completed</th>
                                    <th>Rate</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($students as $student): ?>
                                    <?php $rate = $student['total_activities'] > 0 ? round(($student['completed_tasks'] / $student['total_activities']) * 100) : 0; ?>
                                    <tr>
                                        <td><?php echo $student['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($student['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo $student['total_activities']; ?></td>
                                        <td><?php echo $student['completed_tasks']; ?></td>
                                        <td>
                                            <div style="width: 80px;">
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width: <?php echo $rate; ?>%;"></div>
                                                </div>
                                                <small><?php echo $rate; ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="?page=view_activities&user_id=<?php echo $student['id']; ?>" class="btn btn-primary btn-sm" style="text-decoration: none;">View Activities</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            <?php elseif($page == 'view_activities' && isset($_GET['user_id'])): ?>
                <!-- View Student Activities -->
                <a href="?page=manage_students" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Students</a>
                
                <div class="card">
                    <div class="card-header">📋 Activities of: <?php echo htmlspecialchars($studentName); ?></div>
                    
                    <?php if(isset($success)): ?>
                        <div class="alert alert-success">✓ <?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if(isset($error)): ?>
                        <div class="alert alert-error">✗ <?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if(count($activities) > 0): ?>
                        <div class="activity-grid">
                            <?php foreach($activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                    <div class="activity-date">📅 <?php echo $activity['activity_date']; ?></div>
                                    <div class="activity-desc"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></div>
                                    
                                    <!-- Status Update Form -->
                                    <form method="POST" style="margin-top: 15px;">
                                        <input type="hidden" name="activity_id" value="<?php echo $activity['id']; ?>">
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <select name="status" class="form-control" style="width: auto;">
                                                <option value="pending" <?php echo $activity['status'] == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                                <option value="completed" <?php echo $activity['status'] == 'completed' ? 'selected' : ''; ?>>✅ Completed</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn btn-primary btn-sm">Update Status</button>
                                        </div>
                                    </form>
                                    
                                    <!-- Feedback Form -->
                                    <form method="POST" style="margin-top: 15px;">
                                        <input type="hidden" name="activity_id" value="<?php echo $activity['id']; ?>">
                                        <div class="form-group">
                                            <label>Give Feedback:</label>
                                            <textarea name="feedback_text" class="form-control" rows="3" placeholder="Write your feedback here..."><?php echo htmlspecialchars($activity['latest_feedback'] ?? ''); ?></textarea>
                                        </div>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <select name="rating" class="form-control" style="width: auto;">
                                                <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                                                <option value="4">⭐⭐⭐⭐ Good</option>
                                                <option value="3">⭐⭐⭐ Average</option>
                                                <option value="2">⭐⭐ Poor</option>
                                                <option value="1">⭐ Very Poor</option>
                                            </select>
                                            <button type="submit" name="submit_feedback" class="btn btn-primary btn-sm">Send Feedback</button>
                                        </div>
                                    </form>
                                    
                                    <!-- Display Existing Feedback -->
                                    <?php if(!empty($activity['latest_feedback'])): ?>
                                        <div class="feedback-box" style="margin-top: 15px; background: #e8f5e9;">
                                            <strong>📝 Previous Feedback:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($activity['latest_feedback'])); ?><br>
                                            <strong>Rating:</strong> <?php echo str_repeat('⭐', $activity['rating']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No activities posted by this student yet</p>
                        </div>
                    <?php endif; ?>
                </div>
                
            <?php elseif($page == 'calendar'): ?>
                <!-- Calendar View -->
                <div class="card">
                    <div class="card-header">📅 Calendar View</div>
                    
                    <form method="GET" style="margin-bottom: 25px;">
                        <input type="hidden" name="page" value="calendar">
                        <div style="display: flex; gap: 10px; align-items: flex-end;">
                            <div class="form-group" style="flex: 1;">
                                <label>Select Date:</label>
                                <input type="date" name="date" class="form-control" value="<?php echo isset($_GET['date']) ? $_GET['date'] : date('Y-m-d'); ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Search →</button>
                        </div>
                    </form>
                    
                    <?php if(isset($_GET['date'])): ?>
                        <h3 style="margin-bottom: 20px;">Activities for <?php echo date('F j, Y', strtotime($_GET['date'])); ?></h3>
                        
                        <?php if(count($calendarData) > 0): ?>
                            <?php
                            $grouped = [];
                            foreach($calendarData as $activity) {
                                if(!isset($grouped[$activity['user_id']])) {
                                    $grouped[$activity['user_id']] = [
                                        'username' => $activity['username'],
                                        'activities' => []
                                    ];
                                }
                                $grouped[$activity['user_id']]['activities'][] = $activity;
                            }
                            ?>
                            
                            <?php foreach($grouped as $student): ?>
                                <div class="activity-item" style="margin-bottom: 20px;">
                                    <h4 style="color: #667eea; margin-bottom: 10px;">👤 <?php echo htmlspecialchars($student['username']); ?></h4>
                                    <?php foreach($student['activities'] as $activity): ?>
                                        <div style="margin-left: 20px; padding: 10px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px;">
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                            <p style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></p>
                                            <span class="badge <?php echo $activity['status'] == 'completed' ? 'badge-completed' : 'badge-pending'; ?>">
                                                <?php echo ucfirst($activity['status']); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <p>No activities found for this date</p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
            <?php elseif($page == 'all_feedbacks'): ?>
                <!-- All Feedbacks -->
                <div class="card">
                    <div class="card-header">💬 All Feedbacks</div>
                    
                    <?php if(count($allFeedbacks) > 0): ?>
                        <div class="activity-grid">
                            <?php foreach($allFeedbacks as $feedback): ?>
                                <div class="feedback-box" style="margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <strong>📌 <?php echo htmlspecialchars($feedback['activity_title']); ?></strong>
                                        <small><?php echo $feedback['activity_date']; ?></small>
                                    </div>
                                    <div style="margin: 8px 0;">
                                        <small>👤 Student: <?php echo htmlspecialchars($feedback['student_name']); ?></small>
                                    </div>
                                    <p><?php echo nl2br(htmlspecialchars($feedback['feedback_text'])); ?></p>
                                    <div style="margin-top: 8px;">
                                        <span>⭐ <?php echo str_repeat('⭐', $feedback['rating']); ?></span>
                                        <span style="float: right; font-size: 11px; color: #999;">
                                            <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-comment-slash"></i>
                            <p>No feedbacks given yet</p>
                            <p style="font-size: 14px; margin-top: 10px;">Go to Manage Students → View Activities → Give Feedback</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</body>
</html>