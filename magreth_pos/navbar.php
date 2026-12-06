<?php require_once "config.php"; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/style.css">

<?php 
$u = current_user();
$current_page = basename($_SERVER['PHP_SELF']);
$wakala_pages = ['wakala.php', 'ripoti_wakala.php', 'kamisheni.php'];
$duka_pages   = ['duka.php', 'products.php'];
?>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon" style="background:#fef3c7;color:#d97706">
      <span style="font-size:20px;line-height:1">👑</span>
    </div>
    <div>
      <div class="brand-name">OFFIT COLLECTION</div>
      <div class="brand-sub"><?= __t("brand_sub") ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">

    <!-- DASHBOARD -->
    <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
      <i class="bi bi-speedometer2"></i> <?= __t("nav_dashboard") ?>
    </a>

    <!-- WAKALA / AGENT DROPDOWN -->
    <div class="nav-dropdown <?= in_array($current_page, $wakala_pages) ? 'open' : '' ?>" id="navWakala">
      <button class="nav-item nav-toggle <?= in_array($current_page, $wakala_pages) ? 'active' : '' ?>" onclick="toggleNavDropdown('navWakala')">
        <i class="bi bi-phone-flip"></i>
        <span><?= __t("wakala_ops") ?></span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </button>
      <div class="nav-sub">
        <a href="wakala.php" class="<?= $current_page == 'wakala.php' ? 'active' : '' ?>">
          <i class="bi bi-arrow-left-right" style="font-size:12px;margin-right:4px"></i>
          <?= __t("nav_new_tx") ?>
        </a>
        <a href="ripoti_wakala.php" class="<?= $current_page == 'ripoti_wakala.php' ? 'active' : '' ?>">
          <i class="bi bi-bar-chart" style="font-size:12px;margin-right:4px"></i>
          <?= __t("nav_wakala_reports") ?>
        </a>
        <a href="kamisheni.php" class="<?= $current_page == 'kamisheni.php' ? 'active' : '' ?>">
          <i class="bi bi-cash-stack" style="font-size:12px;margin-right:4px"></i>
          <?= __t("nav_commission") ?>
        </a>
      </div>
    </div>

    <!-- CLOTHES / SHOP DROPDOWN -->
    <div class="nav-dropdown <?= in_array($current_page, $duka_pages) ? 'open' : '' ?>" id="navDuka">
      <button class="nav-item nav-toggle <?= in_array($current_page, $duka_pages) ? 'active' : '' ?>" onclick="toggleNavDropdown('navDuka')">
        <i class="bi bi-bag-heart"></i>
        <span><?= __t("clothes_shop") ?></span>
        <i class="bi bi-chevron-down nav-arrow"></i>
      </button>
      <div class="nav-sub">
        <a href="duka.php" class="<?= $current_page == 'duka.php' ? 'active' : '' ?>">
          <i class="bi bi-cart-check" style="font-size:12px;margin-right:4px"></i>
          <?= __t("nav_shop_sales") ?>
        </a>
        <a href="products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>">
          <i class="bi bi-box-seam" style="font-size:12px;margin-right:4px"></i>
          <?= __t("nav_products") ?>
        </a>
      </div>
    </div>

    <!-- EXPENSES -->
    <a href="matumizi.php" class="nav-item <?= $current_page == 'matumizi.php' ? 'active' : '' ?>">
      <i class="bi bi-wallet2"></i> <?= __t("expenses") ?>
    </a>

    <!-- REPORTS -->
    <a href="ripoti.php" class="nav-item <?= $current_page == 'ripoti.php' ? 'active' : '' ?>">
      <i class="bi bi-bar-chart-line"></i> <?= __t("reports") ?>
    </a>

    <!-- ✅ ADMIN ONLY: USERS PAGE (Restored & Secure) -->
    <?php if (strtolower($_SESSION['role'] ?? '') === 'admin'): ?>
      <a href="users.php" class="nav-item <?= $current_page == 'users.php' ? 'active' : '' ?>" style="margin-top: 8px; border-top: 1px solid var(--border-soft); padding-top: 12px; border-radius: 0;">
        <i class="bi bi-people"></i> Watumiaji
      </a>
    <?php endif; ?>

  </nav>

  <!-- ===== OWNER FOOTER ===== -->
  <div class="sidebar-footer">

    <!-- Boss Message -->
    <div class="brand-message">
      <div class="bm-icon">👑</div>
      <div class="bm-text">
        <div class="bm-title"><?= $lang == 'sw' ? 'Karibu tena Boss' : 'Welcome back, Boss' ?></div>
        <div class="bm-sub"><?= $lang == 'sw' ? 'Endesha himaya yako' : 'Run your empire' ?></div>
      </div>
    </div>

    <!-- User Info -->
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($u['full_name'], 0, 1)) ?></div>
      <div style="flex:1;min-width:0">
        <div class="user-name"><?= htmlspecialchars($u['full_name']) ?></div>
        <div class="user-role"><?= htmlspecialchars($u['role']) ?></div>
      </div>
    </div>

    <!-- Logout -->
    <a href="logout.php" class="logout-btn">
      <i class="bi bi-box-arrow-right"></i> <?= __t("logout") ?>
    </a>
  </div>
</aside>

<script>
function toggleNavDropdown(id) {
  document.getElementById(id).classList.toggle('open');
}
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}
</script>

<style>
/* ===== BOSS MESSAGE CARD ===== */
.brand-message {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border-radius: 10px;
  margin-bottom: 12px;
  border: 1px solid #fcd34d;
}

.bm-icon {
  font-size: 22px;
  flex-shrink: 0;
  line-height: 1;
}

.bm-text { flex: 1; min-width: 0; }

.bm-title {
  font-size: 12px;
  font-weight: 700;
  color: #92400e;
  margin-bottom: 2px;
  line-height: 1.3;
}

.bm-sub {
  font-size: 10.5px;
  color: #78350f;
  line-height: 1.3;
}

/* ===== LOGOUT BUTTON ===== */
.logout-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  font-size: 13px;
  color: var(--text-soft);
  border-radius: 8px;
  text-decoration: none;
  margin-top: 4px;
  transition: all 0.15s;
}

.logout-btn:hover {
  background: #fef2f2;
  color: #dc2626;
}
</style>