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

// ============ ADD PRODUCT ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_product") {
    verify_csrf(); // Added Security Check
    
    $name          = safe_text($_POST["name"] ?? '', 100);
    $type          = safe_text($_POST["type"] ?? '', 50);
    $size          = safe_text($_POST["size"] ?? '', 20);
    $color         = safe_text($_POST["color"] ?? '', 30);
    $buying_price  = floatval($_POST["buying_price"] ?? 0);
    $selling_price = floatval($_POST["selling_price"] ?? 0);
    $qty           = intval($_POST["stock_qty"] ?? 0);

    if ($name && $type && $qty > 0 && $selling_price > 0) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, type, size, color, buying_price, selling_price, stock_qty)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $type, $size, $color, $buying_price, $selling_price, $qty]);
            $product_id = $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO stock_in (product_id, qty, notes) VALUES (?, ?, 'Stock ya awali')")
                ->execute([$product_id, $qty]);

            $pdo->commit();
            $profit = $selling_price - $buying_price;
            $_SESSION['msg'] = "Nguo \"$name\" imeongezwa! Pieces $qty | Faida kwa kila moja: TZS " . number_format($profit);
            $_SESSION['msg_type'] = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['msg'] = "Error: " . $e->getMessage();
            $_SESSION['msg_type'] = "danger";
        }
    } else {
        $_SESSION['msg'] = "Jaza jina, type, bei ya kuuza, na idadi sahihi!";
        $_SESSION['msg_type'] = "danger";
    }

    header("Location: products.php");
    exit;
}

// ============ ADD STOCK ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "add_stock") {
    verify_csrf(); // Added Security Check
    
    $product_id = intval($_POST["product_id"] ?? 0);
    $qty        = intval($_POST["qty"] ?? 0);

    if ($product_id > 0 && $qty > 0) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?")
                ->execute([$qty, $product_id]);
            $pdo->prepare("INSERT INTO stock_in (product_id, qty, notes) VALUES (?, ?, 'Ongeza stock')")
                ->execute([$product_id, $qty]);
            $pdo->commit();
            $_SESSION['msg'] = "Stock ya pieces $qty imeongezwa!";
            $_SESSION['msg_type'] = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['msg'] = "Error: " . $e->getMessage();
            $_SESSION['msg_type'] = "danger";
        }
    }

    header("Location: products.php");
    exit;
}

// ============ DELETE PRODUCT ============
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action_type"] ?? '') === "delete_product") {
    verify_csrf(); // Added Security Check
    
    $id = intval($_POST["product_id"] ?? 0);
    if ($id > 0) {
        try {
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            $_SESSION['msg'] = "Nguo imefutwa!";
            $_SESSION['msg_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['msg'] = "Haiwezi kufutwa — ina mauzo ya kihistoria.";
            $_SESSION['msg_type'] = "danger";
        }
    }

    header("Location: products.php");
    exit;
}

// ============ FETCH ============
$products = $pdo->query("SELECT * FROM products ORDER BY type ASC, name ASC, size ASC")->fetchAll();

$grouped = [];
foreach ($products as $p) {
    $grouped[$p['type']][] = $p;
}

$types_summary = $pdo->query("
    SELECT type, COUNT(*) as items, SUM(stock_qty) as pieces
    FROM products
    GROUP BY type
    ORDER BY type ASC
")->fetchAll();

$total_pieces = array_sum(array_column($products, 'stock_qty'));
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bidhaa / Stoo — Margreth POS</title>
</head>
<body>

<?php include "navbar.php"; ?>

<main class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
    <h1 class="topbar-title">📦 Bidhaa / Stoo</h1>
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
  <div class="summary-grid" style="grid-template-columns:repeat(2,1fr)">
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-box-seam"></i></div>
      <div class="sum-label">Aina za Nguo</div>
      <div class="sum-value"><?= count($products) ?></div>
    </div>
    <div class="sum-card">
      <div class="sum-icon"><i class="bi bi-stack"></i></div>
      <div class="sum-label">Pieces Zote</div>
      <div class="sum-value"><?= number_format($total_pieces) ?></div>
    </div>
  </div>

  <!-- FORM: ONGEZA NGUO MPYA -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><i class="bi bi-plus-circle"></i> Ongeza Nguo Mpya</div>
    <form method="POST">
      <?= csrf_field() ?> <!-- SECURITY TOKEN -->
      <input type="hidden" name="action_type" value="add_product">
      
      <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:10px" class="prod-form-grid">
        <div class="form-group">
          <label>Jina la Nguo</label>
          <input type="text" name="name" placeholder="Mf. Gauni la kijani" required>
        </div>
        <div class="form-group">
          <label>Type</label>
          <input type="text" name="type" placeholder="Gauni / Sketi / Shati" list="typeList" required>
          <datalist id="typeList">
            <?php foreach ($types_summary as $t): ?>
              <option value="<?= htmlspecialchars($t['type']) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="form-group">
          <label>Size</label>
          <input type="text" name="size" placeholder="S, M, L">
        </div>
        <div class="form-group">
          <label>Rangi</label>
          <input type="text" name="color" placeholder="Nyeusi">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:10px" class="prod-form-grid">
        <div class="form-group">
          <label style="color:var(--accent)"><b>Bei ya Kununua (TZS)</b></label>
          <input type="number" step="100" name="buying_price" id="buyPrice" required 
                 placeholder="15000" oninput="calcProfit()">
        </div>
        <div class="form-group">
          <label style="color:var(--success)"><b>Bei ya Kuuza (TZS)</b></label>
          <input type="number" step="100" name="selling_price" id="sellPrice" required 
                 placeholder="25000" oninput="calcProfit()">
        </div>
        <div class="form-group">
          <label>Idadi (Pieces)</label>
          <input type="number" name="stock_qty" value="1" min="1" required>
        </div>
      </div>

      <div id="profitBox" style="display:none;padding:10px 14px;background:var(--success-soft);border-radius:8px;margin-top:12px;font-size:14px;color:var(--success)">
        <i class="bi bi-graph-up-arrow"></i> Faida kwa kila moja: <b id="profitAmt">TZS 0</b>
      </div>

      <button type="submit" class="btn btn-primary" style="margin-top:14px">
        <i class="bi bi-check-circle"></i> Hifadhi Nguo
      </button>
    </form>
  </div>

  <!-- SUMMARY KWA TYPE -->
  <?php if (!empty($types_summary)): ?>
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><i class="bi bi-tags"></i> Muhtasari kwa Type</div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Type</th>
            <th>Aina (Models)</th>
            <th>Pieces</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($types_summary as $t): ?>
            <tr>
              <td><b><?= htmlspecialchars($t['type']) ?></b></td>
              <td><?= $t['items'] ?></td>
              <td><?= number_format($t['pieces']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- ORODHA YA NGUO — ACCORDION BY TYPE -->
  <div class="card">
    <div class="card-header"><i class="bi bi-list-ul"></i> Orodha ya Nguo</div>
    
    <?php if (empty($grouped)): ?>
      <div style="padding:30px;text-align:center;color:var(--text-muted)">
        Hakuna nguo bado. Ongeza kwanza.
      </div>
    <?php else: ?>
      <?php $first = true; foreach ($grouped as $type => $items): 
        $type_pieces = array_sum(array_column($items, 'stock_qty'));
        $type_models = count($items);
      ?>
        <div class="accordion <?= $first ? 'open' : '' ?>" style="margin:0;border-radius:0;border-bottom:1px solid var(--border-soft)">
          <button class="accordion-header" onclick="toggleAccordion(this)" style="border-radius:0">
            <span class="acc-title">
              <i class="bi bi-tag-fill" style="color:var(--accent)"></i>
              <b style="text-transform:uppercase;letter-spacing:0.5px"><?= htmlspecialchars($type) ?></b>
              <span class="count"><?= $type_models ?> aina</span>
            </span>
            <span style="display:flex;align-items:center;gap:10px">
              <span class="badge" style="background:#dcfce7;color:#166534"><?= number_format($type_pieces) ?> pieces</span>
              <i class="bi bi-chevron-down arrow"></i>
            </span>
          </button>
          <div class="accordion-body" style="padding:0">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Jina</th>
                    <th>Size</th>
                    <th>Rangi</th>
                    <th class="td-right">Kununua</th>
                    <th class="td-right">Kuuza</th>
                    <th class="td-right">Faida</th>
                    <th>Stock</th>
                    <th class="td-right">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($items as $p): 
                    $profit_per = ($p['selling_price'] ?? 0) - ($p['buying_price'] ?? 0);
                    $alert_threshold = $p['low_stock_alert'] ?? 3;
                  ?>
                    <tr <?= $p['stock_qty'] <= $alert_threshold ? 'style="background:#fff7ed"' : '' ?>>
                      <td><b><?= htmlspecialchars($p['name']) ?></b></td>
                      <td><?= htmlspecialchars($p['size'] ?: '—') ?></td>
                      <td><?= htmlspecialchars($p['color'] ?: '—') ?></td>
                      <td class="td-right">TZS <?= number_format($p['buying_price'] ?? 0, 0) ?></td>
                      <td class="td-right">TZS <?= number_format($p['selling_price'] ?? 0, 0) ?></td>
                      <td class="td-right">
                        <b style="color:<?= $profit_per > 0 ? 'var(--success)' : 'var(--danger, red)' ?>">
                          TZS <?= number_format($profit_per, 0) ?>
                        </b>
                      </td>
                      <td>
                        <?php if ($p['stock_qty'] <= 0): ?>
                          <span class="badge" style="background:#fee2e2;color:#991b1b">IMEISHA</span>
                        <?php elseif ($p['stock_qty'] <= $alert_threshold): ?>
                          <span class="badge" style="background:#fef3c7;color:#92400e"><?= $p['stock_qty'] ?> ⚠️</span>
                        <?php else: ?>
                          <b><?= $p['stock_qty'] ?></b>
                        <?php endif; ?>
                      </td>
                      <td class="td-right" style="white-space:nowrap">
                        <button class="fc-btn fc-add" 
                          onclick="openStockModal(<?= $p['id'] ?>, '<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>')">
                          <i class="bi bi-plus-lg"></i>
                        </button>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Futa <?= htmlspecialchars($p['name'], ENT_QUOTES) ?>?')">
                          <?= csrf_field() ?> <!-- SECURITY TOKEN -->
                          <input type="hidden" name="action_type" value="delete_product">
                          <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                          <button type="submit" class="fc-btn fc-minus"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php $first = false; endforeach; ?>
    <?php endif; ?>
  </div>
</main>

<!-- MODAL: ADD STOCK -->
<div class="modal-overlay" id="stockModal">
  <div class="modal">
    <form method="POST">
      <?= csrf_field() ?> <!-- SECURITY TOKEN -->
      <input type="hidden" name="action_type" value="add_stock">
      <input type="hidden" name="product_id" id="smProductId">
      <div class="modal-header">
        <h3><i class="bi bi-plus-circle"></i> Ongeza Stock</h3>
        <button type="button" onclick="closeModal('stockModal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Bidhaa</label>
          <input type="text" id="smProductName" readonly>
        </div>
        <div class="form-group">
          <label>Idadi ya Pieces</label>
          <input type="number" name="qty" min="1" value="1" required autofocus>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('stockModal')">Funga</button>
        <button type="submit" class="btn btn-primary">Ongeza</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleSidebar(){ document.body.classList.toggle('sidebar-open'); }
function toggleAccordion(btn) { btn.closest('.accordion').classList.toggle('open'); }
function openModal(id) { document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }

function openStockModal(id, name) {
  document.getElementById('smProductId').value = id;
  document.getElementById('smProductName').value = name;
  openModal('stockModal');
}

function calcProfit() {
  const buy = parseFloat(document.getElementById('buyPrice').value) || 0;
  const sell = parseFloat(document.getElementById('sellPrice').value) || 0;
  const box = document.getElementById('profitBox');
  if (buy > 0 && sell > 0) {
    const p = sell - buy;
    const el = document.getElementById('profitAmt');
    el.textContent = 'TZS ' + p.toLocaleString() + (p <= 0 ? '  ⚠️ HASARA!' : '');
    el.style.color = p <= 0 ? '#dc2626' : '';
    box.style.display = 'block';
  } else {
    box.style.display = 'none';
  }
}

document.querySelectorAll('.modal-overlay').forEach(ov => {
  ov.addEventListener('click', e => { if (e.target === ov) closeModal(ov.id); });
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(ov => closeModal(ov.id));
});
</script>

<style>
@media (max-width: 900px) {
  .prod-form-grid { grid-template-columns: 1fr !important; }
  .summary-grid { grid-template-columns: 1fr !important; }
}
</style>

</body>
</html>