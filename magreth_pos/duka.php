<?php
require_once "config.php";
require_login();

// ============ FLASH MESSAGE SYSTEM ============
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? 'success';
unset($_SESSION['msg'], $_SESSION['msg_type']);

// ============ VUTA AKAUNTI ZOTE ZA WAKALA (Banks, Lipa, Mobile) ============
$all_wakala_accounts = $pdo->query("
    SELECT id, name, category, current_float 
    FROM wakala_accounts 
    ORDER BY category ASC, name ASC
")->fetchAll();

// ============ RECORD SALE ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "record_sale") {
    verify_csrf();

    $product_id      = intval($_POST["product_id"] ?? 0);
    $qty             = intval($_POST["quantity"] ?? 0);
    $unit_price      = floatval($_POST["unit_price"] ?? 0);
    $payment_method  = $_POST["payment_method"] ?? 'cash';
    $customer_name   = safe_text($_POST["customer_name"] ?? '', 100);
    $wakala_account_id = intval($_POST["wakala_account_id"] ?? 0);

    // Validation
    if ($product_id <= 0 || $qty <= 0 || $unit_price <= 0) {
        $_SESSION['msg'] = "Chagua bidhaa, weka bei, na idadi sahihi!";
        $_SESSION['msg_type'] = "danger";
        header("Location: duka.php");
        exit;
    }
    if ($payment_method === 'wakala' && $wakala_account_id <= 0) {
        $_SESSION['msg'] = "Chagua Akaunti ya Wakala iliyotumika!";
        $_SESSION['msg_type'] = "danger";
        header("Location: duka.php");
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? FOR UPDATE");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) throw new Exception("Bidhaa haipo!");
        if ($product['stock_qty'] < $qty) {
            throw new Exception("Stock haitoshi! Iliyobaki: " . $product['stock_qty']);
        }

        // HAPA NDIPO JUMLA INAPOPIGWA: Qty x Bei
        $subtotal = $qty * $unit_price;
        $total    = $subtotal;
        $buying   = floatval($product['buying_price'] ?? 0);

        $today = date('Ymd');
        $count = $pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
        $receipt_no = "RCP-{$today}-" . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        // Rekodi sale
        $stmt = $pdo->prepare("
            INSERT INTO sales (receipt_no, total_amount, payment_method, customer_name, lipa_account_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $receipt_no, $total, $payment_method,
            $customer_name ?: null,
            $payment_method === 'wakala' ? $wakala_account_id : null
        ]);
        $sale_id = $pdo->lastInsertId();

        // Rekodi sale item
        $stmt = $pdo->prepare("
            INSERT INTO sale_items 
                (sale_id, product_id, product_name, product_type, qty, unit_price, buying_price, subtotal)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $sale_id, $product_id, $product['name'], $product['type'],
            $qty, $unit_price, $buying, $subtotal
        ]);

        // Punguza stock
        $pdo->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?")
            ->execute([$qty, $product_id]);

        // ============================================================
        // UNGANISHA NA FLOAT YA WAKALA (Inaongeza $total PEKEE)
        // ============================================================
        $acc_name = null;
        if ($payment_method === 'wakala' && $wakala_account_id > 0) {
            $chk = $pdo->prepare("SELECT name, category FROM wakala_accounts WHERE id = ?");
            $chk->execute([$wakala_account_id]);
            $acc_row = $chk->fetch();
            if (!$acc_row) throw new Exception("Akaunti ya Wakala si sahihi!");
            $acc_name = $acc_row['name'];

            // 1) Ongeza float kwenye akaunti husika
            $pdo->prepare("UPDATE wakala_accounts SET current_float = current_float + ? WHERE id = ?")
                ->execute([$total, $wakala_account_id]);

            // 2) Rekodi kwenye capital_logs na uweke neno "DUKA:"
            $user = current_user();
            $pdo->prepare("
                INSERT INTO capital_logs 
                    (destination, account_id, amount, notes, user_id, ip_address) 
                VALUES ('wakala_float', ?, ?, ?, ?, ?)
            ")->execute([
                $wakala_account_id, $total,
                "DUKA: Mauzo ya nguo ($receipt_no)",
                $user['id'], client_ip()
            ]);

            // 3) Rekodi kwenye wakala_transactions na uweke neno "DUKA:"
            try {
                $pdo->prepare("
                    INSERT INTO wakala_transactions (account_id, tx_type, amount, description, user_id, ip_address) 
                    VALUES (?, 'deposit', ?, ?, ?, ?)
                ")->execute([
                    $wakala_account_id, $total, "DUKA: Risiti $receipt_no", $user['id'], client_ip()
                ]);
            } catch (Exception $e) { /* puuza */ }
        }
        // ============================================================

        $pdo->commit();

        $profit = ($unit_price - $buying) * $qty;
        $msg_text = "Mauzo yamerekodiwa! Risiti: $receipt_no — TZS " . number_format($total)
                  . " | Faida: TZS " . number_format($profit);
        if ($acc_name) {
            $msg_text .= " | Float ya $acc_name imeongezeka TZS " . number_format($total);
        }
        $_SESSION['msg'] = $msg_text;
        $_SESSION['msg_type'] = "success";

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = "Error: " . $e->getMessage();
        $_SESSION['msg_type'] = "danger";
    }

    header("Location: duka.php");
    exit;
}

// ============ FETCH DATA ============
$products = $pdo->query("SELECT * FROM products WHERE stock_qty > 0 ORDER BY type ASC, name ASC")->fetchAll();

$today_sales = $pdo->query("
    SELECT s.*, si.product_name, si.product_type, si.qty, si.unit_price, si.buying_price, wa.name AS lipa_acc_name
    FROM sales s
    LEFT JOIN sale_items si ON si.sale_id = s.id
    LEFT JOIN wakala_accounts wa ON wa.id = s.lipa_account_id
    WHERE DATE(s.created_at) = CURDATE()
    ORDER BY s.id DESC
")->fetchAll();

$total_today = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$count_today = $pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$cash_today  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(created_at)=CURDATE() AND payment_method='cash'")->fetchColumn();
$lipa_today  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(created_at)=CURDATE() AND payment_method='wakala'")->fetchColumn();

$profit_today = $pdo->query("
    SELECT COALESCE(SUM(si.qty * (si.unit_price - si.buying_price)), 0)
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    WHERE DATE(s.created_at) = CURDATE()
")->fetchColumn();

$month_stats = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) as total, COUNT(*) as count
    FROM sales 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
")->fetch();

$month_items = $pdo->query("
    SELECT COALESCE(SUM(si.qty), 0)
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    WHERE DATE_FORMAT(s.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
")->fetchColumn();

$month_profit = $pdo->query("
    SELECT COALESCE(SUM(si.qty * (si.unit_price - si.buying_price)), 0)
    FROM sale_items si
    JOIN sales s ON s.id = si.sale_id
    WHERE DATE_FORMAT(s.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= __t("clothes_shop") ?> — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title"><?= __t("clothes_shop") ?></h1>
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

  <div style="padding:12px 16px;background:var(--accent-soft);border:1px solid #bfdbfe;border-radius:10px;margin-bottom:20px;display:flex;align-items:start;gap:10px;font-size:13px;color:var(--accent)">
    <i class="bi bi-info-circle" style="font-size:16px;flex-shrink:0;margin-top:1px"></i>
    <div>
      <b>Malipo ya Wakala (Benki, Lipa Namba, au Mtandao) yanaingia kwenye float ya wakala automatically.</b>
      Cash ya duka haingii kwenye Cash in Hand ya wakala.
    </div>
  </div>

  <!-- STATS -->
  <div class="summary-grid" style="grid-template-columns:repeat(5,1fr)">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-cart-check"></i></div>
      <div class="sum-label">Mauzo ya Leo</div>
      <div class="sum-value">TZS <?= number_format($total_today, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-graph-up-arrow"></i></div>
      <div class="sum-label">Faida ya Leo</div>
      <div class="sum-value" style="color:var(--success)">TZS <?= number_format($profit_today, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-calendar-month"></i></div>
      <div class="sum-label">Mauzo ya Mwezi</div>
      <div class="sum-value">TZS <?= number_format($month_stats["total"], 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-cash-coin"></i></div>
      <div class="sum-label">Cash Leo</div>
      <div class="sum-value">TZS <?= number_format($cash_today, 0) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-phone"></i></div>
      <div class="sum-label">Wakala Leo</div>
      <div class="sum-value">TZS <?= number_format($lipa_today, 0) ?></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:16px" class="duka-grid">
    <!-- FORM YA KUUZA -->
    <div class="card">
      <div class="card-header"><i class="bi bi-cart-plus"></i> Uza Nguo</div>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="record_sale">

        <div class="form-group" style="margin-bottom:12px">
          <label>Chagua Nguo</label>
          <select name="product_id" id="saleProduct" required onchange="updateStockInfo()">
            <option value="">-- Chagua bidhaa --</option>
            <?php
            $current_type = '';
            foreach ($products as $p):
              if ($current_type !== $p['type']):
                if ($current_type !== '') echo "</optgroup>";
                $current_type = $p['type'];
                echo "<optgroup label=\"" . htmlspecialchars($current_type) . "\">";
              endif;
            ?>
              <option value="<?= $p['id'] ?>"
                      data-stock="<?= $p['stock_qty'] ?>"
                      data-name="<?= htmlspecialchars($p['name']) ?>"
                      data-buy="<?= floatval($p['buying_price'] ?? 0) ?>">
                <?= htmlspecialchars($p['name']) ?>
                (<?= $p['size'] ?: '—' ?>) [Stock: <?= $p['stock_qty'] ?>]
              </option>
            <?php endforeach; if ($current_type !== '') echo "</optgroup>"; ?>
          </select>
        </div>

        <div id="stockInfo" style="display:none;padding:8px 12px;background:var(--accent-soft);border-radius:8px;margin-bottom:12px;font-size:13px;color:var(--accent)">
          <i class="bi bi-info-circle"></i> Stock iliyobaki: <b id="stockLeft">0</b>
          | Bei ya kununua: <b id="buyPrice">TZS 0</b>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">
          <div class="form-group">
            <label>Idadi (Qty)</label>
            <!-- FIXED: Standard text input with JS filter -->
            <input type="text" name="quantity" id="saleQty" value="1" required onchange="updatePreview()" oninput="updatePreview(); this.value = this.value.replace(/[^0-9]/g, '');" onfocus="this.select()">
          </div>
          <div class="form-group">
            <label>Bei kwa Kila Moja (TZS)</label>
            <!-- FIXED: Standard text input with JS filter -->
            <input type="text" name="unit_price" id="salePrice" placeholder="25000" required onchange="updatePreview()" oninput="updatePreview(); this.value = this.value.replace(/[^0-9]/g, '');" onfocus="this.select()">
          </div>
        </div>

        <div id="salePreview" style="display:none;padding:12px;background:var(--accent-soft);border-radius:10px;margin-bottom:12px;font-size:14px">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span>Qty × Bei:</span><b id="pvCalc">0 × 0</b>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span>Bei ya Kununua:</span><b id="pvBuy">TZS 0</b>
          </div>
          <div style="display:flex;justify-content:space-between;border-top:1px solid #bfdbfe;padding-top:6px;margin-top:4px">
            <span><b>JUMLA:</b></span><b id="pvTotal" style="color:var(--accent);font-size:16px">TZS 0</b>
          </div>
          <div style="display:flex;justify-content:space-between;margin-top:4px">
            <span><b>FAIDA:</b></span><b id="pvProfit" style="color:var(--success);font-size:16px">TZS 0</b>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label>Malipo</label>
          <select name="payment_method" id="paymentMethod" onchange="toggleWakala()">
            <option value="cash">💵 Pesa Taslimu</option>
            <option value="wakala">🏦 Wakala (Benki / Lipa Namba / Mtandao)</option>
          </select>
        </div>

        <div class="form-group" id="wakalaSelectDiv" style="display:none;margin-bottom:12px">
          <label style="color:var(--accent)"><b>Akaunti ya Wakala Ipi? (Float itaongezeka)</b></label>
          <select name="wakala_account_id" id="wakalaAccount">
            <option value="">-- Chagua Akaunti --</option>
            <?php 
            $current_cat = '';
            foreach ($all_wakala_accounts as $wa): 
              if ($current_cat !== $wa['category']):
                if ($current_cat !== '') echo "</optgroup>";
                $current_cat = $wa['category'];
                $cat_name = ($current_cat == 'bank') ? 'Benki' : (($current_cat == 'mobile') ? 'Mitandao ya Simu' : 'Lipa Namba');
                echo "<optgroup label=\"$cat_name\">";
              endif;
            ?>
              <option value="<?= $wa['id'] ?>">
                <?= htmlspecialchars($wa['name']) ?> (Float: TZS <?= number_format($wa['current_float'], 0) ?>)
              </option>
            <?php endforeach; if ($current_cat !== '') echo "</optgroup>"; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label>Jina la Mteja <span style="color:var(--text-muted)">(hiari)</span></label>
          <input type="text" name="customer_name" placeholder="Mf. Mama Asha" maxlength="100">
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="bi bi-check-circle"></i> Rekodi Mauzo
        </button>
      </form>
    </div>

    <!-- MAUZO YA LEO -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-list"></i> Mauzo ya Leo
        <span class="count" style="margin-left:auto"><?= $count_today ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Risiti</th>
              <th>Bidhaa</th>
              <th>Qty</th>
              <th>Bei</th>
              <th>Malipo</th>
              <th class="td-right">Jumla</th>
              <th class="td-right">Faida</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($today_sales)): ?>
              <tr><td colspan="7" class="empty">Hakuna mauzo leo bado.</td></tr>
            <?php else: foreach ($today_sales as $s):
              $item_profit = ($s["unit_price"] - $s["buying_price"]) * $s["qty"];
            ?>
              <tr>
                <td><small><?= htmlspecialchars($s["receipt_no"]) ?></small></td>
                <td><b><?= htmlspecialchars($s["product_name"] ?? '—') ?></b></td>
                <td><?= $s["qty"] ?? '—' ?></td>
                <td>TZS <?= number_format($s["unit_price"] ?? 0, 0) ?></td>
                <td>
                  <?php if ($s["payment_method"] === "cash"): ?>
                    <span class="badge badge-success">💵 Cash</span>
                  <?php else: ?>
                    <span class="badge badge-primary">🏦 <?= htmlspecialchars($s["lipa_acc_name"] ?? 'Wakala') ?></span>
                  <?php endif; ?>
                </td>
                <td class="td-right"><b>TZS <?= number_format($s["total_amount"], 0) ?></b></td>
                <td class="td-right"><b style="color:var(--success)">TZS <?= number_format($item_profit, 0) ?></b></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <?php if (!empty($today_sales)): ?>
          <tfoot style="background:var(--border-soft);font-weight:700">
            <tr>
              <td colspan="5">JUMLA</td>
              <td class="td-right">TZS <?= number_format($total_today, 0) ?></td>
              <td class="td-right" style="color:var(--success)">TZS <?= number_format($profit_today, 0) ?></td>
            </tr>
          </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>

  <!-- MONTHLY BREAKDOWN -->
  <div class="accordion" style="margin-top:20px">
    <button class="accordion-header" onclick="toggleAccordion(this)">
      <span class="acc-title">
        <i class="bi bi-graph-up"></i> Muhtasari wa Mwezi
      </span>
      <i class="bi bi-chevron-down arrow"></i>
    </button>
    <div class="accordion-body" style="padding:0 20px 20px">
      <div class="summary-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
        <div class="sum-card">
          <div class="sum-icon"><i class="bi bi-cash-stack"></i></div>
          <div class="sum-label">Jumla ya Mauzo</div>
          <div class="sum-value">TZS <?= number_format($month_stats["total"], 0) ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-graph-up-arrow"></i></div>
          <div class="sum-label">Faida ya Mwezi</div>
          <div class="sum-value" style="color:var(--success)">TZS <?= number_format($month_profit, 0) ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon"><i class="bi bi-receipt"></i></div>
          <div class="sum-label">Idadi ya Mauzo</div>
          <div class="sum-value"><?= $month_stats["count"] ?></div>
        </div>
        <div class="sum-card">
          <div class="sum-icon"><i class="bi bi-bag-check"></i></div>
          <div class="sum-label">Bidhaa Zilizouzwa</div>
          <div class="sum-value"><?= $month_items ?></div>
        </div>
      </div>

      <?php
      $daily_month = $pdo->query("
          SELECT 
              DATE(s.created_at) as day, 
              COUNT(DISTINCT s.id) as count, 
              SUM(s.total_amount) as total,
              COALESCE(SUM(si.qty * (si.unit_price - si.buying_price)), 0) as profit
          FROM sales s
          LEFT JOIN sale_items si ON si.sale_id = s.id
          WHERE DATE_FORMAT(s.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
          GROUP BY DATE(s.created_at)
          ORDER BY day DESC
      ")->fetchAll();
      ?>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tarehe</th>
              <th>Idadi ya Mauzo</th>
              <th class="td-right">Jumla ya Siku</th>
              <th class="td-right">Faida ya Siku</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($daily_month)): ?>
              <tr><td colspan="4" class="empty">Hakuna mauzo mwezi huu.</td></tr>
            <?php else: foreach ($daily_month as $d): ?>
              <tr>
                <td><b><?= date("d/m/Y", strtotime($d["day"])) ?></b></td>
                <td><?= $d["count"] ?> mauzo</td>
                <td class="td-right"><b>TZS <?= number_format($d["total"], 0) ?></b></td>
                <td class="td-right"><b style="color:var(--success)">TZS <?= number_format($d["profit"], 0) ?></b></td>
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
function toggleSidebar(){ document.body.classList.toggle('sidebar-open'); }

function toggleWakala() {
  const m = document.getElementById('paymentMethod').value;
  const div = document.getElementById('wakalaSelectDiv');
  div.style.display = m === 'wakala' ? 'block' : 'none';
  const sel = document.getElementById('wakalaAccount');
  if (m === 'wakala') sel.required = true;
  else sel.required = false;
}

function updateStockInfo() {
  const sel = document.getElementById('saleProduct');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.stock) {
    document.getElementById('stockLeft').textContent = opt.dataset.stock;
    const buy = parseFloat(opt.dataset.buy || 0);
    document.getElementById('buyPrice').textContent = 'TZS ' + buy.toLocaleString();
    document.getElementById('stockInfo').style.display = 'block';
  } else {
    document.getElementById('stockInfo').style.display = 'none';
  }
  updatePreview();
}

function updatePreview() {
  const sel = document.getElementById('saleProduct');
  const opt = sel.options[sel.selectedIndex];
  const qty = parseInt(document.getElementById('saleQty').value) || 0;
  const price = parseFloat(document.getElementById('salePrice').value) || 0;
  const buy = parseFloat(opt?.dataset.buy || 0) || 0;
  const total = qty * price;
  const profit = qty * (price - buy);

  if (qty > 0 && price > 0) {
    document.getElementById('pvCalc').textContent = qty + ' × ' + price.toLocaleString();
    document.getElementById('pvBuy').textContent = 'TZS ' + buy.toLocaleString();
    document.getElementById('pvTotal').textContent = 'TZS ' + total.toLocaleString();
    document.getElementById('pvProfit').textContent = 'TZS ' + profit.toLocaleString();
    document.getElementById('salePreview').style.display = 'block';
  } else {
    document.getElementById('salePreview').style.display = 'none';
  }
}
</script>

<style>
@media (max-width: 1200px) {
  .summary-grid { grid-template-columns: repeat(3, 1fr) !important; }
}
@media (max-width: 1024px) {
  .summary-grid { grid-template-columns: repeat(2, 1fr) !important; }
}
@media (max-width: 900px) {
  .duka-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
  .summary-grid { grid-template-columns: repeat(1, 1fr) !important; }
}
</style>

</body>
</html>