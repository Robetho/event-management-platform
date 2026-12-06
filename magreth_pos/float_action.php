<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$acc_id = intval($_POST['acc_id'] ?? 0);
$direction = $_POST['direction'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$notes = trim($_POST['notes'] ?? '');

if ($amount <= 0 || !in_array($direction, ['in', 'out']) || $acc_id <= 0) {
    header('Location: index.php?error=invalid');
    exit;
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ?");
    $stmt->execute([$acc_id]);
    $acc = $stmt->fetch();

    if (!$acc) throw new Exception('Akaunti haipo');

    $new_float = $direction === 'in' 
        ? $acc['current_float'] + $amount 
        : $acc['current_float'] - $amount;

    if ($new_float < 0) throw new Exception('Float haitoshi');

    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = ? WHERE id = ?");
    $stmt->execute([$new_float, $acc_id]);

    // Log (kama una table ya transactions)
    try {
        $stmt = $pdo->prepare("INSERT INTO transactions (acc_id, type, amount, notes, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$acc_id, $direction, $amount, $notes]);
    } catch (Exception $e) {
        // Table haipo — puuza
    }

    $pdo->commit();
    header('Location: index.php?success=1');
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: index.php?error=' . urlencode($e->getMessage()));
}
exit;