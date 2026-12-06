<?php
// src/NotificationService.php

require_once 'vendor/autoload.php'; // For PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class NotificationService {
    private $db;
    private $mailer;
    private $smsProvider;
    
    public function __construct($dbConnection) {
        $this->db = $dbConnection;
        $this->initMailer();
        $this->initSmsProvider();
    }
    
    private function initMailer() {
        $this->mailer = new PHPMailer(true);
        $this->mailer->isSMTP();
        $this->mailer->Host = 'smtp.gmail.com'; // Your SMTP host
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = 'notifications@serengeti.go.tz';
        $this->mailer->Password = 'your-app-password';
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port = 587;
        $this->mailer->setFrom('notifications@serengeti.go.tz', 'Serengeti National Park');
    }
    
    private function initSmsProvider() {
        // For Africa's Talking (popular in Tanzania)
        $this->smsProvider = [
            'username' => 'your-africastalking-username',
            'api_key' => 'your-africastalking-api-key',
            'from' => 'Serengeti'
        ];
    }
    
    /**
     * Send welcome notification to new visitor
     */
    public function sendWelcomeNotification($userId, $userName, $visitDate) {
        $subject = "Welcome to Serengeti National Park! 🦁";
        $body = "
            <html>
            <body>
                <h2>Welcome to Serengeti National Park!</h2>
                <p>Dear {$userName},</p>
                <p>Thank you for confirming your visit to Serengeti National Park!</p>
                <p><strong>Your visit date:</strong> {$visitDate}</p>
                <p>You'll now receive:</p>
                <ul>
                    <li>Daily visiting schedules</li>
                    <li>Special events and tour updates</li>
                    <li>Safety and emergency information</li>
                </ul>
                <p>View today's schedule: <a href='https://yourdomain.com/schedule'>Click here</a></p>
                <p>Safe travels!</p>
                <p><em>Serengeti National Park Team</em></p>
            </body>
            </html>
        ";
        
        $this->sendEmail($userId, $subject, $body);
    }
    
    /**
     * Send daily schedule to a user
     */
    public function sendDailySchedule($userId) {
        // Get today's schedule
        $stmt = $this->db->prepare("
            SELECT time_slot, activity, meeting_point, notes 
            FROM daily_schedules 
            WHERE schedule_date = CURDATE()
            ORDER BY time_slot
        ");
        $stmt->execute();
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($schedules)) {
            return false;
        }
        
        // Get user details
        $stmt = $this->db->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $scheduleHtml = "<ul>";
        foreach ($schedules as $schedule) {
            $scheduleHtml .= "<li><strong>{$schedule['time_slot']}</strong> - {$schedule['activity']}";
            if ($schedule['meeting_point']) {
                $scheduleHtml .= " (Meeting: {$schedule['meeting_point']})";
            }
            $scheduleHtml .= "</li>";
        }
        $scheduleHtml .= "</ul>";
        
        $subject = "🦁 Today's Serengeti Schedule - " . date('F j, Y');
        $body = "
            <html>
            <body>
                <h2>Today's Schedule at Serengeti</h2>
                <p>Good morning, {$user['name']}!</p>
                <p>Here's today's visiting schedule:</p>
                {$scheduleHtml}
                <p>Weather: Sunny, 28°C</p>
                <p>Enjoy your safari!</p>
            </body>
            </html>
        ";
        
        return $this->sendEmail($userId, $subject, $body);
    }
    
    /**
     * Send announcement to all active visitors
     */
    public function sendAnnouncement($announcementId) {
        // Get announcement details
        $stmt = $this->db->prepare("
            SELECT a.*, s.name as staff_name 
            FROM announcements a
            JOIN park_staff s ON a.staff_id = s.id
            WHERE a.id = ?
        ");
        $stmt->execute([$announcementId]);
        $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$announcement) {
            return false;
        }
        
        // Get all active visitors
        $stmt = $this->db->prepare("
            SELECT u.id, u.email, u.phone, u.name, u.notification_preference
            FROM users u
            JOIN park_visitors pv ON u.id = pv.user_id
            WHERE pv.is_active = TRUE AND pv.opted_out = FALSE
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $sentCount = 0;
        foreach ($users as $user) {
            // Send based on user preference
            if ($user['notification_preference'] === 'email' || $user['notification_preference'] === 'both') {
                $this->sendEmail(
                    $user['id'],
                    $announcement['title'],
                    $announcement['content'],
                    $announcement['is_emergency']
                );
                $this->logDelivery($announcementId, $user['id'], 'email', 'sent');
                $sentCount++;
            }
            
            if ($user['notification_preference'] === 'sms' || $user['notification_preference'] === 'both') {
                $this->sendSms(
                    $user['phone'],
                    $announcement['title'] . ': ' . strip_tags($announcement['content']),
                    $announcement['is_emergency']
                );
                $this->logDelivery($announcementId, $user['id'], 'sms', 'sent');
                $sentCount++;
            }
        }
        
        // Mark announcement as sent
        $stmt = $this->db->prepare("UPDATE announcements SET sent_at = NOW() WHERE id = ?");
        $stmt->execute([$announcementId]);
        
        return $sentCount;
    }
    
    /**
     * Send email (with emergency flag for priority)
     */
    private function sendEmail($userId, $subject, $body, $isEmergency = false) {
        try {
            // Get user email
            $stmt = $this->db->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !$user['email']) {
                return false;
            }
            
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user['email'], $user['name']);
            
            // Add emergency flag in subject
            if ($isEmergency) {
                $this->mailer->Subject = '🚨 URGENT: ' . $subject;
                $this->mailer->Priority = 1; // High priority
            } else {
                $this->mailer->Subject = $subject;
            }
            
            $this->mailer->isHTML(true);
            $this->mailer->Body = $body;
            $this->mailer->AltBody = strip_tags($body);
            
            $this->mailer->send();
            return true;
            
        } catch (Exception $e) {
            error_log("Email failed for user {$userId}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send SMS using Africa's Talking
     */
    private function sendSms($phoneNumber, $message, $isEmergency = false) {
        try {
            // Africa's Talking API
            $url = 'https://api.africastalking.com/version1/messaging';
            
            $data = [
                'username' => $this->smsProvider['username'],
                'to' => $phoneNumber,
                'message' => $isEmergency ? '🚨 EMERGENCY: ' . $message : $message,
                'from' => $this->smsProvider['from']
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apiKey: ' . $this->smsProvider['api_key'],
                'Content-Type: application/x-www-form-urlencoded'
            ]);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            return true;
            
        } catch (Exception $e) {
            error_log("SMS failed for {$phoneNumber}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log delivery attempt
     */
    private function logDelivery($announcementId, $userId, $channel, $status, $error = null) {
        $stmt = $this->db->prepare("
            INSERT INTO notification_deliveries 
            (announcement_id, user_id, channel, status, error_message) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$announcementId, $userId, $channel, $status, $error]);
    }
    
    /**
     * Send emergency alert to ALL active visitors
     */
    public function sendEmergencyAlert($message, $staffId) {
        // Create emergency announcement
        $stmt = $this->db->prepare("
            INSERT INTO announcements 
            (title, content, type, priority, staff_id, is_emergency) 
            VALUES (?, ?, 'emergency', 'urgent', ?, TRUE)
        ");
        $title = '🚨 EMERGENCY ALERT';
        $stmt->execute([$title, $message, $staffId]);
        $announcementId = $this->db->lastInsertId();
        
        // Get all active visitors (including opted_out - override for emergencies)
        $stmt = $this->db->prepare("
            SELECT u.id, u.email, u.phone, u.name
            FROM users u
            JOIN park_visitors pv ON u.id = pv.user_id
            WHERE pv.is_active = TRUE
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            // Send to ALL channels for emergencies
            if ($user['email']) {
                $this->sendEmail(
                    $user['id'],
                    '🚨 URGENT: Emergency Alert - Serengeti National Park',
                    "
                    <html>
                    <body>
                        <h1 style='color: red;'>🚨 EMERGENCY ALERT</h1>
                        <div style='border: 3px solid red; padding: 20px; background: #fff3f3;'>
                            <p><strong>THIS IS AN EMERGENCY ALERT</strong></p>
                            <p>{$message}</p>
                            <hr>
                            <p><strong>Please follow instructions from park rangers immediately.</strong></p>
                            <p>Emergency Contact: +255-XXX-XXX-XXX</p>
                        </div>
                    </body>
                    </html>
                    ",
                    true // isEmergency flag
                );
                $this->logDelivery($announcementId, $user['id'], 'email', 'sent');
            }
            
            if ($user['phone']) {
                $smsMessage = "🚨 EMERGENCY: " . substr(strip_tags($message), 0, 160);
                $this->sendSms($user['phone'], $smsMessage, true);
                $this->logDelivery($announcementId, $user['id'], 'sms', 'sent');
            }
        }
        
        return ['announcement_id' => $announcementId, 'users_notified' => count($users)];
    }
}
?>