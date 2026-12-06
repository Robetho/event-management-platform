<?php
require_once "config.php";
require_login();

// ✅ SECURE CHECK: Only allow Admin (Case-Insensitive)
if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    // If a normal staff member tries to open this page, kick them back to dashboard
    header("Location: index.php");
    exit;
}

$msg = "";
$msg_type = "success";

// ============ ADD NEW USER ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_user") {
    verify_csrf();
    
    $username  = trim($_POST["username"] ?? '');
    $full_name = safe_text($_POST["full_name"] ?? '', 100);
    $password  = $_POST["password"] ?? '';
    $role      = ($_POST["role"] ?? 'staff') === 'admin' ? 'admin' : 'staff';

    if (empty($username) || empty($full_name) || empty($password)) {
        $msg = __t("err_all_fields");
        $msg_type = "danger";
    } elseif (strlen($password) < 6) {
        $msg = __t("err_password_short");
        $msg_type = "danger";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            $msg = __t("err_username_exists");
            $msg_type = "danger";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hash, $full_name, $role]);
            $msg = __t("msg_user_added");
        }
    }
}

// ============ DELETE USER ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "delete_user") {
    verify_csrf();
    $del_id = (int)($_POST["user_id"] ?? 0);
    
    if ($del_id === (int)$_SESSION['user_id']) {
        $msg = __t("err_cannot_delete_self");
        $msg_type = "danger";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$del_id]);
        $msg = __t("msg_user_deleted");
    }
}

// ============ FETCH USERS ============
$users = $pdo->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("users_title") ?> — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("users_title") ?></h1>
    <div class="lang-switch">
      <a href="?lang=sw" class="<?= $lang == 'sw' ? 'active' : '' ?>">SW</a>
      <a href="?lang=en" class="<?= $lang == 'en' ? 'active' : '' ?>">EN</a>
    </div>
  </header>

  <?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>">
      <i class="bi bi-<?= $msg_type === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>

  <!-- ADD USER FORM -->
  <div class="card">
    <div class="card-header">
      <i class="bi bi-person-plus"></i> <?= __t("add_new_user") ?>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="add_user">
      
      <div class="form-row">
        <div class="form-group">
          <label><?= __t("full_name") ?></label>
          <input type="text" name="full_name" required placeholder="Mf. Margreth Joseph">
        </div>
        <div class="form-group">
          <label><?= __t("username") ?></label>
          <input type="text" name="username" required placeholder="Mf. margreth">
        </div>
        <div class="form-group">
          <label><?= __t("password") ?></label>
          <input type="password" name="password" required placeholder="Min. 6 chars">
        </div>
        <div class="form-group">
          <label><?= __t("role") ?></label>
          <select name="role">
            <option value="staff"><?= __t("role_staff") ?></option>
            <option value="admin"><?= __t("role_admin") ?></option>
          </select>
        </div>
        <div class="form-group" style="flex: 0 0 auto;">
          <button type="submit" class="btn btn-primary" style="height: 42px;">
            <i class="bi bi-plus-lg"></i> <?= __t("btn_add_user") ?>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- USERS LIST -->
  <div class="card">
    <div class="card-header">
      <i class="bi bi-people"></i> <?= __t("users_title") ?>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= __t("full_name") ?></th>
            <th><?= __t("username") ?></th>
            <th><?= __t("role") ?></th>
            <th><?= __t("joined_date") ?></th>
            <th class="td-right"><?= __t("actions") ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><b><?= htmlspecialchars($u['full_name']) ?></b></td>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td>
                <?php if (strtolower($u['role']) === 'admin'): ?>
                  <span class="badge badge-primary"><?= __t("role_admin") ?></span>
                <?php else: ?>
                  <span class="badge"><?= __t("role_staff") ?></span>
                <?php endif; ?>
              </td>
              <td><?= date("d/m/Y", strtotime($u['created_at'] ?? 'now')) ?></td>
              <td class="td-right">
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('<?= __t("confirm_delete_user") ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="delete_user">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn-mini btn-mini-del" title="<?= __t("btn_delete_user") ?>">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                <?php else: ?>
                  <span style="font-size:12px; color:var(--text-muted);">(<?= __t("you") ?>)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

</body>
</html>