<?php
// serengeti/debug_sms.php
require_once '../smart_recommendation/config.php';
require_once '../smart_recommendation/functions.php';
session_start();

global $pdo;

echo "<h2>🔍 Debug SMS Data</h2>";

// Check if user is logged in and is park staff
if (!isset($_SESSION['user_id']) || !isParkStaff($_SESSION['user_id'])) {
    echo "❌ Please login as park staff first.<br>";
    echo "<a href='staff_login.php'>Go to Login</a>";
    exit;
}

// Get all active visitors with their data
$stmt = $pdo->prepare("
    SELECT DISTINCT u.id, u.fullname, u.email, u.phone
    FROM park_visitors pv
    JOIN users u ON pv.user_id = u.id
    WHERE pv.is_active = 1 AND pv.opted_out = 0
");
$stmt->execute();
$visitors = $stmt->fetchAll();

echo "<h3>Visitors Found:</h3>";
if (count($visitors) > 0) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Full Name</th><th>Email</th><th>Phone</th></tr>";
    foreach ($visitors as $v) {
        echo "<tr>";
        echo "<td>" . $v['id'] . "</td>";
        echo "<td><strong>" . htmlspecialchars($v['fullname']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($v['email']) . "</td>";
        echo "<td>" . htmlspecialchars($v['phone']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No active visitors found!<br>";
}

echo "<br>";

// Simulate SMS message
echo "<h3>Test SMS Message Format:</h3>";
foreach ($visitors as $visitor) {
    $name = $visitor['fullname'] ?? 'Visitor';
    $smsMessage = "📢 Test Announcement\n\nDear {$name},\n\nThis is a test message.\n\nSerengeti National Park Team";
    echo "<pre>" . htmlspecialchars($smsMessage) . "</pre>";
    echo "<hr>";
}
?>