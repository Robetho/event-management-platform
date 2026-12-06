<?php
// serengeti/send_announcement.php
require_once '../smart_recommendation/config.php';
require_once '../smart_recommendation/functions.php';
session_start();

global $pdo;

// Debug: Check if functions exist
if (!function_exists('formatPhoneNumber')) {
    die('❌ formatPhoneNumber() function not found! Check path to functions.php');
}
if (!function_exists('sendSMS')) {
    die('❌ sendSMS() function not found! Check path to functions.php');
}

if (!isset($_SESSION['user_id']) || !isParkStaff($_SESSION['user_id'])) {
    header('Location: staff_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $type = $_POST['type'];
    $staffId = $_SESSION['user_id'];
    
    // Save announcement
    $stmt = $pdo->prepare("INSERT INTO announcements (title, content, type, staff_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $content, $type, $staffId]);
    $announcementId = $pdo->lastInsertId();
    
    // ✅ FIX: Get UNIQUE active visitors (prevent duplicates)
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.fullname, u.email, u.phone
        FROM park_visitors pv
        JOIN users u ON pv.user_id = u.id
        WHERE pv.is_active = 1 AND pv.opted_out = 0
    ");
    $stmt->execute();
    $visitors = $stmt->fetchAll();
    
    $emailCount = 0;
    $smsCount = 0;
    $processedUsers = [];
    
    foreach ($visitors as $visitor) {
        // Skip if already processed
        if (in_array($visitor['id'], $processedUsers)) {
            continue;
        }
        $processedUsers[] = $visitor['id'];
        
        // Send EMAIL
        if ($visitor['email']) {
            $subject = $title;
            $body = "
                <html>
                <body>
                    <h2>{$title}</h2>
                    <p>Dear {$visitor['fullname']},</p>
                    <div>{$content}</div>
                    <br>
                    <p style='color: #666; font-size: 12px;'>
                        This is an official communication from Serengeti National Park.
                    </p>
                    <p><em>Serengeti National Park Team</em></p>
                </body>
                </html>
            ";
            
            sendEmail($visitor['email'], $subject, $body);
            $emailCount++;
        }
        
        // ✅ Send SMS with user's name
        if (!empty($visitor['phone'])) {
            $phone = formatPhoneNumber($visitor['phone']);
            $name = $visitor['fullname'] ?? 'Visitor';
            $smsMessage = "📢 {$title}\n\nDear {$name},\n\n{$content}\n\nSerengeti National Park Team";
            $result = sendSMS($phone, $smsMessage);
            if ($result['success']) {
                $smsCount++;
            }
        }
    }
    
    header("Location: park_dashboard.php?success=📢 Announcement sent! Emails: $emailCount, SMS: $smsCount");
    exit;
}
?>