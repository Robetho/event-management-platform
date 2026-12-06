<?php
// ============================================================
// HELPERS - Functions za kawaida
// ============================================================

function tzs($kiasi) {
    return number_format((float)$kiasi, 0, '.', ',') . ' TZS';
}

function fmt($kiasi) {
    return number_format((float)$kiasi, 0, '.', ',');
}

function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function rekodi_transaction($pdo, $aina, $kiasi, $maelezo = null, $float_jina = null) {
    $stmt = $pdo->prepare("
        INSERT INTO transactions (aina, float_jina, kiasi, maelezo, user_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $aina,
        $float_jina,
        $kiasi,
        $maelezo,
        $_SESSION['user_id']
    ]);
}

function get_cash($pdo) {
    $stmt = $pdo->query("SELECT salio FROM cash_state WHERE id = 1");
    $row = $stmt->fetch();
    return $row ? (float)$row['salio'] : 0;
}

function set_cash($pdo, $kiasi) {
    $stmt = $pdo->prepare("UPDATE cash_state SET salio = ? WHERE id = 1");
    $stmt->execute([$kiasi]);
}

function get_floats($pdo) {
    $stmt = $pdo->query("SELECT * FROM floats ORDER BY kundi, jina");
    return $stmt->fetchAll();
}

function get_jumla_float($pdo) {
    $stmt = $pdo->query("SELECT COALESCE(SUM(salio), 0) AS jumla FROM floats");
    $row = $stmt->fetch();
    return (float)$row['jumla'];
}