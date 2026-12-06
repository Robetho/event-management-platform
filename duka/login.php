<?php
require_once 'config.php';
require_once 'helpers.php';

// Kama ameingia tayari, mpeleke dashboard
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Jaza username na password!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND active = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['jina'] = $user['jina_kamili'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = "Username au password si sahihi!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ingia — Magreth Collection</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #ec4899 0%, #a855f7 50%, #6366f1 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    position: relative;
    overflow: hidden;
  }

  /* Mapambo ya background */
  body::before {
    content: '';
    position: absolute;
    width: 500px; height: 500px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    top: -200px; right: -100px;
    animation: float 8s ease-in-out infinite;
  }
  body::after {
    content: '';
    position: absolute;
    width: 400px; height: 400px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
    bottom: -150px; left: -100px;
    animation: float 10s ease-in-out infinite reverse;
  }

  @keyframes float {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-30px) rotate(10deg); }
  }

  .login-card {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    border-radius: 28px;
    padding: 40px 34px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 25px 70px rgba(0,0,0,0.35);
    position: relative;
    z-index: 2;
    animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
  }

  @keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .logo-wrap {
    text-align: center;
    margin-bottom: 26px;
  }

  .logo-circle {
    width: 90px;
    height: 90px;
    margin: 0 auto 16px;
    background: linear-gradient(135deg, #ec4899, #a855f7, #6366f1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    color: #fff;
    box-shadow: 0 12px 30px rgba(168, 85, 247, 0.5);
    animation: pulse 3s ease-in-out infinite;
  }

  @keyframes pulse {
    0%, 100% { box-shadow: 0 12px 30px rgba(168, 85, 247, 0.5); }
    50% { box-shadow: 0 12px 45px rgba(236, 72, 153, 0.7); }
  }

  .brand-name {
    font-size: 24px;
    font-weight: 800;
    background: linear-gradient(135deg, #ec4899, #a855f7, #6366f1);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
  }

  .brand-sub {
    font-size: 13px;
    color: #9ca3af;
    font-weight: 500;
    letter-spacing: 0.3px;
  }

  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 24px 0;
    color: #d1d5db;
    font-size: 12px;
  }
  .divider::before,
  .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, transparent, #e5e7eb, transparent);
  }

  .welcome {
    text-align: center;
    margin-bottom: 22px;
  }
  .welcome h1 {
    font-size: 22px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 4px;
  }
  .welcome p {
    font-size: 13px;
    color: #9ca3af;
  }

  .field {
    margin-bottom: 16px;
    position: relative;
  }

  .field label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: 7px;
    letter-spacing: 0.3px;
    text-transform: uppercase;
  }

  .input-wrap {
    position: relative;
  }

  .input-wrap i.field-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #a855f7;
    font-size: 15px;
    pointer-events: none;
    transition: color 0.2s;
  }

  .input-wrap input {
    width: 100%;
    padding: 14px 16px 14px 46px;
    border: 2px solid #f3e8ff;
    border-radius: 14px;
    font-size: 15px;
    font-family: inherit;
    background: #fdf4ff;
    color: #1f2937;
    transition: all 0.25s;
    font-weight: 500;
  }

  .input-wrap input:focus {
    outline: none;
    border-color: #a855f7;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(168, 85, 247, 0.12);
  }

  .input-wrap input:focus + i.field-icon,
  .input-wrap input:focus ~ i.field-icon {
    color: #ec4899;
  }

  .input-wrap input::placeholder {
    color: #c4b5fd;
    font-weight: 400;
  }

  .toggle-pass {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #a855f7;
    font-size: 15px;
    cursor: pointer;
    padding: 6px;
    border-radius: 8px;
    transition: all 0.2s;
  }
  .toggle-pass:hover { color: #ec4899; background: #fdf4ff; }

  .btn-login {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #ec4899, #a855f7, #6366f1);
    background-size: 200% 200%;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    font-family: inherit;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 10px 25px rgba(168, 85, 247, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 6px;
  }

  .btn-login:hover {
    background-position: 100% 0;
    transform: translateY(-2px);
    box-shadow: 0 15px 35px rgba(168, 85, 247, 0.55);
  }
  .btn-login:active { transform: translateY(0); }

  .msg {
    padding: 13px 16px;
    border-radius: 12px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: shake 0.4s;
  }

  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-6px); }
    75% { transform: translateX(6px); }
  }

  .msg.err {
    background: linear-gradient(135deg, #fef2f2, #ffe4e6);
    color: #be123c;
    border: 1.5px solid #fecdd3;
  }

  .msg i { font-size: 16px; }

  .footer-note {
    text-align: center;
    margin-top: 22px;
    font-size: 12px;
    color: #9ca3af;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }

  .footer-note i { color: #a855f7; }

  @media (max-width: 480px) {
    .login-card { padding: 32px 24px; border-radius: 24px; }
    .brand-name { font-size: 21px; }
    .logo-circle { width: 78px; height: 78px; font-size: 36px; }
    .welcome h1 { font-size: 19px; }
  }
</style>
</head>
<body>

<div class="login-card">

  <div class="logo-wrap">
    <div class="logo-circle">
      <i class="fa-solid fa-crown"></i>
    </div>
    <div class="brand-name">MAGRETHA COLLECTION</div>
    <div class="brand-sub">Duka la Nguo & Uwakala wa Fedha</div>
  </div>

  <div class="divider">KARIBU TENA</div>

  <div class="welcome">
    <h1>Ingia kwenye Mfumo</h1>
    <p>Weka taarifa zako za kuingia</p>
  </div>

  <?php if ($error): ?>
    <div class="msg err">
      <i class="fa-solid fa-circle-exclamation"></i>
      <?= clean($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="field">
      <label>Username</label>
      <div class="input-wrap">
        <i class="fa-solid fa-user field-icon"></i>
        <input type="text" name="username" required autofocus placeholder="mfano: magreth">
      </div>
    </div>

    <div class="field">
      <label>Password</label>
      <div class="input-wrap">
        <i class="fa-solid fa-lock field-icon"></i>
        <input type="password" name="password" id="passwordField" required placeholder="••••••••">
        <button type="button" class="toggle-pass" onclick="togglePassword()">
          <i class="fa-solid fa-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="btn-login">
      <i class="fa-solid fa-right-to-bracket"></i>
      INGIA
    </button>
  </form>

  <div class="footer-note">
    <i class="fa-solid fa-shield-halved"></i>
    Mfumo salama wa Magreth Collection &copy; <?= date('Y') ?>
  </div>

</div>

<script>
function togglePassword() {
  const field = document.getElementById('passwordField');
  const icon = document.getElementById('eyeIcon');
  if (field.type === 'password') {
    field.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    field.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
}
</script>

</body>
</html>