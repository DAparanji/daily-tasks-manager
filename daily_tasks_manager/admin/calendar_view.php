<?php
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../student/dashboard.php");
    exit();
}

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$activities_data = [];

if ($selected_date) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, u.username, u.email,
                   (SELECT feedback_text FROM feedbacks WHERE activity_id = a.id ORDER BY created_at DESC LIMIT 1) as feedback
            FROM activities a 
            JOIN users u ON a.user_id = u.id 
            WHERE a.activity_date = ?
            ORDER BY u.username, a.created_at DESC
        ");
        $stmt->execute([$selected_date]);
        $activities_data = $stmt->fetchAll();
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get all dates that have activities for calendar highlighting
$dates_with_activities = $pdo->query("
    SELECT DISTINCT activity_date 
    FROM activities 
    ORDER BY activity_date DESC
")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar View - Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .calendar-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-top: 20px;
        }
        
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .calendar-nav {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .calendar-nav button {
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .calendar-nav button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .current-month {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .weekday {
            text-align: center;
            padding: 12px;
            font-weight: 700;
            color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 10px;
        }
        
        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }
        
        .calendar-day {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            min-height: 100px;
        }
        
        .calendar-day:hover {
            transform: translateY(-3px);
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .calendar-day.selected {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }
        
        .calendar-day.selected .day-number {
            color: white;
        }
        
        .day-number {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .day-events {
            font-size: 11px;
            color: #667eea;
            font-weight: 600;
        }
        
        .calendar-day.selected .day-events {
            color: white;
        }
        
        .has-events {
            background: rgba(102, 126, 234, 0.1);
            border-color: #667eea;
        }
        
        .other-month {
            opacity: 0.5;
        }
        
        .date-search-box {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .search-form .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        .student-group {
            margin-top: 20px;
        }
        
        .activity-item {
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .summary-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .summary-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .calendar-day {
                min-height: 70px;
                padding: 8px 5px;
            }
            
            .day-number {
                font-size: 14px;
            }
            
            .day-events {
                font-size: 9px;
            }
            
            .weekday {
                font-size: 12px;
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="dashboard.php" class="nav-brand">✨ Daily Tasks Manager</a>
            <div class="nav-links">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="manage_students.php">👥 Manage Students</a>
                <a href="calendar_view.php">📅 Calendar View</a>
                <a href="../logout.php">🚪 Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>📅 Calendar Activity View</h1>
            <p>Track and manage student activities by date</p>
        </div>
        
        <!-- Date Search Box -->
        <div class="date-search-box">
            <h3 style="margin-bottom: 20px;">🔍 Search Activities by Date</h3>
            <form method="GET" action="" class="search-form">
                <div class="form-group">
                    <label>Select Date:</label>
                    <input type="date" name="date" value="<?php echo $selected_date; ?>" required style="width: 100%;">
                </div>
                <button type="submit" class="btn" style="width: auto; padding: 12px 30px;">Search →</button>
            </form>
        </div>
        
        <!-- Interactive Calendar -->
        <div class="calendar-container">
            <div class="calendar-header">
                <div class="calendar-nav">
                    <button onclick="changeMonth(-1)">← Previous</button>
                    <button onclick="goToToday()">Today</button>
                    <button onclick="changeMonth(1)">Next →</button>
                </div>
                <div class="current-month" id="currentMonth"></div>
            </div>
            
            <div class="calendar-weekdays" id="weekdays"></div>
            <div class="calendar-days" id="calendarDays"></div>
        </div>
        
        <!-- Selected Date Activities -->
        <?php if($selected_date): ?>
            <div style="margin-top: 30px;">
                <h2>📋 Activities for <?php echo date('F j, Y', strtotime($selected_date)); ?></h2>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(count($activities_data) > 0): ?>
                    <?php
                    // Group activities by student
                    $grouped = [];
                    foreach($activities_data as $activity) {
                        $grouped[$activity['user_id']]['student'] = $activity['username'];
                        $grouped[$activity['user_id']]['email'] = $activity['email'];
                        $grouped[$activity['user_id']]['activities'][] = $activity;
                    }
                    ?>
                    
                    <?php foreach($grouped as $student_id => $data): ?>
                        <div class="student-card">
                            <div class="student-header">
                                <strong>👤 <?php echo htmlspecialchars($data['student']); ?></strong> (📧 <?php echo $data['email']; ?>)
                            </div>
                            
                            <?php 
                            $completed = 0;
                            $pending = 0;
                            foreach($data['activities'] as $act) {
                                if($act['status'] == 'completed') $completed++;
                                else $pending++;
                            }
                            ?>
                            
                            <div class="summary-stats">
                                <span class="summary-badge" style="background: #28a745;">✅ Completed: <?php echo $completed; ?></span>
                                <span class="summary-badge" style="background: #fdcb6e;">⏳ Pending: <?php echo $pending; ?></span>
                            </div>
                            
                            <?php foreach($data['activities'] as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-title">📌 <?php echo htmlspecialchars($activity['title']); ?></div>
                                    <div class="activity-desc" style="margin-top: 10px;">
                                        <?php echo nl2br(htmlspecialchars($activity['description'])); ?>
                                    </div>
                                    <div style="margin-top: 10px;">
                                        <span class="status status-<?php echo $activity['status']; ?>"><?php echo $activity['status']; ?></span>
                                    </div>
                                    <?php if($activity['feedback']): ?>
                                        <div class="feedback" style="margin-top: 10px;">
                                            <strong>💬 Admin Feedback:</strong> <?php echo htmlspecialchars($activity['feedback']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-error">📭 No activities found for this date.</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Dates with activities (from PHP)
        const datesWithActivities = <?php echo json_encode($dates_with_activities); ?>;
        
        let currentDate = new Date();
        currentDate.setHours(0, 0, 0, 0);
        
        function renderCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startingDay = firstDay.getDay();
            const daysInMonth = lastDay.getDate();
            
            // Update month display
            const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                               'July', 'August', 'September', 'October', 'November', 'December'];
            document.getElementById('currentMonth').innerHTML = `${monthNames[month]} ${year}`;
            
            // Render weekdays
            const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            const weekdaysHtml = weekdays.map(day => `<div class="weekday">${day}</div>`).join('');
            document.getElementById('weekdays').innerHTML = weekdaysHtml;
            
            // Render days
            let daysHtml = '';
            
            // Previous month days
            const prevMonthLastDay = new Date(year, month, 0).getDate();
            for(let i = startingDay - 1; i >= 0; i--) {
                const dayNumber = prevMonthLastDay - i;
                daysHtml += `<div class="calendar-day other-month">
                                <div class="day-number">${dayNumber}</div>
                            </div>`;
            }
            
            // Current month days
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const selectedDateObj = new Date('<?php echo $selected_date; ?>');
            selectedDateObj.setHours(0, 0, 0, 0);
            
            for(let i = 1; i <= daysInMonth; i++) {
                const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
                const hasEvents = datesWithActivities.includes(dateStr);
                const isSelected = selectedDateObj.getTime() === new Date(year, month, i).getTime();
                const isToday = today.getTime() === new Date(year, month, i).getTime();
                
                let additionalClass = '';
                if(hasEvents) additionalClass += ' has-events';
                if(isSelected) additionalClass += ' selected';
                if(isToday) additionalClass += ' today';
                
                daysHtml += `<div class="calendar-day${additionalClass}" onclick="selectDate('${dateStr}')">
                                <div class="day-number">${i}${isToday ? ' 🎯' : ''}</div>
                                ${hasEvents ? '<div class="day-events">📌 Has activities</div>' : ''}
                            </div>`;
            }
            
            // Next month days
            const totalDaysShown = startingDay + daysInMonth;
            const remainingDays = 42 - totalDaysShown;
            for(let i = 1; i <= remainingDays; i++) {
                daysHtml += `<div class="calendar-day other-month">
                                <div class="day-number">${i}</div>
                            </div>`;
            }
            
            document.getElementById('calendarDays').innerHTML = daysHtml;
        }
        
        function selectDate(date) {
            window.location.href = `?date=${date}`;
        }
        
        function changeMonth(delta) {
            currentDate.setMonth(currentDate.getMonth() + delta);
            renderCalendar();
        }
        
        function goToToday() {
            currentDate = new Date();
            currentDate.setHours(0, 0, 0, 0);
            renderCalendar();
            selectDate(currentDate.toISOString().split('T')[0]);
        }
        
        // Initialize calendar
        renderCalendar();
    </script>
</body>
</html>