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
    $status = $_POST['status'];
    $user_id = $_SESSION['user_id'];
    
    if (empty($title) || empty($description) || empty($activity_date) || empty($status)) {
        $error = "Please fill all fields including status!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO activities (user_id, title, description, activity_date, status) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $title, $description, $activity_date, $status])) {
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
    <style>
        /* Status Field Styles - Guaranteed to work */
        .form-group-status {
            margin-bottom: 20px;
        }
        
        .form-group-status label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        
        .status-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .status-card {
            flex: 1;
            min-width: 120px;
            cursor: pointer;
        }
        
        .status-card input[type="radio"] {
            display: none;
        }
        
        .status-label {
            display: block;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            background: white;
        }
        
        .status-card input[type="radio"]:checked + .status-label {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #667eea;
            transform: scale(1.02);
        }
        
        .status-card.pending input[type="radio"]:checked + .status-label {
            background: #ff9f1c;
            border-color: #ff9f1c;
            color: white;
        }
        
        .status-card.in-progress input[type="radio"]:checked + .status-label {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }
        
        .status-card.completed input[type="radio"]:checked + .status-label {
            background: #06d6a0;
            border-color: #06d6a0;
            color: white;
        }
        
        .status-card:hover .status-label {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .status-card.pending .status-label {
            border-color: #ff9f1c;
            background: rgba(255, 159, 28, 0.05);
        }
        
        .status-card.in-progress .status-label {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
        
        .status-card.completed .status-label {
            border-color: #06d6a0;
            background: rgba(6, 214, 160, 0.05);
        }
        
        @media (max-width: 600px) {
            .status-options {
                flex-direction: column;
            }
        }
    </style>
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
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    ✓ <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error" style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                    ✗ <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required placeholder="e.g., Completed PHP Project" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="activity_date" required value="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <!-- Status Field - This will definitely show now -->
                <div class="form-group-status">
                    <label>Status <span style="color: red;">*</span></label>
                    <div class="status-options">
                        <label class="status-card pending">
                            <input type="radio" name="status" value="pending" checked>
                            <span class="status-label">⏳ Pending</span>
                        </label>
                        <label class="status-card in-progress">
                            <input type="radio" name="status" value="in_progress">
                            <span class="status-label">🔄 In Progress</span>
                        </label>
                        <label class="status-card completed">
                            <input type="radio" name="status" value="completed">
                            <span class="status-label">✅ Completed</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required placeholder="Describe your activity in detail..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; min-height: 100px;"></textarea>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">Post Activity</button>
            </form>
        </div>
    </div>
</body>
</html>