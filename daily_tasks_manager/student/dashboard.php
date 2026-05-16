<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle Delete Activity
if (isset($_GET['delete']) && $page == 'my_activities') {
    $delete_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ? AND user_id = ?");
    $stmt->execute([$delete_id, $user_id]);
    echo "<script>window.location.href='?page=my_activities';</script>";
    exit();
}

// Handle Post Activity
if ($page == 'post_activity' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $activity_date = $_POST['activity_date'];
    
    $stmt = $pdo->prepare("INSERT INTO activities (user_id, title, description, activity_date) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $title, $description, $activity_date])) {
        $success = "Activity posted successfully!";
    } else {
        $error = "Failed to post activity!";
    }
}

// Get Statistics
$totalActivities = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ?");
$totalActivities->execute([$user_id]);
$totalActivities = $totalActivities->fetchColumn();

$pendingTasks = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ? AND status = 'pending'");
$pendingTasks->execute([$user_id]);
$pendingTasks = $pendingTasks->fetchColumn();

$completedTasks = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ? AND status = 'completed'");
$completedTasks->execute([$user_id]);
$completedTasks = $completedTasks->fetchColumn();

$completionRate = $totalActivities > 0 ? round(($completedTasks / $totalActivities) * 100) : 0;

// Get Data for Different Pages
$activities = [];
$feedbacks = [];
$recentActivities = [];
$recentFeedbacks = [];

if ($page == 'my_activities') {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               (SELECT feedback_text FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as latest_feedback,
               (SELECT rating FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as rating
        FROM activities a 
        WHERE a.user_id = ? 
        ORDER BY a.activity_date DESC
    ");
    $stmt->execute([$user_id]);
    $activities = $stmt->fetchAll();
} elseif ($page == 'feedback') {
    $stmt = $pdo->prepare("
        SELECT f.*, a.title as activity_title, a.activity_date 
        FROM feedbacks f 
        JOIN activities a ON f.activity_id = a.id 
        WHERE a.user_id = ? 
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $feedbacks = $stmt->fetchAll();
}

// Get recent data for dashboard
$recentStmt = $pdo->prepare("SELECT * FROM activities WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$recentStmt->execute([$user_id]);
$recentActivities = $recentStmt->fetchAll();

$feedbackStmt = $pdo->prepare("
    SELECT f.*, a.title FROM feedbacks f 
    JOIN activities a ON f.activity_id = a.id 
    WHERE a.user_id = ? ORDER BY f.created_at DESC LIMIT 5
");
$feedbackStmt->execute([$user_id]);
$recentFeedbacks = $feedbackStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - TaskFlow</title>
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

        /* Dashboard Layout */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* ========== SIDEBAR STYLES ========== */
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

        /* Sidebar Navigation Menu */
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

        /* Sidebar Footer */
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

        /* ========== MAIN CONTENT ========== */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        /* Cards */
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

        /* Stats Grid */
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

        /* Activity Grid */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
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

        /* Status Badges */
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

        /* Feedback Box */
        .feedback-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 10px;
            margin-top: 12px;
            border-left: 3px solid #667eea;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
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

        .btn-danger {
            background: #ef476f;
            color: white;
            padding: 5px 12px;
            font-size: 12px;
        }

        /* Alert */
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

        /* Empty State */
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

        /* Progress Bar */
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            height: 8px;
        }

        .progress-fill {
            background: linear-gradient(135deg, #667eea, #764ba2);
            height: 100%;
            transition: width 0.3s ease;
        }

        /* Two Column Layout */
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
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
            
            .activity-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- ========== SIDEBAR NAVIGATION ========== -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>📋 TaskFlow</h2>
                <p>Student Portal</p>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <a href="?page=dashboard" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'post_activity' ? 'active' : ''; ?>">
                    <a href="?page=post_activity" class="nav-link">
                        <i class="fas fa-plus-circle"></i>
                        <span>Post Activity</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'my_activities' ? 'active' : ''; ?>">
                    <a href="?page=my_activities" class="nav-link">
                        <i class="fas fa-list-ul"></i>
                        <span>My Activities</span>
                    </a>
                </li>
                <li class="nav-item <?php echo $page == 'feedback' ? 'active' : ''; ?>">
                    <a href="?page=feedback" class="nav-link">
                        <i class="fas fa-comments"></i>
                        <span>Feedback</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div>
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="user-role">Student</div>
                    </div>
                </div>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- ========== MAIN CONTENT AREA ========== -->
        <div class="main-content">
            
            <?php if($page == 'dashboard'): ?>
                <!-- DASHBOARD PAGE -->
                <div class="card">
                    <h1 style="margin-bottom: 10px;">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h1>
                    <p style="color: #666;">Track your daily activities and monitor your progress.</p>
                </div>
                
                <div class="stats-grid">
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
                    <div class="stat-box">
                        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-value"><?php echo $completionRate; ?>%</div>
                        <div class="stat-label">Completion Rate</div>
                    </div>
                </div>
                
                <div class="card">
                    <h3 style="margin-bottom: 15px;">Your Overall Progress</h3>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $completionRate; ?>%;"></div>
                    </div>
                    <p style="margin-top: 10px; color: #666;"><?php echo $completedTasks; ?> out of <?php echo $totalActivities; ?> tasks completed</p>
                </div>
                
                <div class="two-columns">
                    <div class="card">
                        <div class="card-header">Recent Activities</div>
                        <?php if(count($recentActivities) > 0): ?>
                            <?php foreach($recentActivities as $act): ?>
                                <div class="activity-item" style="margin-bottom: 15px;">
                                    <div class="activity-title"><?php echo htmlspecialchars($act['title']); ?></div>
                                    <div class="activity-date"><?php echo $act['activity_date']; ?></div>
                                    <span class="badge <?php echo $act['status'] == 'completed' ? 'badge-completed' : 'badge-pending'; ?>">
                                        <?php echo ucfirst($act['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">No activities yet</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">Recent Feedback</div>
                        <?php if(count($recentFeedbacks) > 0): ?>
                            <?php foreach($recentFeedbacks as $fb): ?>
                                <div class="feedback-box" style="margin-bottom: 15px;">
                                    <strong><?php echo htmlspecialchars($fb['title']); ?></strong>
                                    <p style="margin-top: 5px;"><?php echo htmlspecialchars($fb['feedback_text']); ?></p>
                                    <small>⭐ <?php echo str_repeat('⭐', $fb['rating']); ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">No feedback yet</div>
                        <?php endif; ?>
                    </div>
                </div>
                
            <?php elseif($page == 'post_activity'): ?>
                <!-- POST ACTIVITY PAGE -->
                <div class="card">
                    <div class="card-header">📝 Post New Activity</div>
                    
                    <?php if(isset($success)): ?>
                        <div class="alert alert-success">✓ <?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if(isset($error)): ?>
                        <div class="alert alert-error">✗ <?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Activity Title</label>
                            <input type="text" name="title" class="form-control" required placeholder="Enter activity title">
                        </div>
                        
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="activity_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" required placeholder="Describe your activity in detail..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Submit Activity →</button>
                    </form>
                </div>
                
            <?php elseif($page == 'my_activities'): ?>
                <!-- MY ACTIVITIES PAGE -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <div class="card-header" style="margin-bottom: 0;">📋 My Activities</div>
                        <a href="?page=post_activity" class="btn btn-primary" style="padding: 8px 20px;">+ New Activity</a>
                    </div>
                    
                    <?php if(count($activities) > 0): ?>
                        <div class="activity-grid">
                            <?php foreach($activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                    <div class="activity-date">📅 <?php echo $activity['activity_date']; ?></div>
                                    <div class="activity-desc"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></div>
                                    
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span class="badge <?php echo $activity['status'] == 'completed' ? 'badge-completed' : 'badge-pending'; ?>">
                                            <?php echo $activity['status'] == 'completed' ? '✓ Completed' : '⏳ Pending'; ?>
                                        </span>
                                        <a href="?page=my_activities&delete=<?php echo $activity['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this activity?')" 
                                           class="btn btn-danger">Delete</a>
                                    </div>
                                    
                                    <?php if($activity['latest_feedback']): ?>
                                        <div class="feedback-box">
                                            <strong>💬 Admin Feedback:</strong><br>
                                            <?php echo htmlspecialchars($activity['latest_feedback']); ?><br>
                                            <strong>Rating:</strong> <?php echo str_repeat('⭐', $activity['rating']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No activities posted yet</p>
                            <a href="?page=post_activity" class="btn btn-primary" style="display: inline-block; margin-top: 15px;">Post Your First Activity</a>
                        </div>
                    <?php endif; ?>
                </div>
                
            <?php elseif($page == 'feedback'): ?>
                <!-- FEEDBACK PAGE -->
                <div class="card">
                    <div class="card-header">💬 Feedback from Admin</div>
                    
                    <?php if(count($feedbacks) > 0): ?>
                        <div class="activity-grid">
                            <?php foreach($feedbacks as $feedback): ?>
                                <div class="activity-item">
                                    <div class="activity-title">📌 <?php echo htmlspecialchars($feedback['activity_title']); ?></div>
                                    <div class="activity-date">📅 <?php echo $feedback['activity_date']; ?></div>
                                    <div class="feedback-box">
                                        <strong>Feedback:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($feedback['feedback_text'])); ?>
                                    </div>
                                    <div style="margin-top: 10px;">
                                        <strong>Rating:</strong> <?php echo str_repeat('⭐', $feedback['rating']); ?>
                                    </div>
                                    <div style="margin-top: 8px; font-size: 11px; color: #999;">
                                        Received: <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-comment-slash"></i>
                            <p>No feedback received yet</p>
                            <p style="font-size: 14px;">Complete your activities to get feedback from admin</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</body>
</html>