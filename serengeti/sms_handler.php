<?php
// ============================================
// SERENGETI SMS HANDLER
// Manages all SMS operations for the park system
// ============================================

require_once __DIR__ . '/../smart_recommendation/config.php';
require_once __DIR__ . '/../smart_recommendation/sms_config.php';

class SmsHandler {
    private $pdo;
    private $logFile;

    public function __construct($pdo = null) {
        global $pdo;
        $this->pdo = $pdo ?? $GLOBALS['pdo'];
        $this->logFile = SMS_LOG_FILE ?? __DIR__ . '/logs/sms_log.txt';

        // Create log directory if it doesn't exist
        $logDir = dirname($this->logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0777, true);
        }
    }

    /**
     * Send a single SMS to a visitor
     */
    public function sendVisitorSMS($visitorId, $message, $from = null) {
        try {
            // Get visitor details
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.fullname, u.phone
                FROM users u
                JOIN park_visitors pv ON u.id = pv.user_id
                WHERE u.id = ? AND pv.is_active = 1
            ");
            $stmt->execute([$visitorId]);
            $visitor = $stmt->fetch();

            if (!$visitor) {
                return [
                    'success' => false,
                    'error' => 'Visitor not found or inactive'
                ];
            }

            if (empty($visitor['phone'])) {
                return [
                    'success' => false,
                    'error' => 'Visitor has no phone number'
                ];
            }

            // Format phone number
            $phone = $this->formatPhoneNumber($visitor['phone']);
            
            // Personalize message
            $personalizedMessage = $this->personalizeMessage($message, $visitor);

            // Send SMS
            $result = $this->sendSMS($phone, $personalizedMessage, $from);

            // Log delivery
            $this->logDelivery($visitorId, $result['success'] ? 'sent' : 'failed');

            return [
                'success' => $result['success'],
                'visitor_id' => $visitorId,
                'phone' => $phone,
                'message' => $personalizedMessage,
                'result' => $result
            ];

        } catch (Exception $e) {
            $this->logError($e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send bulk SMS to all active visitors
     */
    public function sendBulkSMS($message, $type = 'general', $from = null) {
        try {
            // Get all active visitors with phone numbers
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.fullname, u.phone, pv.visit_date
                FROM park_visitors pv
                JOIN users u ON pv.user_id = u.id
                WHERE pv.is_active = 1 
                AND u.phone IS NOT NULL 
                AND u.phone != ''
            ");
            $stmt->execute();
            $visitors = $stmt->fetchAll();

            if (empty($visitors)) {
                return [
                    'success' => false,
                    'message' => 'No visitors with phone numbers found'
                ];
            }

            $results = [];
            $sentCount = 0;
            $failedCount = 0;

            foreach ($visitors as $visitor) {
                $phone = $this->formatPhoneNumber($visitor['phone']);
                $personalizedMessage = $this->personalizeMessage($message, $visitor);
                
                $result = $this->sendSMS($phone, $personalizedMessage, $from);
                
                if ($result['success']) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }

                $results[] = [
                    'visitor_id' => $visitor['id'],
                    'phone' => $phone,
                    'success' => $result['success'],
                    'response' => $result['response'] ?? null
                ];
            }

            return [
                'success' => true,
                'type' => $type,
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'total' => count($visitors),
                'details' => $results
            ];

        } catch (Exception $e) {
            $this->logError($e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send emergency SMS to all visitors
     */
    public function sendEmergencySMS($message, $from = null) {
        $smsMessage = "🚨 EMERGENCY ALERT - Serengeti National Park\n\n";
        $smsMessage .= $message . "\n\n";
        $smsMessage .= "⚠️ Follow instructions from park rangers immediately.\n";
        $smsMessage .= "📞 Emergency Contact: +255-XXX-XXX-XXX";
        
        return $this->sendBulkSMS($smsMessage, 'emergency', $from);
    }

    /**
     * Send welcome SMS to new visitor
     */
    public function sendWelcomeSMS($userId, $visitDate = null) {
        try {
            // Get user details
            $stmt = $this->pdo->prepare("
                SELECT fullname, phone FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || empty($user['phone'])) {
                return [
                    'success' => false,
                    'error' => 'User has no phone number'
                ];
            }

            $visitDate = $visitDate ?: date('Y-m-d', strtotime('+7 days'));
            
            $message = "🦁 Welcome to Serengeti National Park, {$user['fullname']}!\n\n";
            $message .= "📅 Your visit date: $visitDate\n";
            $message .= "📱 You'll receive daily schedules and updates.\n\n";
            $message .= "🚨 For emergencies: Call +255-XXX-XXX-XXX\n";
            $message .= "Serengeti National Park Team";

            return $this->sendVisitorSMS($userId, $message);

        } catch (Exception $e) {
            $this->logError($e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check SMS balance
     */
    public function getBalance() {
        if (function_exists('getSMSBalance')) {
            return getSMSBalance();
        } else {
            return [
                'success' => false,
                'message' => 'Balance check not available',
                'balance' => 0
            ];
        }
    }

    /**
     * Send actual SMS via API
     */
    private function sendSMS($phone, $message, $from = null) {
        if (function_exists('sendSMSApi')) {
            return sendSMSApi($phone, $message);
        } else {
            return [
                'success' => false,
                'error' => 'SMS API function not found'
            ];
        }
    }

    /**
     * Format phone number to Tanzania format
     */
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = substr($phone, 1);
        }
        if (substr($phone, 0, 3) !== '255') {
            $phone = '255' . $phone;
        }
        return $phone;
    }

    /**
     * Personalize message with visitor details
     */
    private function personalizeMessage($message, $visitor) {
        $replacements = [
            '{name}' => $visitor['fullname'] ?? 'Visitor',
            '{visit_date}' => $visitor['visit_date'] ?? date('Y-m-d'),
            '{park}' => 'Serengeti National Park'
        ];
        
        return str_replace(
            array_keys($replacements), 
            array_values($replacements), 
            $message
        );
    }

    /**
     * Log SMS delivery
     */
    private function logDelivery($visitorId, $status, $error = null) {
        try {
            $announcementId = $_SESSION['last_announcement_id'] ?? null;
            
            if ($announcementId) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO notification_deliveries 
                    (announcement_id, user_id, channel, status, error_message) 
                    VALUES (?, ?, 'sms', ?, ?)
                ");
                $stmt->execute([$announcementId, $visitorId, $status, $error]);
            }
        } catch (Exception $e) {
            error_log("Failed to log SMS delivery: " . $e->getMessage());
        }
    }

    /**
     * Log errors
     */
    private function logError($message) {
        $logEntry = date('Y-m-d H:i:s') . " | ERROR: $message\n";
        file_put_contents($this->logFile, $logEntry, FILE_APPEND);
    }

    /**
     * Get SMS history
     */
    public function getSMSHistory($limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT nd.*, u.fullname, u.email
                FROM notification_deliveries nd
                JOIN users u ON nd.user_id = u.id
                WHERE nd.channel = 'sms'
                ORDER BY nd.sent_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get SMS statistics
     */
    public function getSMSStats() {
        try {
            $stmt = $this->pdo->query("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                FROM notification_deliveries 
                WHERE channel = 'sms'
            ");
            return $stmt->fetch();
        } catch (Exception $e) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0];
        }
    }
}
?>