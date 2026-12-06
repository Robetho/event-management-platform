<?php require __DIR__ . '/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Oldupai — Analysis Dashboard</title>
<style>
  * { box-sizing: border-box; }
  body { margin:0; font-family: -apple-system, "Segoe UI", Roboto, sans-serif;
         background:#f7f3ee; color:#2b1d0e; }

  header { background:#8B4513; color:#fff; padding:16px 20px;
           display:flex; justify-content:space-between; align-items:center;
           flex-wrap:wrap; gap:10px; position:sticky; top:0; z-index:10;
           box-shadow:0 2px 6px rgba(0,0,0,.15); }
  header h1 { margin:0; font-size:20px; }
  header .stats { font-size:14px; opacity:.95; }

  main { padding:20px; max-width:1400px; margin:0 auto; }

  /* Toolbar */
  .toolbar { background:#fff; padding:14px; border-radius:10px;
             margin-bottom:16px; display:flex; gap:10px; flex-wrap:wrap;
             align-items:center; box-shadow:0 1px 4px rgba(0,0,0,.08); }
  .toolbar select {
    padding:9px 12px; border:1px solid #ccc; border-radius:6px;
    font-size:14px; min-width:160px;
  }
  button { padding:9px 16px; border:none; border-radius:6px; cursor:pointer;
           font-size:14px; font-weight:600; }
  .btn-primary { background:#8B4513; color:#fff; }
  .btn-ok { background:#27ae60; color:#fff; }
  .btn-secondary { background:#555; color:#fff; }
  button:hover { opacity:.9; }

  /* KPI cards */
  .kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
          gap:12px; margin-bottom:20px; }
  .kpi { background:#fff; border-radius:10px; padding:16px;
         box-shadow:0 1px 4px rgba(0,0,0,.08);
         border-left:4px solid #8B4513; }
  .kpi .label { font-size:11px; text-transform:uppercase; letter-spacing:.5px;
                color:#888; font-weight:600; }
  .kpi .value { font-size:26px; font-weight:700; color:#8B4513; margin-top:4px; }

  /* Section blocks */
  .section { background:#fff; border-radius:10px; padding:0; margin-bottom:16px;
             box-shadow:0 1px 4px rgba(0,0,0,.08); overflow:hidden; }
  .section-header { background:#e8e0d5; padding:12px 18px;
                    font-size:14px; font-weight:700; color:#8B4513;
                    letter-spacing:.4px; text-transform:uppercase; }
  .section-body { padding:16px 18px; }

  /* Charts */
  .chart-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(400px, 1fr));
                gap:16px; }
  .chart-card { background:#faf6f0; border-radius:8px; padding:14px;
                border-left:3px solid #8B4513; }
  .chart-title { font-size:13px; font-weight:700; color:#2b1d0e;
                 margin-bottom:4px; }
  .chart-meta { font-size:11px; color:#888; margin-bottom:10px; }
  .bar-row { margin:6px 0; }
  .bar-label { display:flex; justify-content:space-between;
               font-size:12px; margin-bottom:2px; }
  .bar-label .opt { color:#444; }
  .bar-label .num { color:#8B4513; font-weight:600; }
  .bar-track { background:#e8e0d5; height:14px; border-radius:7px;
               overflow:hidden; }
  .bar-fill { height:100%; background:#8B4513; border-radius:7px;
              transition:width .4s ease; }
  .bar-fill.bones { background:#c98a5c; }
  .bar-fill.rocks { background:#5c7a8a; }
  .no-data { color:#999; font-size:12px; font-style:italic; padding:8px 0; }

  /* Cross-tab */
  table.crosstab { width:100%; border-collapse:collapse; font-size:13px; }
  table.crosstab th, table.crosstab td {
    padding:8px 10px; text-align:left; border-bottom:1px solid #eee;
  }
  table.crosstab th { background:#f0ece6; font-weight:600;
                      font-size:12px; text-transform:uppercase;
                      letter-spacing:.3px; color:#555; }
  table.crosstab tr:hover { background:#faf6f0; }
  table.crosstab td.num { text-align:right; font-weight:600; color:#8B4513; }

  /* Qualitative */
  .qual-item { background:#faf6f0; border-radius:8px; padding:12px;
               margin-bottom:10px; border-left:3px solid #c98a5c; }
  .qual-q { font-size:12px; font-weight:700; color:#8B4513;
            margin-bottom:4px; }
  .qual-a { font-size:13px; color:#333; line-height:1.5;
            white-space:pre-wrap; }
  .qual-who { font-size:11px; color:#888; margin-top:6px; }

  details summary { cursor:pointer; font-weight:600;
                    padding:8px 0; color:#8B4513; font-size:13px; }
  details[open] summary { border-bottom:1px solid #e8e0d5;
                          margin-bottom:10px; }

  .empty { text-align:center; padding:60px; color:#999; }
  .error { text-align:center; padding:40px; color:#c0392b;
           background:#fdecea; border-radius:10px; }
  .loading { text-align:center; padding:60px; color:#8B4513; font-size:18px; }

  @media (max-width: 600px) {
    .chart-grid { grid-template-columns:1fr; }
    .toolbar select { width:100%; }
  }
</style>
</head>
<body>

<header>
  <h1>📈 Oldupai Analysis Dashboard</h1>
  <div class="stats" id="stats">Loading…</div>
</header>

<main>
  <div class="toolbar">
    <select id="filterMaterial">
      <option value="">All Materials</option>
      <option value="Bones">🦴 Bones</option>
      <option value="Rocks">🪨 Rocks</option>
    </select>
    <select id="filterResearcher"><option value="">All Researchers</option></select>
    <select id="filterSite"><option value="">All Sites</option></select>
    <select id="filterInstitution"><option value="">All Institutions</option></select>
    <button class="btn-primary" onclick="loadData()">↻ Refresh</button>
    <button class="btn-secondary" onclick="resetFilters()">✕ Reset</button>
    <button class="btn-ok" onclick="exportExcel()">📊 Export Excel</button>
    <button class="btn-secondary" onclick="location.href='admin.php'">← Back to Admin</button>
  </div>

  <div id="container">
    <div class="loading">⏳ Loading data…</div>
  </div>
</main>

<script src="libs/xlsx.full.min.js"></script>
<script>
/* ============================================================
   Configuration — questions to analyse
   ============================================================ */
const QUESTIONS = [
  // Section A
  { key:'material_class',  label:'A1. Primary Material Class',        scope:'obs' },
  { key:'excavation_year', label:'A2. Year of Excavation',            scope:'obs' },
  { key:'lithic_sub',      label:'A3. Lithic Technology',             scope:'obs' },
  { key:'lithic_raw',      label:'A4. Lithic Raw Material',           scope:'obs' },
  { key:'faunal_sub',      label:'A5. Faunal Sub-classification',     scope:'obs' },
  { key:'proximal',        label:'A5.v Proximal End visible',         scope:'obs' },
  { key:'distal',          label:'A5.vi Distal End visible',          scope:'obs' },
  { key:'cut_mark',        label:'A5.vii Potential Cut Mark',         scope:'obs' },

  // Section B
  { key:'storage_unit',    label:'B1. Current Storage Unit Type',     scope:'obs' },
  { key:'shelf_box_state', label:'B2. Shelves/Boxes',                 scope:'obs' },
  { key:'shelf_count',     label:'B3. Number of Shelves/Boxes',       scope:'obs' },
  { key:'drawer_count',    label:'B4. Number of Drawers per Shelf',   scope:'obs' },
  { key:'density',         label:'B5. Shelves/Drawers Spatial Density', scope:'obs' },
  { key:'bag_count',       label:'B7. Number of Bags in Drawer',      scope:'obs' },
  { key:'bag_sample_count',label:'B8. Number of Samples within Bag',  scope:'obs' },
  { key:'drawer_status',   label:'B9. Drawer Status',                 scope:'obs' },
  { key:'preservation',    label:'B10. Current Preservation Status',  scope:'obs' },
  { key:'exposure',        label:'B11. Environmental Condition',      scope:'obs' },
  { key:'accessibility',   label:'B12. Accessibility',                scope:'obs' },
  { key:'accession',       label:'B13. Access Number',                scope:'obs' },
  { key:'original_file_label', label:'B14. Original file label',      scope:'obs' },

  // Section C
  { key:'scan3d',          label:'C9. Are Photos/Images available?',  scope:'obs' },
  { key:'image_available', label:'C11. Digital Image available',      scope:'obs' },
  { key:'post_excavation', label:'C13. Post Excavation Status',       scope:'obs' },

  // Tool 2 — Documentation
  { key:'status',          label:'Doc. Status of Analysis',           scope:'doc' },
  { key:'verified',        label:'Doc. Publish Output Confirmed',     scope:'doc' },
];

/* Free-text / qualitative fields to display */
const QUALITATIVE = [
  { key:'metadata_remediation', label:'Notes on Metadata Remediation', scope:'obs' },
  { key:'citation',             label:'Published Reference Citation',  scope:'doc' },
  { key:'q1_1', label:'T1 Q1. Storage facilities condition',       scope:'int' },
  { key:'q1_2', label:'T1 Q2. Environmental/logistical hazards',   scope:'int' },
  { key:'q1_3', label:'T1 Q3. Disaster control readiness',         scope:'int' },
  { key:'q1_4', label:'T1 Q4. Disaster risk plan exists?',         scope:'int' },
  { key:'q1_5', label:'T1 Q5. Last plan test',                     scope:'int' },
  { key:'q1_6', label:'T1 Q6. Access restriction history',         scope:'int' },
  { key:'q2_1', label:'T2 Q1. Tracking & cataloging system',       scope:'int' },
  { key:'q2_2', label:'T2 Q2. Discrepancies old vs new records',   scope:'int' },
  { key:'q2_3', label:'T2 Q3. Integrate original field notes?',    scope:'int' },
  { key:'q2_4', label:'T2 Q4. Specimen handling procedure',        scope:'int' },
  { key:'q2_5', label:'T2 Q5. Protocols during acquisition?',      scope:'int' },
  { key:'q3_1', label:'T3 Q1. Digital tools integration',          scope:'int' },
  { key:'q3_2', label:'T3 Q2. Staff trained in digitization',      scope:'int' },
  { key:'q3_3', label:'T3 Q3. Barriers to 3D digitization',        scope:'int' },
  { key:'q3_4', label:'T3 Q4. Data backup?',                       scope:'int' },
  { key:'q3_5', label:'T3 Q5. Who controls database access?',      scope:'int' },
  { key:'q3_6', label:'T3 Q6. International protocols adoption',   scope:'int' },
  { key:'q4_1', label:'T4 Q1. Ethical guidelines / protocols',     scope:'int' },
  { key:'q4_2', label:'T4 Q2. Updates needed to Risk Plan',        scope:'int' },
  { key:'q4_3', label:'T4 Q3. Public display of collections',      scope:'int' },
];

/* Cross-tab configuration */
const CROSSTAB = {
  rowKey:  'preservation',
  rowLabel: 'Preservation Status',
  colKey:  'material_class',
  colLabel: 'Primary Material Class',
};

/* ============================================================
   State
   ============================================================ */
let ALL = [];       // all entries
let FILTERED = [];  // filtered subset

/* ============================================================
   Normalize (mirrors admin.php)
   ============================================================ */
function normalizeEntry(row){
  if (!row || typeof row !== 'object') return row;
  let r = Object.assign({}, row);

  if (r._sections && typeof r._sections === 'object' && !Array.isArray(r._sections)) {
    const flat = {};
    ['observation', 'documentation', 'interview'].forEach(sec => {
      const s = r._sections[sec];
      if (s && typeof s === 'object' && !Array.isArray(s)) {
        Object.assign(flat, s);
      }
    });
    Object.keys(r).forEach(k => {
      if (k.startsWith('_') && k !== '_sections') flat[k] = r[k];
    });
    r = flat;
  }

  if (r._type === 'Audit Submission') r._type = 'Observation (Tool 1)';
  return r;
}

/* ============================================================
   Load
   ============================================================ */
async function loadData(){
  const c = document.getElementById('container');
  c.innerHTML = '<div class="loading">⏳ Loading data…</div>';

  try {
    const res = await fetch('api.php?action=list&t=' + Date.now());
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const raw = await res.text();

    let data;
    try { data = JSON.parse(raw); }
    catch(e){ throw new Error('API returned invalid JSON'); }

    if (!Array.isArray(data)) throw new Error('API did not return an array');

    ALL = data.map(normalizeEntry);

    // Populate filter dropdowns
    populateFilters();

    applyFilters();
  } catch(e){
    c.innerHTML = '<div class="error">❌ Error loading data<br><br>' +
      escapeHtml(e.message) + '</div>';
  }
}

function populateFilters(){
  const researchers  = uniq(ALL.map(r => r._user).filter(Boolean)).sort();
  const sites        = uniq(ALL.map(r => r._site || r.site_code || r.site_code_other).filter(Boolean)).sort();
  const institutions = uniq(ALL.map(r => r.institution).filter(Boolean)).sort();

  fillSelect('filterResearcher', researchers,  'All Researchers');
  fillSelect('filterSite',       sites,        'All Sites');
  fillSelect('filterInstitution',institutions, 'All Institutions');
}

function fillSelect(id, values, placeholder){
  const sel = document.getElementById(id);
  const current = sel.value;
  sel.innerHTML = '<option value="">' + placeholder + '</option>' +
    values.map(v => '<option value="' + escapeHtml(v) + '">' +
                    escapeHtml(v) + '</option>').join('');
  if (values.indexOf(current) !== -1) sel.value = current;
}

function uniq(arr){ return Array.from(new Set(arr)); }

function resetFilters(){
  ['filterMaterial','filterResearcher','filterSite','filterInstitution']
    .forEach(id => document.getElementById(id).value = '');
  applyFilters();
}

/* ============================================================
   Filtering
   ============================================================ */
function applyFilters(){
  const fm = document.getElementById('filterMaterial').value;
  const fr = document.getElementById('filterResearcher').value;
  const fs = document.getElementById('filterSite').value;
  const fi = document.getElementById('filterInstitution').value;

  FILTERED = ALL.filter(r => {
    if (fm && r._material !== fm) return false;
    if (fr && r._user !== fr) return false;
    if (fs){
      const site = r._site || r.site_code || r.site_code_other || '';
      if (site !== fs) return false;
    }
    if (fi && r.institution !== fi) return false;
    return true;
  });

  render();
}

/* ============================================================
   Rendering
   ============================================================ */
function render(){
  const c = document.getElementById('container');

  document.getElementById('stats').innerHTML =
    '<strong>' + FILTERED.length + '</strong> of ' +
    '<strong>' + ALL.length + '</strong> entries';

  if (FILTERED.length === 0){
    c.innerHTML = '<div class="empty">No entries match the current filters.</div>';
    return;
  }

  let html = '';

  // KPI cards
  html += renderKPIs();

  // Auto-generated charts
  html += '<div class="section">' +
          '<div class="section-header">📊 Choice-Question Frequencies</div>' +
          '<div class="section-body"><div class="chart-grid">' +
          QUESTIONS.map(q => renderChart(q)).join('') +
          '</div></div></div>';

  // Cross-tab
  html += renderCrosstab();

  // Qualitative
  html += renderQualitative();

  c.innerHTML = html;
}

function renderKPIs(){
  const total = FILTERED.length;
  const bones = FILTERED.filter(r => r._material === 'Bones').length;
  const rocks = FILTERED.filter(r => r._material === 'Rocks').length;
  const sites = uniq(FILTERED.map(r => r._site || r.site_code).filter(Boolean)).length;
  const researchers = uniq(FILTERED.map(r => r._user).filter(Boolean)).length;

  const kpi = (label, value) =>
    '<div class="kpi"><div class="label">' + label + '</div>' +
    '<div class="value">' + value + '</div></div>';

  return '<div class="kpis">' +
    kpi('Filtered Entries', total) +
    kpi('🦴 Bones', bones) +
    kpi('🪨 Rocks', rocks) +
    kpi('Unique Sites', sites) +
    kpi('Researchers', researchers) +
  '</div>';
}

function renderChart(q){
  const counts = {};
  let total = 0;
  let answered = 0;

  FILTERED.forEach(r => {
    const v = r[q.key];
    if (v === undefined || v === null || v === '') return;
    answered++;
    if (Array.isArray(v)){
      v.forEach(item => {
        if (!item) return;
        counts[item] = (counts[item] || 0) + 1;
        total++;
      });
    } else {
      counts[v] = (counts[v] || 0) + 1;
      total++;
    }
  });

  if (total === 0){
    return '<div class="chart-card">' +
      '<div class="chart-title">' + escapeHtml(q.label) + '</div>' +
      '<div class="no-data">No responses.</div></div>';
  }

  const sorted = Object.entries(counts).sort((a,b) => b[1] - a[1]);
  const maxCount = sorted[0][1];

  const bars = sorted.map(([opt, n]) => {
    const pct = ((n / total) * 100).toFixed(1);
    const widthPct = ((n / maxCount) * 100).toFixed(1);
    return '<div class="bar-row">' +
      '<div class="bar-label">' +
        '<span class="opt">' + escapeHtml(opt) + '</span>' +
        '<span class="num">' + n + ' · ' + pct + '%</span>' +
      '</div>' +
      '<div class="bar-track">' +
        '<div class="bar-fill" style="width:' + widthPct + '%"></div>' +
      '</div>' +
    '</div>';
  }).join('');

  return '<div class="chart-card">' +
    '<div class="chart-title">' + escapeHtml(q.label) + '</div>' +
    '<div class="chart-meta">Answered by ' + answered + ' of ' + FILTERED.length + ' entries</div>' +
    bars +
  '</div>';
}

function renderCrosstab(){
  const { rowKey, rowLabel, colKey, colLabel } = CROSSTAB;

  const rowVals = uniq(FILTERED.flatMap(r => toArray(r[rowKey]))).sort();
  const colVals = uniq(FILTERED.flatMap(r => toArray(r[colKey]))).sort();

  if (rowVals.length === 0 || colVals.length === 0){
    return '';
  }

  // Build counts
  const matrix = {};
  rowVals.forEach(rv => {
    matrix[rv] = {};
    colVals.forEach(cv => matrix[rv][cv] = 0);
  });

  FILTERED.forEach(r => {
    const rows = toArray(r[rowKey]);
    const cols = toArray(r[colKey]);
    rows.forEach(rv => {
      cols.forEach(cv => {
        if (matrix[rv] && matrix[rv][cv] !== undefined){
          matrix[rv][cv]++;
        }
      });
    });
  });

  let html = '<div class="section">' +
    '<div class="section-header">🔀 ' + escapeHtml(rowLabel) +
      ' × ' + escapeHtml(colLabel) + '</div>' +
    '<div class="section-body"><div style="overflow-x:auto">' +
    '<table class="crosstab"><thead><tr>' +
    '<th>' + escapeHtml(rowLabel) + '</th>' +
    colVals.map(cv => '<th>' + escapeHtml(cv) + '</th>').join('') +
    '<th>Total</th>' +
    '</tr></thead><tbody>';

  rowVals.forEach(rv => {
    let rowTotal = 0;
    const cells = colVals.map(cv => {
      const n = matrix[rv][cv];
      rowTotal += n;
      return '<td class="num">' + (n || '·') + '</td>';
    }).join('');
    html += '<tr><td><strong>' + escapeHtml(rv) + '</strong></td>' +
            cells +
            '<td class="num">' + rowTotal + '</td></tr>';
  });

  // Column totals
  html += '<tr style="background:#f0ece6;font-weight:700">' +
    '<td>Total</td>' +
    colVals.map(cv => {
      const total = rowVals.reduce((s, rv) => s + matrix[rv][cv], 0);
      return '<td class="num">' + total + '</td>';
    }).join('') +
    '<td class="num">' + FILTERED.length + '</td>' +
    '</tr>';

  html += '</tbody></table></div></div></div>';
  return html;
}

function toArray(v){
  if (v === undefined || v === null || v === '') return [];
  return Array.isArray(v) ? v : [v];
}

function renderQualitative(){
  const groups = { obs:[], doc:[], int:[] };

  QUALITATIVE.forEach(q => {
    FILTERED.forEach(r => {
      const v = r[q.key];
      if (v === undefined || v === null || v === '') return;
      const text = Array.isArray(v) ? v.join('; ') : String(v);
      if (!text.trim()) return;
      groups[q.scope].push({
        label: q.label,
        text: text,
        who: r._user || 'Anonymous',
        site: r._site || r.site_code || '',
        date: r.audit_date || ''
      });
    });
  });

  if (!groups.obs.length && !groups.doc.length && !groups.int.length){
    return '';
  }

  const sectionFor = (title, items) => {
    if (!items.length) return '';
    const inner = items.slice(0, 100).map(it =>  // cap at 100 for perf
      '<div class="qual-item">' +
        '<div class="qual-q">' + escapeHtml(it.label) + '</div>' +
        '<div class="qual-a">' + escapeHtml(it.text) + '</div>' +
        '<div class="qual-who">' +
          escapeHtml(it.who) +
          (it.site ? ' · ' + escapeHtml(it.site) : '') +
          (it.date ? ' · ' + escapeHtml(it.date) : '') +
        '</div>' +
      '</div>'
    ).join('');
    return '<details><summary>' + escapeHtml(title) +
           ' (' + items.length + ')</summary>' + inner + '</details>';
  };

  return '<div class="section">' +
    '<div class="section-header">📝 Qualitative Responses</div>' +
    '<div class="section-body">' +
      sectionFor('Observation — Notes & Remediation', groups.obs) +
      sectionFor('Documentation — Citations', groups.doc) +
      sectionFor('Interview — All Answers', groups.int) +
    '</div></div>';
}

/* ============================================================
   Excel export
   ============================================================ */
function exportExcel(){
  if (FILTERED.length === 0){ alert('Nothing to export.'); return; }

  const wb = XLSX.utils.book_new();

  // Sheet 1 — KPI summary
  const kpiRows = [
    ['Oldupai Analysis Export'],
    ['Generated', new Date().toISOString()],
    [],
    ['Filtered entries', FILTERED.length],
    ['Total entries', ALL.length],
    [],
    ['Material', ''],
    ['🦴 Bones', FILTERED.filter(r => r._material === 'Bones').length],
    ['🪨 Rocks', FILTERED.filter(r => r._material === 'Rocks').length],
  ];
  const wsKpi = XLSX.utils.aoa_to_sheet(kpiRows);
  wsKpi['!cols'] = [{ wch:30 }, { wch:30 }];
  XLSX.utils.book_append_sheet(wb, wsKpi, 'Summary');

  // Sheet 2 — Choice frequencies
  const freqRows = [['Question', 'Option', 'Count', 'Percentage']];
  QUESTIONS.forEach(q => {
    const counts = {};
    let total = 0;
    FILTERED.forEach(r => {
      const v = r[q.key];
      if (v === undefined || v === null || v === '') return;
      if (Array.isArray(v)){
        v.forEach(item => { if (item){ counts[item] = (counts[item]||0)+1; total++; } });
      } else {
        counts[v] = (counts[v]||0)+1; total++;
      }
    });
    Object.entries(counts).sort((a,b)=>b[1]-a[1]).forEach(([opt, n]) => {
      freqRows.push([q.label, opt, n, total ? ((n/total)*100).toFixed(1)+'%' : '']);
    });
    if (total) freqRows.push([]);
  });
  const wsFreq = XLSX.utils.aoa_to_sheet(freqRows);
  wsFreq['!cols'] = [{ wch:40 }, { wch:35 }, { wch:10 }, { wch:12 }];
  XLSX.utils.book_append_sheet(wb, wsFreq, 'Frequencies');

  // Sheet 3 — Cross-tab
  const { rowKey, rowLabel, colKey, colLabel } = CROSSTAB;
  const rowVals = uniq(FILTERED.flatMap(r => toArray(r[rowKey]))).sort();
  const colVals = uniq(FILTERED.flatMap(r => toArray(r[colKey]))).sort();
  const ctRows = [[rowLabel + ' \\ ' + colLabel].concat(colVals).concat(['Total'])];

  rowVals.forEach(rv => {
    const row = [rv];
    let rowTotal = 0;
    colVals.forEach(cv => {
      let n = 0;
      FILTERED.forEach(r => {
        const rr = toArray(r[rowKey]);
        const cc = toArray(r[colKey]);
        if (rr.indexOf(rv) !== -1 && cc.indexOf(cv) !== -1) n++;
      });
      row.push(n);
      rowTotal += n;
    });
    row.push(rowTotal);
    ctRows.push(row);
  });
  const wsCt = XLSX.utils.aoa_to_sheet(ctRows);
  wsCt['!cols'] = [{ wch:30 }].concat(colVals.map(() => ({ wch:18 }))).concat([{ wch:10 }]);
  XLSX.utils.book_append_sheet(wb, wsCt, 'Cross-tab');

  // Sheet 4 — All raw entries
  const rawKeys = uniq(FILTERED.flatMap(r => Object.keys(r).filter(k => !k.startsWith('_')))).sort();
  const rawHead = ['_user','_material','_savedAt','_type'].concat(rawKeys);
  const rawRows = [rawHead];
  FILTERED.forEach(r => {
    rawRows.push(rawHead.map(k => {
      const v = r[k];
      if (v === undefined || v === null) return '';
      return Array.isArray(v) ? v.join('; ') : String(v);
    }));
  });
  const wsRaw = XLSX.utils.aoa_to_sheet(rawRows);
  wsRaw['!cols'] = rawHead.map(() => ({ wch:18 }));
  XLSX.utils.book_append_sheet(wb, wsRaw, 'Raw Data');

  const stamp = new Date().toISOString().slice(0,10);
  XLSX.writeFile(wb, 'Oldupai_Analysis_' + stamp + '.xlsx');
}

/* ============================================================
   Helpers
   ============================================================ */
function escapeHtml(s){
  return String(s).replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[c]));
}

/* ============================================================
   Init
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  loadData();
  ['filterMaterial','filterResearcher','filterSite','filterInstitution']
    .forEach(id => document.getElementById(id).addEventListener('change', applyFilters));
});
</script>
</body>
</html>