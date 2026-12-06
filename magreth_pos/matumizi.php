<?php
require_once "config.php";
require_login();

$msg = "";
$msg_type = "success";
$user = current_user();

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_expense") {
    verify_csrf(); // SECURITY CHECK ADDED
    
    $title = safe_text($_POST["title"] ?? '', 100);
    $amount = floatval($_POST["amount"]);
    $notes = safe_text($_POST["notes"] ?? '', 255);
    $source = $_POST["source"] ?? "cash"; // 'cash' au 'acc_X'
    $acc_id = 0;

    if (!empty($title) && $amount > 0) {
        $pdo->beginTransaction();
        try {
            if ($source === "cash") {
                // ===== MATUMIZI KUTOKA CASH IN HAND =====
                $vault = $pdo->query("SELECT cash_in_hand FROM cash_vault WHERE id = 1 FOR UPDATE")->fetch();
                if ($vault["cash_in_hand"] < $amount) {
                    throw new Exception("Huna Cash ya kutosha mkononi kulipia matumizi haya!");
                }
                $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand - ? WHERE id = 1")->execute([$amount]);

            } elseif (strpos($source, 'acc_') === 0) {
                // ===== MATUMIZI KUTOKA FLOAT YA ACCOUNT =====
                $acc_id = intval(str_replace('acc_', '', $source));
                $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ? FOR UPDATE");
                $stmt->execute([$acc_id]);
                $acc = $stmt->fetch();
                
                if (!$acc) throw new Exception("Akaunti haipo!");
                if ($acc["current_float"] < $amount) {
                    throw new Exception("Huna float ya kutosha kwenye {$acc["name"]}!");
                }
                $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$amount, $acc_id]);

                // Log kwenye wakala_transactions kama 'withdraw' (matumizi ya float)
                $stmt = $pdo->prepare("INSERT INTO wakala_transactions (account_id, tx_type, amount, description, user_id, ip_address) VALUES (?, 'withdraw', ?, ?, ?, ?)");
                $stmt->execute([$acc_id, $amount, "Matumizi: " . $title . ($notes ? " - " . $notes : ""), $user['id'], client_ip()]);
            } else {
                throw new Exception("Chagua chanzo sahihi!");
            }

            // Insert kwenye expenses
            $stmt = $pdo->prepare("INSERT INTO expenses (title, amount, notes, source, account_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $amount, $notes, $source, $acc_id ?: null]);

            $pdo->commit();
            
            if ($source === "cash") {
                $msg = "Matumizi ya TZS " . number_format($amount) . " yamekatwa kwenye Cash in Hand!";
            } else {
                $msg = "Matumizi ya TZS " . number_format($amount) . " yamekatwa kwenye float ya account!";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage();
            $msg_type = "danger";
        }
    } else {
        $msg = "Weka sababu na kiasi sahihi!";
        $msg_type = "danger";
    }
}

// ============ FETCH DATA ============
$cash_in_hand = $pdo->query("SELECT cash_in_hand FROM cash_vault WHERE id = 1")->fetchColumn();

$accounts = $pdo->query("SELECT * FROM wakala_accounts ORDER BY category, id")->fetchAll();

$expenses = $pdo->query("
    SELECT e.*, a.name as acc_name 
    FROM expenses e
    LEFT JOIN wakala_accounts a ON e.account_id = a.id
    ORDER BY e.id DESC LIMIT 20
")->fetchAll();

// ============ STATS ============
$today = date("Y-m-d");
$month = date("Y-m");

$stats = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN amount ELSE 0 END), 0) as today_total,
        COALESCE(SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = ? THEN amount ELSE 0 END), 0) as month_total
    FROM expenses
");
$stats->execute([$today, $month]);
$exp_stats = $stats->fetch();

$total_all = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();

// Breakdown kwa chanzo
$cash_exp = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE source = 'cash' OR source IS NULL")->fetchColumn();
$float_exp = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE source LIKE 'acc_%'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("expenses") ?> — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("expenses") ?></h1>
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

  <!-- STATS -->
  <div class="summary-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-calendar-day"></i></div>
      <div class="sum-label">Matumizi ya Leo</div>
      <div class="sum-value">TZS <?= number_format($exp_stats["today_total"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-calendar-month"></i></div>
      <div class="sum-label">Matumizi ya Mwezi</div>
      <div class="sum-value">TZS <?= number_format($exp_stats["month_total"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-cash-coin"></i></div>
      <div class="sum-label">Kutoka Cash</div>
      <div class="sum-value">TZS <?= number_format($cash_exp, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-phone"></i></div>
      <div class="sum-label">Kutoka Float</div>
      <div class="sum-value">TZS <?= number_format($float_exp, 0) ?></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:16px" class="exp-grid">
    <!-- FORM -->
    <div class="card">
      <div class="card-header"><i class="bi bi-dash-circle"></i> Rekodi Matumizi</div>
      <form method="POST">
        <?= csrf_field() ?> <!-- SECURITY TOKEN ADDED -->
        <input type="hidden" name="action_type" value="add_expense">
        
        <div class="form-group" style="margin-bottom:12px">
          <label>Aina ya Matumizi</label>
          <input type="text" name="title" placeholder="Mf. Chakula, Umeme, Usafiri" required autofocus>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label><?= __t("amount") ?></label>
          <input type="number" step="100" name="amount" placeholder="20000" required>
        </div>

        <!-- CHANZO CHA MATUMIZI -->
        <div class="form-group" style="margin-bottom:12px">
          <label>Chanzo cha Fedha</label>
          <select name="source" id="sourceSelect" required onchange="toggleSourceInfo()">
            <optgroup label="💵 Cash">
              <option value="cash">
                Cash in Hand (TZS <?= number_format($cash_in_hand, 0) ?>)
              </option>
            </optgroup>
            <?php if (!empty($accounts)): ?>
            <optgroup label="📱 Float ya Akaunti">
              <?php foreach ($accounts as $acc): ?>
                <option value="acc_<?= $acc['id'] ?>">
                  <?= htmlspecialchars($acc['name']) ?> 
                  (TZS <?= number_format($acc['current_float'], 0) ?>)
                </option>
              <?php endforeach; ?>
            </optgroup>
            <?php endif; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label>Maelezo <span style="color:var(--text-muted)">(hiari)</span></label>
          <input type="text" name="notes" placeholder="Maelezo ya ziada">
        </div>

        <div id="sourceInfo" style="padding:10px 12px;background:var(--accent-soft);border-radius:8px;font-size:12.5px;color:var(--accent);margin-bottom:12px">
          <i class="bi bi-info-circle"></i>
          <span id="sourceText">Fedha zitakatwa kwenye Cash in Hand</span>
        </div>

        <button type="submit" class="btn btn-danger btn-block">
          <i class="bi bi-dash-circle"></i> Rekodi Matumizi
        </button>
      </form>
    </div>

    <!-- LIST -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-journal-text"></i> Historia ya Matumizi
        <span class="count" style="margin-left:auto"><?= count($expenses) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tarehe</th>
              <th>Sababu</th>
              <th>Chanzo</th>
              <th class="td-right">Kiasi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($expenses)): ?>
              <tr><td colspan="4" class="empty">Hakuna matumizi bado.</td></tr>
            <?php else: foreach ($expenses as $exp): ?>
              <tr>
                <td><?= date("d/m/Y H:i", strtotime($exp["created_at"])) ?></td>
                <td>
                  <b><?= htmlspecialchars($exp["title"]) ?></b>
                  <?php if (!empty($exp["notes"])): ?>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px">
                      <?= htmlspecialchars($exp["notes"]) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (($exp["source"] ?? 'cash') === 'cash'): ?>
                    <span class="badge badge-success">💵 Cash</span>
                  <?php elseif (!empty($exp["acc_name"])): ?>
                    <span class="badge badge-primary">📱 <?= htmlspecialchars($exp["acc_name"]) ?></span>
                  <?php else: ?>
                    <span class="badge">Cash</span>
                  <?php endif; ?>
                </td>
                <td class="td-right" style="color:var(--danger);font-weight:700">
                  - TZS <?= number_format($exp["amount"], 0) ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <?php if (!empty($expenses)): 
            $sum_shown = array_sum(array_column($expenses, "amount"));
          ?>
          <tfoot style="background:var(--border-soft);font-weight:700">
            <tr>
              <td colspan="3">JUMLA (zilizoonyeshwa)</td>
              <td class="td-right" style="color:var(--danger)">TZS <?= number_format($sum_shown, 0) ?></td>
            </tr>
          </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</main>

<script>
function toggleSourceInfo() {
  const source = document.getElementById('sourceSelect').value;
  const text = document.getElementById('sourceText');
  
  if (source === 'cash') {
    text.textContent = 'Fedha zitakatwa kwenye Cash in Hand';
  } else {
    const accName = document.getElementById('sourceSelect').selectedOptions[0].textContent.trim().split('(')[0].trim();
    text.textContent = 'Fedha zitakatwa kwenye float ya ' + accName + ' (itaonekana kama "withdraw" kwenye miamala)';
  }
}
</script>

<style>
@media (max-width: 1024px) {
  .summary-grid { grid-template-columns: repeat(2, 1fr) !important; }
}
@media (max-width: 900px) {
  .exp-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
  .summary-grid { grid-template-columns: 1fr !important; }
}
</style>

</body>
</html>