<?php
require_once "config.php";
require_login();

$selected_date  = $_GET["report_date"]  ?? date("Y-m-d");
$selected_month = $_GET["report_month"] ?? date("Y-m");

// ✅ Validate date formats
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = date("Y-m-d");
}
if (!preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
    $selected_month = date("Y-m");
}

// ============ DAILY WAKALA BREAKDOWN ============
$daily_sql = "
    SELECT 
        a.id as acc_id,
        a.name as account_name,
        a.category,
        a.current_float,
        COALESCE(SUM(CASE WHEN t.tx_type = 'deposit' THEN t.amount ELSE 0 END), 0) as total_deposit,
        COALESCE(SUM(CASE WHEN t.tx_type = 'withdraw' THEN t.amount ELSE 0 END), 0) as total_withdraw,
        COALESCE(SUM(CASE WHEN t.tx_type = 'profit' THEN t.amount ELSE 0 END), 0) as total_profit,
        COALESCE(SUM(CASE WHEN t.tx_type = 'commission' THEN t.amount ELSE 0 END), 0) as total_commission,
        COUNT(t.id) as tx_count
    FROM wakala_accounts a
    LEFT JOIN wakala_transactions t ON a.id = t.account_id 
        AND DATE(t.created_at) = ?
        AND (t.is_reversed = 0 OR t.is_reversed IS NULL)
    GROUP BY a.id, a.name, a.category, a.current_float
    ORDER BY a.category, a.id
";
$stmt = $pdo->prepare($daily_sql);
$stmt->execute([$selected_date]);
$daily_reports = $stmt->fetchAll();

// Daily totals
$daily_total_deposit = 0;
$daily_total_withdraw = 0;
$daily_total_profit = 0;
$daily_total_commission = 0;
$daily_total_tx = 0;
foreach ($daily_reports as $r) {
    $daily_total_deposit += $r["total_deposit"];
    $daily_total_withdraw += $r["total_withdraw"];
    $daily_total_profit += $r["total_profit"];
    $daily_total_commission += $r["total_commission"];
    $daily_total_tx += $r["tx_count"];
}

// ============ MONTHLY CLOTHES BREAKDOWN ============
// ✅ FIXED: Changed shop_sales to sales and total_price to total_amount
$monthly_sql = "
    SELECT 
        DATE(created_at) as sale_day,
        COUNT(id) as total_items,
        SUM(total_amount) as daily_revenue
    FROM sales
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
    GROUP BY DATE(created_at)
    ORDER BY sale_day DESC
";
$stmt2 = $pdo->prepare($monthly_sql);
$stmt2->execute([$selected_month]);
$monthly_sales = $stmt2->fetchAll();

$month_grand = array_sum(array_column($monthly_sales, "daily_revenue"));
$month_items = array_sum(array_column($monthly_sales, "total_items"));

// ============ EXPENSES SUMMARY ============
$exp_stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN amount ELSE 0 END), 0) as day_total,
        COALESCE(SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = ? THEN amount ELSE 0 END), 0) as month_total
    FROM expenses
");
$exp_stmt->execute([$selected_date, $selected_month]);
$exp_summary = $exp_stmt->fetch();

// ============ COMMISSIONS ZA MWEZI ============
// We use a try-catch here just in case the commissions table hasn't been created yet.
$commissions_selected = [];
$comm_total = 0;
try {
    $comm_stmt = $pdo->prepare("
        SELECT c.*, a.name as acc_name, a.category
        FROM commissions c
        JOIN wakala_accounts a ON c.account_id = a.id
        WHERE c.month = ?
        ORDER BY a.category, a.id
    ");
    $comm_stmt->execute([substr($selected_date, 0, 7)]);
    $commissions_selected = $comm_stmt->fetchAll();
    $comm_total = array_sum(array_column($commissions_selected, "amount"));
} catch (Exception $e) {
    // Table doesn't exist yet, ignore silently
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("reports") ?> — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("reports") ?></h1>
    <div class="lang-switch">
      <a href="?lang=sw&report_date=<?= $selected_date ?>&report_month=<?= $selected_month ?>" class="<?= $lang == 'sw' ? 'active' : '' ?>">SW</a>
      <a href="?lang=en&report_date=<?= $selected_date ?>&report_month=<?= $selected_month ?>" class="<?= $lang == 'en' ? 'active' : '' ?>">EN</a>
    </div>
  </header>

  <!-- ============ STATS OVERVIEW ============ -->
  <div class="summary-grid" style="grid-template-columns:repeat(5,1fr)">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-arrow-down-circle"></i></div>
      <div class="sum-label">Deposit (<?= date("d/m/Y", strtotime($selected_date)) ?>)</div>
      <div class="sum-value">TZS <?= number_format($daily_total_deposit, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-arrow-up-circle"></i></div>
      <div class="sum-label">Withdraw (<?= date("d/m/Y", strtotime($selected_date)) ?>)</div>
      <div class="sum-value">TZS <?= number_format($daily_total_withdraw, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-coin"></i></div>
      <div class="sum-label">Faida (<?= date("d/m/Y", strtotime($selected_date)) ?>)</div>
      <div class="sum-value">TZS <?= number_format($daily_total_profit, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
      <div class="sum-label">Kamisheni</div>
      <div class="sum-value">TZS <?= number_format($comm_total, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-receipt"></i></div>
      <div class="sum-label">Matumizi (<?= date("d/m/Y", strtotime($selected_date)) ?>)</div>
      <div class="sum-value">TZS <?= number_format($exp_summary["day_total"], 0) ?></div>
    </div>
  </div>

  <!-- ============ DAILY WAKALA ============ -->
  <div class="accordion open">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-calendar-check"></i> Ripoti ya Kila Siku ya Wakala
        <span class="count"><?= count($daily_reports) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <form method="GET" style="display:flex;gap:8px;margin-bottom:16px;align-items:center;flex-wrap:wrap">
        <input type="hidden" name="report_month" value="<?= $selected_month ?>">
        <input type="date" name="report_date" value="<?= $selected_date ?>" 
               style="padding:8px 12px;border:1px solid var(--border);border-radius:8px;font-family:inherit">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-funnel"></i> Chuja
        </button>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Akaunti</th>
              <th>Aina</th>
              <th class="td-right">Float Sasa</th>
              <th class="td-right">Deposit</th>
              <th class="td-right">Withdraw</th>
              <th class="td-right">Faida</th>
              <th class="td-right">Kamisheni</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($daily_reports)): ?>
              <tr><td colspan="7" class="empty">Hakuna akaunti.</td></tr>
            <?php else: foreach ($daily_reports as $r): ?>
            <tr>
              <td><b><?= htmlspecialchars($r["account_name"]) ?></b></td>
              <td><span class="badge"><?= strtoupper($r["category"]) ?></span></td>
              <td class="td-right"><b>TZS <?= number_format($r["current_float"], 0) ?></b></td>
              <td class="td-right" style="color:var(--accent)">TZS <?= number_format($r["total_deposit"], 0) ?></td>
              <td class="td-right" style="color:var(--danger)">TZS <?= number_format($r["total_withdraw"], 0) ?></td>
              <td class="td-right" style="color:var(--success);font-weight:700">
                TZS <?= number_format($r["total_profit"], 0) ?>
              </td>
              <td class="td-right" style="color:var(--success);font-weight:700">
                <?php if ($r["category"] === "lipa_namba"): ?>
                  <span style="color:var(--text-muted)">—</span>
                <?php else: ?>
                  TZS <?= number_format($r["total_commission"], 0) ?>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <tfoot style="background:var(--border-soft);font-weight:700">
            <tr>
              <td colspan="3">JUMLA</td>
              <td class="td-right" style="color:var(--accent)">TZS <?= number_format($daily_total_deposit, 0) ?></td>
              <td class="td-right" style="color:var(--danger)">TZS <?= number_format($daily_total_withdraw, 0) ?></td>
              <td class="td-right" style="color:var(--success)">TZS <?= number_format($daily_total_profit, 0) ?></td>
              <td class="td-right" style="color:var(--success)">TZS <?= number_format($daily_total_commission, 0) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <!-- ============ KAMISHENI ZA MWEZI ============ -->
  <?php if (!empty($commissions_selected)): ?>
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-cash-stack"></i> Kamisheni za Mwezi <?= date("F Y", strtotime($selected_date)) ?>
        <span class="count"><?= count($commissions_selected) ?></span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <div class="summary-grid summary-grid-2" style="margin-bottom:16px">
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
          <div class="sum-label">Jumla ya Kamisheni</div>
          <div class="sum-value">TZS <?= number_format($comm_total, 0) ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-list-check"></i></div>
          <div class="sum-label">Idadi ya Akaunti</div>
          <div class="sum-value"><?= count($commissions_selected) ?></div>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Akaunti</th>
              <th>Aina</th>
              <th>Maelezo</th>
              <th class="td-right">Kiasi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($commissions_selected as $c): ?>
              <tr>
                <td><b><?= htmlspecialchars($c["acc_name"]) ?></b></td>
                <td><span class="badge"><?= strtoupper($c["category"]) ?></span></td>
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
  </div>
  <?php endif; ?>

  <!-- ============ MONTHLY CLOTHES ============ -->
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-graph-up-arrow"></i> Ripoti ya Mauzo ya Nguo kwa Mwezi
        <span class="count"><?= count($monthly_sales) ?> siku</span>
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <form method="GET" style="display:flex;gap:8px;margin-bottom:16px;align-items:center;flex-wrap:wrap">
        <input type="hidden" name="report_date" value="<?= $selected_date ?>">
        <input type="month" name="report_month" value="<?= $selected_month ?>"
               style="padding:8px 12px;border:1px solid var(--border);border-radius:8px;font-family:inherit">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-funnel"></i> Chuja Mwezi
        </button>
      </form>

      <div class="summary-grid summary-grid-2" style="margin-bottom:16px">
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-stack"></i></div>
          <div class="sum-label">Jumla ya Mauzo</div>
          <div class="sum-value">TZS <?= number_format($month_grand, 0) ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon"><i class="bi bi-bag-check"></i></div>
          <div class="sum-label">Idadi ya Mauzo</div>
          <div class="sum-value"><?= $month_items ?> bidhaa</div>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tarehe</th>
              <th>Idadi ya Mauzo</th>
              <th class="td-right">Jumla ya Siku</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($monthly_sales)): ?>
              <tr><td colspan="3" class="empty">Hakuna mauzo mwezi huu.</td></tr>
            <?php else: foreach ($monthly_sales as $ms): ?>
              <tr>
                <td><b><?= date("d/m/Y", strtotime($ms["sale_day"])) ?></b></td>
                <td><?= $ms["total_items"] ?> mauzo</td>
                <td class="td-right"><b>TZS <?= number_format($ms["daily_revenue"], 0) ?></b></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ============ MONTHLY EXPENSES ============ -->
  <div class="accordion">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-receipt"></i> Matumizi ya Mwezi
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <div class="summary-grid summary-grid-2" style="margin-bottom:16px">
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-calendar-day"></i></div>
          <div class="sum-label">Matumizi ya Siku</div>
          <div class="sum-value">TZS <?= number_format($exp_summary["day_total"], 0) ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-calendar-month"></i></div>
          <div class="sum-label">Matumizi ya Mwezi</div>
          <div class="sum-value">TZS <?= number_format($exp_summary["month_total"], 0) ?></div>
        </div>
      </div>

      <?php
      $monthly_exp = $pdo->prepare("
          SELECT DATE(created_at) as exp_day, COUNT(*) as count, SUM(amount) as total
          FROM expenses
          WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
          GROUP BY DATE(created_at)
          ORDER BY exp_day DESC
      ");
      $monthly_exp->execute([$selected_month]);
      $monthly_expenses = $monthly_exp->fetchAll();
      ?>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tarehe</th>
              <th>Idadi</th>
              <th class="td-right">Jumla</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($monthly_expenses)): ?>
              <tr><td colspan="3" class="empty">Hakuna matumizi mwezi huu.</td></tr>
            <?php else: foreach ($monthly_expenses as $me): ?>
              <tr>
                <td><b><?= date("d/m/Y", strtotime($me["exp_day"])) ?></b></td>
                <td><?= $me["count"] ?> matumizi</td>
                <td class="td-right" style="color:var(--danger);font-weight:700">
                  TZS <?= number_format($me["total"], 0) ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<script>
function toggleAccordion(btn) {
  btn.closest('.accordion').classList.toggle('open');
}
</script>

</body>
</html>