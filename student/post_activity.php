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
            // Clear form after successful submission
            echo "<script>setTimeout(function(){ window.location.href = 'post_activity.php'; }, 1500);</script>";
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
    <title>Post Daily Activity - TaskFlow</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Status Field Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        
        .form-group label span {
            color: red;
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
        
        /* Pending status */
        .status-card.pending .status-label {
            border-color: #ff9f1c;
            background: rgba(255, 159, 28, 0.05);
            color: #ff9f1c;
        }
        
        .status-card.pending input[type="radio"]:checked + .status-label {
            background: #ff9f1c;
            border-color: #ff9f1c;
            color: white;
            box-shadow: 0 5px 15px rgba(255, 159, 28, 0.3);
        }
        
        /* In Progress status */
        .status-card.in-progress .status-label {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
            color: #667eea;
        }
        
        .status-card.in-progress input[type="radio"]:checked + .status-label {
            background: #667eea;
            border-color: #667eea;
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        /* Completed status */
        .status-card.completed .status-label {
            border-color: #06d6a0;
            background: rgba(6, 214, 160, 0.05);
            color: #06d6a0;
        }
        
        .status-card.completed input[type="radio"]:checked + .status-label {
            background: #06d6a0;
            border-color: #06d6a0;
            color: white;
            box-shadow: 0 5px 15px rgba(6, 214, 160, 0.3);
        }
        
        /* Hover effects */
        .status-card:hover .status-label {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Input fields */
        input[type="text"],
        input[type="date"],
        textarea,
        select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 600px) {
            .status-options {
                flex-direction: column;
            }
            
            .status-card {
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="dashboard.php" class="nav-brand">📋 TaskFlow</a>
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
        <div class="auth-box" style="max-width: 600px; margin: 20px auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">📝 Post Daily Activity</h2>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    ✗ <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <!-- Title Field -->
                <div class="form-group">
                    <label>Activity Title <span>*</span></label>
                    <input type="text" name="title" required placeholder="e.g., Completed PHP Project">
                </div>
                
                <!-- Date Field -->
                <div class="form-group">
                    <label>Date <span>*</span></label>
                    <input type="date" name="activity_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <!-- Status Field -->
                <div class="form-group">
                    <label>Status <span>*</span></label>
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
                
                <!-- Description Field -->
                <div class="form-group">
                    <label>Description <span>*</span></label>
                    <textarea name="description" required placeholder="Describe your activity in detail..."></textarea>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn">Post Activity →</button>
            </form>
        </div>
    </div>
    
    <script>
        // Optional: Add click effect on status cards
        document.querySelectorAll('.status-card').forEach(card => {
            card.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
    </script>
</body>
</html>