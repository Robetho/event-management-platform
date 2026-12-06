<?php
require_once 'config.php';

$username = 'admin';
$password = 'admin123';
$full_name = 'Magretha';
$role = 'Manager';

// Angalia kama user yupo tayari
$check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$check->execute([$username]);

if ($check->fetch()) {
    echo "User 'admin' tayari yupo!<br>";
    echo "Unaweza kubadilisha password kwa kubadilisha code hii.";
} else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $hash, $full_name, $role]);
    
    echo "✅ User ameundwa!<br><br>";
    echo "<b>Username:</b> admin<br>";
    echo "<b>Password:</b> admin123<br><br>";
    echo "⚠️ <b>FUTA file hii</b> baada ya kutumia!";
}