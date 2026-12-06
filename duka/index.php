<?php
require_once 'config.php';
require_once 'helpers.php';
require_once 'lang.php';
require_login();

$stmt = $pdo->query("SELECT * FROM floats ORDER BY kundi, jina");
$floats_all = $stmt->fetchAll();

$mitandao = [];
$lipa = [];
$benki = [];
foreach ($floats_all as $f) {
    if ($f['kundi'] === 'mtandao') $mitandao[] = $f;
    elseif ($f['kundi'] === 'lipa') $lipa[] = $f;
    else $benki[] = $f;
}

$cash = get_cash($pdo);
?>
<!DOCTYPE html>
<html lang="<?= lugha() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Magretha Collection</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- ============ SIDEBAR ============ -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="fa-solid fa-crown"></i></div>
    <div class="brand-text">
      <div class="brand-name">MAGRETHA</div>
      <div class="brand-sub">Collection</div>
    </div>
    <button class="sidebar-close" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
  </div>

  <nav class="sidebar-nav">
    <a href="#" class="nav-item active" data-tab="dashboard">
      <i class="fa-solid fa-chart-line"></i><span><?= t('dashboard') ?></span>
    </a>
    <a href="#" class="nav-item" data-tab="duka">
      <i class="fa-solid fa-shirt"></i><span><?= t('duka') ?></span>
    </a>

    <!-- Uwakala dropdown -->
    <div class="nav-dropdown" id="navUwakala">
      <button class="nav-item nav-toggle" onclick="toggleNavDropdown('navUwakala')">
        <i class="fa-solid fa-money-bill-transfer"></i>
        <span><?= t('uwakala') ?></span>
        <i class="fa-solid fa-chevron-down nav-arrow"></i>
      </button>
      <div class="nav-sub">
        <a href="#" data-tab="uwakala-mitandao"><?= t('float_mitandao') ?></a>
        <a href="#" data-tab="uwakala-lipa"><?= t('float_lipa') ?></a>
        <a href="#" data-tab="uwakala-benki"><?= t('float_benki') ?></a>
        <a href="#" data-tab="uwakala-matumizi"><?= t('matumizi') ?></a>
        <a href="#" data-tab="uwakala-mtaji"><?= t('mtaji') ?></a>
      </div>
    </div>

    <a href="#" class="nav-item" data-tab="historia">
      <i class="fa-solid fa-clock-rotate-left"></i><span><?= t('historia') ?></span>
    </a>
    <a href="ripoti.php" class="nav-item">
      <i class="fa-solid fa-file-invoice-dollar"></i><span><?= t('ripoti') ?></span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['jina'], 0, 1)) ?></div>
      <div class="user-details">
        <div class="user-name"><?= clean($_SESSION['jina']) ?></div>
        <div class="user-role"><?= clean($_SESSION['role']) ?></div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">
      <i class="fa-solid fa-right-from-bracket"></i> <?= t('toka') ?>
    </a>
  </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ============ MAIN ============ -->
<div class="main">

  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
    <div class="topbar-title" id="pageTitle"><?= t('dashboard') ?></div>
    <div class="topbar-date" id="topbarDate"></div>
    <a href="?lang=<?= lugha() === 'sw' ? 'en' : 'sw' ?>" class="lang-btn">
      <i class="fa-solid fa-globe"></i>
      <?= lugha() === 'sw' ? 'EN' : 'SW' ?>
    </a>
  </header>

  <!-- ============ TAB: DASHBOARD ============ -->
  <div class="tab-panel active" id="panel-dashboard">

    <div class="grand-total">
      <div class="gt-label"><i class="fa-solid fa-sack-dollar"></i> <?= t('jumla_kuu') ?></div>
      <div class="gt-value" id="grandTotal">0 TZS</div>
      <div class="gt-sub"><?= t('float_sub') ?></div>
    </div>

    <div class="summary-grid">
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-wallet"></i></div>
        <div class="sum-label"><?= t('jumla_float') ?></div>
        <div class="sum-value" id="sumFloat">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        <div class="sum-label"><?= t('cash_in_hand') ?></div>
        <div class="sum-value" id="sumCash">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-shirt"></i></div>
        <div class="sum-label"><?= t('mauzo_nguo') ?></div>
        <div class="sum-value" id="sumNguo">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-coins"></i></div>
        <div class="sum-label"><?= t('faida_lipa') ?></div>
        <div class="sum-value" id="sumFaida">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-vault"></i></div>
        <div class="sum-label"><?= t('mtaji') ?></div>
        <div class="sum-value" id="sumMtaji">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-receipt"></i></div>
        <div class="sum-label"><?= t('matumizi') ?></div>
        <div class="sum-value" id="sumMatumizi">0</div>
      </div>
    </div>

    <!-- ACCORDION: FLOAT MITANDAO -->
    <div class="accordion open">
      <button class="accordion-header" onclick="toggleAccordion(this)">
        <span class="acc-title">
          <i class="fa-solid fa-mobile-screen"></i>
          <?= t('float_mitandao') ?>
          <span class="count"><?= count($mitandao) ?></span>
        </span>
        <i class="fa-solid fa-chevron-down arrow"></i>
      </button>
      <div class="accordion-body">
        <div class="float-grid">
          <?php foreach ($mitandao as $f): ?>
            <div class="float-card">
              <div class="fc-name"><?= clean($f['jina']) ?></div>
              <div class="fc-value" id="float-<?= md5($f['jina']) ?>"><?= fmt($f['salio']) ?></div>
              <div class="fc-actions">
                <button class="fc-btn fc-add" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'in')">
                  <i class="fa-solid fa-arrow-down"></i> <?= t('weka') ?>
                </button>
                <button class="fc-btn fc-minus" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'out')">
                  <i class="fa-solid fa-arrow-up"></i> <?= t('toa') ?>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- ACCORDION: LIPA NAMBA -->
    <div class="accordion">
      <button class="accordion-header" onclick="toggleAccordion(this)">
        <span class="acc-title">
          <i class="fa-solid fa-hashtag"></i>
          <?= t('float_lipa') ?>
          <span class="count"><?= count($lipa) ?></span>
        </span>
        <i class="fa-solid fa-chevron-down arrow"></i>
      </button>
      <div class="accordion-body">
        <div class="float-grid">
          <?php foreach ($lipa as $f): ?>
            <div class="float-card">
              <div class="fc-name"><?= clean($f['jina']) ?></div>
              <div class="fc-value" id="float-<?= md5($f['jina']) ?>"><?= fmt($f['salio']) ?></div>
              <div class="fc-faida" id="faida-<?= md5($f['jina']) ?>">💰 <?= t('faida') ?>: 0</div>
              <div class="fc-actions">
                <button class="fc-btn fc-add" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'in')">
                  <i class="fa-solid fa-arrow-down"></i> <?= t('weka') ?>
                </button>
                <button class="fc-btn fc-minus" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'out')">
                  <i class="fa-solid fa-arrow-up"></i> <?= t('toa') ?>
                </button>
                <button class="fc-btn fc-faida" onclick="ongezaFaida('<?= clean($f['jina']) ?>')">
                  <i class="fa-solid fa-coins"></i> <?= t('faida') ?>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- ACCORDION: BENKI -->
    <div class="accordion">
      <button class="accordion-header" onclick="toggleAccordion(this)">
        <span class="acc-title">
          <i class="fa-solid fa-building-columns"></i>
          <?= t('float_benki') ?>
          <span class="count"><?= count($benki) ?></span>
        </span>
        <i class="fa-solid fa-chevron-down arrow"></i>
      </button>
      <div class="accordion-body">
        <div class="float-grid">
          <?php foreach ($benki as $f): ?>
            <div class="float-card">
              <div class="fc-name"><?= clean($f['jina']) ?></div>
              <div class="fc-value" id="float-<?= md5($f['jina']) ?>"><?= fmt($f['salio']) ?></div>
              <div class="fc-actions">
                <button class="fc-btn fc-add" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'in')">
                  <i class="fa-solid fa-arrow-down"></i> <?= t('weka') ?>
                </button>
                <button class="fc-btn fc-minus" onclick="badiliFloat('<?= clean($f['jina']) ?>', 'out')">
                  <i class="fa-solid fa-arrow-up"></i> <?= t('toa') ?>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>

  <!-- ============ TAB: DUKA ============ -->
  <div class="tab-panel" id="panel-duka">
    <div class="summary-grid summary-grid-2">
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-cash-register"></i></div>
        <div class="sum-label"><?= t('jumla_mauzo') ?></div>
        <div class="sum-value" id="dukaTotal">0</div>
      </div>
      <div class="sum-card">
        <div class="sum-icon"><i class="fa-solid fa-calendar-day"></i></div>
        <div class="sum-label"><?= t('mauzo_leo') ?></div>
        <div class="sum-value" id="dukaToday">0</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="fa-solid fa-plus-circle"></i> <?= t('ongeza_mauzo') ?></div>
      <div class="form-row">
        <div class="form-group">
          <label><?= t('tarehe') ?></label>
          <input type="date" id="dukaTarehe">
        </div>
        <div class="form-group">
          <label><?= t('maelezo_nguo') ?></label>
          <input type="text" id="dukaMaelezo" placeholder="mfano: Suruali jean">
        </div>
        <div class="form-group">
          <label><?= t('kiasi_tzs') ?></label>
          <input type="number" id="dukaKiasi" placeholder="25000" inputmode="numeric">
        </div>
        <button class="btn btn-primary" onclick="ongezaMauzo()">
          <i class="fa-solid fa-check"></i> <?= t('ongeza') ?>
        </button>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="fa-solid fa-list"></i> <?= t('orodha_mauzo') ?></div>
      <div id="dukaList"><div class="empty"><?= t('hakuna_mauzo') ?></div></div>
    </div>
  </div>

  <!-- ============ TAB: UWAKALA (Sub-tabs) ============ -->
  <div class="tab-panel" id="panel-uwakala">
    <div class="subtabs">
      <button class="subtab active" data-sub="mitandao"><?= t('float_mitandao') ?></button>
      <button class="subtab" data-sub="lipa"><?= t('float_lipa') ?></button>
      <button class="subtab" data-sub="benki"><?= t('float_benki') ?></button>
      <button class="subtab" data-sub="matumizi"><?= t('matumizi') ?></button>
      <button class="subtab" data-sub="mtaji"><?= t('mtaji') ?></button>
    </div>

    <!-- Sub: Mitandao -->
    <div class="subpanel active" id="sub-mitandao">
      <div id="uwakalaMitandao"></div>
    </div>

    <!-- Sub: Lipa -->
    <div class="subpanel" id="sub-lipa">
      <div id="uwakalaLipa"></div>
    </div>

    <!-- Sub: Benki -->
    <div class="subpanel" id="sub-benki">
      <div id="uwakalaBenki"></div>
    </div>

    <!-- Sub: Matumizi -->
    <div class="subpanel" id="sub-matumizi">
      <div class="card">
        <div class="card-header"><i class="fa-solid fa-receipt"></i> <?= t('matumizi') ?></div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('maelezo') ?></label>
            <input type="text" id="expMaelezo" placeholder="mfano: Umeme">
          </div>
          <div class="form-group">
            <label><?= t('kiasi') ?></label>
            <input type="number" id="expKiasi" placeholder="20000" inputmode="numeric">
          </div>
          <button class="btn btn-danger" onclick="ongezaMatumizi()">
            <i class="fa-solid fa-minus"></i> <?= t('toa') ?>
          </button>
        </div>
        <div id="expList" style="margin-top:12px"></div>
        <div class="line-total"><?= t('jumla_matumizi') ?>: <b id="subExp" style="color:#dc2626">0 TZS</b></div>
      </div>
    </div>

    <!-- Sub: Mtaji -->
    <div class="subpanel" id="sub-mtaji">
      <div class="card">
        <div class="card-header"><i class="fa-solid fa-vault"></i> <?= t('mtaji') ?></div>
        <div class="form-row">
          <div class="form-group" style="flex:2">
            <label><?= t('ongeza_mtaji') ?></label>
            <input type="number" id="capKiasi" placeholder="100000" inputmode="numeric">
          </div>
          <button class="btn btn-primary" onclick="ongezaMtaji()">
            <i class="fa-solid fa-plus"></i> <?= t('ongeza') ?>
          </button>
        </div>
        <div id="capList" style="margin-top:12px"></div>
        <div class="line-total"><?= t('jumla_mtaji') ?>: <b id="subCap" style="color:#0891b2">0 TZS</b></div>
      </div>
    </div>

    <!-- Cash in hand (juu ya kila kitu) -->
    <div class="card" style="margin-top:20px">
      <div class="card-header"><i class="fa-solid fa-hand-holding-dollar"></i> <?= t('cash_in_hand') ?></div>
      <div class="form-row">
        <div class="form-group" style="flex:2">
          <label><?= t('weka_cash') ?></label>
          <input type="number" id="cashInput" placeholder="500000" inputmode="numeric">
        </div>
        <button class="btn btn-primary" onclick="wekaCash()">
          <i class="fa-solid fa-check"></i> <?= t('weka') ?>
        </button>
      </div>
      <div class="cash-line"><?= t('cash_sasa') ?>: <b id="cashLine">0 TZS</b></div>
    </div>
  </div>

  <!-- ============ TAB: HISTORIA ============ -->
  <div class="tab-panel" id="panel-historia">
    <div class="card">
      <div class="card-header"><i class="fa-solid fa-clock-rotate-left"></i> <?= t('historia_yote') ?></div>
      <div id="historiaList"><div class="empty"><?= t('hakuna_historia') ?></div></div>
    </div>
  </div>

</div>

<!-- MODAL: Kuweka / Kutoa -->
<div class="modal-overlay" id="modalFloat" onclick="kamaNje(event, 'modalFloat')">
  <div class="modal" onclick="event.stopPropagation()">
    <div class="modal-header">
      <h3 id="modalFloatTitle"><?= t('weka') ?></h3>
      <button onclick="fungaModal('modalFloat')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <label><?= t('jina_namba') ?></label>
      <input type="text" id="mfJina" readonly>

      <label><?= t('aina_mabadiliko') ?></label>
      <select id="mfDirection">
        <option value="in">📥 <?= t('weka') ?> (<?= t('weka_desc') ?>)</option>
        <option value="out">📤 <?= t('toa') ?> (<?= t('toa_desc') ?>)</option>
      </select>

      <label><?= t('kiasi_tzs') ?></label>
      <input type="number" id="mfKiasi" placeholder="50000" inputmode="numeric" autofocus>

      <label><?= t('maelezo_hiari') ?></label>
      <input type="text" id="mfMaelezo" placeholder="mfano: Mteja amechukua pesa">

      <button class="btn btn-primary btn-block" onclick="thibitishaFloat()">
        <i class="fa-solid fa-check"></i> <?= t('thibitisha') ?>
      </button>
    </div>
  </div>
</div>

<!-- MODAL: Faida -->
<div class="modal-overlay" id="modalFaida" onclick="kamaNje(event, 'modalFaida')">
  <div class="modal" onclick="event.stopPropagation()">
    <div class="modal-header">
      <h3><?= t('ongeza_faida') ?></h3>
      <button onclick="fungaModal('modalFaida')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <label><?= t('float_lipa') ?></label>
      <input type="text" id="mfaJina" readonly>

      <label><?= t('kiasi_faida') ?></label>
      <input type="number" id="mfaKiasi" placeholder="5000" inputmode="numeric" autofocus>

      <button class="btn btn-primary btn-block" onclick="thibitishaFaida()">
        <i class="fa-solid fa-coins"></i> <?= t('ongeza_faida') ?>
      </button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const LANG = '<?= lugha() ?>';
const TEXT = {
    sw: {
        confirm_futa: 'Una uhakika unataka kufuta?',
        hakuna_mauzo: 'Hakuna mauzo bado.',
        hakuna_matumizi: 'Hakuna matumizi bado.',
        hakuna_mtaji: 'Hakuna mtaji bado.',
        hakuna_historia: 'Hakuna historia bado.',
        weka_kiasi_sahihi: 'Weka kiasi sahihi!',
        weka_maelezo: 'Weka maelezo!',
        weka: 'Kuweka',
        toa: 'Kutoa',
        weka_desc: 'Ongeza kwenye float',
        toa_desc: 'Punguza kwenye float'
    },
    en: {
        confirm_futa: 'Are you sure you want to delete?',
        hakuna_mauzo: 'No sales yet.',
        hakuna_matumizi: 'No expenses yet.',
        hakuna_mtaji: 'No capital yet.',
        hakuna_historia: 'No history yet.',
        weka_kiasi_sahihi: 'Enter a valid amount!',
        weka_maelezo: 'Enter description!',
        weka: 'Deposit',
        toa: 'Withdraw',
        weka_desc: 'Add to float',
        toa_desc: 'Reduce from float'
    }
};
function t_js(key) {
    return (TEXT[LANG] && TEXT[LANG][key]) || key;
}

/* ===== UI HELPERS ===== */
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
}

function toggleNavDropdown(id) {
    const el = document.getElementById(id);
    el.classList.toggle('open');
}

function toggleAccordion(btn) {
    btn.closest('.accordion').classList.toggle('open');
}

/* ===== TABS ===== */
document.querySelectorAll('.nav-item[data-tab]').forEach(el => {
    el.addEventListener('click', (e) => {
        e.preventDefault();
        const tab = el.dataset.tab;
        // top-level nav (dashboard, duka, historia)
        if (['dashboard','duka','historia'].includes(tab)) {
            switchTab(tab);
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            el.classList.add('active');
        }
    });
});

// Sub-nav (Uwakala)
document.querySelectorAll('.nav-sub a').forEach(el => {
    el.addEventListener('click', (e) => {
        e.preventDefault();
        const tab = el.dataset.tab;
        switchTab('uwakala');
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        document.querySelector('.nav-toggle').classList.add('active');

        // switch subpanel
        const sub = tab.replace('uwakala-', '');
        document.querySelectorAll('.subtab').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.subpanel').forEach(p => p.classList.remove('active'));
        const targetBtn = document.querySelector(`.subtab[data-sub="${sub}"]`);
        if (targetBtn) targetBtn.classList.add('active');
        const targetPanel = document.getElementById('sub-' + sub);
        if (targetPanel) targetPanel.classList.add('active');
    });
});

function switchTab(name) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    const panel = document.getElementById('panel-' + name);
    if (panel) panel.classList.add('active');
    const title = document.getElementById('pageTitle');
    if (title) title.textContent = name.charAt(0).toUpperCase() + name.slice(1);
}

// Sub-tabs
document.querySelectorAll('.subtab').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.subtab').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.subpanel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        const panel = document.getElementById('sub-' + btn.dataset.sub);
        if (panel) panel.classList.add('active');
    });
});

/* ===== DATE ===== */
(function() {
    const d = new Date();
    const opts = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
    const el = document.getElementById('topbarDate');
    if (el) el.textContent = d.toLocaleDateString(LANG === 'sw' ? 'sw-TZ' : 'en-US', opts);
})();
</script>

<script src="assets/app.js"></script>
</body>
</html>