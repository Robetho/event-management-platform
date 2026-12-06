<?php
// ============================================================
// TEMPORARY BYPASS TO FIX REDIRECT LOOP ON LOCALHOST
// ============================================================
if (isset($_GET['kill_loop'])) {
    session_start();
    session_unset();
    session_destroy();
    die("<h1>Session Cleared!</h1><p><a href='login.php'>Click here to log in</a></p>");
}

require_once "config.php";
require_login();

$msg = "";
$msg_type = "success";
$user = current_user();

// ============ ADD CAPITAL (SECURED) ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_capital") {
    
    // ✅ 1. CSRF CHECK
    verify_csrf();
    
    // ✅ 2. INPUT VALIDATION
    $destination = trim($_POST["destination"] ?? '');
    $amount      = floatval($_POST["amount"] ?? 0);
    $notes       = safe_text($_POST["notes"] ?? '', 500);
    
    // Validate amount
    if ($amount <= 0) {
        $msg = __t("err_invalid_amount");
        $msg_type = "danger";
    } elseif ($amount > 1000000000) { // max 1 billion TZS
        $msg = __t("err_amount_too_big");
        $msg_type = "danger";
    } elseif (empty($destination)) {
        $msg = __t("err_invalid_dest");
        $msg_type = "danger";
    } else {
        // ✅ 3. VALIDATE DESTINATION
        $valid_dest = false;
        $acc_id = null;
        
        if ($destination === 'cash_in_hand') {
            $valid_dest = true;
        } elseif (preg_match('/^acc_(\d+)$/', $destination, $m)) {
            $acc_id = (int)$m[1];
            $check = $pdo->prepare("SELECT id FROM wakala_accounts WHERE id = ?");
            $check->execute([$acc_id]);
            if ($check->fetch()) $valid_dest = true;
        }
        
        if (!$valid_dest) {
            $msg = __t("err_invalid_dest");
            $msg_type = "danger";
        } else {
            // ✅ 4. TRANSACTION
            $pdo->beginTransaction();
            try {
                if ($destination === 'cash_in_hand') {
                    // Prepared statement
                    $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1");
                    $stmt->execute([$amount]);
                    
                    // Insert log NA user_id + IP
                    $stmt = $pdo->prepare("INSERT INTO capital_logs 
                        (destination, amount, notes, user_id, ip_address) 
                        VALUES ('cash_in_hand', ?, ?, ?, ?)");
                    $stmt->execute([
                        $amount, 
                        $notes, 
                        $user['id'], 
                        client_ip()
                    ]);
                    
                    $msg = __t2("msg_capital_success", [
                        ":amount" => number_format($amount),
                        ":dest"   => __t("cash_in_hand_full")
                    ]);
                    
                } else {
                    // Fetch account name
                    $stmt = $pdo->prepare("SELECT name FROM wakala_accounts WHERE id = ?");
                    $stmt->execute([$acc_id]);
                    $acc = $stmt->fetch();
                    
                    // Update float
                    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?");
                    $stmt->execute([$amount, $acc_id]);
                    
                    // Insert log
                    $stmt = $pdo->prepare("INSERT INTO capital_logs 
                        (destination, account_id, amount, notes, user_id, ip_address) 
                        VALUES ('wakala_float', ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $acc_id, 
                        $amount, 
                        $notes, 
                        $user['id'], 
                        client_ip()
                    ]);
                    
                    $msg = __t2("msg_capital_success", [
                        ":amount" => number_format($amount),
                        ":dest"   => $acc['name']
                    ]);
                }
                
                $pdo->commit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Add Capital Error: " . $e->getMessage());
                $msg = __t("err_generic");
                $msg_type = "danger";
            }
        }
    }
}

// ============ SET ACCOUNT BALANCE (EDIT) ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "set_balance") {
    verify_csrf();
    $acc_id = (int)($_POST["account_id"] ?? 0);
    $new_balance = floatval($_POST["new_balance"] ?? -1);

    if ($acc_id > 0 && $new_balance >= 0) {
        $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = ? WHERE id = ?");
        $stmt->execute([$new_balance, $acc_id]);
        $msg = "Balance updated successfully.";
    } else {
        $msg = "Invalid amount or account.";
        $msg_type = "danger";
    }
}

// ============ SET CASH BALANCE (EDIT PESA MKONONI) ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "set_cash_balance") {
    verify_csrf();
    $new_balance = floatval($_POST["new_balance"] ?? -1);

    if ($new_balance >= 0) {
        $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = ? WHERE id = 1");
        $stmt->execute([$new_balance]);
        $msg = "Pesa Mkononi set to TZS " . number_format($new_balance, 0);
    } else {
        $msg = "Invalid amount.";
        $msg_type = "danger";
    }
}

// ============ DELETE ACCOUNT ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "delete_account") {
    verify_csrf();
    $acc_id = (int)($_POST["account_id"] ?? 0);

    if ($acc_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM wakala_accounts WHERE id = ?");
        $stmt->execute([$acc_id]);
        $msg = "Account deleted successfully.";
    } else {
        $msg = "Invalid account.";
        $msg_type = "danger";
    }
}

// ============ RESET CASH ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "reset_cash") {
    verify_csrf();
    $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = 0 WHERE id = 1");
    $stmt->execute();
    $msg = "Pesa Mkononi reset to TZS 0.";
}

// ============ FETCH DATA ============
$vault = $pdo->query("SELECT cash_in_hand FROM cash_vault WHERE id = 1")->fetch();
$cash_in_hand = $vault["cash_in_hand"] ?? 0;

$accounts = $pdo->query("SELECT * FROM wakala_accounts ORDER BY category ASC, id ASC")->fetchAll();

$total_float = 0;
$mitandao = []; $lipa = []; $benki = [];
foreach ($accounts as $acc) {
    $total_float += $acc["current_float"];
    if ($acc["category"] === "mobile") $mitandao[] = $acc;
    elseif ($acc["category"] === "lipa_namba") $lipa[] = $acc;
    else $benki[] = $acc;
}
$grand_total = $cash_in_hand + $total_float;

// ============ CAPITAL HISTORY ============
$capital_history = $pdo->query("
    SELECT c.*, a.name as acc_name, u.full_name as user_name
    FROM capital_logs c
    LEFT JOIN wakala_accounts a ON c.account_id = a.id
    LEFT JOIN users u ON c.user_id = u.id
    ORDER BY c.id DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("dashboard") ?> — Margreth POS</title>
<style>
/* ===== CUSTOM DROPDOWN STYLES ===== */
.custom-select-wrapper {
  position: relative;
  user-select: none;
}
.custom-select-trigger {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 15px;
  font-size: 15px;
  border: 1px solid #ccc;
  border-radius: 8px;
  background: #fff;
  cursor: pointer;
}
.custom-select-trigger i {
  transition: transform 0.2s;
}
.custom-select-wrapper.open .custom-select-trigger i {
  transform: rotate(180deg);
}
.custom-options {
  position: absolute;
  display: none;
  top: 100%;
  left: 0;
  right: 0;
  background: #fff;
  border: 1px solid #ccc;
  border-radius: 8px;
  margin-top: 5px;
  max-height: 280px;
  overflow-y: auto;
  z-index: 100;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.custom-select-wrapper.open .custom-options {
  display: block;
}
.custom-optgroup {
  padding: 8px 15px;
  font-size: 12px;
  font-weight: bold;
  color: #666;
  background: #f8f9fa;
  border-bottom: 1px solid #eee;
}
.custom-option {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 15px;
  cursor: pointer;
  border-bottom: 1px solid #f1f1f1;
  transition: background 0.15s;
}
.custom-option:hover {
  background: #f0f8ff;
}
.opt-label {
  flex: 1;
  font-size: 14px;
  line-height: 1.2;
}
.opt-actions {
  display: flex;
  gap: 6px;
}
.btn-mini {
  border: none;
  border-radius: 4px;
  width: 30px;
  height: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  cursor: pointer;
  transition: .15s;
}
.btn-mini-edit { background: #fff3cd; color: #856404; }
.btn-mini-edit:hover { background: #ffe69c; }
.btn-mini-del { background: #f8d7da; color: #721c24; }
.btn-mini-del:hover { background: #f5c2c7; }
</style>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("dashboard") ?></h1>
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

  <!-- GRAND TOTAL -->
  <div class="grand-total">
    <div class="gt-label"><i class="bi bi-safe2"></i> <?= __t("grand_total") ?></div>
    <div class="gt-value">TZS <?= number_format($grand_total, 0) ?></div>
    <div class="gt-sub"><?= __t("grand_total_sub") ?></div>
  </div>

  <!-- SUMMARY -->
  <div class="summary-grid">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-cash-coin"></i></div>
      <div class="sum-label"><?= __t("cash_in_hand") ?></div>
      <div class="sum-value">TZS <?= number_format($cash_in_hand, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-sim"></i></div>
      <div class="sum-label"><?= __t("total_float") ?></div>
      <div class="sum-value">TZS <?= number_format($total_float, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-plus-circle"></i></div>
      <div class="sum-label"><?= __t("add_capital") ?></div>
      <div class="sum-value" style="font-size:14px">
        <button class="btn btn-primary" style="width:100%;justify-content:center" onclick="openCapitalModal()">
          <?= __t("add_capital_btn") ?>
        </button>
      </div>
    </div>
  </div>

  <!-- ACCORDION: MITANDAO -->
  <div class="accordion open">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-phone"></i> <?= __t("mobile_money") ?>
        <span class="count"><?= count($mitandao) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body">
      <div class="float-grid">
        <?php foreach ($mitandao as $f): ?>
          <div class="float-card">
            <div class="fc-name"><?= htmlspecialchars($f['name']) ?></div>
            <div class="fc-value" id="float-<?= $f['id'] ?>">TZS <?= number_format($f['current_float'], 0) ?></div>
            <div class="fc-actions">
              <button class="fc-btn fc-add" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'deposit')">
                <i class="bi bi-plus-lg"></i> <?= __t("deposit_short") ?>
              </button>
              <button class="fc-btn fc-minus" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'withdraw')">
                <i class="bi bi-dash-lg"></i> <?= __t("withdraw_short") ?>
              </button>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($mitandao)): ?>
          <div class="empty"><?= __t("no_mobile_accounts") ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ACCORDION: LIPA -->
  <?php if (!empty($lipa)): ?>
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-hash"></i> <?= __t("lipa_namba") ?>
        <span class="count"><?= count($lipa) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body">
      <div class="float-grid">
        <?php foreach ($lipa as $f): ?>
          <div class="float-card">
            <div class="fc-name"><?= htmlspecialchars($f['name']) ?></div>
            <div class="fc-value" id="float-<?= $f['id'] ?>">TZS <?= number_format($f['current_float'], 0) ?></div>
            <div class="fc-actions">
              <button class="fc-btn fc-add" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'deposit')">
                <i class="bi bi-plus-lg"></i> <?= __t("deposit_short") ?>
              </button>
              <button class="fc-btn fc-minus" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'withdraw')">
                <i class="bi bi-dash-lg"></i> <?= __t("withdraw_short") ?>
              </button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ACCORDION: BENKI -->
  <?php if (!empty($benki)): ?>
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-bank"></i> <?= __t("bank_agency") ?>
        <span class="count"><?= count($benki) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body">
      <div class="float-grid">
        <?php foreach ($benki as $f): ?>
          <div class="float-card">
            <div class="fc-name"><?= htmlspecialchars($f['name']) ?></div>
            <div class="fc-value" id="float-<?= $f['id'] ?>">TZS <?= number_format($f['current_float'], 0) ?></div>
            <div class="fc-actions">
              <button class="fc-btn fc-add" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'deposit')">
                <i class="bi bi-plus-lg"></i> <?= __t("deposit_short") ?>
              </button>
              <button class="fc-btn fc-minus" onclick="openFloatModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', 'withdraw')">
                <i class="bi bi-dash-lg"></i> <?= __t("withdraw_short") ?>
              </button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- CAPITAL HISTORY -->
  <?php if (!empty($capital_history)): ?>
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-clock-history"></i> <?= __t("capital_history") ?>
        <span class="count"><?= count($capital_history) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><?= __t("time") ?></th>
              <th><?= __t("destination") ?></th>
              <th class="td-right"><?= __t("amount") ?></th>
              <th><?= __t("notes") ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($capital_history as $c): ?>
              <tr>
                <td><?= date("d/m H:i", strtotime($c["created_at"])) ?></td>
                <td>
                  <?php if ($c["destination"] === "cash_in_hand"): ?>
                    <span class="badge badge-success"><?= __t("capital_history_badge_cash") ?></span>
                  <?php else: ?>
                    <span class="badge badge-primary"><?= __t("capital_history_badge_acc") ?><?= htmlspecialchars($c["acc_name"] ?? __t("account_fallback")) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($c["user_name"])): ?>
                    <br><small style="color:var(--text-muted);font-size:11px">
                      👤 <?= htmlspecialchars($c["user_name"]) ?>
                    </small>
                  <?php endif; ?>
                </td>
                <td class="td-right"><b>+ TZS <?= number_format($c["amount"], 0) ?></b></td>
                <td style="color:var(--text-muted);font-size:13px"><?= htmlspecialchars($c["notes"] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>

<!-- MODAL: ADD CAPITAL -->
<div class="modal-overlay" id="capitalModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="add_capital">
      
      <!-- Hidden input to hold the selected destination value -->
      <input type="hidden" name="destination" id="capDestination" required>
      
      <div class="modal-header">
        <h3><i class="bi bi-plus-circle" style="color:var(--success)"></i> <?= __t("add_capital") ?></h3>
        <button type="button" onclick="closeModal('capitalModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div>
          <label><?= __t("where_capital_goes") ?></label>
          
          <!-- CUSTOM DROPDOWN -->
          <div class="custom-select-wrapper" id="capDropdownWrapper">
            <div class="custom-select-trigger" onclick="toggleCapDropdown()">
              <span id="capSelectedText">-- <?= __t("choose") ?> --</span>
              <i class="bi bi-chevron-down"></i>
            </div>
            
            <div class="custom-options" id="capDropdownOptions">
              <!-- Cash in Hand -->
              <div class="custom-option" onclick="selectCapDest('cash_in_hand', '<?= htmlspecialchars(__t("cash_in_hand_full"), ENT_QUOTES) ?>')">
                <div class="opt-label">
                  💵 <?= __t("cash_in_hand_full") ?> <br>
                  <small style="color:#888;">TZS <?= number_format($cash_in_hand, 0) ?></small>
                </div>
                <div class="opt-actions">
                  <button type="button" class="btn-mini btn-mini-edit" onclick="event.stopPropagation(); openSetCashBalanceModal(<?= (float)$cash_in_hand ?>)"><i class="bi bi-pencil"></i></button>
                  <button type="button" class="btn-mini btn-mini-del" onclick="event.stopPropagation(); openResetCashModal()"><i class="bi bi-trash"></i></button>
                </div>
              </div>

              <!-- Mitandao -->
              <?php if (!empty($mitandao)): ?>
                <div class="custom-optgroup">📱 <?= __t("mobile_money") ?></div>
                <?php foreach ($mitandao as $f): ?>
                  <div class="custom-option" onclick="selectCapDest('acc_<?= $f['id'] ?>', '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>')">
                    <div class="opt-label">
                      <?= htmlspecialchars($f['name']) ?> <br>
                      <small style="color:#888;">TZS <?= number_format($f['current_float'], 0) ?></small>
                    </div>
                    <div class="opt-actions">
                      <button type="button" class="btn-mini btn-mini-edit" onclick="event.stopPropagation(); openSetBalanceModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', <?= (float)$f['current_float'] ?>)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn-mini btn-mini-del" onclick="event.stopPropagation(); openDeleteAccountModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>)"><i class="bi bi-trash"></i></button>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <!-- Lipa Namba -->
              <?php if (!empty($lipa)): ?>
                <div class="custom-optgroup">📱 <?= __t("lipa_namba") ?></div>
                <?php foreach ($lipa as $f): ?>
                  <div class="custom-option" onclick="selectCapDest('acc_<?= $f['id'] ?>', '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>')">
                    <div class="opt-label">
                      <?= htmlspecialchars($f['name']) ?> <br>
                      <small style="color:#888;">TZS <?= number_format($f['current_float'], 0) ?></small>
                    </div>
                    <div class="opt-actions">
                      <button type="button" class="btn-mini btn-mini-edit" onclick="event.stopPropagation(); openSetBalanceModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', <?= (float)$f['current_float'] ?>)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn-mini btn-mini-del" onclick="event.stopPropagation(); openDeleteAccountModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>)"><i class="bi bi-trash"></i></button>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <!-- Benki -->
              <?php if (!empty($benki)): ?>
                <div class="custom-optgroup">🏦 <?= __t("bank_agency") ?></div>
                <?php foreach ($benki as $f): ?>
                  <div class="custom-option" onclick="selectCapDest('acc_<?= $f['id'] ?>', '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>')">
                    <div class="opt-label">
                      <?= htmlspecialchars($f['name']) ?> <br>
                      <small style="color:#888;">TZS <?= number_format($f['current_float'], 0) ?></small>
                    </div>
                    <div class="opt-actions">
                      <button type="button" class="btn-mini btn-mini-edit" onclick="event.stopPropagation(); openSetBalanceModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>', <?= (float)$f['current_float'] ?>)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn-mini btn-mini-del" onclick="event.stopPropagation(); openDeleteAccountModal(<?= $f['id'] ?>, '<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>)"><i class="bi bi-trash"></i></button>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

            </div>
          </div>
          <!-- END CUSTOM DROPDOWN -->

        </div>
        <div>
          <label><?= __t("amount") ?></label>
          <input type="text" name="amount" id="capAmount" placeholder="<?= __t("placeholder_amount") ?>" required autofocus oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
        <div>
          <label><?= __t("notes_optional") ?></label>
          <input type="text" name="notes" maxlength="500" placeholder="<?= __t("placeholder_capital") ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('capitalModal')"><?= __t("close") ?></button>
        <button type="submit" class="btn btn-primary"><?= __t("add_capital_btn") ?></button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: FLOAT IN/OUT -->
<div class="modal-overlay" id="floatModal">
  <div class="modal">
    <form method="POST" action="wakala.php">
      <?= csrf_field() ?>
      <input type="hidden" name="account_id" id="fmAccId">
      <input type="hidden" name="tx_type" id="fmDirection">
      <div class="modal-header">
        <h3 id="fmTitle"><i class="bi bi-arrow-left-right"></i> <?= __t("put_float") ?></h3>
        <button type="button" onclick="closeModal('floatModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div>
          <label><?= __t("account_label") ?></label>
          <input type="text" id="fmAccName" readonly>
        </div>
        <div>
          <label><?= __t("amount") ?></label>
          <input type="text" name="amount" id="fmAmount" placeholder="<?= __t("placeholder_amount") ?>" required oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
        <div>
          <label><?= __t("notes_optional") ?></label>
          <input type="text" name="description" maxlength="500" placeholder="<?= __t("placeholder_float") ?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('floatModal')"><?= __t("close") ?></button>
        <button type="submit" class="btn btn-primary" id="fmSubmit"><?= __t("confirm") ?></button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: SET BALANCE (EDIT ACCOUNT) -->
<div class="modal-overlay" id="setBalanceModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="set_balance">
      <input type="hidden" name="account_id" id="sbAccId">
      <div class="modal-header">
        <h3><i class="bi bi-pencil" style="color:#fd7e14"></i> Edit Balance</h3>
        <button type="button" onclick="closeModal('setBalanceModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div>
          <label>Account</label>
          <input type="text" id="sbAccName" readonly>
        </div>
        <div>
          <label>New Balance (TZS)</label>
          <input type="text" name="new_balance" id="sbAmount" placeholder="Enter new balance" required oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('setBalanceModal')"><?= __t("close") ?></button>
        <button type="submit" class="btn btn-primary" style="background:#fd7e14;border-color:#fd7e14">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: SET CASH BALANCE (EDIT PESA MKONONI) -->
<div class="modal-overlay" id="setCashBalanceModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="set_cash_balance">
      <div class="modal-header">
        <h3><i class="bi bi-pencil" style="color:#fd7e14"></i> Edit Pesa Mkononi</h3>
        <button type="button" onclick="closeModal('setCashBalanceModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div>
          <label>Account</label>
          <input type="text" value="<?= htmlspecialchars(__t('cash_in_hand')) ?>" readonly>
        </div>
        <div>
          <label>New Balance (TZS)</label>
          <input type="text" name="new_balance" id="scbAmount" placeholder="Enter new balance" required oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('setCashBalanceModal')"><?= __t("close") ?></button>
        <button type="submit" class="btn btn-primary" style="background:#fd7e14;border-color:#fd7e14">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: DELETE ACCOUNT -->
<div class="modal-overlay" id="deleteAccountModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="delete_account">
      <input type="hidden" name="account_id" id="daAccId">
      <div class="modal-header">
        <h3><i class="bi bi-trash" style="color:#dc3545"></i> Delete Account</h3>
        <button type="button" onclick="closeModal('deleteAccountModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger" style="margin-bottom:16px">
          <i class="bi bi-exclamation-triangle"></i>
          Are you sure you want to delete <b id="daAccName"></b>?<br>
          <small>This action cannot be undone.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('deleteAccountModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="background:#dc3545;border-color:#dc3545">Delete</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: RESET CASH -->
<div class="modal-overlay" id="resetCashModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="reset_cash">
      <div class="modal-header">
        <h3><i class="bi bi-trash" style="color:#dc3545"></i> Reset Pesa Mkononi</h3>
        <button type="button" onclick="closeModal('resetCashModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger" style="margin-bottom:16px">
          <i class="bi bi-exclamation-triangle"></i>
          Are you sure you want to reset <b>Pesa Mkononi</b> to <b>TZS 0</b>?<br>
          <small>Cash in hand will be zeroed out.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('resetCashModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" style="background:#dc3545;border-color:#dc3545">Reset to 0</button>
      </div>
    </form>
  </div>
</div>

<script>
/* ===== TRANSLATIONS KUTOKA PHP KWENDA JS ===== */
const LANG = <?= json_encode([
    'put_float'  => __t('put_float'),
    'take_float' => __t('take_float'),
    'deposit'    => __t('deposit_short'),
    'withdraw'   => __t('withdraw_short'),
], JSON_UNESCAPED_UNICODE) ?>;

/* ===== ACCORDION ===== */
function toggleAccordion(btn) {
  btn.closest('.accordion').classList.toggle('open');
}

/* ===== MODAL HELPERS ===== */
function openModal(id) { 
  document.getElementById(id).classList.add('open'); 
  document.body.style.overflow = 'hidden';
}
function closeModal(id) { 
  document.getElementById(id).classList.remove('open'); 
  document.body.style.overflow = '';
}
function openCapitalModal() { 
  openModal('capitalModal');
  setTimeout(() => document.getElementById('capAmount').focus(), 100);
}

/* ===== CUSTOM DROPDOWN LOGIC ===== */
function toggleCapDropdown() {
  document.getElementById('capDropdownWrapper').classList.toggle('open');
}

document.addEventListener('click', function(e) {
  const wrapper = document.getElementById('capDropdownWrapper');
  if (wrapper && !wrapper.contains(e.target)) {
    wrapper.classList.remove('open');
  }
});

function selectCapDest(value, label) {
  document.getElementById('capDestination').value = value;
  document.getElementById('capSelectedText').textContent = label;
  document.getElementById('capDropdownWrapper').classList.remove('open');
}

/* ===== FLOAT MODAL ===== */
function openFloatModal(accId, accName, type) {
  document.getElementById('fmAccId').value = accId;
  document.getElementById('fmAccName').value = accName;
  document.getElementById('fmDirection').value = type; 
  
  document.getElementById('fmTitle').innerHTML = 
    '<i class="bi bi-arrow-left-right"></i> ' + 
    (type === 'deposit' ? LANG.put_float : LANG.take_float);
  
  const submitBtn = document.getElementById('fmSubmit');
  submitBtn.textContent = type === 'deposit' ? LANG.deposit : LANG.withdraw;
  submitBtn.className = type === 'deposit' 
    ? 'btn btn-primary' 
    : 'btn btn-danger';

  openModal('floatModal');
  setTimeout(() => document.getElementById('fmAmount').focus(), 100);
}

/* ===== SET BALANCE (EDIT ACCOUNT) ===== */
function openSetBalanceModal(accId, accName, currentBalance) {
  document.getElementById('sbAccId').value = accId;
  document.getElementById('sbAccName').value = accName;
  document.getElementById('sbAmount').value = Math.round(currentBalance);
  openModal('setBalanceModal');
  setTimeout(() => document.getElementById('sbAmount').focus(), 100);
}

/* ===== SET CASH BALANCE ===== */
function openSetCashBalanceModal(currentBalance) {
  document.getElementById('scbAmount').value = Math.round(currentBalance);
  openModal('setCashBalanceModal');
  setTimeout(() => document.getElementById('scbAmount').focus(), 100);
}

/* ===== DELETE ACCOUNT ===== */
function openDeleteAccountModal(accId, accName) {
  document.getElementById('daAccId').value = accId;
  document.getElementById('daAccName').textContent = accName;
  openModal('deleteAccountModal');
}

/* ===== RESET CASH ===== */
function openResetCashModal() {
  openModal('resetCashModal');
}

/* ===== CLOSE ON OVERLAY CLICK ===== */
document.querySelectorAll('.modal-overlay').forEach(ov => {
  ov.addEventListener('click', (e) => {
    if (e.target === ov) closeModal(ov.id);
  });
});

/* ===== CLOSE ON ESC ===== */
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(ov => closeModal(ov.id));
  }
});
</script>

</body>
</html>