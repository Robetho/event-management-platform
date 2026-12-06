<?php
require_once 'config.php';
require_once 'helpers.php';

$message = '';
$done = false;

// Angalia kama tayari kuna user
$stmt = $pdo->query("SELECT COUNT(*) AS idadi FROM users");
$row = $stmt->fetch();
$kuna_user = $row['idadi'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$kuna_user) {
    $username = trim($_POST['username'] ?? '');
    $jina = trim($_POST['jina'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($username === '' || $jina === '' || $password === '') {
        $message = "Jaza sehemu zote!";
    } elseif (strlen($password) < 6) {
        $message = "Password iwe na herufi 6 au zaidi!";
    } elseif ($password !== $password2) {
        $message = "Password hazifanani!";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password_hash, jina_kamili, role)
            VALUES (?, ?, ?, 'admin')
        ");
        $stmt->execute([$username, $hash, $jina]);
        $done = true;
        $message = "✅ Admin ameundwa kwa mafanikio! Sasa unaweza kuingia.";
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup - <?= SITE_NAME ?></title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    background: linear-gradient(135deg, #1e3a8a, #2563eb);
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
  }
  .card {
    background: #fff; border-radius: 16px; padding: 28px;
    width: 100%; max-width: 420px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
  }
  h1 { margin: 0 0 6px; font-size: 22px; color: #1e3a8a; }
  p.sub { margin: 0 0 20px; color: #6b7280; font-size: 14px; }
  label { display: block; font-size: 13px; color: #374151; margin-bottom: 5px; font-weight: 600; }
  input {
    width: 100%; padding: 11px 13px; border: 1.5px solid #d1d5db;
    border-radius: 9px; font-size: 15px; margin-bottom: 14px;
  }
  input:focus { outline: none; border-color: #2563eb; }
  button {
    width: 100%; padding: 13px; border: none; border-radius: 9px;
    background: #2563eb; color: #fff; font-size: 15px; font-weight: 700;
    cursor: pointer;
  }
  button:hover { background: #1e40af; }
  .msg {
    padding: 12px; border-radius: 9px; margin-bottom: 16px;
    font-size: 14px; font-weight: 600;
  }
  .msg.err { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
  .msg.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
  .link { text-align: center; margin-top: 16px; }
  .link a { color: #2563eb; text-decoration: none; font-weight: 600; }
</style>
</head>
<body>
<div class="card">
  <h1>🛠️ Setup ya Kwanza</h1>
  <p class="sub">Unda akaunti ya mwenye duka (admin)</p>

  <?php if ($kuna_user): ?>
    <div class="msg ok">
      Tayari kuna mtumiaji kwenye mfumo. Setup imekamilika.
    </div>
    <div class="link">
      <a href="login.php">➡️ Nenda kwenye Login</a>
    </div>
  <?php elseif ($done): ?>
    <div class="msg ok"><?= $message ?></div>
    <div class="link">
      <a href="login.php">➡️ Nenda kwenye Login</a>
    </div>
  <?php else: ?>
    <?php if ($message): ?>
      <div class="msg err"><?= clean($message) ?></div>
    <?php endif; ?>
    <form method="POST">
      <label>Jina la Mtumiaji (username)</label>
      <input type="text" name="username" required autocomplete="off" placeholder="mfano: admin">

      <label>Jina Kamili</label>
      <input type="text" name="jina" required autocomplete="off" placeholder="mfano: Amina Juma">

      <label>Password</label>
      <input type="password" name="password" required minlength="6" placeholder="Herufi 6+">

      <label>Rudia Password</label>
      <input type="password" name="password2" required minlength="6" placeholder="Rudia password">

      <button type="submit">Unda Admin</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>