<?php
// ============================================
// SMS GATEWAY CLASS - Serengeti Notification System
// ============================================

require_once __DIR__ . '/../smart_recommendation/sms_config.php';

class SMSGateway {
    private static $instance = null;
    private $lastResponse = null;
    private $lastError = null;
    private $pdo;
    
    private function __construct() {
        // Get database connection
        global $pdo;
        $this->pdo = $pdo;
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Send single SMS
     */
    public function sendSMS($phone, $message) {
        // Clean phone number
        $phone = $this->cleanPhoneNumber($phone);
        
        // Use the function from sms_config.php
        $result = sendSMSApi($phone, $message);
        
        $this->lastResponse = $result;
        
        if ($result['success']) {
            return [
                'success' => true,
                'phone' => $phone,
                'message' => $message,
                'response' => $result
            ];
        } else {
            $this->lastError = $result['response'] ?? 'Unknown error';
            return [
                'success' => false,
                'phone' => $phone,
                'error' => $this->lastError,
                'response' => $result
            ];
        }
    }
    
    /**
     * Send SMS to a visitor
     */
    public function sendVisitorSMS($visitorId, $message) {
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

            // Personalize message
            $personalizedMessage = $this->personalizeMessage($message, $visitor);

            // Send SMS
            return $this->sendSMS($visitor['phone'], $personalizedMessage);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send bulk SMS
     */
    public function sendBulkSMS($numbers, $message) {
        $results = [];
        $successCount = 0;
        $failCount = 0;
        
        foreach ($numbers as $phone) {
            $phone = trim($phone);
            if (empty($phone)) continue;
            
            $result = $this->sendSMS($phone, $message);
            $results[] = $result;
            
            if ($result['success']) {
                $successCount++;
            } else {
                $failCount++;
            }
        }
        
        return [
            'total' => count($numbers),
            'success' => $successCount,
            'failed' => $failCount,
            'details' => $results
        ];
    }
    
    /**
     * Send SMS to all active visitors
     */
    public function sendToAllVisitors($message, $type = 'general') {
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
                $personalizedMessage = $this->personalizeMessage($message, $visitor);
                $result = $this->sendSMS($visitor['phone'], $personalizedMessage);
                
                $results[] = [
                    'visitor_id' => $visitor['id'],
                    'phone' => $visitor['phone'],
                    'success' => $result['success']
                ];
                
                if ($result['success']) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }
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
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send emergency alert to all visitors
     */
    public function sendEmergencyAlert($message) {
        $emergencyMessage = "🚨 EMERGENCY ALERT - Serengeti National Park\n\n";
        $emergencyMessage .= $message . "\n\n";
        $emergencyMessage .= "⚠️ Follow instructions from park rangers immediately.\n";
        $emergencyMessage .= "📞 Emergency Contact: +255-XXX-XXX-XXX";
        
        return $this->sendToAllVisitors($emergencyMessage, 'emergency');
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

            return $this->sendSMS($user['phone'], $message);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get last response
     */
    public function getLastResponse() {
        return $this->lastResponse;
    }
    
    /**
     * Get last error
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Check account balance
     */
    public function checkBalance() {
        if (function_exists('getSMSBalance')) {
            return getSMSBalance();
        } else {
            // Try using the API directly
            $url = 'https://messaging-service.co.tz/api/sms/v1/balance';
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Basic ' . SMS_AUTH_TOKEN,
                'Accept: application/json'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode == 200) {
                $data = json_decode($response, true);
                return [
                    'success' => true,
                    'balance' => $data['balance'] ?? 0,
                    'currency' => $data['currency'] ?? 'TZS'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Failed to fetch balance',
                    'http_code' => $httpCode
                ];
            }
        }
    }
    
    /**
     * Clean phone number (remove spaces, special chars)
     */
    private function cleanPhoneNumber($phone) {
        // Remove spaces, dashes, parentheses, plus sign
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If number starts with 0, replace with 255 (Tanzania)
        if (substr($phone, 0, 1) === '0') {
            $phone = '255' . substr($phone, 1);
        }
        
        // If number starts with 255, keep as is
        if (substr($phone, 0, 3) === '255') {
            return $phone;
        }
        
        // If number is less than 10 digits, it's invalid
        if (strlen($phone) < 10) {
            return $phone;
        }
        
        // Default: just return cleaned number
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
}

// ============================================
// TEST THE CLASS (Only runs when accessed directly)
// ============================================
if (basename($_SERVER['PHP_SELF']) == 'SMSGateway.php') {
    echo "<h2>📱 SMS Gateway Test</h2>";
    
    $gateway = SMSGateway::getInstance();
    
    // Test single SMS
    echo "<h3>Testing single SMS...</h3>";
    $result = $gateway->sendSMS('255684808810', 'Test from SMSGateway class');
    
    if ($result['success']) {
        echo "✅ SMS sent successfully!<br>";
    } else {
        echo "❌ SMS failed: " . $result['error'] . "<br>";
    }
    
    // Test balance
    echo "<h3>Checking balance...</h3>";
    $balance = $gateway->checkBalance();
    if ($balance['success']) {
        echo "✅ Balance: " . number_format($balance['balance']) . " TZS<br>";
    } else {
        echo "❌ Failed to get balance<br>";
    }
    
    echo "<br><strong>Test complete!</strong>";
}
?>