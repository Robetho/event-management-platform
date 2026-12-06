<?php
require_once "config.php";
require_login();

// ============ FILTERS ============
$view = $_GET["view"] ?? "daily";
$selected_date = $_GET["date"] ?? date("Y-m-d");
$selected_month = $_GET["month"] ?? date("Y-m");
$selected_acc = intval($_GET["acc_id"] ?? 0);
$format = $_GET["format"] ?? "";

// ============ ACCOUNTS ============
$accounts = $pdo->query("SELECT * FROM wakala_accounts ORDER BY category, id")->fetchAll();

// ============ BUILD DATE WHERE ============
if ($view === "daily") {
    $date_label = date("d/m/Y", strtotime($selected_date));
    $tx_where = "DATE(t.created_at) = ?";
    $tx_params = [$selected_date];
    $comm_month = date("Y-m", strtotime($selected_date));
} else {
    $date_label = date("F Y", strtotime($selected_month . "-01"));
    $tx_where = "DATE_FORMAT(t.created_at, '%Y-%m') = ?";
    $tx_params = [$selected_month];
    $comm_month = $selected_month;
}

if ($selected_acc > 0) {
    $tx_where .= " AND t.account_id = ?";
    $tx_params[] = $selected_acc;
}

// ============ BREAKDOWN SUMMARY ============
$sql = "
    SELECT 
        a.id as acc_id,
        a.name as acc_name,
        a.category,
        a.current_float,
        COALESCE(SUM(CASE WHEN t.tx_type = 'deposit' THEN t.amount ELSE 0 END), 0) as total_deposit,
        COALESCE(SUM(CASE WHEN t.tx_type = 'withdraw' THEN t.amount ELSE 0 END), 0) as total_withdraw,
        COALESCE(SUM(CASE WHEN t.tx_type = 'profit' THEN t.amount ELSE 0 END), 0) as total_profit,
        COALESCE(SUM(CASE WHEN t.tx_type = 'commission' THEN t.amount ELSE 0 END), 0) as total_commission,
        COALESCE(SUM(CASE WHEN t.tx_type = 'topup_float' THEN t.amount ELSE 0 END), 0) as total_topup,
        COUNT(t.id) as tx_count
    FROM wakala_accounts a
    LEFT JOIN wakala_transactions t ON a.id = t.account_id AND $tx_where
    " . ($selected_acc > 0 ? "WHERE a.id = ?" : "") . "
    GROUP BY a.id, a.name, a.category, a.current_float
    ORDER BY a.category, a.id
";

$stmt_params = $tx_params;
if ($selected_acc > 0) $stmt_params[] = $selected_acc;

$stmt = $pdo->prepare($sql);
$stmt->execute($stmt_params);
$reports = $stmt->fetchAll();

// ============ FETCH COMMISSIONS FROM COMMISSIONS TABLE ============
// ✅ FIXED: Wrapped in try-catch so it doesn't crash if the table is missing
$commissions_by_acc = [];
try {
    $comm_sql = "SELECT account_id, SUM(amount) as total_comm FROM commissions WHERE month = ?";
    $comm_params = [$comm_month];
    if ($selected_acc > 0) {
        $comm_sql .= " AND account_id = ?";
        $comm_params[] = $selected_acc;
    }
    $comm_sql .= " GROUP BY account_id";

    $comm_stmt = $pdo->prepare($comm_sql);
    $comm_stmt->execute($comm_params);
    foreach ($comm_stmt->fetchAll() as $c) {
        $commissions_by_acc[$c["account_id"]] = $c["total_comm"];
    }
} catch (Exception $e) {
    // Table doesn't exist yet, ignore silently
}

// Merge commissions into reports
foreach ($reports as &$r) {
    $r["commission_from_table"] = $commissions_by_acc[$r["acc_id"]] ?? 0;
}
unset($r);

// ============ TOTALS ============
$total_deposit = 0; $total_withdraw = 0; $total_profit = 0; $total_commission = 0; $total_topup = 0; $total_tx = 0;
foreach ($reports as $r) {
    $total_deposit += $r["total_deposit"];
    $total_withdraw += $r["total_withdraw"];
    $total_profit += $r["total_profit"];
    $total_commission += $r["commission_from_table"];
    $total_topup += $r["total_topup"];
    $total_tx += $r["tx_count"];
}

// ============ DETAILED TRANSACTIONS ============
$detail_sql = "
    SELECT t.*, a.name as acc_name, a.category as acc_category
    FROM wakala_transactions t
    JOIN wakala_accounts a ON t.account_id = a.id
    WHERE $tx_where AND (t.is_reversed = 0 OR t.is_reversed IS NULL)
    ORDER BY a.category, a.id, t.created_at DESC
";
$detail_stmt = $pdo->prepare($detail_sql);
$detail_stmt->execute($tx_params);
$detailed_tx = $detail_stmt->fetchAll();

$tx_by_account = [];
foreach ($detailed_tx as $tx) {
    $tx_by_account[$tx["account_id"]][] = $tx;
}

// ============ COMMISSIONS LIST ============
$commissions_month = [];
try {
    $comm_list_sql = "
        SELECT c.*, a.name as acc_name, a.category 
        FROM commissions c
        JOIN wakala_accounts a ON c.account_id = a.id
        WHERE c.month = ?
    ";
    $comm_list_params = [$comm_month];
    if ($selected_acc > 0) {
        $comm_list_sql .= " AND c.account_id = ?";
        $comm_list_params[] = $selected_acc;
    }
    $comm_list_sql .= " ORDER BY a.category, a.id";

    $comm_list_stmt = $pdo->prepare($comm_list_sql);
    $comm_list_stmt->execute($comm_list_params);
    $commissions_month = $comm_list_stmt->fetchAll();
} catch (Exception $e) {
    // Table doesn't exist yet, ignore silently
}

// ============ HELPER ============
function category_label($category) {
    if ($category === 'mobile') return 'Mobile';
    if ($category === 'bank') return 'Bank';
    if ($category === 'lipa_namba') return 'Lipa Namba';
    return ucfirst($category);
}

// ============ CSV DOWNLOAD ============
if ($format === "csv") {
    $filename = "ripoti_wakala_" . ($view === "daily" ? $selected_date : $selected_month) . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['MAGRETH COLLECTION — RIPOTI YA WAKALA']);
    fputcsv($output, ['Kipindi:', $view === "daily" ? "Siku: $date_label" : "Mwezi: $date_label"]);
    fputcsv($output, ['Imetengenezwa:', date("d/m/Y H:i")]);
    fputcsv($output, []);
    
    fputcsv($output, ['=== MUHTASARI KWA AKAUNTI ===']);
    fputcsv($output, ['Jina la Namba / Bank', 'Aina', 'Float Sasa', 'Deposit', 'Withdraw', 'Faida', 'Kamisheni', 'Miamala']);
    
    foreach ($reports as $r) {
        fputcsv($output, [
            $r["acc_name"],
            category_label($r["category"]),
            number_format($r["current_float"], 0, '.', ''),
            number_format($r["total_deposit"], 0, '.', ''),
            number_format($r["total_withdraw"], 0, '.', ''),
            number_format($r["total_profit"], 0, '.', ''),
            ($r["category"] === "lipa_namba") ? '—' : number_format($r["commission_from_table"], 0, '.', ''),
            $r["tx_count"]
        ]);
    }
    
    fputcsv($output, [
        'JUMLA', '',
        '',
        number_format($total_deposit, 0, '.', ''),
        number_format($total_withdraw, 0, '.', ''),
        number_format($total_profit, 0, '.', ''),
        number_format($total_commission, 0, '.', ''),
        $total_tx
    ]);
    
    fputcsv($output, []);
    fputcsv($output, []);
    fputcsv($output, ['=== MIAMALA KWA KILA AKAUNTI ===']);
    fputcsv($output, []);
    
    foreach ($reports as $r) {
        $acc_id = $r["acc_id"];
        if (empty($tx_by_account[$acc_id])) continue;
        
        fputcsv($output, ['--- ' . $r["acc_name"] . ' (' . category_label($r["category"]) . ') ---']);
        fputcsv($output, ['Muda', 'Aina', 'Kiasi', 'Maelezo']);
        
        $acc_total = 0;
        foreach ($tx_by_account[$acc_id] as $tx) {
            fputcsv($output, [
                date("d/m/Y H:i", strtotime($tx["created_at"])),
                strtoupper($tx["tx_type"]),
                number_format($tx["amount"], 0, '.', ''),
                $tx["description"] ?? ''
            ]);
            $acc_total += $tx["amount"];
        }
        
        fputcsv($output, ['JUMLA YA ' . strtoupper($r["acc_name"]), '', number_format($acc_total, 0, '.', ''), '']);
        fputcsv($output, []);
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ripoti za Wakala — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title">Ripoti za Wakala</h1>
    <div class="lang-switch">
      <a href="?lang=sw&view=<?= $view ?>&date=<?= $selected_date ?>&month=<?= $selected_month ?>" class="<?= $lang == 'sw' ? 'active' : '' ?>">SW</a>
      <a href="?lang=en&view=<?= $view ?>&date=<?= $selected_date ?>&month=<?= $selected_month ?>" class="<?= $lang == 'en' ? 'active' : '' ?>">EN</a>
    </div>
  </header>

  <!-- FILTERS -->
  <div class="card" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
      <div class="form-group" style="flex:1;min-width:150px">
        <label>Aina ya Ripoti</label>
        <select name="view" onchange="this.form.submit()">
          <option value="daily" <?= $view == 'daily' ? 'selected' : '' ?>>📅 Kwa Siku</option>
          <option value="monthly" <?= $view == 'monthly' ? 'selected' : '' ?>>📆 Kwa Mwezi</option>
        </select>
      </div>

      <?php if ($view === "daily"): ?>
        <div class="form-group" style="flex:1;min-width:150px">
          <label>Chagua Tarehe</label>
          <input type="date" name="date" value="<?= $selected_date ?>">
        </div>
      <?php else: ?>
        <div class="form-group" style="flex:1;min-width:150px">
          <label>Chagua Mwezi</label>
          <input type="month" name="month" value="<?= $selected_month ?>">
        </div>
      <?php endif; ?>

      <div class="form-group" style="flex:1;min-width:180px">
        <label>Akaunti (Namba / Bank)</label>
        <select name="acc_id">
          <option value="0">-- Zote --</option>
          <?php foreach ($accounts as $acc): ?>
            <option value="<?= $acc['id'] ?>" <?= $selected_acc == $acc['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($acc['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-primary">
        <i class="bi bi-funnel"></i> Chuja
      </button>
    </form>
  </div>

  <!-- DOWNLOAD BUTTONS -->
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px">
    <a href="?view=<?= $view ?>&date=<?= $selected_date ?>&month=<?= $selected_month ?>&acc_id=<?= $selected_acc ?>&format=csv" 
       class="btn btn-outline" style="background:#16a34a;color:#fff;border-color:#16a34a">
      <i class="bi bi-download"></i> Pakua CSV (Excel)
    </a>
    <button onclick="window.print()" class="btn btn-outline">
      <i class="bi bi-printer"></i> Print
    </button>
    <span style="display:flex;align-items:center;padding:0 12px;color:var(--text-muted);font-size:13px">
      <i class="bi bi-info-circle" style="margin-right:6px"></i>
      Ripoti ya <?= $date_label ?>
    </span>
  </div>

  <!-- TOTALS -->
  <div class="summary-grid" style="grid-template-columns:repeat(5,1fr)">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-arrow-down-circle"></i></div>
      <div class="sum-label">Deposit</div>
      <div class="sum-value">TZS <?= number_format($total_deposit, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-arrow-up-circle"></i></div>
      <div class="sum-label">Withdraw</div>
      <div class="sum-value">TZS <?= number_format($total_withdraw, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-coin"></i></div>
      <div class="sum-label">Faida</div>
      <div class="sum-value">TZS <?= number_format($total_profit, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
      <div class="sum-label">Kamisheni</div>
      <div class="sum-value">TZS <?= number_format($total_commission, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-list-check"></i></div>
      <div class="sum-label">Miamala</div>
      <div class="sum-value"><?= number_format($total_tx) ?></div>
    </div>
  </div>

  <!-- BREAKDOWN SUMMARY -->
  <div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border-soft)">
      <h3 style="font-size:15px;font-weight:600">
        <i class="bi bi-table"></i>
        Muhtasari kwa Akaunti
        <span class="count" style="margin-left:8px"><?= $date_label ?></span>
      </h3>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr>
            <th>Jina la Namba / Bank</th>
            <th>Aina</th>
            <th class="td-right">Float Sasa</th>
            <th class="td-right">Deposit</th>
            <th class="td-right">Withdraw</th>
            <th class="td-right">Faida</th>
            <th class="td-right">Kamisheni</th>
            <th class="td-right">Miamala</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reports)): ?>
            <tr><td colspan="8" class="empty">Hakuna data.</td></tr>
          <?php else: foreach ($reports as $r): ?>
            <tr>
              <td><b><?= htmlspecialchars($r["acc_name"]) ?></b></td>
              <td>
                <?php if ($r["category"] === "mobile"): ?>
                  <span class="badge badge-primary">📱 Mobile</span>
                <?php elseif ($r["category"] === "bank"): ?>
                  <span class="badge" style="background:#e0e7ff;color:#4338ca">🏦 Bank</span>
                <?php elseif ($r["category"] === "lipa_namba"): ?>
                  <span class="badge" style="background:#fef3c7;color:#b45309"># Lipa Namba</span>
                <?php else: ?>
                  <span class="badge"><?= strtoupper($r["category"]) ?></span>
                <?php endif; ?>
              </td>
              <td class="td-right"><b>TZS <?= number_format($r["current_float"], 0) ?></b></td>
              <td class="td-right" style="color:var(--accent)">TZS <?= number_format($r["total_deposit"], 0) ?></td>
              <td class="td-right" style="color:var(--danger)">TZS <?= number_format($r["total_withdraw"], 0) ?></td>
              <td class="td-right" style="color:var(--success)">TZS <?= number_format($r["total_profit"], 0) ?></td>
              <td class="td-right" style="color:var(--success)">
                <?php if ($r["category"] === "lipa_namba"): ?>
                  <span style="color:var(--text-muted)">—</span>
                <?php else: ?>
                  <b>TZS <?= number_format($r["commission_from_table"], 0) ?></b>
                <?php endif; ?>
              </td>
              <td class="td-right"><?= $r["tx_count"] ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <?php if (!empty($reports)): ?>
        <tfoot style="background:var(--border-soft);font-weight:700">
          <tr>
            <td colspan="3">JUMLA</td>
            <td class="td-right" style="color:var(--accent)">TZS <?= number_format($total_deposit, 0) ?></td>
            <td class="td-right" style="color:var(--danger)">TZS <?= number_format($total_withdraw, 0) ?></td>
            <td class="td-right" style="color:var(--success)">TZS <?= number_format($total_profit, 0) ?></td>
            <td class="td-right" style="color:var(--success)">TZS <?= number_format($total_commission, 0) ?></td>
            <td class="td-right"><?= $total_tx ?></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- KAMISHENI ZA MWEZI -->
  <?php if (!empty($commissions_month)): ?>
  <div class="card">
    <div class="card-header">
      <i class="bi bi-cash-stack"></i>
      Kamisheni za Mwezi <?= date("F Y", strtotime($comm_month . "-01")) ?>
      <span class="count" style="margin-left:auto"><?= count($commissions_month) ?></span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Jina la Namba / Bank</th>
            <th>Aina</th>
            <th>Maelezo</th>
            <th class="td-right">Kiasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($commissions_month as $c): ?>
            <tr>
              <td><b><?= htmlspecialchars($c["acc_name"]) ?></b></td>
              <td>
                <span class="badge badge-primary">
                  <?= category_label($c["category"] ?? "N/A") ?>
                </span>
              </td>
              <td style="color:var(--text-muted);font-size:13px"><?= htmlspecialchars($c["notes"] ?: '—') ?></td>
              <td class="td-right" style="color:var(--success);font-weight:700">
                + TZS <?= number_format($c["amount"], 0) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- DETAILED TRANSACTIONS -->
  <div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border-soft)">
      <h3 style="font-size:15px;font-weight:600">
        <i class="bi bi-list-ul"></i>
        Miamala Kwa Kila Akaunti
        <span class="count" style="margin-left:8px"><?= $date_label ?></span>
      </h3>
    </div>

    <?php if (empty($tx_by_account)): ?>
      <div class="empty">Hakuna miamala kwa kipindi hiki.</div>
    <?php else: foreach ($reports as $r): 
      $acc_id = $r["acc_id"];
      if (empty($tx_by_account[$acc_id])) continue;
    ?>
      <div style="border-bottom:1px solid var(--border-soft);padding:16px 20px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px">
          <h4 style="font-size:14px;font-weight:600;display:flex;align-items:center;gap:8px">
            <?php if ($r["category"] === "mobile"): ?>
              <span class="badge badge-primary">📱 Mobile</span>
            <?php elseif ($r["category"] === "bank"): ?>
              <span class="badge" style="background:#e0e7ff;color:#4338ca">🏦 Bank</span>
            <?php elseif ($r["category"] === "lipa_namba"): ?>
              <span class="badge" style="background:#fef3c7;color:#b45309"># Lipa Namba</span>
            <?php endif; ?>
            <span style="font-size:15px"><?= htmlspecialchars($r["acc_name"]) ?></span>
          </h4>
          <div style="font-size:13px;color:var(--text-muted)">
            Float Sasa: <b style="color:var(--text)">TZS <?= number_format($r["current_float"], 0) ?></b>
          </div>
        </div>

        <div class="table-wrap" style="border:none">
          <table>
            <thead>
              <tr>
                <th>Muda</th>
                <th>Aina</th>
                <th class="td-right">Kiasi</th>
                <th>Maelezo</th>
              </tr>
            </thead>
            <tbody>
              <?php 
                $acc_total = 0;
                foreach ($tx_by_account[$acc_id] as $tx): 
                  $badge = "badge-primary";
                  $label = strtoupper($tx["tx_type"]);
                  if ($tx["tx_type"] == "withdraw") { $badge = "badge-danger"; }
                  elseif ($tx["tx_type"] == "profit") { $badge = "badge-success"; }
                  elseif ($tx["tx_type"] == "commission") { $badge = "badge-success"; }
                  elseif ($tx["tx_type"] == "topup_float") { $badge = "badge-primary"; }
                  
                  // ==========================================
                  // HAPA NDIPO TUNAONGEZA ALAMA YA DUKA
                  // ==========================================
                  $is_duka = (strpos(strtoupper($tx["description"] ?? ''), 'DUKA') !== false);
                  if ($is_duka) {
                      $label = "🛒 DUKA";
                      $badge = "badge-success"; // Green
                  }

                  $acc_total += $tx["amount"];
              ?>
                <tr>
                  <td><?= date("d/m/Y H:i", strtotime($tx["created_at"])) ?></td>
                  <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                  <td class="td-right"><b>TZS <?= number_format($tx["amount"], 0) ?></b></td>
                  <td style="color:var(--text-muted);font-size:13px"><?= htmlspecialchars($tx["description"] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot style="background:var(--border-soft);font-weight:700">
              <tr>
                <td colspan="2">JUMLA YA <?= strtoupper(htmlspecialchars($r["acc_name"])) ?></td>
                <td class="td-right">TZS <?= number_format($acc_total, 0) ?></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</main>

<style>
@media (max-width: 1024px) {
  .summary-grid { grid-template-columns: repeat(3, 1fr) !important; }
}
@media (max-width: 768px) {
  .summary-grid { grid-template-columns: repeat(2, 1fr) !important; }
}

@media print {
  .sidebar, .topbar, .lang-switch, .menu-btn, .btn, button { display: none !important; }
  .main { margin-left: 0 !important; padding: 0 !important; }
  .card { border: 1px solid #ccc !important; page-break-inside: avoid; }
}
</style>

</body>
</html>