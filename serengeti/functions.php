<?php
// serengeti/functions.php
// This file uses YOUR $pdo connection from config.php

/**
 * Register a user as a park visitor when they confirm a park
 */
function registerParkVisitor($userId, $parkId, $visitDate = null) {
    global $pdo; // Use YOUR database connection
    
    try {
        // Get user details from YOUR users table
        $stmt = $pdo->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'error' => 'User not found'];
        }
        
        // Check if already registered
        $stmt = $pdo->prepare("SELECT id FROM park_visitors WHERE user_id = ? AND park_id = ?");
        $stmt->execute([$userId, $parkId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing registration
            if ($visitDate) {
                $stmt = $pdo->prepare("UPDATE park_visitors SET visit_date = ?, is_active = 1, opted_out = 0 WHERE id = ?");
                $stmt->execute([$visitDate, $existing['id']]);
            }
            $visitorId = $existing['id'];
        } else {
            // Register new visitor
            $visitDate = $visitDate ?: date('Y-m-d', strtotime('+7 days'));
            $stmt = $pdo->prepare("INSERT INTO park_visitors (user_id, park_id, visit_date) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $parkId, $visitDate]);
            $visitorId = $pdo->lastInsertId();
            
            // Send welcome notification
            sendWelcomeNotification($userId, $user['fullname'], $visitDate);
        }
        
        return [
            'success' => true,
            'visitor_id' => $visitorId,
            'message' => 'Successfully registered for Serengeti notifications'
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Send welcome notification to new visitor
 */
function sendWelcomeNotification($userId, $userName, $visitDate) {
    global $pdo;
    
    // Get user email from YOUR users table
    $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['email']) {
        return false;
    }
    
    $subject = "Welcome to Serengeti National Park! 🦁";
    $message = "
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
            <p>Safe travels!</p>
            <p><em>Serengeti National Park Team</em></p>
        </body>
        </html>
    ";
    
    return sendEmail($user['email'], $subject, $message);
}

/**
 * Send email using PHP mail()
 */
function sendEmail($to, $subject, $htmlBody) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: notifications@serengeti.go.tz\r\n";
    $headers .= "Reply-To: info@serengeti.go.tz\r\n";
    
    return mail($to, $subject, $htmlBody, $headers);
}

/**
 * Check if user is park staff
 */
function isParkStaff($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user && $user['role'] === 'park_staff';
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, fullname, email, phone, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Get all active park visitors
 */
function getActiveVisitors() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT u.id, u.fullname, u.email, u.phone, pv.visit_date, np.name as park_name
        FROM park_visitors pv
        JOIN users u ON pv.user_id = u.id
        JOIN national_parks np ON pv.park_id = np.id
        WHERE pv.is_active = 1 AND pv.opted_out = 0
        ORDER BY pv.visit_date ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}
?>