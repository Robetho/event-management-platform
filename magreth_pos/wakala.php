<?php
require_once "config.php";
require_login();

$msg = "";
$msg_type = "success";
$user = current_user();

// ================================================================
// POST: NEW TRANSACTION (SECURED)
// ================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_tx") {
    
    verify_csrf();
    
    $account_id = (int)($_POST["account_id"] ?? 0);
    $tx_type    = $_POST["tx_type"] ?? '';
    $amount     = floatval($_POST["amount"] ?? 0);
    $desc       = safe_text($_POST["description"] ?? '', 500);
    $profit     = floatval($_POST["profit"] ?? 0);
    
    $allowed_types = ['deposit', 'withdraw', 'topup_float'];
    
    if (!in_array($tx_type, $allowed_types, true)) {
        $msg = __t("err_invalid_tx_type");
        $msg_type = "danger";
    } elseif ($account_id <= 0 || $amount <= 0 || $amount > 1000000000) {
        $msg = __t("err_select_account");
        $msg_type = "danger";
    } elseif ($profit < 0 || $profit > 100000000) {
        $msg = __t("err_invalid_amount");
        $msg_type = "danger";
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$account_id]);
            $acc = $stmt->fetch();
            if (!$acc) throw new Exception(__t("err_invalid_dest"));
            
            $vault = $pdo->query("SELECT cash_in_hand FROM cash_vault WHERE id = 1 FOR UPDATE")->fetch();
            $cash_in_hand = (float)$vault["cash_in_hand"];
            $is_lipa = ($acc["category"] === "lipa_namba");
            
            if ($profit > 0 && !$is_lipa) {
                throw new Exception(__t("err_profit_only_lipa"));
            }
            
            if ($tx_type === "deposit") {
                if ($is_lipa) {
                    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?");
                    $stmt->execute([$amount, $account_id]);
                } else {
                    if ($acc["current_float"] < $amount) {
                        throw new Exception(__t2("err_insufficient_float", [":acc" => $acc["name"]]));
                    }
                    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?");
                    $stmt->execute([$amount, $account_id]);
                    
                    $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1");
                    $stmt->execute([$amount]);
                }
            }
            elseif ($tx_type === "withdraw") {
                if ($is_lipa) {
                    if ($acc["current_float"] < $amount) {
                        throw new Exception(__t2("err_insufficient_float", [":acc" => $acc["name"]]));
                    }
                    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?");
                    $stmt->execute([$amount, $account_id]);
                    
                    $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1");
                    $stmt->execute([$amount]);
                } else {
                    if ($cash_in_hand < $amount) {
                        throw new Exception(__t("err_insufficient_cash"));
                    }
                    $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?");
                    $stmt->execute([$amount, $account_id]);
                    
                    $stmt = $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand - ? WHERE id = 1");
                    $stmt->execute([$amount]);
                }
            }
            elseif ($tx_type === "topup_float") {
                $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?");
                $stmt->execute([$amount, $account_id]);
                
                $stmt = $pdo->prepare("INSERT INTO capital_logs 
                    (destination, account_id, amount, notes, user_id, ip_address) 
                    VALUES ('wakala_float', ?, ?, ?, ?, ?)");
                $stmt->execute([$account_id, $amount, $desc, $user['id'], client_ip()]);
            }
            
            $stmt = $pdo->prepare("INSERT INTO wakala_transactions 
                (account_id, tx_type, amount, description, user_id, ip_address) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$account_id, $tx_type, $amount, $desc, $user['id'], client_ip()]);
            
            if ($profit > 0 && $is_lipa) {
                $stmt = $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?");
                $stmt->execute([$profit, $account_id]);
                
                $stmt = $pdo->prepare("INSERT INTO wakala_transactions 
                    (account_id, tx_type, amount, description, user_id, ip_address) 
                    VALUES (?, 'profit', ?, ?, ?, ?)");
                $stmt->execute([
                    $account_id, 
                    $profit, 
                    "Faida: " . ($desc ?: $tx_type),
                    $user['id'],
                    client_ip()
                ]);
            }
            
            $pdo->commit();
            
            if ($profit > 0 && $is_lipa) {
                $msg = __t2("msg_tx_success_profit", [
                    ":amount" => number_format($amount),
                    ":profit" => number_format($profit)
                ]);
            } elseif ($tx_type === "topup_float") {
                $msg = __t2("msg_tx_topup", [
                    ":amount" => number_format($amount),
                    ":acc"    => $acc["name"]
                ]);
            } else {
                $msg = __t2("msg_tx_success", [":amount" => number_format($amount)]);
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Wakala TX Error: " . $e->getMessage());
            $msg = $e->getMessage();
            $msg_type = "danger";
        }
    }
}

// ================================================================
// POST: EDIT TRANSACTION (SECURED)
// ================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "edit_tx") {
    verify_csrf();
    $tx_id = (int)($_POST["tx_id"] ?? 0);
    $new_amount = floatval($_POST["amount"] ?? 0);
    $new_desc = safe_text($_POST["description"] ?? '', 500);
    
    if ($tx_id <= 0 || $new_amount <= 0) {
        $msg = __t("err_invalid_amount"); $msg_type = "danger";
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM wakala_transactions WHERE id = ? AND (is_reversed = 0 OR is_reversed IS NULL)");
            $stmt->execute([$tx_id]);
            $tx = $stmt->fetch();
            if (!$tx) throw new Exception(__t("err_tx_not_found"));
            if ($tx["tx_type"] === "profit") throw new Exception(__t("err_edit_profit"));
            
            $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$tx["account_id"]]);
            $acc = $stmt->fetch();
            if (!$acc) throw new Exception(__t("err_invalid_dest"));
            
            $is_lipa = ($acc["category"] === "lipa_namba");
            $old_amount = (float)$tx["amount"];
            $diff = $new_amount - $old_amount;
            
            if ($tx["tx_type"] === "deposit") {
                if ($is_lipa) {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")->execute([$diff, $tx["account_id"]]);
                } else {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$diff, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1")->execute([$diff]);
                }
            } elseif ($tx["tx_type"] === "withdraw") {
                if ($is_lipa) {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$diff, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1")->execute([$diff]);
                } else {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")->execute([$diff, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand - ? WHERE id = 1")->execute([$diff]);
                }
            } elseif ($tx["tx_type"] === "topup_float") {
                $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")->execute([$diff, $tx["account_id"]]);
            }
            
            $pdo->prepare("UPDATE wakala_transactions SET amount = ?, description = ?, original_amount = COALESCE(original_amount, ?), edited_by = ?, edited_at = NOW() WHERE id = ?")
                ->execute([$new_amount, $new_desc, $old_amount, $user['id'], $tx_id]);
            
            $pdo->commit();
            $msg = __t("msg_tx_edited");
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage(); $msg_type = "danger";
        }
    }
}

// ================================================================
// POST: DELETE (REVERSE) TRANSACTION (SECURED)
// ================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "delete_tx") {
    verify_csrf();
    $tx_id = (int)($_POST["tx_id"] ?? 0);
    
    if ($tx_id <= 0) {
        $msg = __t("err_tx_not_found"); $msg_type = "danger";
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM wakala_transactions WHERE id = ?");
            $stmt->execute([$tx_id]);
            $tx = $stmt->fetch();
            if (!$tx) throw new Exception(__t("err_tx_not_found"));
            if (!empty($tx["is_reversed"])) throw new Exception(__t("err_tx_already_reversed"));
            
            $stmt = $pdo->prepare("SELECT * FROM wakala_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$tx["account_id"]]);
            $acc = $stmt->fetch();
            if (!$acc) throw new Exception(__t("err_invalid_dest"));
            
            $is_lipa = ($acc["category"] === "lipa_namba");
            $amount = (float)$tx["amount"];
            
            if ($tx["tx_type"] === "deposit") {
                if ($is_lipa) {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
                } else {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand - ? WHERE id = 1")->execute([$amount]);
                }
            } elseif ($tx["tx_type"] === "withdraw") {
                if ($is_lipa) {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand - ? WHERE id = 1")->execute([$amount]);
                } else {
                    $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
                    $pdo->prepare("UPDATE cash_vault SET cash_in_hand = cash_in_hand + ? WHERE id = 1")->execute([$amount]);
                }
            } elseif ($tx["tx_type"] === "topup_float") {
                $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
            } elseif ($tx["tx_type"] === "profit" || $tx["tx_type"] === "commission") {
                $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float - ? WHERE id = ?")->execute([$amount, $tx["account_id"]]);
            }
            
            $pdo->prepare("UPDATE wakala_transactions SET is_reversed = 1, reversed_at = NOW(), edited_by = ? WHERE id = ?")->execute([$user['id'], $tx_id]);
            
            $pdo->commit();
            $msg = __t("msg_tx_deleted");
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = $e->getMessage(); $msg_type = "danger";
        }
    }
}

// ================================================================
// FETCH DATA
// ================================================================
$accounts = $pdo->query("SELECT * FROM wakala_accounts ORDER BY category ASC, id ASC")->fetchAll();
$selected_acc = isset($_GET["acc_id"]) ? (int)$_GET["acc_id"] : 0;

$recent_tx = $pdo->query("
    SELECT t.*, a.name as acc_name, a.category as acc_category, u.full_name as user_name
    FROM wakala_transactions t 
    JOIN wakala_accounts a ON t.account_id = a.id 
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.tx_type != 'profit' 
      AND (t.is_reversed = 0 OR t.is_reversed IS NULL)
    ORDER BY t.id DESC LIMIT 15
")->fetchAll();

$profits_by_tx = [];
foreach ($recent_tx as $tx) {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) as total_profit
        FROM wakala_transactions
        WHERE account_id = ? 
          AND tx_type = 'profit'
          AND (is_reversed = 0 OR is_reversed IS NULL)
          AND DATE(created_at) = DATE(?)
          AND ABS(TIMESTAMPDIFF(SECOND, created_at, ?)) < 5
    ");
    $stmt->execute([$tx["account_id"], $tx["created_at"], $tx["created_at"]]);
    $profits_by_tx[$tx["id"]] = $stmt->fetch()["total_profit"];
}

$today = date("Y-m-d");
$stats = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN tx_type = 'deposit' THEN amount ELSE 0 END), 0) as total_deposit,
        COALESCE(SUM(CASE WHEN tx_type = 'withdraw' THEN amount ELSE 0 END), 0) as total_withdraw,
        COALESCE(SUM(CASE WHEN tx_type = 'profit' THEN amount ELSE 0 END), 0) as total_profit,
        COALESCE(SUM(CASE WHEN tx_type = 'commission' THEN amount ELSE 0 END), 0) as total_commission,
        COUNT(*) as total_tx
    FROM wakala_transactions
    WHERE DATE(created_at) = ? AND (is_reversed = 0 OR is_reversed IS NULL)
");
$stats->execute([$today]);
$today_stats = $stats->fetch();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("wakala_ops") ?> — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("wakala_ops") ?></h1>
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

  <div class="summary-grid" style="grid-template-columns:repeat(5,1fr)">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-arrow-down-circle"></i></div>
      <div class="sum-label"><?= __t("deposit_today") ?></div>
      <div class="sum-value">TZS <?= number_format($today_stats["total_deposit"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-arrow-up-circle"></i></div>
      <div class="sum-label"><?= __t("withdraw_today") ?></div>
      <div class="sum-value">TZS <?= number_format($today_stats["total_withdraw"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-coin"></i></div>
      <div class="sum-label"><?= __t("profit_today") ?></div>
      <div class="sum-value">TZS <?= number_format($today_stats["total_profit"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
      <div class="sum-label"><?= __t("commission_today") ?></div>
      <div class="sum-value">TZS <?= number_format($today_stats["total_commission"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-list-check"></i></div>
      <div class="sum-label"><?= __t("tx_today") ?></div>
      <div class="sum-value"><?= $today_stats["total_tx"] ?></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:16px" class="wakala-grid">
    <!-- FORM -->
    <div class="card">
      <div class="card-header"><i class="bi bi-arrow-left-right"></i> <?= __t("new_transaction") ?></div>
      <form method="POST" id="txForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="add_tx">
        <div class="form-group" style="margin-bottom:12px">
          <label><?= __t("account") ?></label>
          <select name="account_id" id="accountSelect" required onchange="toggleProfitField()">
            <option value=""><?= __t("choose") ?></option>
            <?php foreach ($accounts as $acc): ?>
              <option value="<?= $acc["id"] ?>" data-category="<?= $acc["category"] ?>" <?= $selected_acc == $acc["id"] ? "selected" : "" ?>>
                <?= htmlspecialchars($acc["name"]) ?> (TZS <?= number_format($acc["current_float"]) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label><?= __t("tx_type_label") ?></label>
          <select name="tx_type" id="txType" required>
            <option value="deposit">➡️ <?= __t("deposit") ?> [Float ⬇ | Cash ⬆]</option>
            <option value="withdraw">⬅️ <?= __t("withdraw") ?> [Float ⬆ | Cash ⬇]</option>
            <option value="topup_float">➕ <?= __t("topup_float") ?> [Ongeza Salio]</option>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label><?= __t("amount") ?></label>
          <input type="text" inputmode="numeric" name="amount" placeholder="50000" required autofocus oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>

        <div class="form-group" id="profitField" style="margin-bottom:12px;display:none;padding:12px;background:var(--success-soft);border-radius:8px">
          <label style="color:var(--success)">💰 <?= __t("profit_optional") ?></label>
          <input type="text" inputmode="numeric" name="profit" placeholder="Mf. 2000" value="0" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
          <small style="color:var(--text-muted);font-size:11.5px;margin-top:4px;display:block"><?= __t("profit_hint") ?></small>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label><?= __t("customer_desc") ?></label>
          <input type="text" name="description" maxlength="500" placeholder="Maelezo ya mteja (Hiari)">
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="bi bi-check-circle"></i> <?= __t("save") ?>
        </button>
      </form>
    </div>

    <!-- HISTORY -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-clock-history"></i> <?= __t("recent_tx") ?>
        <span class="count" style="margin-left:auto"><?= count($recent_tx) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><?= __t("col_time") ?></th>
              <th><?= __t("col_account") ?></th>
              <th><?= __t("col_type") ?></th>
              <th class="td-right"><?= __t("col_amount") ?></th>
              <th class="td-right"><?= __t("col_profit") ?></th>
              <th class="td-right"><?= __t("col_actions") ?></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recent_tx)): ?>
              <tr><td colspan="6" class="empty"><?= __t("no_tx_yet") ?></td></tr>
            <?php else: 
              foreach ($recent_tx as $tx):
                $badge = "badge-primary";
                $label = strtoupper($tx["tx_type"]);
                if($tx["tx_type"] == "withdraw") { $badge = "badge-danger"; $label = "WITHDRAW"; }
                if($tx["tx_type"] == "topup_float") { $badge = "badge-primary"; $label = "TOP-UP"; }
                if($tx["tx_type"] == "deposit") { $badge = "badge-primary"; $label = "DEPOSIT"; }
                if($tx["tx_type"] == "commission") { $badge = "badge-success"; $label = "KAMISHENI"; }
                
                // Add DUKA badge if description has "DUKA"
                if (strpos(strtoupper($tx["description"] ?? ''), 'DUKA') !== false) {
                    $badge = "badge-success"; $label = "DUKA";
                }
                
                $profit_here = $profits_by_tx[$tx["id"]] ?? 0;
            ?>
            <tr>
              <td><?= date("d/m H:i", strtotime($tx["created_at"])) ?></td>
              <td>
                <b><?= htmlspecialchars($tx["acc_name"]) ?></b>
                <?php if (!empty($tx["user_name"])): ?>
                  <br><small style="color:var(--text-muted);font-size:11px">👤 <?= htmlspecialchars($tx["user_name"]) ?></small>
                <?php endif; ?>
              </td>
              <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
              <td class="td-right"><b><?= number_format($tx["amount"], 0) ?></b></td>
              <td class="td-right" style="color:var(--success);font-weight:700">
                <?php if ($profit_here > 0): ?>
                  + <?= number_format($profit_here, 0) ?>
                <?php else: ?>
                  <span style="color:var(--text-muted)">—</span>
                <?php endif; ?>
              </td>
              <td class="td-right">
                <button type="button" onclick="openEditModal(<?= $tx['id'] ?>, <?= $tx['amount'] ?>, '<?= htmlspecialchars($tx['description'] ?? '', ENT_QUOTES) ?>', '<?= $tx['tx_type'] ?>', '<?= htmlspecialchars($tx['acc_name'], ENT_QUOTES) ?>')" 
                        style="background:none;border:none;color:var(--accent);cursor:pointer;padding:4px;font-size:14px" title="<?= __t("btn_edit") ?>">
                  <i class="bi bi-pencil"></i>
                </button>
                <form method="POST" style="display:inline" onsubmit="return confirm('<?= __t("delete_confirm") ?>')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action_type" value="delete_tx">
                  <input type="hidden" name="tx_id" value="<?= $tx['id'] ?>">
                  <button type="submit" style="background:none;border:none;color:var(--danger);cursor:pointer;padding:4px;font-size:14px" title="<?= __t("btn_delete") ?>">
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

<!-- MODAL: EDIT TRANSACTION -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="edit_tx">
      <input type="hidden" name="tx_id" id="editTxId">
      <div class="modal-header">
        <h3><i class="bi bi-pencil" style="color:var(--accent)"></i> <?= __t("edit_tx") ?></h3>
        <button type="button" onclick="closeModal('editModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div>
          <label><?= __t("col_account") ?></label>
          <input type="text" id="editAccName" readonly>
        </div>
        <div>
          <label><?= __t("col_type") ?></label>
          <input type="text" id="editTxType" readonly>
        </div>
        <div>
          <label><?= __t("edit_amount") ?></label>
          <input type="text" inputmode="numeric" name="amount" id="editAmount" required oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
        <div>
          <label><?= __t("edit_desc") ?></label>
          <input type="text" name="description" id="editDesc" maxlength="500">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('editModal')"><?= __t("close") ?></button>
        <button type="submit" class="btn btn-primary"><?= __t("save_changes") ?></button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { 
  document.getElementById(id).classList.add('open'); 
  document.body.style.overflow = 'hidden';
}
function closeModal(id) { 
  document.getElementById(id).classList.remove('open'); 
  document.body.style.overflow = '';
}

function toggleProfitField() {
  const accSelect = document.getElementById('accountSelect');
  const profitField = document.getElementById('profitField');
  const selectedOption = accSelect.selectedOptions[0];
  const category = selectedOption ? selectedOption.dataset.category : '';
  
  if (category === 'lipa_namba') {
    profitField.style.display = 'block';
  } else {
    profitField.style.display = 'none';
    const profitInput = profitField.querySelector('input[name="profit"]');
    if (profitInput) profitInput.value = '0';
  }
}

function openEditModal(id, amount, desc, type, accName) {
  document.getElementById('editTxId').value = id;
  document.getElementById('editAmount').value = amount;
  document.getElementById('editDesc').value = desc;
  document.getElementById('editAccName').value = accName;
  document.getElementById('editTxType').value = type.toUpperCase();
  openModal('editModal');
  setTimeout(() => document.getElementById('editAmount').focus(), 100);
}

document.querySelectorAll('.modal-overlay').forEach(ov => {
  ov.addEventListener('click', (e) => {
    if (e.target === ov) closeModal(ov.id);
  });
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(ov => closeModal(ov.id));
  }
});
</script>

<style>
@media (max-width: 1024px) {
  .summary-grid { grid-template-columns: repeat(3, 1fr) !important; }
}
@media (max-width: 900px) {
  .wakala-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
  .summary-grid { grid-template-columns: repeat(2, 1fr) !important; }
}
</style>

</body>
</html>