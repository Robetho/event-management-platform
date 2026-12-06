<?php
require_once "config.php";
require_login();

$msg = "";
$msg_type = "success";
$user = current_user();

// ============ RECORD COMMISSION ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "record_commission") {
    verify_csrf(); // ✅ Security Token Check

    $acc_id = (int)($_POST["account_id"] ?? 0);
    $amount = floatval($_POST["amount"] ?? 0);
    $month  = $_POST["month"] ?? '';
    $notes  = safe_text($_POST["notes"] ?? '', 255);

    if ($acc_id > 0 && $amount > 0 && !empty($month)) {
        $pdo->beginTransaction();
        try {
            // Angalia kama kamisheni ya mwezi huu ipo tayari
            $check = $pdo->prepare("SELECT id FROM commissions WHERE account_id = ? AND month = ?");
            $check->execute([$acc_id, $month]);
            
            if ($check->fetch()) {
                throw new Exception("Kamisheni ya mwezi huu kwa akaunti hii imerekodiwa tayari!");
            }

            $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ?");
            $stmt->execute([$acc_id]);
            $acc = $stmt->fetch();
            if (!$acc) throw new Exception("Akaunti haipo!");
            
            // Zuia Lipa Namba
            if ($acc["category"] === "lipa_namba") {
                throw new Exception("Lipa Namba haipati kamisheni!");
            }

            // Ongeza kwenye float
            $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")
                ->execute([$amount, $acc_id]);

            // Rekodi kwenye commissions
            $stmt = $pdo->prepare("INSERT INTO commissions (account_id, amount, month, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([$acc_id, $amount, $month, $notes]);

            // Log kwenye wakala_transactions
            $desc = "Kamisheni ya " . date("F Y", strtotime($month . "-01")) . ($notes ? " - " . $notes : "");
            $stmt = $pdo->prepare("INSERT INTO wakala_transactions (account_id, tx_type, amount, description, user_id, ip_address) VALUES (?, 'commission', ?, ?, ?, ?)");
            $stmt->execute([$acc_id, $amount, $desc, $user['id'], client_ip()]);

            $pdo->commit();
            $msg = "Kamisheni ya TZS " . number_format($amount) . " imeongezwa kwenye float ya " . $acc['name'] . "!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage();
            $msg_type = "danger";
        }
    } else {
        $msg = "Chagua akaunti, mwezi, na weka kiasi sahihi!";
        $msg_type = "danger";
    }
}

// ============ DELETE COMMISSION ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "delete_commission") {
    verify_csrf(); // ✅ Security Token Check

    $id = (int)($_POST["id"] ?? 0);
    
    if ($id > 0) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM commissions WHERE id = ?");
            $stmt->execute([$id]);
            $c = $stmt->fetch();
            
            if (!$c) throw new Exception("Kamisheni haipo!");

            // Toa kwenye float
            $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")
                ->execute([$c['amount'], $c['account_id']]);
            
            // Futa kwenye wakala_transactions
            $pdo->prepare("DELETE FROM wakala_transactions WHERE account_id = ? AND tx_type = 'commission' AND amount = ?")
                ->execute([$c['account_id'], $c['amount']]);
            
            // Futa kwenye commissions
            $pdo->prepare("DELETE FROM commissions WHERE id = ?")->execute([$id]);

            $pdo->commit();
            $msg = "Kamisheni imefutwa na float imepunguzwa!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage();
            $msg_type = "danger";
        }
    }
}

// ============ FETCH: ACCOUNTS ZENYE KAMISHENI TU ============
$accounts = $pdo->query("
    SELECT * FROM wakala_accounts 
    WHERE category IN ('mobile', 'bank')
    ORDER BY category, id
")->fetchAll();

$commissions = $pdo->query("
    SELECT c.*, a.name as acc_name, a.category 
    FROM commissions c
    JOIN wakala_accounts a ON c.account_id = a.id
    ORDER BY c.month DESC, c.id DESC
    LIMIT 30
")->fetchAll();

$total_commission = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM commissions")->fetchColumn();
$this_month = date("Y-m");
$this_month_commission = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM commissions WHERE month = ?");
$this_month_commission->execute([$this_month]);
$this_month_commission = $this_month_commission->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kamisheni — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title">Kamisheni</h1>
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

  <!-- INFO -->
  <div style="padding:12px 16px;background:var(--success-soft);border:1px solid #bbf7d0;border-radius:10px;margin-bottom:20px;display:flex;align-items:start;gap:10px;font-size:13px;color:var(--success)">
    <i class="bi bi-info-circle" style="font-size:16px;flex-shrink:0;margin-top:1px"></i>
    <div>
      <b>Kamisheni inaongezwa kwenye float</b> — inatolewa mwisho wa mwezi kwa <b>Mobile Money</b> na <b>Bank</b> pekee. 
      <b>Lipa Namba haipati kamisheni.</b>
    </div>
  </div>

  <!-- STATS -->
  <div class="summary-grid summary-grid-2">
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
      <div class="sum-label">Jumla ya Kamisheni Zote</div>
      <div class="sum-value">TZS <?= number_format($total_commission, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-calendar-month"></i></div>
      <div class="sum-label">Kamisheni ya Mwezi Huu</div>
      <div class="sum-value">TZS <?= number_format($this_month_commission, 0) ?></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:16px" class="comm-grid">
    <!-- FORM -->
    <div class="card">
      <div class="card-header"><i class="bi bi-plus-circle"></i> Rekodi Kamisheni</div>
      <form method="POST">
        <?= csrf_field() ?> <!-- SECURITY TOKEN ADDED -->
        <input type="hidden" name="action_type" value="record_commission">

        <div class="form-group" style="margin-bottom:12px">
          <label>Akaunti (Mobile Money / Bank)</label>
          <select name="account_id" required>
            <option value="">-- Chagua --</option>
            <?php if (!empty($accounts)): ?>
              <?php 
              $current_cat = '';
              foreach ($accounts as $acc): 
                if ($current_cat !== $acc['category']):
                  if ($current_cat !== '') echo '</optgroup>';
                  $cat_label = $acc['category'] === 'mobile' ? '📱 Mobile Money' : '🏦 Bank';
                  echo '<optgroup label="' . $cat_label . '">';
                  $current_cat = $acc['category'];
                endif;
              ?>
                <option value="<?= $acc['id'] ?>">
                  <?= htmlspecialchars($acc['name']) ?> 
                  (Float: TZS <?= number_format($acc['current_float'], 0) ?>)
                </option>
              <?php endforeach; ?>
              </optgroup>
            <?php endif; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label>Mwezi</label>
          <input type="month" name="month" value="<?= date('Y-m') ?>" required>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label>Kiasi cha Kamisheni (TZS)</label>
          <input type="number" step="100" name="amount" placeholder="50000" required>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label>Maelezo <span style="color:var(--text-muted)">(hiari)</span></label>
          <input type="text" name="notes" placeholder="Mf. Kamisheni ya Oktoba" maxlength="255">
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="bi bi-check-circle"></i> Rekodi Kamisheni
        </button>
      </form>
    </div>

    <!-- LIST -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-list"></i> Kamisheni Zilizorekodiwa
        <span class="count" style="margin-left:auto"><?= count($commissions) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Mwezi</th>
              <th>Akaunti</th>
              <th class="td-right">Kiasi</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($commissions)): ?>
              <tr><td colspan="4" class="empty">Hakuna kamisheni bado.</td></tr>
            <?php else: foreach ($commissions as $c): ?>
              <tr>
                <td><b><?= date("M Y", strtotime($c["month"] . "-01")) ?></b></td>
                <td>
                  <span class="badge badge-primary"><?= htmlspecialchars($c["acc_name"]) ?></span>
                  <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
                    <?= strtoupper($c["category"]) ?>
                  </div>
                </td>
                <td class="td-right" style="color:var(--success);font-weight:700">
                  + TZS <?= number_format($c["amount"], 0) ?>
                </td>
                <td>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Kufuta kamisheni hii? Float itapunguzwa.')">
                    <?= csrf_field() ?> <!-- SECURITY TOKEN ADDED -->
                    <input type="hidden" name="action_type" value="delete_commission">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" style="background:none;border:none;color:var(--danger);cursor:pointer;padding:4px;font-size:14px" title="Futa">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<style>
@media (max-width: 900px) {
  .comm-grid { grid-template-columns: 1fr !important; }
}
</style>

</body>
</html>