// ============================================================
// MAGRETHA COLLECTION — Frontend Logic
// Lugha: Kiswahili (default) + English (chaguo)
// ============================================================

let STATE = {};

// ============================================================
// LUGHA
// ============================================================
function t(key) {
  if (typeof TEXT !== 'undefined' && TEXT[LANG] && TEXT[LANG][key]) {
    return TEXT[LANG][key];
  }
  return key;
}

// ============================================================
// HELPERS
// ============================================================
function fmt(n) {
  const num = Number(n) || 0;
  return num.toLocaleString('en-US');
}
function tzs(n) { return fmt(n) + ' TZS'; }

function escapeHtml(str) {
  const d = document.createElement('div');
  d.textContent = str == null ? '' : str;
  return d.innerHTML;
}

function toast(msg, type) {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.className = 'toast show ' + (type || '');
  clearTimeout(el._to);
  el._to = setTimeout(() => { el.className = 'toast ' + (type || ''); }, 3000);
}

function md5(str) {
  let hash = 0;
  for (let i = 0; i < str.length; i++) {
    hash = ((hash << 5) - hash) + str.charCodeAt(i);
    hash |= 0;
  }
  return Math.abs(hash).toString(36);
}

// ============================================================
// API
// ============================================================
async function api(action, data = {}) {
  const fd = new FormData();
  fd.append('action', action);
  for (const k in data) fd.append(k, data[k]);
  try {
    const res = await fetch('api.php', { method: 'POST', body: fd });
    return await res.json();
  } catch (err) {
    return { ok: false, msg: 'Hitilafu ya mtandao: ' + err.message };
  }
}

// ============================================================
// LOAD
// ============================================================
async function loadDashboard() {
  const res = await api('dashboard');
  if (!res.ok) { toast(res.msg || 'Imeshindwa', 'err'); return; }
  STATE = res.data;
  renderAll();
}

// ============================================================
// RENDER ZOTE
// ============================================================
function renderAll() {
  renderDashboard();
  renderDuka();
  renderUwakala();
  renderMatumizi();
  renderMtaji();
}

function renderDashboard() {
  const gt = document.getElementById('grandTotal');
  if (gt) gt.textContent = tzs(STATE.jumla_kuu);

  const sf = document.getElementById('sumFloat');
  if (sf) sf.textContent = fmt(STATE.jumla_float);

  const sc = document.getElementById('sumCash');
  if (sc) sc.textContent = fmt(STATE.cash);

  const sn = document.getElementById('sumNguo');
  if (sn) sn.textContent = fmt(STATE.jumla_nguo);

  const sfa = document.getElementById('sumFaida');
  if (sfa) sfa.textContent = fmt(STATE.jumla_faida);

  const sm = document.getElementById('sumMtaji');
  if (sm) sm.textContent = fmt(STATE.jumla_mtaji);

  const sma = document.getElementById('sumMatumizi');
  if (sma) sma.textContent = fmt(STATE.jumla_matumizi);

  updateFloatCards(STATE.mitandao);
  updateFloatCards(STATE.lipa);
  updateFloatCards(STATE.benki);
}

function updateFloatCards(list) {
  if (!list) return;
  list.forEach(f => {
    const id = 'float-' + md5(f.jina);
    const el = document.getElementById(id);
    if (el) el.textContent = fmt(f.salio);

    if (f.kundi === 'lipa') {
      const faida = (STATE.faida_per_lipa && STATE.faida_per_lipa[f.jina]) || 0;
      const fe = document.getElementById('faida-' + md5(f.jina));
      if (fe) fe.textContent = '💰 ' + t('faida') + ': ' + fmt(faida);
    }
  });
}

function renderDuka() {
  const dt = document.getElementById('dukaTotal');
  if (dt) dt.textContent = fmt(STATE.jumla_nguo);

  const dtd = document.getElementById('dukaToday');
  if (dtd) dtd.textContent = fmt(STATE.mauzo_leo);

  const list = document.getElementById('dukaList');
  if (!list) return;

  if (!STATE.mauzo_list || STATE.mauzo_list.length === 0) {
    list.innerHTML = '<div class="empty">' + t('hakuna_mauzo') + '</div>';
    return;
  }

  list.innerHTML = STATE.mauzo_list.map(m => `
    <div class="list-item">
      <div class="li-info">
        <div class="li-t1">${escapeHtml(m.maelezo)}</div>
        <div class="li-t2">${m.tarehe}</div>
      </div>
      <div class="li-amt pos">${tzs(m.kiasi)}</div>
      <button class="btn btn-red btn-sm" onclick="futaMauzo(${m.id})">
        <i class="fa-solid fa-trash"></i>
      </button>
    </div>
  `).join('');
}

function renderUwakala() {
  const cl = document.getElementById('cashLine');
  if (cl) cl.textContent = tzs(STATE.cash);

  const um = document.getElementById('uwakalaMitandao');
  if (um) {
    um.innerHTML = (STATE.mitandao && STATE.mitandao.length)
      ? STATE.mitandao.map(f => floatRowHtml(f, 'mtandao')).join('')
      : '<div class="empty">—</div>';
  }

  const ul = document.getElementById('uwakalaLipa');
  if (ul) {
    ul.innerHTML = (STATE.lipa && STATE.lipa.length)
      ? STATE.lipa.map(f => {
          const faida = (STATE.faida_per_lipa && STATE.faida_per_lipa[f.jina]) || 0;
          return floatRowHtml(f, 'lipa', faida);
        }).join('')
      : '<div class="empty">—</div>';
  }

  const ub = document.getElementById('uwakalaBenki');
  if (ub) {
    ub.innerHTML = (STATE.benki && STATE.benki.length)
      ? STATE.benki.map(f => floatRowHtml(f, 'benki')).join('')
      : '<div class="empty">—</div>';
  }
}

function floatRowHtml(f, kundi, faida) {
  const faidaLine = (kundi === 'lipa' && faida != null)
    ? `<span class="fr-faida">💰 ${t('faida')}: ${tzs(faida)}</span>` : '';
  const faidaBtn = (kundi === 'lipa')
    ? `<button class="btn btn-cyan btn-sm" onclick="ongezaFaida('${escapeHtml(f.jina)}')">
         <i class="fa-solid fa-coins"></i> ${t('faida')}
       </button>` : '';

  return `
    <div class="float-row">
      <div class="fr-name">${escapeHtml(f.jina)}${faidaLine}</div>
      <div class="fr-bal">${fmt(f.salio)}</div>
      <div class="fr-actions">
        <button class="btn btn-green btn-sm" onclick="badiliFloat('${escapeHtml(f.jina)}', 'in')">
          <i class="fa-solid fa-arrow-down"></i> ${t('withdraw')}
        </button>
        <button class="btn btn-red btn-sm" onclick="badiliFloat('${escapeHtml(f.jina)}', 'out')">
          <i class="fa-solid fa-arrow-up"></i> ${t('deposit')}
        </button>
        ${faidaBtn}
      </div>
    </div>
  `;
}

function renderMatumizi() {
  const el = document.getElementById('expList');
  if (!el) return;

  if (!STATE.matumizi_list || STATE.matumizi_list.length === 0) {
    el.innerHTML = '<div class="empty">' + t('hakuna_matumizi') + '</div>';
  } else {
    el.innerHTML = STATE.matumizi_list.map(m => `
      <div class="list-item">
        <div class="li-info">
          <div class="li-t1">${escapeHtml(m.maelezo)}</div>
          <div class="li-t2">${m.tarehe}</div>
        </div>
        <div class="li-amt neg">-${tzs(m.kiasi)}</div>
        <button class="btn btn-red btn-sm" onclick="futaMatumizi(${m.id})">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    `).join('');
  }
  const se = document.getElementById('subExp');
  if (se) se.textContent = tzs(STATE.jumla_matumizi);
}

function renderMtaji() {
  const el = document.getElementById('capList');
  if (!el) return;

  if (!STATE.mtaji_list || STATE.mtaji_list.length === 0) {
    el.innerHTML = '<div class="empty">' + t('hakuna_mtaji') + '</div>';
  } else {
    el.innerHTML = STATE.mtaji_list.map(m => `
      <div class="list-item">
        <div class="li-info">
          <div class="li-t1">${t('mtaji')}</div>
          <div class="li-t2">${m.tarehe}</div>
        </div>
        <div class="li-amt pos">+${tzs(m.kiasi)}</div>
      </div>
    `).join('');
  }
  const sc = document.getElementById('subCap');
  if (sc) sc.textContent = tzs(STATE.jumla_mtaji);
}

// ============================================================
// MODAL: FLOAT (Toa / Weka)
// ============================================================
let floatJina = '';
function badiliFloat(jina, direction) {
  floatJina = jina;
  document.getElementById('mfJina').value = jina;
  document.getElementById('mfDirection').value = direction;
  document.getElementById('mfKiasi').value = '';
  document.getElementById('mfMaelezo').value = '';
  document.getElementById('modalFloatTitle').textContent =
    direction === 'in' ? '📤 ' + t('withdraw') : '📥 ' + t('deposit');
  funguaModal('modalFloat');
  setTimeout(() => document.getElementById('mfKiasi').focus(), 200);
}

async function thibitishaFloat() {
  const kiasi = parseFloat(document.getElementById('mfKiasi').value);
  const direction = document.getElementById('mfDirection').value;
  const maelezo = document.getElementById('mfMaelezo').value.trim();

  if (!kiasi || kiasi <= 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('badili_float', {
    jina: floatJina, kiasi, direction, maelezo
  });

  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  fungaModal('modalFloat');
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// MODAL: FAIDA
// ============================================================
let faidaJina = '';
function ongezaFaida(jina) {
  faidaJina = jina;
  document.getElementById('mfaJina').value = jina;
  document.getElementById('mfaKiasi').value = '';
  funguaModal('modalFaida');
  setTimeout(() => document.getElementById('mfaKiasi').focus(), 200);
}

async function thibitishaFaida() {
  const kiasi = parseFloat(document.getElementById('mfaKiasi').value);
  if (!kiasi || kiasi <= 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('ongeza_faida', { jina: faidaJina, kiasi });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  fungaModal('modalFaida');
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// CASH (Pesa Taslimu)
// ============================================================
async function wekaCash() {
  const kiasi = parseFloat(document.getElementById('cashInput').value);
  if (isNaN(kiasi) || kiasi < 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('weka_cash', { kiasi });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  document.getElementById('cashInput').value = '';
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// MAUZO YA NGUO
// ============================================================
async function ongezaMauzo() {
  const tarehe = document.getElementById('dukaTarehe').value || new Date().toISOString().slice(0,10);
  const maelezo = document.getElementById('dukaMaelezo').value.trim();
  const kiasi = parseFloat(document.getElementById('dukaKiasi').value);

  if (!maelezo) { toast(t('weka_maelezo'), 'err'); return; }
  if (!kiasi || kiasi <= 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('ongeza_mauzo', { tarehe, maelezo, kiasi });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  document.getElementById('dukaMaelezo').value = '';
  document.getElementById('dukaKiasi').value = '';
  toast(res.msg, 'ok');
  renderAll();
}

async function futaMauzo(id) {
  if (!confirm(t('futa_uthibitisho'))) return;
  const res = await api('futa_mauzo', { id });
  if (!res.ok) { toast(res.msg, 'err'); return; }
  STATE = res.data;
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// MATUMIZI
// ============================================================
async function ongezaMatumizi() {
  const maelezo = document.getElementById('expMaelezo').value.trim();
  const kiasi = parseFloat(document.getElementById('expKiasi').value);

  if (!maelezo) { toast(t('weka_maelezo'), 'err'); return; }
  if (!kiasi || kiasi <= 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('ongeza_matumizi', { maelezo, kiasi });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  document.getElementById('expMaelezo').value = '';
  document.getElementById('expKiasi').value = '';
  toast(res.msg, 'ok');
  renderAll();
}

async function futaMatumizi(id) {
  if (!confirm(t('futa_uthibitisho'))) return;
  const res = await api('futa_matumizi', { id });
  if (!res.ok) { toast(res.msg, 'err'); return; }
  STATE = res.data;
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// MTAJI
// ============================================================
async function ongezaMtaji() {
  const kiasi = parseFloat(document.getElementById('capKiasi').value);
  if (!kiasi || kiasi <= 0) { toast(t('weka_kiasi_sahihi'), 'err'); return; }

  const res = await api('ongeza_mtaji', { kiasi });
  if (!res.ok) { toast(res.msg, 'err'); return; }

  STATE = res.data;
  document.getElementById('capKiasi').value = '';
  toast(res.msg, 'ok');
  renderAll();
}

// ============================================================
// HISTORIA (imegawanywa: Duka + Uwakala)
// ============================================================
async function pakuaHistoria() {
  const res = await api('historia');
  if (!res.ok) { toast(res.msg, 'err'); return; }

  const duka = res.data.duka || [];
  const uwakala = res.data.uwakala || [];

  const list = document.getElementById('historiaList');
  if (!list) return;

  if (duka.length === 0 && uwakala.length === 0) {
    list.innerHTML = '<div class="empty">' + t('hakuna_historia') + '</div>';
    return;
  }

  const icons = {
    float_in: 'fa-arrow-down', float_out: 'fa-arrow-up',
    cash_set: 'fa-hand-holding-dollar',
    matumizi: 'fa-receipt', matumizi_futa: 'fa-rotate-left',
    mtaji: 'fa-vault', mtaji_futa: 'fa-rotate-left',
    faida: 'fa-coins', mauzo_nguo: 'fa-shirt', mauzo_futa: 'fa-rotate-left'
  };

  let html = '';

  // ============ MAUZO YA DUKA ============
  html += `
    <div class="section-title" style="margin-top: 0;">
      <i class="fa-solid fa-shirt"></i>
      ${LANG === 'sw' ? 'Mauzo ya Duka' : 'Clothing Shop Sales'}
    </div>
  `;

  if (duka.length === 0) {
    html += '<div class="empty">' + (LANG === 'sw' ? 'Hakuna mauzo bado.' : 'No sales yet.') + '</div>';
  } else {
    html += duka.map(h => {
      const isOut = h.aina === 'mauzo_futa';
      const sign = isOut ? '-' : '+';
      const cls = isOut ? 'neg' : 'pos';
      const icon = isOut ? 'fa-rotate-left' : 'fa-shirt';
      return `
        <div class="list-item">
          <div class="li-info">
            <div class="li-t1">
              <i class="fa-solid ${icon}" style="color:#ec4899;margin-right:6px"></i>
              ${escapeHtml(h.maelezo || h.aina)}
            </div>
            <div class="li-t2">${h.tarehe} — ${escapeHtml(h.jina_kamili || '')}</div>
          </div>
          <div class="li-amt ${cls}">${sign}${tzs(h.kiasi)}</div>
        </div>
      `;
    }).join('');
  }

  // ============ UWAKALA ============
  html += `
    <div class="section-title" style="margin-top: 22px;">
      <i class="fa-solid fa-money-bill-transfer"></i>
      ${LANG === 'sw' ? 'Uwakala' : 'Agency Services'}
    </div>
  `;

  if (uwakala.length === 0) {
    html += '<div class="empty">' + (LANG === 'sw' ? 'Hakuna miamala bado.' : 'No transactions yet.') + '</div>';
  } else {
    html += uwakala.map(h => {
      const isOut = ['float_in','matumizi','matumizi_futa','mauzo_futa'].includes(h.aina);
      const sign = isOut ? '-' : '+';
      const cls = isOut ? 'neg' : 'pos';
      const icon = icons[h.aina] || 'fa-circle-info';
      return `
        <div class="list-item">
          <div class="li-info">
            <div class="li-t1">
              <i class="fa-solid ${icon}" style="color:#a855f7;margin-right:6px"></i>
              ${escapeHtml(h.maelezo || h.aina)}
            </div>
            <div class="li-t2">${h.tarehe} — ${escapeHtml(h.jina_kamili || '')}</div>
          </div>
          <div class="li-amt ${cls}">${sign}${tzs(h.kiasi)}</div>
        </div>
      `;
    }).join('');
  }

  list.innerHTML = html;
}

// ============================================================
// MODAL HELPERS
// ============================================================
function funguaModal(id) {
  document.getElementById(id).classList.add('show');
  document.body.style.overflow = 'hidden';
}
function fungaModal(id) {
  document.getElementById(id).classList.remove('show');
  document.body.style.overflow = '';
}
function kamaNje(e, id) {
  if (e.target.id === id) fungaModal(id);
}

// ============================================================
// SIDEBAR
// ============================================================
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('show');
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  const d = new Date();
  const dateEl = document.getElementById('topbarDate');
  if (dateEl) {
    const locale = (typeof LANG !== 'undefined' && LANG === 'en') ? 'en-GB' : 'sw-TZ';
    dateEl.textContent = d.toLocaleDateString(locale, {
      weekday: 'long', day: 'numeric', month: 'short', year: 'numeric'
    });
  }

  const dukaTarehe = document.getElementById('dukaTarehe');
  if (dukaTarehe) dukaTarehe.value = d.toISOString().slice(0,10);

  document.querySelectorAll('.nav-item').forEach(item => {
    item.addEventListener('click', (e) => {
      const tab = item.dataset.tab;
      if (!tab) return;
      e.preventDefault();

      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      item.classList.add('active');

      document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
      const panel = document.getElementById('panel-' + tab);
      if (panel) panel.classList.add('active');

      const titleEl = document.getElementById('pageTitle');
      if (titleEl) titleEl.textContent = t(tab);

      document.getElementById('sidebar').classList.remove('open');
      document.getElementById('sidebarOverlay').classList.remove('show');

      if (tab === 'historia') pakuaHistoria();

      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });

  loadDashboard();
});