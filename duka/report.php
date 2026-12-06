<?php
require_once 'config.php';
require_once 'helpers.php';
require_once 'lang.php';
require_login();

$mwezi = $_GET['mwezi'] ?? date('Y-m');
$mwaka = substr($mwezi, 0, 4);
$mwezi_num = substr($mwezi, 5, 2);

$jina_miezi = [
    'sw' => [
        '01'=>'Januari','02'=>'Februari','03'=>'Machi','04'=>'Aprili',
        '05'=>'Mei','06'=>'Juni','07'=>'Julai','08'=>'Agosti',
        '09'=>'Septemba','10'=>'Oktoba','11'=>'Novemba','12'=>'Desemba'
    ],
    'en' => [
        '01'=>'January','02'=>'February','03'=>'March','04'=>'April',
        '05'=>'May','06'=>'June','07'=>'July','08'=>'August',
        '09'=>'September','10'=>'October','11'=>'November','12'=>'December'
    ]
];
?>
<!DOCTYPE html>
<html lang="<?= lugha() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('ripoti') ?> — Magreth Collection</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/style.css">
<style>
  .lang-btn {
    display: flex; align-items: center; gap: 6px;
    padding: 8px 14px;
    background: linear-gradient(135deg, #ec4899, #a855f7);
    color: #fff; border: none; border-radius: 10px;
    font-size: 13px; font-weight: 700; font-family: inherit;
    cursor: pointer; text-decoration: none; transition: all 0.2s;
    box-shadow: 0 4px 12px rgba(168, 85, 247, 0.3);
  }
  .lang-btn:hover { transform: translateY(-1px); }

  .siku-row {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 0; border-bottom: 1px solid #f3f4f6;
    cursor: pointer; transition: background 0.2s;
  }
  .siku-row:hover { background: #faf5ff; margin: 0 -12px; padding-left: 12px; padding-right: 12px; border-radius: 10px; }
  .siku-row:last-child { border-bottom: none; }
  .siku-date { min-width: 70px; font-weight: 800; font-size: 16px; color: var(--purple); }
  .siku-date .day-name { font-size: 11px; color: var(--gray); font-weight: 600; display: block; }
  .siku-info { flex: 1; }
  .siku-info .li-t1 { font-size: 14px; font-weight: 700; }
  .siku-info .li-t2 { font-size: 12px; color: var(--gray); margin-top: 2px; }
  .siku-icon {
    width: 36px; height: 36px; border-radius: 10px;
    background: var(--gradient); color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 15px;
  }

  .report-table {
    background: #fff; border-radius: 14px; overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 8px;
  }
  .rt-row {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 16px; border-bottom: 1px solid #f3f4f6; flex-wrap: wrap;
  }
  .rt-row:last-child { border-bottom: none; }
  .rt-row.header {
    background: linear-gradient(135deg, #faf5ff, #f3e8ff);
    font-weight: 800; font-size: 11px;
    text-transform: uppercase; letter-spacing: 0.5px;
    color: var(--purple);
  }
  .rt-col { flex: 1; min-width: 90px; }
  .rt-col.name { min-width: 150px; font-weight: 700; font-size: 13px; color: var(--dark); }
  .rt-col.num { text-align: right; font-size: 13px; font-weight: 700; }
  .rt-col.pos { color: #059669; }
  .rt-col.neg { color: #dc2626; }
  .rt-row.total-row {
    background: linear-gradient(135deg, #ec4899, #a855f7);
    color: #fff; font-weight: 800; border-bottom: none;
  }
  .rt-row.total-row .rt-col { color: #fff; }

  .modal-section { margin-bottom: 20px; }
  .modal-section-title {
    font-size: 12px; font-weight: 800; color: var(--purple);
    text-transform: uppercase; letter-spacing: 0.5px;
    margin-bottom: 8px; padding-bottom: 6px;
    border-bottom: 2px solid #f3e8ff;
    display: flex; align-items: center; gap: 6px;
  }
  .modal-item {
    display: flex; justify-content: space-between;
    padding: 7px 0; font-size: 13px; border-bottom: 1px dashed #f3f4f6;
  }
  .modal-item:last-child { border-bottom: none; }
  .modal-item .name { color: #4b5563; }
  .modal-item .val { font-weight: 700; color: var(--dark); }
  .modal-item .val.pos { color: #059669; }
  .modal-item .val.neg { color: #dc2626; }

  /* ============ PRINT STYLES ============ */
  @media print {
    .sidebar, .sidebar-overlay, .menu-btn, .lang-btn, .no-print,
    .topbar-date, .toast, .modal-overlay, .print-hide {
      display: none !important;
    }
    .main { margin-left: 0 !important; }
    .topbar {
      position: static !important;
      box-shadow: none !important;
      border-bottom: 2px solid #a855f7 !important;
      padding: 8px 0 !important;
    }
    .topbar-title { font-size: 20px !important; font-weight: 800 !important; }
    body { background: #fff !important; font-size: 11pt; }
    .tab-panel { padding: 0 !important; }
    .card, .grand-total, .sum-card, .report-table, .float-card {
      box-shadow: none !important;
      page-break-inside: avoid;
      border: 1px solid #e5e7eb !important;
    }
    .grand-total {
      background: #ec4899 !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
      color: #fff !important;
    }
    .sum-card {
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .section-title {
      page-break-after: avoid;
      margin-top: 12px !important;
      margin-bottom: 6px !important;
    }
    .siku-row { page-break-inside: avoid; cursor: default; }
    .rt-row { page-break-inside: avoid; }
    .rt-row.total-row {
      background: #ec4899 !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    h1, h2, h3 { page-break-after: avoid; }
    .print-header {
      display: block !important;
      text-align: center;
      margin-bottom: 18px;
      padding-bottom: 10px;
      border-bottom: 2px solid #a855f7;
    }
    .print-header h1 {
      font-size: 22px;
      color: #a855f7;
      margin: 0 0 4px;
      font-weight: 800;
    }
    .print-header p { color: #6b7280; margin: 0; font-size: 12px; }
  }
  .print-header { display: none; }

  @media (max-width: 700px) {
    .rt-col { min-width: 70px; font-size: 12px; }
    .rt-col.name { min-width: 110px; font-size: 12px; }
    .rt-row.header { display: none; }
    .rt-row { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; }
    .rt-col.name { grid-column: 1 / -1; font-size: 13px; margin-bottom: 4px; }
  }
</style>
</head>
<body>

<!-- PRINT HEADER -->
<div class="print-header">
  <h1>MAGRETHA COLLECTION</h1>
  <p><?= t('ripoti') ?> — <?= $jina_miezi[lugha()][$mwezi_num] . ' ' . $mwaka ?></p>
</div>

<!-- SIDEBAR -->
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
    <a href="index.php" class="nav-item"><i class="fa-solid fa-chart-line"></i><span><?= t('dashboard') ?></span></a>
    <a href="index.php#duka" class="nav-item"><i class="fa-solid fa-shirt"></i><span><?= t('duka') ?></span></a>
    <a href="index.php#uwakala" class="nav-item"><i class="fa-solid fa-money-bill-transfer"></i><span><?= t('uwakala') ?></span></a>
    <a href="index.php#historia" class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i><span><?= t('historia') ?></span></a>
    <a href="ripoti.php" class="nav-item active"><i class="fa-solid fa-file-invoice-dollar"></i><span><?= t('ripoti') ?></span></a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['jina'], 0, 1)) ?></div>
      <div class="user-details">
        <div class="user-name"><?= clean($_SESSION['jina']) ?></div>
        <div class="user-role"><?= clean($_SESSION['role']) ?></div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <?= t('toka') ?></a>
  </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
    <div class="topbar-title"><?= t('ripoti') ?></div>
    <div class="topbar-date"><?= $jina_miezi[lugha()][$mwezi_num] . ' ' . $mwaka ?></div>
    <button onclick="chapisha()" class="lang-btn no-print" style="background: linear-gradient(135deg, #0891b2, #06b6d4);">
      <i class="fa-solid fa-print"></i> <?= lugha() === 'sw' ? 'Chapisha' : 'Print' ?>
    </button>
    <a href="?lang=<?= lugha() === 'sw' ? 'en' : 'sw' ?>&mwezi=<?= $mwezi ?>" class="lang-btn">
      <i class="fa-solid fa-globe"></i>
      <?= lugha() === 'sw' ? 'EN' : 'SW' ?>
    </a>
  </header>

  <div class="tab-panel active">

    <div class="card no-print">
      <div class="form-row">
        <div class="form-group" style="flex:2">
          <label><?= lugha() === 'sw' ? 'Chagua Mwezi' : 'Select Month' ?></label>
          <input type="month" id="chaguaMwezi" value="<?= $mwezi ?>" onchange="badiliMwezi()">
        </div>
      </div>
    </div>

    <div class="grand-total">
      <div class="gt-label"><i class="fa-solid fa-sack-dollar"></i> <?= t('jumla_kuu') ?></div>
      <div class="gt-value" id="mweziJumla">0 TZS</div>
      <div class="gt-sub"><?= $jina_miezi[lugha()][$mwezi_num] . ' ' . $mwaka ?></div>
    </div>

    <div class="summary-grid">
      <div class="sum-card sum-blue">
        <div class="sum-icon"><i class="fa-solid fa-wallet"></i></div>
        <div class="sum-label"><?= t('jumla_float') ?></div>
        <div class="sum-value" id="mFloat">0</div>
      </div>
      <div class="sum-card sum-green">
        <div class="sum-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        <div class="sum-label"><?= t('cash_in_hand') ?></div>
        <div class="sum-value" id="mCash">0</div>
      </div>
      <div class="sum-card sum-pink">
        <div class="sum-icon"><i class="fa-solid fa-shirt"></i></div>
        <div class="sum-label"><?= t('mauzo_nguo') ?></div>
        <div class="sum-value" id="mNguo">0</div>
      </div>
      <div class="sum-card sum-cyan">
        <div class="sum-icon"><i class="fa-solid fa-coins"></i></div>
        <div class="sum-label"><?= t('faida_lipa') ?></div>
        <div class="sum-value" id="mFaida">0</div>
      </div>
      <div class="sum-card sum-purple">
        <div class="sum-icon"><i class="fa-solid fa-vault"></i></div>
        <div class="sum-label"><?= t('mtaji') ?></div>
        <div class="sum-value" id="mMtaji">0</div>
      </div>
      <div class="sum-card sum-red">
        <div class="sum-icon"><i class="fa-solid fa-receipt"></i></div>
        <div class="sum-label"><?= t('matumizi') ?></div>
        <div class="sum-value" id="mMatumizi">0</div>
      </div>
    </div>

    <div class="section-title"><i class="fa-solid fa-mobile-screen"></i> <?= t('float_mitandao') ?> — <?= lugha() === 'sw' ? 'Miamala ya Mwezi' : 'Monthly Transactions' ?></div>
    <div id="ripotiMitandao" class="report-table"></div>

    <div class="section-title"><i class="fa-solid fa-hashtag"></i> <?= t('float_lipa') ?> — <?= lugha() === 'sw' ? 'Miamala ya Mwezi' : 'Monthly Transactions' ?></div>
    <div id="ripotiLipa" class="report-table"></div>

    <div class="section-title"><i class="fa-solid fa-building-columns"></i> <?= t('float_benki') ?> — <?= lugha() === 'sw' ? 'Miamala ya Mwezi' : 'Monthly Transactions' ?></div>
    <div id="ripotiBenki" class="report-table"></div>

    <div class="card">
      <div class="card-header"><i class="fa-solid fa-calendar-days"></i> <?= lugha() === 'sw' ? 'Orodha ya Siku za Mwezi' : 'Days of the Month' ?></div>
      <div id="sikuList"><div class="empty"><?= lugha() === 'sw' ? 'Inapakia...' : 'Loading...' ?></div></div>
    </div>

  </div>
</div>

<!-- MODAL: Siku -->
<div class="modal-overlay no-print" id="modalSiku" onclick="kamaNje(event, 'modalSiku')">
  <div class="modal" onclick="event.stopPropagation()" style="max-width: 700px;">
    <div class="modal-header">
      <h3 id="modalSikuTitle"><?= lugha() === 'sw' ? 'Maelezo ya Siku' : 'Day Details' ?></h3>
      <button onclick="fungaModal('modalSiku')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="modalSikuBody"><?= lugha() === 'sw' ? 'Inapakia...' : 'Loading...' ?></div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const LANG = '<?= lugha() ?>';
const MWEZI = '<?= $mwezi ?>';
const JINA_MIEZI = <?= json_encode($jina_miezi[lugha()]) ?>;

const TEXT = {
  sw: {
    jumla: 'JUMLA',
    chagua_mwezi: 'Chagua Mwezi',
    chapisha: 'Chapisha',
    inapakia: 'Inapakia...',
    kosa: 'Kosa',
    hakuna_data: 'Hakuna data',
    tarehe: 'Tarehe',
    mauzo: 'Mauzo',
    faida: 'Faida',
    matumizi: 'Matumizi',
    float_in: 'Toa',
    float_out: 'Weka',
    jumla_kuu_siku: 'JUMLA KUU YA SIKU',
    maelezo: 'Maelezo',
    mauzo_nguo: 'Mauzo ya Nguo',
    faida_lipa: 'Faida ya Lipa',
    matumizi_sec: 'Matumizi',
    mtaji_sec: 'Mtaji',
    float_siku: 'Float — Miamala ya Siku',
    hakuna_miamala: 'Hakuna miamala',
    siku_jina: ['Jumapili','Jumatatu','Jumanji','Jumatano','Alhamisi','Ijumaa','Jumamosi']
  },
  en: {
    jumla: 'TOTAL',
    chagua_mwezi: 'Select Month',
    chapisha: 'Print',
    inapakia: 'Loading...',
    kosa: 'Error',
    hakuna_data: 'No data',
    tarehe: 'Date',
    mauzo: 'Sales',
    faida: 'Profit',
    matumizi: 'Expenses',
    float_in: 'Withdraw',
    float_out: 'Deposit',
    jumla_kuu_siku: 'GRAND TOTAL FOR THE DAY',
    maelezo: 'Description',
    mauzo_nguo: 'Clothing Sales',
    faida_lipa: 'Lipa Profit',
    matumizi_sec: 'Expenses',
    mtaji_sec: 'Capital',
    float_siku: 'Float — Daily Transactions',
    hakuna_miamala: 'No transactions',
    siku_jina: ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']
  }
};
function t_js(key) { return (TEXT[LANG] && TEXT[LANG][key]) || key; }

function fmt(n) { return (Number(n) || 0).toLocaleString('en-US'); }
function tzs(n) { return fmt(n) + ' TZS'; }

function toast(msg, type) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast show ' + (type || '');
  clearTimeout(t._to);
  t._to = setTimeout(() => { t.className = 'toast ' + (type || ''); }, 3000);
}

async function api(action, data = {}) {
  const fd = new FormData();
  fd.append('action', action);
  for (const k in data) fd.append(k, data[k]);
  try {
    const res = await fetch('api.php', { method: 'POST', body: fd });
    return await res.json();
  } catch (err) {
    return { ok: false, msg: 'Hitilafu: ' + err.message };
  }
}

function badiliMwezi() {
  const m = document.getElementById('chaguaMwezi').value;
  window.location.href = 'ripoti.php?mwezi=' + m + '&lang=' + LANG;
}

function chapisha() { window.print(); }

async function pakuaRipoti() {
  const res = await api('ripoti_mwezi', { mwezi: MWEZI });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  const d = res.data;

  document.getElementById('mweziJumla').textContent = tzs(d.jumla_kuu);
  document.getElementById('mFloat').textContent = fmt(d.jumla_float_sasa);
  document.getElementById('mCash').textContent = fmt(d.cash_sasa);
  document.getElementById('mNguo').textContent = fmt(d.jumla_nguo);
  document.getElementById('mFaida').textContent = fmt(d.jumla_faida);
  document.getElementById('mMtaji').textContent = fmt(d.jumla_mtaji);
  document.getElementById('mMatumizi').textContent = fmt(d.jumla_matumizi);

  renderRipotiKundi('ripotiMitandao', d.mitandao, 'mtandao');
  renderRipotiKundi('ripotiLipa', d.lipa, 'lipa');
  renderRipotiKundi('ripotiBenki', d.benki, 'benki');

  const list = document.getElementById('sikuList');
  if (!d.siku || d.siku.length === 0) {
    list.innerHTML = '<div class="empty">' + t_js('hakuna_data') + '</div>';
    return;
  }

  const siku_jina = t_js('siku_jina');

  list.innerHTML = d.siku.map(s => {
    const dt = new Date(s.tarehe + 'T00:00:00');
    const jina_siku = siku_jina[dt.getDay()];
    const dd = String(dt.getDate()).padStart(2, '0');
    const mm = String(dt.getMonth() + 1).padStart(2, '0');

    return `
      <div class="siku-row" onclick="funguaSiku('${s.tarehe}')">
        <div class="siku-icon"><i class="fa-solid fa-calendar-day"></i></div>
        <div class="siku-date">${dd}/${mm}<span class="day-name">${jina_siku}</span></div>
        <div class="siku-info">
          <div class="li-t1">${t_js('mauzo')}: ${tzs(s.nguo)} • ${t_js('faida')}: ${tzs(s.faida)}</div>
          <div class="li-t2">Float: ${fmt(s.float_in)} / ${fmt(s.float_out)} • ${t_js('matumizi')}: ${fmt(s.matumizi)}</div>
        </div>
        <i class="fa-solid fa-chevron-right" style="color:#d1d5db"></i>
      </div>
    `;
  }).join('');
}

function renderRipotiKundi(containerId, list, kundi) {
  const el = document.getElementById(containerId);
  if (!list || list.length === 0) {
    el.innerHTML = '<div class="empty">' + t_js('hakuna_data') + '</div>';
    return;
  }

  let html = `
    <div class="rt-row header">
      <div class="rt-col name">${LANG === 'sw' ? 'Jina' : 'Name'}</div>
      <div class="rt-col num">${LANG === 'sw' ? 'Salio la Sasa' : 'Current Balance'}</div>
      <div class="rt-col num">${LANG === 'sw' ? 'Toa' : 'Withdraw'}</div>
      <div class="rt-col num">${LANG === 'sw' ? 'Weka' : 'Deposit'}</div>
      ${kundi === 'lipa' ? `<div class="rt-col num">${LANG === 'sw' ? 'Faida' : 'Profit'}</div>` : ''}
    </div>
  `;

  let totalSalio = 0, totalIn = 0, totalOut = 0, totalFaida = 0;

  list.forEach(f => {
    totalSalio += f.salio_sasa;
    totalIn += f.float_in;
    totalOut += f.float_out;
    totalFaida += f.faida || 0;

    html += `
      <div class="rt-row">
        <div class="rt-col name">${f.jina}</div>
        <div class="rt-col num">${fmt(f.salio_sasa)}</div>
        <div class="rt-col num pos">+${fmt(f.float_in)}</div>
        <div class="rt-col num neg">−${fmt(f.float_out)}</div>
        ${kundi === 'lipa' ? `<div class="rt-col num pos">${fmt(f.faida || 0)}</div>` : ''}
      </div>
    `;
  });

  html += `
    <div class="rt-row total-row">
      <div class="rt-col name">${t_js('jumla')}</div>
      <div class="rt-col num">${fmt(totalSalio)}</div>
      <div class="rt-col num">+${fmt(totalIn)}</div>
      <div class="rt-col num">−${fmt(totalOut)}</div>
      ${kundi === 'lipa' ? `<div class="rt-col num">${fmt(totalFaida)}</div>` : ''}
    </div>
  `;

  el.innerHTML = html;
}

async function funguaSiku(tarehe) {
  document.getElementById('modalSikuTitle').textContent = t_js('tarehe') + ': ' + tarehe;
  document.getElementById('modalSikuBody').innerHTML = t_js('inapakia');
  funguaModal('modalSiku');

  const res = await api('ripoti_siku', { tarehe });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  const d = res.data;
  let html = '';

  html += `<div class="modal-section">
    <div class="modal-section-title"><i class="fa-solid fa-money-bill-transfer"></i> ${t_js('float_siku')}</div>`;
  if (d.float_changes.length === 0) {
    html += `<div class="modal-item"><span class="name">${t_js('hakuna_miamala')}</span></div>`;
  } else {
    d.float_changes.forEach(f => {
      const isToa = f.aina === 'float_in';
      const sign = isToa ? '−' : '+';
      const cls = isToa ? 'neg' : 'pos';
      html += `<div class="modal-item">
        <span class="name">${f.float_jina || '-'} — ${f.maelezo || ''}</span>
        <span class="val ${cls}">${sign}${tzs(f.kiasi)}</span>
      </div>`;
    });
  }
  html += `</div>`;

  html += `<div class="modal-section">
    <div class="modal-section-title"><i class="fa-solid fa-shirt"></i> ${t_js('mauzo_nguo')} — ${tzs(d.jumla_nguo)}</div>`;
  if (d.mauzo.length === 0) {
    html += `<div class="modal-item"><span class="name">${t_js('hakuna_data')}</span></div>`;
  } else {
    d.mauzo.forEach(m => {
      html += `<div class="modal-item">
        <span class="name">${m.maelezo}</span>
        <span class="val pos">${tzs(m.kiasi)}</span>
      </div>`;
    });
  }
  html += `</div>`;

  if (d.faida.length > 0) {
    html += `<div class="modal-section">
      <div class="modal-section-title"><i class="fa-solid fa-coins"></i> ${t_js('faida_lipa')} — ${tzs(d.jumla_faida)}</div>`;
    d.faida.forEach(f => {
      html += `<div class="modal-item">
        <span class="name">${f.lipa_jina}</span>
        <span class="val pos">+${tzs(f.kiasi)}</span>
      </div>`;
    });
    html += `</div>`;
  }

  if (d.matumizi.length > 0) {
    html += `<div class="modal-section">
      <div class="modal-section-title"><i class="fa-solid fa-receipt"></i> ${t_js('matumizi_sec')} — ${tzs(d.jumla_matumizi)}</div>`;
    d.matumizi.forEach(m => {
      html += `<div class="modal-item">
        <span class="name">${m.maelezo}</span>
        <span class="val neg">−${tzs(m.kiasi)}</span>
      </div>`;
    });
    html += `</div>`;
  }

  if (d.mtaji.length > 0) {
    html += `<div class="modal-section">
      <div class="modal-section-title"><i class="fa-solid fa-vault"></i> ${t_js('mtaji_sec')} — ${tzs(d.jumla_mtaji)}</div>`;
    d.mtaji.forEach(m => {
      html += `<div class="modal-item">
        <span class="name">${m.maelezo || 'Mtaji'}</span>
        <span class="val pos">+${tzs(m.kiasi)}</span>
      </div>`;
    });
    html += `</div>`;
  }

  html += `<div class="modal-section" style="background:#faf5ff;padding:14px;border-radius:12px;margin-top:16px">
    <div class="modal-item"><span class="name">Float (mabadiliko)</span><span class="val">${fmt(d.float_net)}</span></div>
    <div class="modal-item"><span class="name">${t_js('cash_in_hand') || 'Pesa Taslimu'}</span><span class="val">${tzs(d.cash_sasa)}</span></div>
    <div class="modal-item" style="border-top:2px solid #a855f7;padding-top:10px;margin-top:6px">
      <span class="name" style="font-weight:800;color:#a855f7">${t_js('jumla_kuu_siku')}</span>
      <span class="val" style="font-size:16px;color:#a855f7">${tzs(d.jumla_kuu)}</span>
    </div>
  </div>`;

  document.getElementById('modalSikuBody').innerHTML = html;
}

function funguaModal(id) {
  document.getElementById(id).classList.add('show');
  document.body.style.overflow = 'hidden';
}
function fungaModal(id) {
  document.getElementById(id).classList.remove('show');
  document.body.style.overflow = '';
}
function kamaNje(e, id) { if (e.target.id === id) fungaModal(id); }
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', pakuaRipoti);
</script>

</body>
</html>