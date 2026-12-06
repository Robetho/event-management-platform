<?php
// serengeti/park_dashboard.php
require_once '../smart_recommendation/config.php';
require_once '../smart_recommendation/functions.php';
session_start();

global $pdo;

if (!isset($_SESSION['user_id']) || !isParkStaff($_SESSION['user_id'])) {
    header('Location: staff_login.php');
    exit;
}

$staffName = $_SESSION['fullname'];

// Get stats
$visitorCount = $pdo->query("SELECT COUNT(*) FROM park_visitors WHERE is_active = 1")->fetchColumn();
$todayVisitors = $pdo->query("SELECT COUNT(*) FROM park_visitors WHERE visit_date = CURDATE() AND is_active = 1")->fetchColumn();
$announcementCount = $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
$emergencyCount = $pdo->query("SELECT COUNT(*) FROM announcements WHERE is_emergency = 1")->fetchColumn();

$recentVisitors = $pdo->query("
    SELECT u.fullname, u.email, u.phone, pv.visit_date, pv.confirmation_date
    FROM park_visitors pv
    JOIN users u ON pv.user_id = u.id
    WHERE pv.is_active = 1
    ORDER BY pv.confirmation_date DESC
    LIMIT 5
")->fetchAll();

// Get today's schedule
$todaySchedule = $pdo->query("
    SELECT * FROM daily_schedules 
    WHERE schedule_date = CURDATE() 
    ORDER BY time_slot
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serengeti National Park - Staff Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }

        /* ===== TOP HEADER ===== */
        .top-header {
            background: linear-gradient(135deg, #0d1f0d, #1a472a, #2d5a27);
            padding: 0 30px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .top-header .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            color: white;
        }

        .top-header .brand .logo-icon {
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .top-header .brand h1 {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .top-header .brand h1 span {
            font-weight: 300;
            color: #f59e0b;
        }

        .top-header .brand .subtitle {
            font-size: 11px;
            opacity: 0.6;
            font-weight: 400;
            display: block;
            margin-top: -2px;
        }

        .top-header .user-area {
            display: flex;
            align-items: center;
            gap: 20px;
            color: white;
        }

        .top-header .user-area .user-name {
            font-weight: 500;
            font-size: 14px;
        }

        .top-header .user-area .user-name i {
            margin-right: 8px;
            color: #f59e0b;
        }

        .top-header .user-area .logout-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 8px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .top-header .user-area .logout-btn:hover {
            background: rgba(192, 57, 43, 0.7);
            border-color: #c0392b;
        }

        /* ===== PAGE CONTENT ===== */
        .page-content {
            max-width: 1360px;
            margin: 0 auto;
            padding: 30px;
        }

        /* ===== WELCOME BANNER ===== */
        .welcome-banner {
            background: linear-gradient(135deg, #1a472a, #2d7a3a);
            border-radius: 16px;
            padding: 30px 35px;
            color: white;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 4px 20px rgba(26, 71, 42, 0.3);
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::after {
            content: '🦁';
            position: absolute;
            right: 30px;
            top: -10px;
            font-size: 80px;
            opacity: 0.08;
        }

        .welcome-banner .greeting h2 {
            font-size: 24px;
            font-weight: 700;
        }

        .welcome-banner .greeting p {
            opacity: 0.8;
            font-size: 14px;
            margin-top: 4px;
        }

        .welcome-banner .date-time {
            text-align: right;
            font-size: 14px;
            opacity: 0.8;
        }

        .welcome-banner .date-time .date {
            font-weight: 600;
            font-size: 16px;
            opacity: 1;
        }

        /* ===== SUCCESS MESSAGE ===== */
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideDown 0.4s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ===== STATS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 22px 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            transition: all 0.3s;
            border-left: 4px solid #1a472a;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-card .stat-icon {
            font-size: 28px;
            margin-bottom: 8px;
            display: inline-block;
        }

        .stat-card .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: #1a1a1a;
            line-height: 1.2;
        }

        .stat-card .stat-label {
            color: #6b7280;
            font-size: 13px;
            font-weight: 500;
            margin-top: 4px;
        }

        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 600;
            margin-top: 6px;
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
        }

        .stat-card .stat-change.up {
            background: #d4edda;
            color: #155724;
        }

        .stat-card .stat-change.down {
            background: #f8d7da;
            color: #721c24;
        }

        .stat-card.emergency-stat {
            border-left-color: #c0392b;
        }

        .stat-card.emergency-stat .stat-number {
            color: #c0392b;
        }

        /* ===== TWO COLUMN LAYOUT ===== */
        .two-col {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 24px;
        }

        /* ===== CARDS ===== */
        .card {
            background: white;
            border-radius: 14px;
            padding: 26px 28px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            margin-bottom: 24px;
        }

        .card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card .card-header h3 {
            font-size: 17px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .card .card-header h3 i {
            color: #1a472a;
            margin-right: 10px;
        }

        .card .card-header .badge-count {
            background: #f0f2f5;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
        }

        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }

        .form-group label i {
            color: #1a472a;
            margin-right: 6px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            background: #fafafa;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1a472a;
            background: white;
            box-shadow: 0 0 0 4px rgba(26, 71, 42, 0.08);
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1a472a, #2d7a3a);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 71, 42, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(192, 57, 43, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: #1a472a;
            border: 2px solid #1a472a;
        }

        .btn-outline:hover {
            background: #1a472a;
            color: white;
        }

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* ===== EMERGENCY BOX ===== */
        .emergency-box {
            border: 2px solid #c0392b;
            background: #fef2f2;
            border-radius: 14px;
            padding: 24px 28px;
        }

        .emergency-box .emergency-icon {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .emergency-box .emergency-icon i {
            font-size: 28px;
            color: #c0392b;
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }

        .emergency-box .emergency-icon h3 {
            color: #c0392b;
            font-size: 18px;
            font-weight: 700;
        }

        .emergency-box .emergency-icon .emergency-badge {
            background: #c0392b;
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 12px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: pulse 1.5s ease-in-out infinite;
        }

        /* ===== RECENT VISITORS ===== */
        .visitor-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .visitor-list::-webkit-scrollbar {
            width: 4px;
        }

        .visitor-list::-webkit-scrollbar-track {
            background: #f0f2f5;
            border-radius: 10px;
        }

        .visitor-list::-webkit-scrollbar-thumb {
            background: #1a472a;
            border-radius: 10px;
        }

        .visitor-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .visitor-item:last-child {
            border-bottom: none;
        }

        .visitor-item .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a472a, #2d7a3a);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }

        .visitor-item .info {
            flex: 1;
        }

        .visitor-item .info .name {
            font-weight: 600;
            font-size: 14px;
            color: #1a1a1a;
        }

        .visitor-item .info .details {
            font-size: 12px;
            color: #6b7280;
            margin-top: 2px;
        }

        .visitor-item .info .details i {
            margin-right: 4px;
        }

        .visitor-item .visit-date {
            font-size: 12px;
            font-weight: 500;
            color: #1a472a;
            background: #e8f5e9;
            padding: 4px 12px;
            border-radius: 20px;
            white-space: nowrap;
        }

        /* ===== SCHEDULE ===== */
        .schedule-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .schedule-item:last-child {
            border-bottom: none;
        }

        .schedule-item .time {
            font-weight: 700;
            font-size: 14px;
            color: #1a472a;
            min-width: 100px;
        }

        .schedule-item .activity {
            flex: 1;
            font-size: 14px;
            color: #1a1a1a;
        }

        .schedule-item .location {
            font-size: 12px;
            color: #6b7280;
        }

        .schedule-item .location i {
            margin-right: 4px;
        }

        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: #9ca3af;
        }

        .empty-state i {
            font-size: 40px;
            margin-bottom: 12px;
            display: block;
            opacity: 0.3;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .two-col {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .top-header {
                padding: 0 16px;
                height: 64px;
                flex-wrap: wrap;
            }
            .top-header .brand h1 {
                font-size: 16px;
            }
            .top-header .user-area .user-name {
                font-size: 12px;
            }
            .page-content {
                padding: 16px;
            }
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }
            .stat-card {
                padding: 16px;
            }
            .stat-card .stat-number {
                font-size: 24px;
            }
            .welcome-banner {
                padding: 20px;
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
            .welcome-banner::after {
                display: none;
            }
            .welcome-banner .date-time {
                text-align: center;
            }
            .card {
                padding: 18px;
            }
            .schedule-item {
                flex-wrap: wrap;
            }
            .schedule-item .time {
                min-width: auto;
            }
            .two-col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- ===== TOP HEADER ===== -->
    <header class="top-header">
        <div class="brand">
            <div class="logo-icon">🌳</div>
            <div>
                <h1>Serengeti <span>National Park</span></h1>
                <span class="subtitle">Staff Management Dashboard</span>
            </div>
        </div>
        <div class="user-area">
            <span class="user-name"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($staffName) ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </header>

    <!-- ===== PAGE CONTENT ===== -->
    <div class="page-content">

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="greeting">
                <h2>👋 Welcome back, <?= htmlspecialchars($staffName) ?>!</h2>
                <p>Manage your park operations, send announcements, and monitor visitor activity.</p>
            </div>
            <div class="date-time">
                <div class="date"><?= date('l, F j, Y') ?></div>
                <div><?= date('g:i A') ?></div>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle" style="font-size: 20px;"></i>
                <?= htmlspecialchars($_GET['success']) ?>
            </div>
        <?php endif; ?>

        <!-- ===== STATS ===== -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?= $visitorCount ?></div>
                <div class="stat-label">Total Active Visitors</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-number"><?= $todayVisitors ?></div>
                <div class="stat-label">Visitors Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📢</div>
                <div class="stat-number"><?= $announcementCount ?></div>
                <div class="stat-label">Total Announcements</div>
            </div>
            <div class="stat-card emergency-stat">
                <div class="stat-icon">🚨</div>
                <div class="stat-number"><?= $emergencyCount ?></div>
                <div class="stat-label">Emergency Alerts</div>
            </div>
        </div>

        <!-- ===== TWO COLUMN LAYOUT ===== -->
        <div class="two-col">

            <!-- LEFT COLUMN -->
            <div>

                <!-- Send Announcement -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-bullhorn"></i> Send Announcement</h3>
                        <span class="badge-count">All Visitors</span>
                    </div>
                    <form method="POST" action="send_announcement.php">
                        <div class="form-group">
                            <label><i class="fas fa-heading"></i> Title</label>
                            <input type="text" name="title" placeholder="Enter announcement title" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-message"></i> Message</label>
                            <textarea name="content" placeholder="Type your announcement here..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Type</label>
                            <select name="type">
                                <option value="general">📌 General</option>
                                <option value="schedule">📅 Schedule Update</option>
                                <option value="event">🎉 Event</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-paper-plane"></i> Send to All Visitors
                        </button>
                    </form>
                </div>

                <!-- Emergency Alert -->
                <div class="emergency-box">
                    <div class="emergency-icon">
                        <i class="fas fa-triangle-exclamation"></i>
                        <h3>Emergency Alert</h3>
                        <span class="emergency-badge">⚠️ URGENT</span>
                    </div>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 16px;">
                        This will send an <strong>immediate</strong> notification to <strong>ALL</strong> visitors via email and SMS.
                    </p>
                    <form method="POST" action="send_emergency.php">
                        <div class="form-group">
                            <label><i class="fas fa-message"></i> Emergency Message</label>
                            <textarea name="message" placeholder="Describe the emergency and provide instructions..." required style="min-height: 80px; border-color: #c0392b;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-block">
                            <i class="fas fa-triangle-exclamation"></i> Send Emergency Alert
                        </button>
                    </form>
                </div>

            </div>

            <!-- RIGHT COLUMN -->
            <div>

                <!-- Today's Schedule -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> Today's Schedule</h3>
                        <span class="badge-count"><?= date('M d, Y') ?></span>
                    </div>
                    <?php if (empty($todaySchedule)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-day"></i>
                            <p>No schedule set for today</p>
                            <a href="#" style="color: #1a472a; font-size: 13px;">Add Schedule →</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($todaySchedule as $item): ?>
                            <div class="schedule-item">
                                <span class="time">🕐 <?= htmlspecialchars($item['time_slot']) ?></span>
                                <span class="activity"><?= htmlspecialchars($item['activity']) ?></span>
                                <?php if ($item['meeting_point']): ?>
                                    <span class="location"><i class="fas fa-location-dot"></i> <?= htmlspecialchars($item['meeting_point']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Recent Visitors -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Recent Visitors</h3>
                        <span class="badge-count">Last 5</span>
                    </div>
                    <?php if (empty($recentVisitors)): ?>
                        <div class="empty-state">
                            <i class="fas fa-user-plus"></i>
                            <p>No visitors registered yet</p>
                        </div>
                    <?php else: ?>
                        <div class="visitor-list">
                            <?php foreach ($recentVisitors as $visitor): ?>
                                <div class="visitor-item">
                                    <div class="avatar">
                                        <?= strtoupper(substr($visitor['fullname'], 0, 1)) ?>
                                    </div>
                                    <div class="info">
                                        <div class="name"><?= htmlspecialchars($visitor['fullname']) ?></div>
                                        <div class="details">
                                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($visitor['email']) ?>
                                            <?php if ($visitor['phone']): ?>
                                                • <i class="fas fa-phone"></i> <?= htmlspecialchars($visitor['phone']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="visit-date">📅 <?= $visitor['visit_date'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
            <!-- END RIGHT COLUMN -->

        </div>
        <!-- END TWO COLUMN -->

    </div>
    <!-- END PAGE CONTENT -->

</body>
</html>