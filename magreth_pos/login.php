<?php
require_once "config.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$success_msg = "";
$remaining_seconds = 0;
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

// ===== CHECK LOCKOUT =====
function getLockout($pdo, $ip) {
    $stmt = $pdo->prepare("SELECT attempts, lockout_until FROM login_attempts WHERE ip = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch();

    if ($row && $row['lockout_until']) {
        $until = strtotime($row['lockout_until']);
        $remaining = $until - time();
        if ($remaining > 0) {
            return $remaining;
        } else {
            $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([$ip]);
        }
    }
    return 0;
}

// ===== RECORD FAIL =====
function recordFail($pdo, $ip) {
    $stmt = $pdo->prepare("SELECT attempts FROM login_attempts WHERE ip = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch();
    $att = $row ? (int)$row['attempts'] + 1 : 1;

    $lockout_until = null;
    if ($att >= 5) {
        $lockout_until = date('Y-m-d H:i:s', time() + 15 * 60);
    }

    if ($row) {
        $stmt = $pdo->prepare("UPDATE login_attempts SET attempts = ?, lockout_until = ? WHERE ip = ?");
        $stmt->execute([$att, $lockout_until, $ip]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip, attempts, lockout_until) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $att, $lockout_until]);
    }

    return $att;
}

// ===== HANDLE POST (LOGIN) =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'login') {
    $remaining_seconds = getLockout($pdo, $ip);

    if ($remaining_seconds > 0) {
        $mins = ceil($remaining_seconds / 60);
        $error = "Akaunti imefungwa. Jaribu tena baada ya dakika $mins.";
    } else {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if (!empty($username) && !empty($password)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {
                $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([$ip]);
                
                $_SESSION["user_id"]   = $user["id"];
                $_SESSION["username"]  = $user["username"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["role"]      = $user["role"];
                
                // ✅ THE FIX: Force the session to write to the server BEFORE redirecting
                session_write_close();
                
                header("Location: index.php");
                exit;
            } else {
                $att = recordFail($pdo, $ip);
                if ($att >= 5) {
                    $remaining_seconds = getLockout($pdo, $ip);
                    $mins = ceil($remaining_seconds / 60);
                    $error = "Akaunti imefungwa. Jaribu tena baada ya dakika $mins.";
                } else {
                    $left = 4 - $att + 1;
                    $error = __t("login_error") . " (Majaribio $left yaliyobaki)";
                }
            }
        } else {
            $error = "Weka jina la mtumiaji na neno la siri!";
        }
    }
}

// ===== HANDLE POST (CHANGE PASSWORD) =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'change_password') {
    $cp_user = trim($_POST['cp_username'] ?? '');
    $cp_old  = $_POST['cp_old_password'] ?? '';
    $cp_new  = $_POST['cp_new_password'] ?? '';
    $cp_confirm = $_POST['cp_confirm_password'] ?? '';

    if (empty($cp_user) || empty($cp_old) || empty($cp_new) || empty($cp_confirm)) {
        $error = "Tafadhali jaza sehemu zote za kubadilisha neno la siri.";
    } elseif ($cp_new !== $cp_confirm) {
        $error = "Neno la siri jipya na uthibitisho hazifanani.";
    } elseif (strlen($cp_new) < 6) {
        $error = "Neno la siri jipya linahitaji angalau herufi/namba 6.";
    } else {
        $stmt = $pdo->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->execute([$cp_user]);
        $user = $stmt->fetch();

        if ($user && password_verify($cp_old, $user['password'])) {
            $new_hash = password_hash($cp_new, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$new_hash, $user['id']]);
            $success_msg = "Neno la siri limebadilishwa kikamilifu! Sasa unaweza kuingia.";
        } else {
            $error = "Jina la mtumiaji au neno la siri la sasa si sahihi.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || ($_POST['action'] ?? '') === 'change_password') {
    $remaining_seconds = getLockout($pdo, $ip);
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("login_title") ?> — Magreth Collection</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", system-ui, sans-serif;
    
    /* PROFESSIONAL WAKALA/BANK BACKGROUND (No fake photos) */
    background-color: #0f172a; /* Deep dark blue */
    background-image: 
        radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), 
        radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
        radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%);
    background-size: cover;
    background-position: center;
    
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    color: #111;
  }

  .login-box {
    background: #ffffff;
    border-radius: 20px;
    padding: 40px 32px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
    animation: slideUp 0.5s ease-out;
    position: relative;
    overflow: hidden;
  }

  /* Top accent border for that "Bank/Financial" feel */
  .login-box::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 6px;
    background: linear-gradient(90deg, #2563eb, #3b82f6, #60a5fa);
  }

  @keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .login-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 32px; }

  .brand-icon {
    width: 52px; height: 52px;
    background: #eff6ff; color: #2563eb; /* Changed to blue for trust */
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; flex-shrink: 0;
    border: 1px solid #bfdbfe;
  }

  .brand-name { font-size: 16px; font-weight: 700; letter-spacing: 0.3px; color: #0f172a; }
  .brand-sub  { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 2px; }

  .login-title { font-size: 22px; font-weight: 700; letter-spacing: -0.3px; margin-bottom: 6px; color: #0f172a; }
  .login-sub   { font-size: 13.5px; color: #64748b; margin-bottom: 28px; }

  .form-group { margin-bottom: 16px; }
  .form-group label { display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px; }

  .form-group input {
    width: 100%; padding: 12px 14px;
    border: 1px solid #cbd5e1; border-radius: 8px;
    font-size: 14px; font-family: inherit; outline: none;
    transition: all 0.15s; background: #f8fafc; color: #0f172a;
  }

  .form-group input:focus { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px #eff6ff; }
  .form-group input:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }

  .password-wrap { position: relative; }

  .password-toggle {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 16px; padding: 4px;
  }
  .password-toggle:hover { color: #2563eb; }

  .btn-login {
    width: 100%; padding: 14px;
    background: #2563eb; color: #fff; border: none; border-radius: 8px;
    font-size: 14px; font-weight: 600; font-family: inherit; cursor: pointer;
    margin-top: 8px; transition: background 0.15s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
  }
  .btn-login:hover { background: #1d4ed8; }
  .btn-login:disabled { background: #94a3b8; cursor: not-allowed; box-shadow: none; }

  .error {
    background: #fef2f2; color: #dc2626;
    border: 1px solid #fecaca;
    padding: 12px 14px; border-radius: 8px;
    font-size: 13px; margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
  }

  .success {
    background: #f0fdf4; color: #16a34a;
    border: 1px solid #bbf7d0;
    padding: 12px 14px; border-radius: 8px;
    font-size: 13px; margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
  }

  .countdown {
    background: #fef3c7; color: #92400e;
    border: 1px solid #fcd34d;
    padding: 12px 14px; border-radius: 8px;
    font-size: 13px; margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
    font-weight: 600;
  }
  .countdown .time { font-family: monospace; font-size: 15px; }

  .footer-text {
    text-align: center; font-size: 12px; color: #94a3b8;
    margin-top: 24px; padding-top: 20px; border-top: 1px solid #f1f5f9;
  }

  .lang-switch-login { display: flex; gap: 4px; justify-content: center; margin-top: 16px; }
  .lang-switch-login a {
    padding: 5px 12px; font-size: 12px; font-weight: 600; border-radius: 6px;
    color: #64748b; text-decoration: none; border: 1px solid #cbd5e1;
  }
  .lang-switch-login a.active { background: #2563eb; color: #fff; border-color: #2563eb; }

  /* ===== CHANGE PASSWORD UI (MODAL) ===== */
  .cp-link {
    display: block; text-align: center; margin-top: 20px;
    font-size: 13px; color: #2563eb; font-weight: 500;
    text-decoration: none; cursor: pointer;
    transition: color 0.15s;
  }
  .cp-link:hover { color: #1d4ed8; text-decoration: underline; }

  .cp-modal-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(4px);
    z-index: 2000; align-items: center; justify-content: center;
    padding: 16px; animation: fadeIn 0.2s ease;
  }
  .cp-modal-overlay.open { display: flex; }
  
  @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

  .cp-modal {
    background: #fff; border-radius: 16px; width: 100%; max-width: 400px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    animation: slideUp 0.3s ease-out; max-height: 90vh; overflow-y: auto;
  }
  .cp-modal-header {
    padding: 20px; border-bottom: 1px solid #f1f5f9;
    display: flex; justify-content: space-between; align-items: center;
  }
  .cp-modal-header h3 { font-size: 16px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px; }
  .cp-modal-header button { background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer; padding: 4px; }
  .cp-modal-body { padding: 20px; }
  .cp-modal-footer { padding: 16px 20px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 8px; }

  .btn-cancel { background: #f8fafc; border: 1px solid #cbd5e1; color: #334155; padding: 9px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
  .btn-save { background: #2563eb; border: none; color: #fff; padding: 9px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
</style>
</head>
<body>

<div class="login-box">

  <div class="login-brand">
    <div class="brand-icon"><span style="font-size:26px;line-height:1">👑</span></div>
    <div>
      <div class="brand-name">OFFITT COLLECTION</div>
      <div class="brand-sub">DUKA NA WAKALA</div>
    </div>
  </div>

  <h1 class="login-title"><?= __t("login_title") ?></h1>
  <p class="login-sub">Weka taarifa zako ili kuendelea</p>

  <?php if ($remaining_seconds > 0): ?>
    <div class="countdown">
      <i class="bi bi-lock-fill"></i>
      <span>Akaunti imefungwa. Jaribu tena baada ya <span class="time" id="countdown">--:--</span></span>
    </div>
  <?php elseif ($error): ?>
    <div class="error">
      <i class="bi bi-exclamation-triangle"></i>
      <?= htmlspecialchars($error) ?>
    </div>
  <?php elseif ($success_msg): ?>
    <div class="success">
      <i class="bi bi-check-circle"></i>
      <?= htmlspecialchars($success_msg) ?>
    </div>
  <?php endif; ?>

  <!-- LOGIN FORM -->
  <form method="POST" autocomplete="off">
    <input type="hidden" name="action" value="login">
    
    <div class="form-group">
      <label><?= __t("username") ?></label>
      <input type="text" name="username" placeholder="admin" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" <?= $remaining_seconds > 0 ? 'disabled' : '' ?> required autofocus>
    </div>

    <div class="form-group">
      <label><?= __t("password") ?></label>
      <div class="password-wrap">
        <input type="password" name="password" id="passwordField" placeholder="••••••••" <?= $remaining_seconds > 0 ? 'disabled' : '' ?> required>
        <button type="button" class="password-toggle" onclick="togglePassword()">
          <i class="bi bi-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="btn-login" <?= $remaining_seconds > 0 ? 'disabled' : '' ?>>
      <i class="bi bi-box-arrow-in-right"></i> <?= __t("login") ?>
    </button>
  </form>

  <!-- CHANGE PASSWORD TRIGGER -->
  <a class="cp-link" onclick="openCpModal()">
    <i class="bi bi-key"></i> Umesahau neno la siri? / Badilisha
  </a>

  <div class="lang-switch-login">
    <a href="?lang=sw" class="<?= $lang == 'sw' ? 'active' : '' ?>">SW</a>
    <a href="?lang=en" class="<?= $lang == 'en' ? 'active' : '' ?>">EN</a>
  </div>

  <div class="footer-text">
    © <?= date('Y') ?> Magreth Collection
  </div>

</div>

<!-- MODAL: CHANGE PASSWORD -->
<div class="cp-modal-overlay" id="cpModal">
  <div class="cp-modal">
    <form method="POST">
      <input type="hidden" name="action" value="change_password">
      
      <div class="cp-modal-header">
        <h3><i class="bi bi-key" style="color:#2563eb"></i> Badilisha Neno la Siri</h3>
        <button type="button" onclick="closeCpModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      
      <div class="cp-modal-body">
        <div class="form-group">
          <label>Jina la Mtumiaji (Username)</label>
          <input type="text" name="cp_username" placeholder="Mf. admin" required>
        </div>
        <div class="form-group">
          <label>Neno la Siri la Sasa</label>
          <input type="password" name="cp_old_password" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label>Neno la Siri Jipya</label>
          <input type="password" name="cp_new_password" placeholder="Angalau herufi 6" required minlength="6">
        </div>
        <div class="form-group">
          <label>Rudia Neno la Siri Jipya</label>
          <input type="password" name="cp_confirm_password" placeholder="••••••••" required minlength="6">
        </div>
      </div>
      
      <div class="cp-modal-footer">
        <button type="button" class="btn-cancel" onclick="closeCpModal()">Ghairi</button>
        <button type="submit" class="btn-save">Hifadhi</button>
      </div>
    </form>
  </div>
</div>

<script>
function togglePassword() {
  const field = document.getElementById('passwordField');
  const icon = document.getElementById('eyeIcon');
  if (field.disabled) return;
  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    field.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

function openCpModal() {
  document.getElementById('cpModal').classList.add('open');
}
function closeCpModal() {
  document.getElementById('cpModal').classList.remove('open');
}

// Close modal when clicking outside
document.getElementById('cpModal').addEventListener('click', function(e) {
  if (e.target === this) closeCpModal();
});

<?php if ($remaining_seconds > 0): ?>
(function() {
  let remaining = <?= (int)$remaining_seconds ?>;
  const el = document.getElementById('countdown');
  function tick() {
    if (remaining <= 0) {
      el.textContent = '00:00';
      window.location.href = 'login.php';
      return;
    }
    const m = Math.floor(remaining / 60);
    const s = remaining % 60;
    el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    remaining--;
  }
  tick();
  setInterval(tick, 1000);
})();
<?php endif; ?>
</script>

</body>
</html>