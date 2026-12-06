<?php require __DIR__ . '/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Oldupai Admin — All Submissions</title>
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
  main { padding:20px; max-width:1500px; margin:0 auto; }
  .toolbar { background:#fff; padding:14px; border-radius:10px;
             margin-bottom:16px; display:flex; gap:10px; flex-wrap:wrap;
             align-items:center; box-shadow:0 1px 4px rgba(0,0,0,.08); }
  .toolbar input, .toolbar select {
    padding:9px 12px; border:1px solid #ccc; border-radius:6px; font-size:14px;
  }
  .toolbar input[type=text] { flex:1; min-width:220px; }
  button { padding:9px 16px; border:none; border-radius:6px; cursor:pointer;
           font-size:14px; font-weight:600; }
  .btn-primary { background:#8B4513; color:#fff; }
  .btn-ok { background:#27ae60; color:#fff; }
  .btn-danger { background:#c0392b; color:#fff; }
  .btn-secondary { background:#555; color:#fff; }
  .btn-edit { background:#2980b9; color:#fff; padding:6px 10px; font-size:12px; }
  button:hover { opacity:.9; }
  table { width:100%; background:#fff; border-collapse:collapse;
          border-radius:10px; overflow:hidden;
          box-shadow:0 1px 4px rgba(0,0,0,.08); font-size:13px; }
  th, td { padding:10px; text-align:left; border-bottom:1px solid #eee;
           vertical-align:top; }
  th { background:#e8e0d5; font-size:12px; text-transform:uppercase;
       letter-spacing:.4px; }
  tr:hover { background:#faf6f0; }
  td.type { font-weight:600; color:#8B4513; white-space:nowrap; }
  td.user { font-weight:600; color:#2980b9; }
  td.city { font-weight:600; color:#4a6b1a; white-space:nowrap; }
  td.site { font-weight:600; color:#8B4513; white-space:nowrap; }
  td.date { white-space:nowrap; font-size:12px; color:#666; }
  .chip { display:inline-block; background:#e8e0d5; padding:2px 8px;
          border-radius:10px; font-size:11px; margin:2px 3px 2px 0; }
  .material-badge {
    display:inline-block; padding:2px 8px; border-radius:10px;
    font-size:11px; font-weight:700; margin-right:4px;
  }
  .material-badge.bones { background:#fde9d6; color:#8B4513; }
  .material-badge.rocks { background:#e0e8ef; color:#2c5a7a; }
  .expandable { cursor:pointer; color:#2980b9; text-decoration:underline;
                font-size:12px; }
  .details { display:none; margin-top:6px; padding:8px;
             background:#f9f5ef; border-radius:6px; font-size:12px;
             max-height:400px; overflow:auto; }
  .details.open { display:block; }
  .details h4 { margin:8px 0 4px; color:#8B4513; font-size:12px;
                text-transform:uppercase; letter-spacing:.4px; }
  .details .field { margin:3px 0; }
  .details .field strong { color:#555; }
  .empty { text-align:center; padding:60px; color:#999; }
  .error { text-align:center; padding:40px; color:#c0392b;
           background:#fdecea; border-radius:10px; }
  .loading { text-align:center; padding:60px; color:#8B4513; font-size:18px; }

  /* ==== EDIT MODAL STYLES ==== */
  .modal-backdrop {
    display:none; position:fixed; inset:0; background:rgba(0,0,0,.55);
    z-index:1000; justify-content:center; align-items:flex-start;
    padding:20px; overflow-y:auto;
  }
  .modal-backdrop.open { display:flex; }
  .modal {
    background:#fff; border-radius:10px; width:100%; max-width:820px;
    box-shadow:0 8px 30px rgba(0,0,0,.3); margin:auto;
  }
  .modal-header {
    background:#8B4513; color:#fff; padding:14px 18px;
    border-radius:10px 10px 0 0; display:flex;
    justify-content:space-between; align-items:center;
    position:sticky; top:0; z-index:5;
  }
  .modal-header h2 { margin:0; font-size:17px; }
  .modal-close {
    background:transparent; color:#fff; font-size:22px;
    padding:0 6px; line-height:1; border:none; cursor:pointer;
  }
  .modal-body { padding:18px; max-height:70vh; overflow-y:auto; }
  .modal-body h4 { margin:16px 0 6px; color:#8B4513; font-size:12px;
                   text-transform:uppercase; letter-spacing:.4px;
                   border-bottom:1px solid #eee; padding-bottom:4px; }
  .modal-body h4:first-child { margin-top:0; }
  .modal-body label { display:block; font-size:12px; font-weight:600;
                      color:#555; margin:10px 0 3px; }
  .modal-body input[type=text],
  .modal-body input[type=number],
  .modal-body input[type=date],
  .modal-body textarea,
  .modal-body select {
    width:100%; padding:9px; border:1px solid #ccc; border-radius:6px;
    font-size:14px; font-family:inherit;
  }
  .modal-body input:focus, .modal-body textarea:focus,
  .modal-body select:focus {
    outline:none; border-color:#8B4513; background:#fff;
  }
  .modal-body textarea { min-height:70px; resize:vertical; }
  .meta-note {
    background:#f9f5ef; border-left:4px solid #8B4513;
    padding:8px 12px; border-radius:6px; font-size:12px;
    color:#555; margin-bottom:12px;
  }
  .modal-footer {
    padding:14px 18px; border-top:1px solid #eee;
    display:flex; justify-content:flex-end; gap:8px;
    border-radius:0 0 10px 10px; background:#fafafa;
    position:sticky; bottom:0;
  }
  .modal-footer button { padding:10px 20px; }

  /* Field groups inside the modal */
  .fg { margin-bottom:6px; }
  .fg .checkgroup {
    display:flex; flex-wrap:wrap; gap:6px; margin-top:4px;
  }
  .fg .checkgroup label {
    display:flex; align-items:center; gap:6px; font-weight:400;
    background:#f0ece6; padding:7px 10px; border-radius:6px;
    font-size:13px; margin:0; cursor:pointer; flex:1 1 45%;
    border:1px solid transparent; transition:all .15s;
  }
  .fg .checkgroup label:has(input:checked) {
    background:#e8d9c7; border-color:#8B4513; color:#8B4513;
  }
  .fg .checkgroup input[type=checkbox] {
    width:16px; height:16px; accent-color:#8B4513; flex-shrink:0;
  }
  .toggle-row {
    background:#f0ece6; padding:8px 12px; border-radius:6px;
    display:flex; align-items:center; gap:8px; margin-bottom:12px;
    font-size:13px; font-weight:600; color:#555;
  }
  .toggle-row input { width:16px; height:16px; accent-color:#8B4513; }
  .field-status {
    display:inline-block; font-size:10px; padding:1px 6px;
    border-radius:8px; margin-left:6px; font-weight:600;
  }
  .field-status.blank { background:#eee; color:#888; }
</style>
</head>
<body>
<header>
  <h1>🦴 Oldupai Admin Dashboard</h1>
  <div class="stats" id="stats">Loading…</div>
</header>
<main>
  <div class="toolbar">
    <input type="text" id="search" placeholder="🔍 Search any field…">
    <select id="filterType"><option value="">All Types</option></select>
    <select id="filterMaterial">
      <option value="">All Materials</option>
      <option value="Bones">🦴 Bones</option>
      <option value="Rocks">🪨 Rocks</option>
    </select>
    <select id="filterUser"><option value="">All Researchers</option></select>
    <button class="btn-primary" onclick="loadData()">↻ Refresh</button>
    <button class="btn-ok" onclick="exportAll()">📊 Export Excel</button>
    <button class="btn-secondary" onclick="location.href='analysis.php'">📈 Analysis</button>
    <button class="btn-secondary" onclick="location.href='index.php'">📱 Back to App</button>
  </div>
  <div id="container">
    <div class="loading">⏳ Loading data…</div>
  </div>
</main>

<!-- ==== EDIT MODAL ==== -->
<div class="modal-backdrop" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <h2 id="editTitle">✏️ Edit Entry</h2>
      <button class="modal-close" onclick="closeEdit()" title="Close">×</button>
    </div>
    <div class="modal-body">
      <div class="meta-note" id="editMeta"></div>
      <label class="toggle-row">
        <input type="checkbox" id="showOnlyFilled" onchange="renderEditFields()">
        Show only fields that already have a value
      </label>
      <div id="editFields"></div>
    </div>
    <div class="modal-footer">
      <button class="btn-secondary" onclick="closeEdit()">Cancel</button>
      <button class="btn-ok" onclick="saveEdit()">💾 Save Changes</button>
    </div>
  </div>
</div>

<script src="libs/xlsx.full.min.js"></script>
<script>
let ALL = [];
let FILTERED = [];
let EDITING_ID = null;

/* ============================================================
   OPTION LISTS
   ============================================================ */
const OPT = {
  material:     ['Bones', 'Rocks'],
  city:         ['Dar es Salaam', 'Arusha', 'Dodoma', 'Mwanza'],
  site_code:    ['DK','FC','FLK','FLK-N','FLK-NN','FLK-W','HWK','HWK-E',
                 'HWK-W','JK','MNK','SHK','CK','DS','AGS','HWKEE',
                 'SURFACE','NONE','__other__'],
  context:      ['1','2','3','4','Surface Collection','__other__'],
  context_labels: { '1':'Bed 1','2':'Bed 2','3':'Bed 3','4':'Bed 4',
                    'Surface Collection':'Surface Collection',
                    '__other__':'Other (manual entry)' },
  institution:  ['NNHM','NMHC','OGAP LAB','SDS LAB','TOPP LAB',
                 'MERRY LEAKEY SITE MUSEUM'],
  room_no:      ['1','2','3','4','5'],
  shelf_no:     Array.from({length:50},(_,i)=>String(i+1)),
  drawer_no:    Array.from({length:50},(_,i)=>String(i+1)),

  material_class: ['Lithics','Faunal Bones','Teeth',
                   'Geological/Rock Samples','Casts/Replicas'],
  excavation_year: ['1930-1960','1961-1980','1981-2000','2001-present'],
  lithic_sub:   ['Cores','Flakes','Choppers (Oldowan)',
                 'Bifaces/Handaxes (Acheulean)',
                 'Spheroids/Hammerstones'],
  lithic_raw:   ['Basalt','Quartzite','Chert','Others'],
  faunal_sub:   ['Cranial/Mandibular','Teeth','Axial Skeleton',
                 'Appendicular (Long bones)'],
  proximal:     ['Yes','No'],
  distal:       ['Yes','No'],
  cut_mark:     ['Yes','No'],

  storage_unit: ['In an open shelf','Closed cabinet/drawer',
                 'Cardboard/Plastic Box','Other'],
  shelf_box_state: ['Spacious','Congested'],
  shelf_count:  ['1-10','11-20','21-30','More than 30'],
  drawer_count: ['1-5','6-10','11-20','More than 20'],
  bag_count:    ['None','1-5','6-10','11-20','More than 20'],
  bag_sample_count: ['1-20','21-40','41-60','More than 60'],
  drawer_status:['Spacious','Congested','Very congested'],
  preservation: ['Pristine/Stable','Surface abrasion/Peeling varnish',
                 'Fractured','Fragmenting','Crushed','Damaged',
                 'Severely damaged'],
  exposure:     ['Publicly exposed without protection',
                 'Publicly exposed with protection',
                 'Controlled environment','Uncontrolled environment'],
  accessibility:['Openly accessible','Restriction'],
  accession:    ['Present','Absent','Indeterminate'],
  original_file_label: ['Present','Absent','Indeterminate'],
  scan3d:       ['Yes','No'],
  image_available: ['Yes','No'],
  post_excavation: ['Studied sources',
                    'Unstudied after 5 years of excavation'],

  status:       ['Preliminary analyzed','Analyzed','Not analyzed',
                 'Indeterminant','In progress','Published'],
  verified:     ['Yes','No','Indeterminate'],
};

/* ============================================================
   FULL FORM SCHEMA
   ============================================================ */
const SCHEMA = [
  {
    group: '🟤 Top-level',
    fields: [
      { key:'_material', label:'Material', type:'sel', options:'material' },
      { key:'_city',     label:'Location / City', type:'sel', options:'city' },
    ]
  },
  {
    group: '① Observation → Metadata & Provenance',
    fields: [
      { key:'audit_date',  label:'Date of Audit', type:'date' },
      { key:'site_code',   label:'Site Name', type:'sel', options:'site_code' },
      { key:'site_code_other', label:'Site Name (manual)', type:'text' },
      { key:'context',     label:'Stratigraphic Provenience',
        type:'sel', options:'context', labels:'context_labels' },
      { key:'context_other', label:'Stratigraphic Provenience (manual)', type:'text' },
      { key:'institution', label:'Institution Name', type:'sel', options:'institution' },
      { key:'room_no',     label:'Storage Unit', type:'sel', options:'room_no' },
      { key:'shelf_no',    label:'Shelf Number', type:'sel', options:'shelf_no' },
      { key:'drawer_no',   label:'Drawer Number', type:'sel', options:'drawer_no' },
      { key:'auditor',     label:'Auditor Name', type:'text' },
    ]
  },
  {
    group: '① Observation → Section A: Assemblage Type & Categorization',
    fields: [
      { key:'material_class',  label:'1. Primary Material Class', type:'multi', options:'material_class' },
      { key:'excavation_year', label:'2. Year of Excavation',     type:'multi', options:'excavation_year' },
      { key:'lithic_sub',      label:'3. Lithic Technology',      type:'multi', options:'lithic_sub' },
      { key:'lithic_sub_other', label:'3.vi Lithic Technology (manual)', type:'text' },
      { key:'lithic_raw',      label:'4. Lithic Raw Material',    type:'multi', options:'lithic_raw' },
      { key:'faunal_sub',      label:'5. Faunal Sub-classification', type:'multi', options:'faunal_sub' },
      { key:'proximal',        label:'5.v Proximal End visible',  type:'radio', options:'proximal' },
      { key:'distal',          label:'5.vi Distal End visible',   type:'radio', options:'distal' },
      { key:'cut_mark',        label:'5.vii Potential Cut Mark',  type:'radio', options:'cut_mark' },
    ]
  },
  {
    group: '① Observation → Section B: Storage Conditions & Conservation Risks',
    fields: [
      { key:'storage_unit',     label:'1. Current Storage Unit Type', type:'multi', options:'storage_unit' },
      { key:'shelf_box_state',  label:'2. Shelves/Boxes',            type:'radio', options:'shelf_box_state' },
      { key:'shelf_count',      label:'3. Number of Shelves/Boxes',   type:'multi1', options:'shelf_count' },
      { key:'drawer_count',     label:'4. Number of Drawers per Shelf', type:'multi1', options:'drawer_count' },
      { key:'bag_count',        label:'5. Number of Bags in the Drawer', type:'multi1', options:'bag_count' },
      { key:'bag_sample_count', label:'6. Number of samples within the bag/drawer', type:'multi1', options:'bag_sample_count' },
      { key:'drawer_status',    label:'7. Drawer Status',            type:'multi1', options:'drawer_status' },
      { key:'preservation',     label:'8. Current Preservation Status', type:'multi', options:'preservation' },
      { key:'exposure',         label:'9. Environmental Condition',  type:'multi', options:'exposure' },
      { key:'accessibility',    label:'10. Accessibility',           type:'radio', options:'accessibility' },
      { key:'accession',        label:'11. Access Number',           type:'radio', options:'accession' },
      { key:'original_file_label', label:'12. Original file label',  type:'radio', options:'original_file_label' },
    ]
  },
  {
    group: '① Observation → Section C: 3D Metric & Visual Parameters',
    fields: [
      { key:'scan3d',          label:'1. Photos/Images available?', type:'radio', options:'scan3d' },
      { key:'length_mm',       label:'2.i  Length (mm)',           type:'num' },
      { key:'width_mm',        label:'2.ii Width (mm)',            type:'num' },
      { key:'thickness_mm',    label:'2.iii Thickness/Height (mm)',type:'num' },
      { key:'mass_g',          label:'2.iv Mass/Weight (g)',       type:'num' },
      { key:'image_available', label:'3. Digital Image available', type:'radio', options:'image_available' },
      { key:'specimen_no',     label:'4.i  Specimen no.',          type:'text' },
      { key:'image_file_no',   label:'4.ii Image file no',         type:'text' },
      { key:'post_excavation', label:'5. Post Excavation Analysis and Publication', type:'multi', options:'post_excavation' },
    ]
  },
  {
    group: '① Observation → Section D: Metadata Remediation',
    fields: [
      { key:'metadata_remediation', label:'Notes on Metadata Remediation', type:'ta' },
    ]
  },
  {
    group: '② Documentation',
    fields: [
      { key:'artifact_id', label:'Artifact / Box ID', type:'text' },
      { key:'catalog_no',  label:'Original Catalog Number', type:'text' },
      { key:'excavator',   label:'Associated Excavator / Year (e.g., Leakey 1959)', type:'text' },
      { key:'horizon',     label:'Stratigraphic Horizon', type:'text' },
      { key:'status',      label:'Status of Analysis', type:'multi', options:'status' },
      { key:'verified',    label:'Publish output confirmed', type:'radio', options:'verified' },
      { key:'citation',    label:'Published Reference Citation (APA Style If Available)', type:'ta' },
    ]
  },
  {
    group: '③ Interview → Demographics',
    fields: [
      { key:'participant_code', label:'Participant Code', type:'text' },
      { key:'interview_institution', label:'Institution / Department', type:'text' },
      { key:'role',             label:'Professional Designation / Role', type:'text' },
      { key:'years_experience', label:'Years of Experience Managing Oldupai Legacy Collections', type:'num' },
    ]
  },
  {
    group: '③ Interview → Theme 1: Status of the Legacy Collection & Storage Infrastructure',
    fields: [
      { key:'q1_1', label:'1. Current structural condition of storage facilities', type:'ta' },
      { key:'q1_2', label:'2. Key environmental or logistical hazards', type:'ta' },
      { key:'q1_3', label:'3. How is museum ready to control and manage disaster for collection?', type:'ta' },
      { key:'q1_4', label:'4. Does the museum have a specific disaster risk management plan?', type:'ta' },
      { key:'q1_5', label:'5. If yes, when was the last time the plan was tested?', type:'ta' },
      { key:'q1_6', label:'6. History of why access to the collection is restricted?', type:'ta' },
    ]
  },
  {
    group: '③ Interview → Theme 2: Curatorial Frameworks & Documentation Gaps',
    fields: [
      { key:'q2_1', label:'1. Tracking and cataloging system used', type:'ta' },
      { key:'q2_2', label:'2. Common discrepancies between historical and modern records', type:'ta' },
      { key:'q2_3', label:'3. Do you integrate original field notes?', type:'ta' },
      { key:'q2_4', label:'4. Specimen handling from shelf to desk', type:'ta' },
      { key:'q2_5', label:'5. Protocols guiding curators during acquisition', type:'ta' },
    ]
  },
  {
    group: '③ Interview → Theme 3: Innovative Digital Approaches & 3D Digitization',
    fields: [
      { key:'q3_1', label:'1. Digital tools integration (3D photogrammetry, databases, etc.)', type:'ta' },
      { key:'q3_2', label:'2. Staff trained in digitization', type:'ta' },
      { key:'q3_3', label:'3. Barriers to large-scale 3D digitization', type:'ta' },
      { key:'q3_4', label:'4. Data backup', type:'ta' },
      { key:'q3_5', label:'5. Who controls access to the database?', type:'ta' },
      { key:'q3_6', label:'6. Adoption of international protocols', type:'ta' },
    ]
  },
  {
    group: '③ Interview → Theme 4: Ethical Considerations & Conservation Risk Policy',
    fields: [
      { key:'q4_1', label:'1. Ethical guidelines or protocols for post-excavation care', type:'ta' },
      { key:'q4_2', label:'2. Updates needed to Conservation Risk Plan', type:'ta' },
      { key:'q4_3', label:'3. Public display of these collections', type:'ta' },
    ]
  },
];

const FIELD_INDEX = {};
SCHEMA.forEach(g => g.fields.forEach(f => {
  FIELD_INDEX[f.key] = { label: f.label, group: g.group, type: f.type };
}));

/* ============================================================
   Normalize legacy nested _sections → flat
   ============================================================ */
function normalizeEntry(row){
  if (!row || typeof row !== 'object') return row;
  let r = Object.assign({}, row);

  if (r._sections && typeof r._sections === 'object' && !Array.isArray(r._sections)) {
    const sections = r._sections;
    const flat = {};
    ['observation','documentation','interview'].forEach(sec => {
      const s = sections[sec];
      if (s && typeof s === 'object' && !Array.isArray(s)) {
        Object.assign(flat, s);
      }
    });
    Object.keys(r).forEach(k => {
      if (k.startsWith('_') && k !== '_sections') flat[k] = r[k];
    });
    if (!flat._type) flat._type = r._type || 'Audit Submission';
    r = flat;
  }

  return r;
}

/* Resolve ONE canonical site string from a row. */
function resolveRowSite(r){
  const sel = (r.site_code || '').toString();
  if (sel === '__other__') return (r.site_code_other || '').toString().trim();
  if (sel) return sel;
  return (r.site_code_other || r._site || '').toString().trim();
}

/* Same for context */
function resolveRowContext(r){
  const sel = (r.context || '').toString();
  if (sel === '__other__') return (r.context_other || '').toString().trim();
  if (sel) return sel;
  return (r.context_other || '').toString().trim();
}

/* ============================================================
   Load data
   ============================================================ */
async function loadData(){
  const c = document.getElementById('container');
  c.innerHTML = '<div class="loading">⏳ Loading data…</div>';

  try {
    const listRes = await fetch('api.php?action=list&t=' + Date.now());
    if (!listRes.ok) throw new Error('HTTP ' + listRes.status);
    const rawText = await listRes.text();

    let data;
    try {
      data = JSON.parse(rawText);
    } catch (parseErr) {
      throw new Error('API returned invalid JSON. Response: ' + rawText.substring(0, 200));
    }
    if (!Array.isArray(data)) {
      throw new Error('API did not return an array. Got: ' + typeof data);
    }

    ALL = data.map(normalizeEntry);

    let stats = { total: ALL.length, users: [], types: [] };
    try {
      const statsRes = await fetch('api.php?action=stats&t=' + Date.now());
      if (statsRes.ok) stats = await statsRes.json();
    } catch(e) { /* optional */ }

    document.getElementById('stats').innerHTML =
      '<strong>' + ALL.length + '</strong> total entries · ' +
      '<strong>' + (stats.users ? stats.users.length : 0) + '</strong> researcher(s)';

    const typeSel = document.getElementById('filterType');
    typeSel.innerHTML = '<option value="">All Types</option>' +
      (stats.types || []).map(t => '<option value="' + escapeHtml(t.type) + '">' +
        escapeHtml(t.type) + ' (' + t.c + ')</option>').join('');

    const userSel = document.getElementById('filterUser');
    userSel.innerHTML = '<option value="">All Researchers</option>' +
      (stats.users || []).map(u => '<option value="' + escapeHtml(u) + '">' +
        escapeHtml(u) + '</option>').join('');

    applyFilters();
  } catch(e){
    c.innerHTML = '<div class="error">❌ Error loading data<br><br>' +
      escapeHtml(e.message) + '<br><br>' +
      'Try: <a href="api.php?action=list" target="_blank">api.php?action=list</a></div>';
  }
}

function applyFilters(){
  const q  = document.getElementById('search').value.toLowerCase().trim();
  const ft = document.getElementById('filterType').value;
  const fm = document.getElementById('filterMaterial').value;
  const fu = document.getElementById('filterUser').value;

  FILTERED = ALL.filter(row => {
    if (ft && row._type !== ft) return false;
    if (fm && row._material !== fm) return false;
    if (fu && row._user !== fu) return false;
    if (q){
      const hay = JSON.stringify(row).toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  render();
}

/* ============================================================
   Render the data table
   ============================================================ */
function materialBadge(mat){
  if (mat === 'Bones') return '<span class="material-badge bones">🦴 Bones</span>';
  if (mat === 'Rocks') return '<span class="material-badge rocks">🪨 Rocks</span>';
  return '';
}

function render(){
  const c = document.getElementById('container');
  if (FILTERED.length === 0){
    c.innerHTML = '<div class="empty">No entries match your filters.</div>';
    return;
  }

  let html = '<table><thead><tr>' +
    '<th>Type</th><th>Material</th><th>Researcher</th>' +
    '<th>City</th><th>Site</th><th>Key Info</th>' +
    '<th>Saved</th><th>Data</th><th></th>' +
    '</tr></thead><tbody>';

  FILTERED.forEach((r, idx) => {
    const site = resolveRowSite(r);

    const chips = Object.entries(r)
      .filter(([k,v]) => {
        if (k.startsWith('_')) return false;
        /* Exclude noise / duplicate fields from chips */
        if (['audit_date','artifact_id','participant_code',
             'auditor','institution','interview_institution',
             'excavation_year',
             'site_code','site_code_other','context','context_other']
            .includes(k)) return false;
        return v && String(v).length > 0 && String(v).length < 60;
      })
      .slice(0, 4)
      .map(([k,v]) => {
        const vv = Array.isArray(v) ? v.join('; ') : String(v);
        return '<span class="chip">' + escapeHtml(vv.slice(0,30)) + '</span>';
      })
      .join(' ');

    html += '<tr>' +
      '<td class="type">' + escapeHtml(r._type || '') + '</td>' +
      '<td>' + (materialBadge(r._material) || '<em style="color:#999;">—</em>') + '</td>' +
      '<td class="user">' + escapeHtml(r._user || 'Anonymous') + '</td>' +
      '<td class="city">' + (r._city
          ? escapeHtml(r._city)
          : '<em style="color:#999;">—</em>') + '</td>' +
      '<td class="site">' + (site
          ? escapeHtml(site)
          : '<em style="color:#999;">—</em>') + '</td>' +
      '<td><small>' + chips + '</small></td>' +
      '<td class="date">' + formatDate(r._savedAt) + '</td>' +
      '<td><span class="expandable" onclick="toggleDetails(' + idx + ')">view all ▾</span>' +
      '<div class="details" id="det-' + idx + '">' + renderDetails(r) + '</div></td>' +
      '<td style="white-space:nowrap;">' +
        '<button class="btn-edit" onclick="openEdit(\'' + r._id + '\')" title="Edit entry">✏️</button> ' +
        '<button class="btn-danger" onclick="delOne(\'' + r._id + '\')" title="Delete entry">🗑</button>' +
      '</td>' +
    '</tr>';
  });

  html += '</tbody></table>';
  c.innerHTML = html;
}

function renderDetails(r){
  const present = {};
  Object.keys(r).forEach(k => {
    if (k.startsWith('_')) return;
    const v = r[k];
    if (v === undefined || v === null || v === '') return;
    if (Array.isArray(v) && v.length === 0) return;
    /* Hide the raw "other" fields and hide site/context in favor of a
       normalized single line further below. */
    if (k === 'site_code_other' || k === 'context_other') return;
    present[k] = v;
  });

  if (Object.keys(present).length === 0) return '<em>No data fields</em>';

  let html = '';

  /* Normalized Site + Context banner */
  const siteVal    = resolveRowSite(r);
  const contextVal = resolveRowContext(r);
  if (siteVal || contextVal){
    html += '<h4>Site & Context (normalized)</h4>';
    if (siteVal)    html += renderFieldRow('Site', siteVal);
    if (contextVal) html += renderFieldRow('Stratigraphic Provenience', contextVal);
  }

  const handled = new Set();
  handled.add('site_code');
  handled.add('site_code_other');
  handled.add('context');
  handled.add('context_other');

  SCHEMA.forEach(g => {
    const rows = g.fields
      .filter(f => f.key in present && !handled.has(f.key))
      .map(f => {
        handled.add(f.key);
        return renderFieldRow(f.label, present[f.key]);
      });
    if (rows.length) html += '<h4>' + escapeHtml(g.group) + '</h4>' + rows.join('');
  });

  const leftovers = Object.keys(present).filter(k => !handled.has(k));
  if (leftovers.length){
    html += '<h4>Other fields</h4>' +
      leftovers.map(k => renderFieldRow(k, present[k])).join('');
  }

  return html;
}

function renderFieldRow(label, value){
  const display = Array.isArray(value) ? value.join('; ') : String(value);
  return '<div class="field"><strong>' + escapeHtml(label) + ':</strong> ' +
         escapeHtml(display) + '</div>';
}

function toggleDetails(i){
  document.getElementById('det-' + i).classList.toggle('open');
}

async function delOne(id){
  if (!confirm('Delete this entry permanently from the server?')) return;
  try {
    const res = await fetch('api.php?action=delete', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify([id])
    });
    const out = await res.json();
    if (out.ok) loadData();
    else alert('Delete failed: ' + out.error);
  } catch(e){
    alert('Cannot reach server: ' + e.message);
  }
}

/* ============================================================
   EDIT MODAL
   ============================================================ */
function openEdit(id){
  const entry = ALL.find(e => e._id === id);
  if (!entry){ alert('Entry not found. Refresh the page.'); return; }

  EDITING_ID = id;
  document.getElementById('editTitle').textContent = '✏️ Edit — ' + (entry._type || 'Entry');

  const mat = entry._material
    ? materialBadge(entry._material)
    : '<em style="color:#999;">no material</em>';

  document.getElementById('editMeta').innerHTML =
    '<strong>Material:</strong> ' + mat +
    ' &nbsp;·&nbsp; <strong>Researcher:</strong> ' + escapeHtml(entry._user || 'Anonymous') +
    ' &nbsp;·&nbsp; <strong>Saved:</strong> ' + formatDate(entry._savedAt);

  document.getElementById('showOnlyFilled').checked = false;
  renderEditFields();
  document.getElementById('editModal').classList.add('open');
}

function renderEditFields(){
  if (!EDITING_ID) return;
  const entry = ALL.find(e => e._id === EDITING_ID);
  if (!entry) return;

  const onlyFilled = document.getElementById('showOnlyFilled').checked;
  const handled = new Set();
  let html = '';

  SCHEMA.forEach(g => {
    const rendered = [];
    g.fields.forEach(f => {
      const has = hasValue(entry[f.key]);
      if (onlyFilled && !has) return;
      handled.add(f.key);
      rendered.push(renderEditField(f, entry[f.key]));
    });
    if (rendered.length){
      html += '<h4>' + escapeHtml(g.group) + '</h4>' +
              '<div class="fg">' + rendered.join('') + '</div>';
    }
  });

  /* Legacy / unknown fields — always shown as text inputs */
  const leftovers = Object.keys(entry).filter(k => {
    if (k.startsWith('_')) return false;
    if (handled.has(k)) return false;
    const v = entry[k];
    return v !== undefined && v !== null && !(Array.isArray(v) && v.length === 0);
  });
  if (leftovers.length && !onlyFilled){
    html += '<h4>Other fields (legacy / unlisted)</h4><div class="fg">';
    leftovers.forEach(k => {
      html += renderEditField(
        { key:k, label:k, type:'text' }, entry[k]
      );
    });
    html += '</div>';
  }

  document.getElementById('editFields').innerHTML = html;
}

function hasValue(v){
  if (v === undefined || v === null) return false;
  if (Array.isArray(v)) return v.length > 0;
  return String(v).trim() !== '';
}

function renderEditField(f, value){
  const name = escapeHtml(f.key);
  const labelHtml = escapeHtml(f.label);

  if (f.type === 'multi'){
    const current = Array.isArray(value)
      ? value
      : (value ? String(value).split(/;\s*/).filter(Boolean) : []);
    const opts = OPT[f.options] || [];
    const boxes = opts.map(o => {
      const checked = current.includes(o) ? ' checked' : '';
      return '<label><input type="checkbox" name="' + name +
             '" value="' + escapeHtml(o) + '"' + checked + '> ' +
             escapeHtml(o) + '</label>';
    }).join('');
    return '<label>' + labelHtml + '</label><div class="checkgroup">' + boxes + '</div>';
  }

  if (f.type === 'radio'){
    const current = Array.isArray(value) ? value[0] : (value || '');
    const opts = OPT[f.options] || [];
    const boxes = opts.map(o => {
      const checked = (current === o) ? ' checked' : '';
      return '<label><input type="checkbox" name="' + name +
             '" value="' + escapeHtml(o) + '" data-single="1"' + checked + '> ' +
             escapeHtml(o) + '</label>';
    }).join('');
    return '<label>' + labelHtml + '</label><div class="checkgroup">' + boxes + '</div>';
  }

  if (f.type === 'multi1'){
    const current = Array.isArray(value)
      ? value
      : (value ? [String(value)] : []);
    const opts = OPT[f.options] || [];
    const boxes = opts.map(o => {
      const checked = current.includes(o) ? ' checked' : '';
      return '<label><input type="checkbox" name="' + name +
             '" value="' + escapeHtml(o) + '" data-single="1"' + checked + '> ' +
             escapeHtml(o) + '</label>';
    }).join('');
    return '<label>' + labelHtml + '</label><div class="checkgroup">' + boxes + '</div>';
  }

  if (f.type === 'sel'){
    const opts = OPT[f.options] || [];
    const labels = f.labels ? OPT[f.labels] : null;
    const current = Array.isArray(value) ? value[0] : (value == null ? '' : String(value));
    const options = ['<option value="">— Select —</option>'].concat(
      opts.map(o => {
        const shown = labels && labels[o] ? labels[o] : o;
        const sel = (current === o) ? ' selected' : '';
        return '<option value="' + escapeHtml(o) + '"' + sel + '>' +
               escapeHtml(shown) + '</option>';
      })
    ).join('');
    return '<label>' + labelHtml + '</label>' +
           '<select name="' + name + '">' + options + '</select>';
  }

  const val = Array.isArray(value) ? value.join('; ') : (value == null ? '' : String(value));
  const escVal = escapeHtml(val);

  if (f.type === 'ta')
    return '<label>' + labelHtml + '</label>' +
           '<textarea name="' + name + '">' + escVal + '</textarea>';

  if (f.type === 'num')
    return '<label>' + labelHtml + '</label>' +
           '<input type="number" step="0.01" name="' + name + '" value="' + escVal + '">';

  if (f.type === 'date')
    return '<label>' + labelHtml + '</label>' +
           '<input type="date" name="' + name + '" value="' + escVal + '">';

  return '<label>' + labelHtml + '</label>' +
         '<input type="text" name="' + name + '" value="' + escVal + '">';
}

function closeEdit(){
  document.getElementById('editModal').classList.remove('open');
  EDITING_ID = null;
  document.getElementById('editFields').innerHTML = '';
}

/* ============================================================
   SAVE EDIT — normalizes site/context before pushing
   ============================================================ */
async function saveEdit(){
  if (!EDITING_ID){ return; }
  const entry = ALL.find(e => e._id === EDITING_ID);
  if (!entry){ alert('Entry no longer available. Refresh.'); closeEdit(); return; }

  const updated = Object.assign({}, entry);

  SCHEMA.forEach(g => g.fields.forEach(f => {
    const key = f.key;

    if (f.type === 'multi'){
      const checked = Array.from(
        document.querySelectorAll('#editFields input[name="' + cssEsc(key) + '"]:checked')
      ).map(el => el.value);
      if (checked.length === 0) delete updated[key];
      else updated[key] = checked;
      return;
    }

    if (f.type === 'radio' || f.type === 'multi1'){
      const checked = Array.from(
        document.querySelectorAll('#editFields input[name="' + cssEsc(key) + '"]:checked')
      ).map(el => el.value);
      if (checked.length === 0) delete updated[key];
      else updated[key] = checked[0];
      return;
    }

    const el = document.querySelector('#editFields [name="' + cssEsc(key) + '"]');
    if (!el) return;

    let val = el.value;
    if (f.type === 'num'){
      val = val.trim();
      if (val === '') { delete updated[key]; return; }
      updated[key] = Number(val);
      return;
    }
    if (val.trim() === '') { delete updated[key]; return; }
    updated[key] = val;
  }));

  document.querySelectorAll('#editFields .fg input[name], #editFields .fg textarea[name]')
    .forEach(el => {
      const key = el.getAttribute('name');
      if (FIELD_INDEX[key]) return;
      if (key.startsWith('_')) return;
      const val = el.value.trim();
      if (val === '') delete updated[key];
      else updated[key] = val;
    });

  /* ---- Normalize site / context so only one side is set ---- */
  {
    const sel = (updated.site_code || '').toString();
    const other = (updated.site_code_other || '').toString().trim();
    if (sel === '__other__'){
      /* keep site_code_other as-is */
    } else if (sel){
      delete updated.site_code_other;
    } else if (other){
      /* dropdown is empty but "other" has text → treat other as canonical */
      updated.site_code = '__other__';
      updated.site_code_other = other;
    } else {
      delete updated.site_code;
      delete updated.site_code_other;
    }
  }
  {
    const sel = (updated.context || '').toString();
    const other = (updated.context_other || '').toString().trim();
    if (sel === '__other__'){
      /* keep */
    } else if (sel){
      delete updated.context_other;
    } else if (other){
      updated.context = '__other__';
      updated.context_other = other;
    } else {
      delete updated.context;
      delete updated.context_other;
    }
  }

  updated._id       = entry._id;
  updated._type     = entry._type;
  updated._user     = entry._user;
  updated._device   = entry._device;
  updated._savedAt  = new Date().toISOString().slice(0,19).replace('T',' ');

  /* FIX: Do NOT blindly overwrite _material / _city from the old entry.
     Only fall back to the old value if the field was NOT rendered in the
     modal (e.g. "show only filled" hid it because it was empty). */
  if (!('_material' in updated) && entry._material) updated._material = entry._material;
  if (!('_city'     in updated) && entry._city)     updated._city     = entry._city;

  console.log('=== SAVE EDIT ===');
  console.log('EDITING_ID =', EDITING_ID);
  console.log('entry._type =', entry._type);
  console.log('entry._id   =', entry._id);
  console.log('payload to server =', JSON.parse(JSON.stringify(updated)));

  try {
    const res = await fetch('api.php?action=save', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify(updated)
    });
    const rawText = await res.text();
    console.log('server raw response =', rawText);

    let out;
    try { out = JSON.parse(rawText); }
    catch(e){ alert('Server returned non-JSON:\n' + rawText); return; }

    console.log('server parsed =', out);

    if (out.ok && (out.saved > 0 || (out.errors && out.errors.length === 0))){
      console.log('→ save succeeded, reloading');
      closeEdit();
      await loadData();

      const after = ALL.find(e => e._id === EDITING_ID);
      console.log('row after reload =', after);
      if (!after) console.warn('!! row vanished after reload');
    } else {
      alert('Update failed:\n' +
        'saved = ' + out.saved + '\n' +
        'errors = ' + JSON.stringify(out.errors) + '\n' +
        'full = ' + JSON.stringify(out));
    }
  } catch(e){
    alert('Cannot reach server: ' + e.message);
    console.error(e);
  }
}

/* CSS attribute selector escape */
function cssEsc(s){
  return String(s).replace(/([^\w-])/g, '\\$1');
}

/* ============================================================
   EXPORT
   ============================================================ */
function resolveCellValue(r, key){
  const v = r[key];
  if (v === undefined || v === null) return '';
  if (Array.isArray(v)) return v.join('; ');
  return v;
}

function exportAll(){
  if (FILTERED.length === 0){ alert('Nothing to export.'); return; }

  const colSet = new Set(['_user','_savedAt','_type','_material','_city']);
  FILTERED.forEach(r => {
    Object.keys(r).forEach(k => {
      if (!k.startsWith('_')) colSet.add(k);
    });
  });
  const cols = Array.from(colSet);

  const header = cols.map(c => {
    if (c === '_user')     return 'Researcher';
    if (c === '_savedAt')  return 'Saved At';
    if (c === '_type')     return 'Entry Type';
    if (c === '_material') return 'Material';
    if (c === '_city')     return 'Location / City';
    if (FIELD_INDEX[c])    return FIELD_INDEX[c].label;
    return c;
  });

  const rows = FILTERED.map(r => cols.map(c => resolveCellValue(r, c)));

  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet([header].concat(rows));
  ws['!cols'] = cols.map(c => ({ wch: Math.max(16, String(FIELD_INDEX[c]?.label || c).length + 4) }));
  XLSX.utils.book_append_sheet(wb, ws, 'All Data');

  const stamp = new Date().toISOString().slice(0,10);
  XLSX.writeFile(wb, 'Oldupai_Master_' + stamp + '.xlsx');
}

function escapeHtml(s){
  return String(s).replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[c]));
}

function formatDate(s){
  if (!s) return '—';
  try { return new Date(s.replace(' ','T')).toLocaleString(); }
  catch(e){ return s; }
}

document.addEventListener('DOMContentLoaded', () => {
  loadData();
  document.getElementById('search').addEventListener('input', applyFilters);
  document.getElementById('filterType').addEventListener('change', applyFilters);
  document.getElementById('filterMaterial').addEventListener('change', applyFilters);
  document.getElementById('filterUser').addEventListener('change', applyFilters);

  document.getElementById('editModal').addEventListener('click', e => {
    if (e.target.id === 'editModal') closeEdit();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeEdit();
  });
});
</script>
</body>
</html>