<?php
// serengeti/send_emergency.php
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
    $message = trim($_POST['message']);
    $staffId = $_SESSION['user_id'];
    
    // Save emergency announcement
    $stmt = $pdo->prepare("
        INSERT INTO announcements (title, content, type, priority, staff_id, is_emergency) 
        VALUES ('🚨 EMERGENCY ALERT', ?, 'emergency', 'urgent', ?, 1)
    ");
    $stmt->execute([$message, $staffId]);
    $announcementId = $pdo->lastInsertId();
    
    // ✅ FIX: Get UNIQUE active visitors (prevent duplicates)
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.fullname, u.email, u.phone
        FROM users u
        JOIN park_visitors pv ON u.id = pv.user_id
        WHERE pv.is_active = 1
    ");
    $stmt->execute();
    $visitors = $stmt->fetchAll();
    
    $emailCount = 0;
    $smsCount = 0;
    $processedUsers = []; // ✅ Track processed users to prevent duplicates
    
    foreach ($visitors as $visitor) {
        // ✅ Skip if already processed
        if (in_array($visitor['id'], $processedUsers)) {
            continue;
        }
        $processedUsers[] = $visitor['id'];
        
        // Send EMAIL
        if ($visitor['email']) {
            $subject = "🚨 URGENT: Emergency Alert - Serengeti National Park";
            $body = "
                <html>
                <body>
                    <div style='border: 3px solid red; padding: 20px; background: #fff5f5;'>
                        <h1 style='color: red;'>🚨 EMERGENCY ALERT</h1>
                        <p><strong>THIS IS AN EMERGENCY ALERT</strong></p>
                        <p>{$message}</p>
                        <hr>
                        <p><strong>Please follow instructions from park rangers immediately.</strong></p>
                        <p>Emergency Contact: +255-XXX-XXX-XXX</p>
                    </div>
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
            $smsMessage = "🚨 EMERGENCY ALERT\n\nDear {$name},\n\n{$message}\n\nFollow ranger instructions immediately.";
            $result = sendSMS($phone, $smsMessage);
            if ($result['success']) {
                $smsCount++;
            }
        }
    }
    
    header("Location: park_dashboard.php?success=🚨 Emergency alert sent! Emails: $emailCount, SMS: $smsCount");
    exit;
}
?>