<?php
require_once 'config.php';

$username = 'admin';
$new_password = 'admin123';

$hash = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->execute([$hash, $username]);

if ($stmt->rowCount() > 0) {
    echo "<div style='font-family:system-ui;padding:40px;max-width:600px;margin:40px auto;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.05)'>";
    echo "<h2 style='color:#16a34a;margin-bottom:20px'>✅ Password imerudishwa!</h2>";
    echo "<p style='font-size:15px;margin-bottom:10px'><b>Username:</b> <code style='background:#f3f4f6;padding:3px 8px;border-radius:4px'>admin</code></p>";
    echo "<p style='font-size:15px;margin-bottom:20px'><b>Password:</b> <code style='background:#f3f4f6;padding:3px 8px;border-radius:4px'>admin123</code></p>";
    echo "<p style='color:#dc2626;font-weight:600;margin-bottom:20px'>⚠️ FUTA file hii baada ya kutumia!</p>";
    echo "<a href='login.php' style='display:inline-block;background:#2563eb;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:600'>→ Nenda Login</a>";
    echo "</div>";
} else {
    echo "❌ User 'admin' haipo!";
}