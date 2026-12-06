<?php
// index.php — DATA COLLECTION AUDIT SYSTEM
// v32 — Section A #3: replaced "Other" checkbox with manual text input (lithic_sub_other).
//       Section B #5: added "None" option to bag_count.
//       Section B #6: relabeled to "Number of samples within the bag/drawer".
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<meta name="theme-color" content="#8B4513">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Data Collection Audit System</title>
<link rel="manifest" href="manifest.json">
<style>
  :root{
    --brown:#8B4513; --tan:#D2B48C; --dark:#2b1d0e;
    --bg:#f7f3ee; --card:#fff; --accent:#c0392b; --ok:#27ae60;
    --blue:#2980b9;
  }
  *{box-sizing:border-box; -webkit-tap-highlight-color:transparent;}
  body{
    margin:0; font-family:-apple-system,"Segoe UI",Roboto,sans-serif;
    background:var(--bg); color:var(--dark); padding-bottom:100px;
    font-size:16px; scroll-behavior:smooth;
  }
  header{
    background:var(--brown); color:#fff; padding:14px 16px;
    position:sticky; top:0; z-index:100; box-shadow:0 2px 6px rgba(0,0,0,.2);
  }
  header h1{margin:0; font-size:18px; letter-spacing:.3px;}
  header .sub{font-size:12px; opacity:.85; margin-top:2px;}
  .status-bar{
    font-size:11px; padding:4px 16px; text-align:center;
    background:var(--tan); color:var(--dark);
  }
  .status-bar.offline{background:#f39c12; color:#fff;}
  .status-bar.online{background:var(--ok); color:#fff;}

  .jump-nav{
    display:flex; gap:4px; padding:8px 12px;
    background:#fff; border-bottom:1px solid #e8e0d5;
    position:sticky; top:70px; z-index:90;
    overflow-x:auto;
  }
  .jump-nav a{
    flex-shrink:0; padding:7px 12px; border-radius:16px;
    background:#e8e0d5; color:var(--dark); text-decoration:none;
    font-size:12px; font-weight:600; white-space:nowrap;
  }
  .jump-nav a:active{background:var(--brown); color:#fff;}

  main{padding:12px;}

  .panel{
    background:var(--card);
    border-radius:10px;
    box-shadow:0 1px 4px rgba(0,0,0,.08);
    overflow:hidden;
  }

  .section-header{
    background:var(--brown);
    color:#fff;
    padding:14px 16px;
    font-size:16px;
    font-weight:700;
    letter-spacing:.5px;
    border-top:2px solid #6b3510;
  }
  .section-header:first-child{border-top:none;}
  .section-header small{
    display:block; font-size:11px; font-weight:400;
    opacity:.85; margin-top:2px; letter-spacing:.3px;
  }

  .sub-header{
    background:#f0ece6;
    color:var(--brown);
    padding:10px 16px;
    font-size:14px;
    font-weight:700;
    border-top:1px solid #e0d8cc;
    border-bottom:1px solid #e0d8cc;
  }

  .fields{
    padding:14px 16px;
    border-top:1px solid #f0ece6;
  }
  .fields:first-of-type{border-top:none;}

  form{margin:0; padding:0; display:block;}

  label{display:block; font-size:13px; font-weight:600; margin:12px 0 4px;}
  label:first-child{margin-top:0;}
  input[type=text], input[type=number], input[type=date], select, textarea{
    width:100%; padding:11px; font-size:16px; border:1px solid #ccc;
    border-radius:8px; background:#fafafa; -webkit-appearance:none;
    font-family:inherit;
  }
  input:focus, select:focus, textarea:focus{
    outline:none; border-color:var(--brown); background:#fff;
  }

  .checkgroup{display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;}
  .checkgroup label{
    display:flex; align-items:center; gap:6px; font-weight:400;
    background:#f0ece6; padding:8px 10px; border-radius:6px;
    font-size:14px; margin:0; cursor:pointer; flex:1 1 45%;
    border:1px solid transparent; transition:all .15s;
  }
  .checkgroup label:has(input:checked){
    background:#e8d9c7; border-color:var(--brown);
  }
  .checkgroup input[type=checkbox]{
    width:18px; height:18px; accent-color:var(--brown); flex-shrink:0;
  }

  .material-picker{
    display:flex; gap:10px; margin-top:8px;
  }
  .material-picker label{
    flex:1; display:flex; align-items:center; justify-content:center;
    gap:10px; padding:18px 14px; margin:0;
    background:#f0ece6; border:2px solid transparent;
    border-radius:10px; font-size:16px; font-weight:700;
    cursor:pointer; transition:all .15s;
  }
  .material-picker label:has(input:checked){
    background:#e8d9c7; border-color:var(--brown); color:var(--brown);
  }
  .material-picker input[type=radio]{
    width:20px; height:20px; accent-color:var(--brown); flex-shrink:0;
  }
  .material-picker .emoji{font-size:22px; line-height:1;}

  .city-picker{
    display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:8px;
  }
  .city-picker label{
    display:flex; align-items:center; gap:8px;
    padding:12px 12px; margin:0;
    background:#f0ece6; border:2px solid transparent;
    border-radius:10px; font-size:14px; font-weight:600;
    cursor:pointer; transition:all .15s;
  }
  .city-picker label:has(input:checked){
    background:#e8d9c7; border-color:var(--brown); color:var(--brown);
  }
  .city-picker input[type=radio]{
    width:18px; height:18px; accent-color:var(--brown); flex-shrink:0;
  }
  .city-picker .emoji{font-size:18px; line-height:1;}

  .yn-row{
    display:flex; align-items:center; justify-content:space-between;
    gap:8px; margin-top:6px; padding:8px 10px;
    background:#f0ece6; border-radius:6px;
  }
  .yn-row .yn-label{
    font-size:14px; font-weight:400; flex:1;
  }
  .yn-options{display:flex; gap:6px; flex-shrink:0;}
  .yn-options label{
    display:flex; align-items:center; gap:4px; margin:0;
    font-size:13px; font-weight:600; padding:5px 10px;
    background:#fff; border:1px solid #ccc; border-radius:6px;
    cursor:pointer; transition:all .15s;
  }
  .yn-options label:has(input:checked){
    background:var(--brown); color:#fff; border-color:var(--brown);
  }
  .yn-options input[type=radio]{
    width:16px; height:16px; accent-color:var(--brown); flex-shrink:0;
  }
  .yn-options label:has(input:checked) input[type=radio]{
    accent-color:#fff;
  }

  button{
    font-size:16px; padding:12px 16px; border:none; border-radius:8px;
    background:var(--brown); color:#fff; font-weight:600;
    cursor:pointer; width:100%; margin-top:10px; font-family:inherit;
  }
  button.secondary{background:#555;}
  button.danger{background:var(--accent);}
  button.ok{background:var(--ok);}
  button.sync{background:var(--blue);}
  button.view{background:#8e6b3a;}
  button:active{opacity:.8;}

  .actions{
    position:fixed; bottom:0; left:0; right:0;
    background:#fff; border-top:1px solid #ddd;
    display:flex; gap:8px; padding:10px; z-index:100;
    box-shadow:0 -2px 8px rgba(0,0,0,.08);
  }
  .actions button{margin:0; flex:1;}

  .saved-list .item{
    background:#faf6f0; padding:10px; border-radius:8px;
    margin-bottom:8px; font-size:13px; border-left:4px solid var(--brown);
    display:flex; justify-content:space-between; align-items:center;
    gap:8px;
  }
  .saved-list .item small{color:#666; display:block;}
  .saved-list .item .badge{
    display:inline-block; font-size:10px; background:#e8e0d5;
    color:var(--brown); padding:1px 6px; border-radius:8px;
    margin-left:4px; font-weight:600;
  }
  .saved-list .item .badge.bones{background:#fde9d6; color:#8B4513;}
  .saved-list .item .badge.rocks{background:#e0e8ef; color:#2c5a7a;}
  .saved-list .item .badge.city{background:#e8f0d8; color:#4a6b1a;}
  .saved-list .item .badge.dirty{background:#fdecea; color:#c0392b;}
  .saved-list .item .item-actions{
    display:flex; flex-direction:column; gap:4px; flex-shrink:0;
  }
  .saved-list .item button{
    width:auto; padding:6px 10px; font-size:12px; margin:0;
    background:var(--accent);
  }
  .saved-list .item button.view{background:#8e6b3a;}

  .sync-info{
    background:#eaf4fb; color:#2980b9; padding:8px 12px;
    border-radius:6px; font-size:12px; margin-top:8px;
    border-left:3px solid #2980b9;
  }
  .toast{
    position:fixed; bottom:100px; left:50%; transform:translateX(-50%);
    background:var(--ok); color:#fff; padding:10px 20px;
    border-radius:20px; font-size:14px; z-index:999; opacity:0;
    transition:opacity .3s; pointer-events:none;
    max-width:90%; text-align:center;
  }
  .toast.show{opacity:1;}
  .toast.err{background:var(--accent);}
  .count-badge{
    display:inline-block; background:var(--accent); color:#fff;
    border-radius:10px; padding:1px 8px; font-size:11px; margin-left:6px;
  }

  /* =========================================================
     VIEW / EDIT MODAL
     ========================================================= */
  .modal-backdrop{
    position:fixed; inset:0; background:rgba(0,0,0,.55);
    z-index:900; display:none; align-items:flex-start; justify-content:center;
    padding:20px 10px;
    overflow-y:auto;
  }
  .modal-backdrop.show{display:flex;}
  .modal{
    background:#fff; border-radius:12px; width:100%; max-width:720px;
    box-shadow:0 10px 40px rgba(0,0,0,.4);
    display:flex; flex-direction:column;
    max-height:92vh;
  }
  .modal-head{
    background:var(--brown); color:#fff; padding:12px 16px;
    border-radius:12px 12px 0 0;
    display:flex; justify-content:space-between; align-items:center;
    gap:10px;
  }
  .modal-head h3{margin:0; font-size:15px;}
  .modal-head small{display:block; font-size:11px; opacity:.85; margin-top:2px;}
  .modal-head .close{
    background:transparent; color:#fff; font-size:22px; padding:0 8px;
    border:none; cursor:pointer; width:auto; margin:0; line-height:1;
  }
  .modal-body{
    overflow-y:auto; padding:0; flex:1;
  }
  .modal-foot{
    padding:10px 12px; border-top:1px solid #eee;
    display:flex; gap:8px; background:#faf6f0;
    border-radius:0 0 12px 12px;
  }
  .modal-foot button{margin:0; flex:1;}

  .field-row{
    display:grid; grid-template-columns: 1fr;
    padding:10px 14px; border-bottom:1px solid #f0ece6;
    gap:4px;
  }
  .field-row:last-child{border-bottom:none;}
  .field-row .field-label{
    font-size:12px; font-weight:700; color:var(--brown);
    letter-spacing:.2px;
  }
  .field-row .field-value{
    font-size:14px; color:var(--dark);
    word-break:break-word;
  }
  .field-row.blank .field-value{
    color:#aaa; font-style:italic;
  }
  .field-row input[type=text],
  .field-row input[type=number],
  .field-row textarea{
    width:100%; padding:8px; font-size:14px; margin:0;
  }
  .field-row textarea{min-height:60px; resize:vertical;}
  .field-row .field-value.editable{
    background:#fdfaf5; border:1px dashed #d2b48c;
    padding:6px 8px; border-radius:6px; cursor:text;
  }
  .field-row .field-value.editable:focus{
    outline:none; border:1px solid var(--brown); background:#fff;
  }
  .group-head{
    background:#f0ece6; color:var(--brown); font-weight:700;
    padding:8px 14px; font-size:13px; letter-spacing:.3px;
    position:sticky; top:0; z-index:2;
    border-top:1px solid #e0d8cc; border-bottom:1px solid #e0d8cc;
  }
  .summary-bar{
    background:#eaf4fb; color:#2980b9;
    padding:8px 14px; font-size:12px;
    border-left:4px solid #2980b9;
  }
  .summary-bar.server{
    background:#fdf3e3; color:#8B4513; border-left-color:#8B4513;
  }
  .readonly-note{
    background:#fff3cd; color:#856404; padding:8px 14px;
    font-size:12px; border-left:4px solid #ffc107;
  }
  .editable-note{
    background:#e8f5e9; color:#1b5e20; padding:8px 14px;
    font-size:12px; border-left:4px solid #27ae60;
  }
  .editable-note.server{
    background:#fdf3e3; color:#8B4513; border-left-color:#8B4513;
  }
</style>
</head>
<body>

<header>
  <h1>🏺 DATA COLLECTION AUDIT SYSTEM</h1>
  <div class="sub">Oldupai Legacy Collections · Mohamed Abdallah · University of Dodoma</div>
</header>
<div id="netStatus" class="status-bar">● Checking connection…</div>

<div class="jump-nav">
  <a href="#sec-user">👤 You</a>
  <a href="#sec-material">🦴 Material</a>
  <a href="#sec-city">📍 Location</a>
  <a href="#sec-tool1">① Observation</a>
  <a href="#sec-tool2">② Documentation</a>
  <a href="#sec-interview">③ Interview</a>
  <a href="#sec-saved">💾 Saved <span id="savedCount" class="count-badge">0</span></a>
</div>

<main>
  <div class="panel">

    <!-- MATERIAL PICKER -->
    <div class="section-header" id="sec-material">
      🔎 WHAT ARE YOU AUDITING?
      <small>Pick one before saving — required</small>
    </div>
    <div class="fields">
      <div class="material-picker">
        <label>
          <input type="radio" name="_material" id="matBones" value="Bones">
          <span class="emoji">🦴</span>
          <span>Bones</span>
        </label>
        <label>
          <input type="radio" name="_material" id="matRocks" value="Rocks">
          <span class="emoji">🪨</span>
          <span>Rocks</span>
        </label>
      </div>
    </div>

    <!-- CITY / LOCATION PICKER -->
    <div class="section-header" id="sec-city">
      📍 WHERE IS THE AUDIT TAKING PLACE?
      <small>Pick one before saving — required</small>
    </div>
    <div class="fields">
      <div class="city-picker">
        <label>
          <input type="radio" name="_city" value="Dar es Salaam">
          <span class="emoji">🌊</span>
          <span>Dar es Salaam</span>
        </label>
        <label>
          <input type="radio" name="_city" value="Arusha">
          <span class="emoji">🏔️</span>
          <span>Arusha</span>
        </label>
        <label>
          <input type="radio" name="_city" value="Dodoma">
          <span class="emoji">🏛️</span>
          <span>Dodoma</span>
        </label>
        <label>
          <input type="radio" name="_city" value="Mwanza">
          <span class="emoji">⛵</span>
          <span>Mwanza</span>
        </label>
      </div>
    </div>

    <!-- RESEARCHER INFO -->
    <div class="section-header" id="sec-user">
      👤 RESEARCHER INFORMATION
      <small>Fill once — attached to every entry</small>
    </div>
    <div class="fields">
      <label>Researcher Name <span style="color:#c0392b;">*</span></label>
      <input type="text" name="_user" id="researcherName"
             placeholder="e.g., Mohamed, Alice, John" required>
    </div>

    <!-- ① OBSERVATION -->
    <div class="section-header" id="sec-tool1">
      ① OBSERVATION — Tool 1
      <small>Quantitative Collection & Conservation Audit Checklist</small>
    </div>

    <form id="form-tool1" onsubmit="return false;">

      <div class="sub-header">Metadata & Provenance Information</div>
      <div class="fields">
        <label>Date of Audit</label>
        <input type="date" name="audit_date">

        <label>Site Name</label>
        <select name="site_code" id="siteName" onchange="onSiteChange()">
          <option value="">— Select site —</option>
          <option value="DK">DK</option>
          <option value="FC">FC</option>
          <option value="FLK">FLK</option>
          <option value="FLK-N">FLK-N</option>
          <option value="FLK-NN">FLK-NN</option>
          <option value="FLK-W">FLK-W</option>
          <option value="HWK">HWK</option>
          <option value="HWK-E">HWK-E</option>
          <option value="HWK-W">HWK-W</option>
          <option value="JK">JK</option>
          <option value="MNK">MNK</option>
          <option value="SHK">SHK</option>
          <option value="CK">CK</option>
          <option value="DS">DS</option>
          <option value="AGS">AGS</option>
          <option value="HWKEE">HWKEE</option>
          <option value="SURFACE">Surface Collection</option>
          <option value="NONE">No Site given</option>
          <option value="__other__">Other (manual entry)</option>
        </select>
        <input type="text" name="site_code_other" id="siteNameOther"
               placeholder="Type site name manually"
               style="display:none; margin-top:6px;">

        <label>Stratigraphic Provinience</label>
        <select name="context" id="contextSel" onchange="onContextChange()">
          <option value="">— Select  —</option>
          <option value="1">Bed 1</option>
          <option value="2">Bed 2</option>
          <option value="3">Bed 3</option>
          <option value="4">Bed 4</option>
          <option value="Surface Collection">Surface Collection</option>
          <option value="__other__">Other (manual entry)</option>
        </select>
        <input type="text" name="context_other" id="contextOther"
               placeholder="Type context manually (e.g., Bed V, Ngaloba Beds)"
               style="display:none; margin-top:6px;">

        <label>Institution Name</label>
        <select name="institution">
          <option value="">— Select institution —</option>
          <option value="NNHM">NNHM</option>
          <option value="NMHC">NMHC</option>
          <option value="OGAP LAB">OGAP LAB</option>
          <option value="SDS LAB">SDS LAB</option>
          <option value="TOPP LAB">TOPP LAB</option>
          <option value="MERRY LEAKEY SITE MUSEUM">MERRY LEAKEY SITE MUSEUM</option>
        </select>

        <label>Storage Unit</label>
        <select name="room_no" id="roomNo" onchange="onRoomChange()">
          <option value="">— Select storage —</option>
          <option value="1">1</option>
          <option value="2">2</option>
          <option value="3">3</option>
          <option value="4">4</option>
          <option value="5">5</option>
        </select>

        <div id="shelfWrap" style="display:none;">
          <label>Shelf Number</label>
          <select name="shelf_no" id="shelfNo" onchange="onShelfChange()">
            <option value="">— Select shelf —</option>
          </select>
        </div>

        <div id="drawerWrap" style="display:none;">
          <label>Drawer Number</label>
          <select name="drawer_no" id="drawerNo">
            <option value="">— Select drawer —</option>
          </select>
        </div>

        <label>Auditor Name</label>
        <input type="text" name="auditor" value="Mohamed Abdallah">
      </div>

      <div class="sub-header">Section A: Assemblage Type & Categorization</div>
      <div class="fields">
        <label>1. Primary Material Class</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="material_class" value="Lithics"> i. Lithics</label>
          <label><input type="checkbox" name="material_class" value="Faunal Bones"> ii. Faunal Bones</label>
          <label><input type="checkbox" name="material_class" value="Teeth"> iii. Teeth</label>
          <label><input type="checkbox" name="material_class" value="Geological/Rock Samples"> iv. Geological/Sediment Samples</label>
          <label><input type="checkbox" name="material_class" value="Casts/Replicas"> v. Casts/Replicas</label>
        </div>

        <label>2. Year of Excavation</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="excavation_year" value="1930-1960"> i. 1930-1960</label>
          <label><input type="checkbox" name="excavation_year" value="1961-1980"> ii. 1961-1980</label>
          <label><input type="checkbox" name="excavation_year" value="1981-2000"> iii. 1981-2000</label>
          <label><input type="checkbox" name="excavation_year" value="2001-present"> iv. 2001-present</label>
        </div>

        <label>3. Lithic Technology (if applicable)</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="lithic_sub" value="Cores"> i. Cores</label>
          <label><input type="checkbox" name="lithic_sub" value="Flakes"> ii. Flakes</label>
          <label><input type="checkbox" name="lithic_sub" value="Choppers (Oldowan)"> iii. Choppers (Oldowan)</label>
          <label><input type="checkbox" name="lithic_sub" value="Bifaces/Handaxes (Acheulean)"> iv. Bifaces/Handaxes (Acheulean)</label>
          <label><input type="checkbox" name="lithic_sub" value="Spheroids/Hammerstones"> v. Spheroids/Hammerstones</label>
        </div>
        <input type="text" name="lithic_sub_other"
               placeholder="vi. Other (type lithic technology manually)"
               style="margin-top:6px;">

        <label>4. Lithic Raw Material</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="lithic_raw" value="Basalt"> i. Volcanic</label>
          <label><input type="checkbox" name="lithic_raw" value="Quartzite"> ii. Quartzite</label>
          <label><input type="checkbox" name="lithic_raw" value="Chert"> iii. Chert</label>
          <label><input type="checkbox" name="lithic_raw" value="Others"> vii. Others</label>
        </div>

        <label>5. Faunal Sub-classification (if applicable)</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="faunal_sub" value="Cranial/Mandibular"> i. Cranial/Mandibular</label>
          <label><input type="checkbox" name="faunal_sub" value="Teeth"> ii. Teeth</label>
          <label><input type="checkbox" name="faunal_sub" value="Axial Skeleton"> iii. Axial Skeleton</label>
          <label><input type="checkbox" name="faunal_sub" value="Appendicular (Long bones)"> iv. Appendicular (Long bones)</label>
        </div>

        <label>v. Proximal End visible</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="proximal" value="Yes"> Yes</label>
          <label><input type="checkbox" name="proximal" value="No"> No</label>
        </div>

        <label>vi. Distal End visible</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="distal" value="Yes"> Yes</label>
          <label><input type="checkbox" name="distal" value="No"> No</label>
        </div>

        <label>vii. Potential Cut Mark</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="cut_mark" value="Yes"> Yes</label>
          <label><input type="checkbox" name="cut_mark" value="No"> No</label>
        </div>
      </div>

      <div class="sub-header">Section B: Physical Storage Conditions & Conservation Risks</div>
      <div class="fields">
        <label>1. Current Storage Unit Type</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="storage_unit" value="In an open shelf"> i. In an open shelf</label>
          <label><input type="checkbox" name="storage_unit" value="Closed cabinet/drawer"> ii. Closed cabinet/drawer</label>
          <label><input type="checkbox" name="storage_unit" value="Cardboard/Plastic Box"> iii. Cardboard/Plastic Box</label>
          <label><input type="checkbox" name="storage_unit" value="Other"> iv. Other</label>
        </div>

        <label>2. Shelves/Boxes</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="shelf_box_state" value="Spacious"> i. Spacious (Items easily separated and handled)</label>
          <label><input type="checkbox" name="shelf_box_state" value="Congested"> ii. Congested Congested (Items stacked )</label>
        </div>

        <label>3. Number of Shelves/Boxes within this Room</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="shelf_count" value="1-10"> i. 1-10</label>
          <label><input type="checkbox" name="shelf_count" value="11-20"> ii. 11-20</label>
          <label><input type="checkbox" name="shelf_count" value="21-30"> iii. 21-30</label>
          <label><input type="checkbox" name="shelf_count" value="More than 30"> iv. More than 30</label>
        </div>

        <label>4. Number of Drawers per Shelf</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="drawer_count" value="1-5"> i. 1-5</label>
          <label><input type="checkbox" name="drawer_count" value="6-10"> ii. 6-10</label>
          <label><input type="checkbox" name="drawer_count" value="11-20"> iii. 11-20</label>
          <label><input type="checkbox" name="drawer_count" value="More than 20"> iv. More than 20</label>
        </div>

        <label>5. Number of Bags in the Drawer</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="bag_count" value="None"> i. None</label>
          <label><input type="checkbox" name="bag_count" value="1-5"> ii. 1-5</label>
          <label><input type="checkbox" name="bag_count" value="6-10"> iii. 6-10</label>
          <label><input type="checkbox" name="bag_count" value="11-20"> iv. 11-20</label>
          <label><input type="checkbox" name="bag_count" value="More than 20"> v. More than 20</label>
        </div>

        <label>6. Number of samples within the bag/drawer</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="bag_sample_count" value="1-20"> i. 1-20</label>
          <label><input type="checkbox" name="bag_sample_count" value="21-40"> ii. 21-40</label>
          <label><input type="checkbox" name="bag_sample_count" value="41-60"> iii. 41-60</label>
          <label><input type="checkbox" name="bag_sample_count" value="More than 60"> iv. More than 60</label>
        </div>

        <label>7. Drawer Status</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="drawer_status" value="Spacious"> i. Spacious</label>
          <label><input type="checkbox" name="drawer_status" value="Congested"> ii. Congested</label>
          <label><input type="checkbox" name="drawer_status" value="Very congested"> iii. Very congested</label>
        </div>

        <label>8. Current Preservation Status</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="preservation" value="Pristine/Stable"> i. No changes detected</label>
          <label><input type="checkbox" name="preservation" value="Surface abrasion/Peeling varnish"> ii. Surface abrasion / Peeling varnish</label>
          <label><input type="checkbox" name="preservation" value="Fractured"> iii. Fractured</label>
          <label><input type="checkbox" name="preservation" value="Fragmenting"> iv. Fragmenting</label>
          <label><input type="checkbox" name="preservation" value="Crushed"> v. Crushed</label>
          <label><input type="checkbox" name="preservation" value="Damaged"> vi. Damaged</label>
          <label><input type="checkbox" name="preservation" value="Severely damaged"> vii. Covered by Concrete</label>
        </div>

        <label>9. Environmental Condition</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="exposure" value="Publicly exposed without protection"> i. Dust, light </label>
          <label><input type="checkbox" name="exposure" value="Publicly exposed with protection"> ii. Enclosed display case </label>
          <label><input type="checkbox" name="exposure" value="Controlled environment"> iii. Controlled environment (temperature/moisture controlled) </label>
          <label><input type="checkbox" name="exposure" value="Uncontrolled environment"> iv. Secured storage </label>
        </div>

        <label>10. Accessibility</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="accessibility" value="Openly accessible"> i. Openly accessible</label>
          <label><input type="checkbox" name="accessibility" value="Restriction"> ii. Restriction</label>
        </div>

        <label>11. Access Number</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="accession" value="Present"> i. Present</label>
          <label><input type="checkbox" name="accession" value="Absent"> ii. Absent</label>
          <label><input type="checkbox" name="accession" value="Indeterminate"> iii. Indeterminate</label>
        </div>

        <label>12. Original file label</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="original_file_label" value="Present"> i. Present</label>
          <label><input type="checkbox" name="original_file_label" value="Absent"> ii. Absent</label>
          <label><input type="checkbox" name="original_file_label" value="Indeterminate"> iii. Indeterminate</label>
        </div>
      </div>

      <div class="sub-header">Section C: 3D Metric & Visual Parameters</div>
      <div class="fields">
        <label>1. Are Photos/Images available for this Specimen?</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="scan3d" value="Yes"> i. Yes</label>
          <label><input type="checkbox" name="scan3d" value="No"> ii. No</label>
        </div>

        <label>2. Metric parameters</label>
        <input type="number" step="0.01" name="length_mm" placeholder="i. Length (mm)">
        <input type="number" step="0.01" name="width_mm" placeholder="ii. Width (mm)" style="margin-top:6px;">
        <input type="number" step="0.01" name="thickness_mm" placeholder="iii. Thickness/Height (mm)" style="margin-top:6px;">
        <input type="number" step="0.01" name="mass_g" placeholder="iv. Mass/Weight (g)" style="margin-top:6px;">

        <label>3. Digital Image available</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="image_available" value="Yes"> i. Yes</label>
          <label><input type="checkbox" name="image_available" value="No"> ii. No</label>
        </div>

        <label>4. Digital Image Information</label>
        <input type="text" name="specimen_no" placeholder="i. Specimen no.">
        <input type="text" name="image_file_no" placeholder="ii. Image file no" style="margin-top:6px;">

        <label>5. Post Excavation Analysis and Publication</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="post_excavation" value="Studied sources"> i. Studied sources</label>
          <label><input type="checkbox" name="post_excavation" value="Unstudied after 5 years of excavation"> ii. Unstudied after 5 years of excavation</label>
        </div>
      </div>

      <div class="sub-header">Section D: Metadata Remediation</div>
      <div class="fields">
        <label>Notes on Metadata Remediation</label>
        <textarea name="metadata_remediation" rows="4"
                  placeholder="Record any metadata remediation actions, corrections, or outstanding gaps identified during this audit..."></textarea>
      </div>

    </form>

    <!-- ② DOCUMENTATION -->
    <div class="section-header" id="sec-tool2">
      ② DOCUMENTATION
      <small>Documentation & Bibliographic Audit Matrix (Desk Review)</small>
    </div>

    <form id="form-tool2" onsubmit="return false;">
      <div class="fields">
        <label>Artifact / Box ID</label>
        <input type="text" name="artifact_id" placeholder="e.g., LITH-FLK-N-B1">
        <label>Original Catalog Number</label>
        <input type="text" name="catalog_no">
        <label>Associated Excavator / Year (e.g., Leakey 1959)</label>
        <input type="text" name="excavator" placeholder="e.g., Leakey 1959">
        <label>Stratigraphic Horizon</label>
        <input type="text" name="horizon" placeholder="e.g., Bed I">

        <label>Status of Analysis</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="status" value="Preliminary analyzed"> Preliminary analyzed</label>
          <label><input type="checkbox" name="status" value="Analyzed"> Analyzed</label>
          <label><input type="checkbox" name="status" value="Not analyzed"> Not analyzed</label>
          <label><input type="checkbox" name="status" value="Indeterminant"> Indeterminant</label>
          <label><input type="checkbox" name="status" value="In progress"> In progress</label>
          <label><input type="checkbox" name="status" value="Published"> Published</label>
        </div>

        <label>Publish output confirmed</label>
        <div class="checkgroup">
          <label><input type="checkbox" name="verified" value="Yes"> Yes</label>
          <label><input type="checkbox" name="verified" value="No"> No</label>
          <label><input type="checkbox" name="verified" value="Indeterminate"> Indeterminate</label>
        </div>

        <label>Published Reference Citation (APA Style If Available)</label>
        <textarea name="citation" rows="3" placeholder="Leakey, M. D. (1971). Olduvai Gorge: Volume 3..."></textarea>
      </div>
    </form>

    <!-- ③ INTERVIEW -->
    <div class="section-header" id="sec-interview">
      ③ INTERVIEW — Key Informants — Tool 2
      <small>In-depth Interview Schedule</small>
    </div>

    <form id="form-interview" onsubmit="return false;">

      <div class="sub-header">Informant Demographics</div>
      <div class="fields">
        <label>Participant Code</label>
        <input type="text" name="participant_code" placeholder="RESP #">
        <label>Institution / Department</label>
        <input type="text" name="interview_institution">
        <label>Professional Designation / Role</label>
        <input type="text" name="role">
        <label>Years of Experience Managing Oldupai Legacy Collections</label>
        <input type="number" name="years_experience">
      </div>

      <div class="sub-header">Theme 1: Status of the Legacy Collection & Storage Infrastructure</div>
      <div class="fields">
        <label>1. How would you describe the current structural condition of storage facilities housing the legacy collections from Oldupai Gorge?</label>
        <textarea name="q1_1" rows="3"></textarea>
        <label>2. What are the key environmental or logistical hazards (e.g., space constraints, humidity, dust) that present the greatest risk to the preservation of legacy collections?</label>
        <textarea name="q1_2" rows="3"></textarea>
        <label>3. How is museum ready to control and manage disaster for collection?</label>
        <textarea name="q1_3" rows="3"></textarea>
        <label>4. Does the museum have a specific disaster risk management plan for legacy collection such as theft, fire or flood?</label>
        <textarea name="q1_4" rows="3"></textarea>
        <label>5. If yes, do you know when was last time you have tested the plan?</label>
        <textarea name="q1_5" rows="2"></textarea>
        <label>6. Can I get history of why access to the collection is restricted?</label>
        <textarea name="q1_6" rows="3"></textarea>
      </div>

      <div class="sub-header">Theme 2: Curatorial Frameworks & Documentation Gaps</div>
      <div class="fields">
        <label>1. Can you explain the tracking and cataloging system currently used when researchers move collections from field storage to museum spaces?</label>
        <textarea name="q2_1" rows="3"></textarea>
        <label>2. In your experience, what are the most common discrepancies found between historical field registries (e.g., early Leakey records) and modern database records?</label>
        <textarea name="q2_2" rows="3"></textarea>
        <label>3. Do you integrate original field notes into the current accessioning system?</label>
        <textarea name="q2_3" rows="3"></textarea>
        <label>4. How do the specimen handle from shelving unit to researcher's desk?</label>
        <textarea name="q2_4" rows="3"></textarea>
        <label>5. Are there any protocols ready made guiding curators during acquisition?</label>
        <textarea name="q2_5" rows="3"></textarea>
      </div>

      <div class="sub-header">Theme 3: Innovative Digital Approaches & 3D Digitization</div>
      <div class="fields">
        <label>1. To what extent has your institution integrated digital tools, such as 3D photogrammetry, 3D metric printing, or web-accessible databases, into routine curation workflows?</label>
        <textarea name="q3_1" rows="3"></textarea>
        <label>2. How many staff members have been trained in digitization of collections?</label>
        <textarea name="q3_2" rows="2"></textarea>
        <label>3. What technical, institutional, or financial barriers hinder the large-scale 3D digitization of legacy collection backlogs?</label>
        <textarea name="q3_3" rows="3"></textarea>
        <label>4. Do you have a backup for these data?</label>
        <textarea name="q3_4" rows="2"></textarea>
        <label>5. Who controls access to the database?</label>
        <textarea name="q3_5" rows="2"></textarea>
        <label>6. How do the museum adopt international protocols to improve collection management?</label>
        <textarea name="q3_6" rows="3"></textarea>
      </div>

      <div class="sub-header">Theme 4: Ethical Considerations & Conservation Risk Policy</div>
      <div class="fields">
        <label>1. What ethical guidelines or protocols guide post-excavation care and long-term conservation responsibility at this institution?</label>
        <textarea name="q4_1" rows="3"></textarea>
        <label>2. In your view, what critical updates need to be made to the current institutional Conservation Risk Plan to safeguard World Heritage collections for future generations?</label>
        <textarea name="q4_2" rows="3"></textarea>
        <label>3. Which of these collections has ever been shown to the public activities?</label>
        <textarea name="q4_3" rows="3"></textarea>
      </div>
    </form>

    <!-- SAVED -->
    <div class="section-header" id="sec-saved">
      💾 SAVED SUBMISSIONS
      <small>Local + Server entries · Sync, export, and manage</small>
    </div>
    <div class="fields">
      <div id="savedList" class="saved-list"></div>

      <button type="button" class="sync" onclick="syncAll()">🔄 Sync to Server</button>
      <div class="sync-info" id="syncInfo">
        Tap <strong>Sync</strong> to upload <strong>local</strong> entries (⏳) to the server. Editing a <strong>server</strong> entry (☁️) saves instantly — no Sync needed.
      </div>

      <button type="button" class="ok" onclick="exportExcel()">⬇️ Export All to Excel (.xlsx)</button>
      <button type="button" class="secondary" onclick="exportJSON()">⬇️ Export Backup (JSON)</button>
      <button type="button" class="secondary" onclick="document.getElementById('importFile').click()">⬆️ Import JSON Backup</button>
      <input type="file" id="importFile" accept=".json" style="display:none" onchange="importJSON(event)">
      <button type="button" class="danger" onclick="clearAll()">🗑️ Delete All Local Data</button>
    </div>

  </div>
</main>

<div class="actions" id="actionBar">
  <button type="button" class="ok" onclick="saveAll()">💾 Save Entry</button>
  <button type="button" class="secondary" onclick="clearAllForms()">✏️ Clear</button>
</div>

<!-- =========================================================
     VIEW / EDIT MODAL
     ========================================================= -->
<div id="viewModal" class="modal-backdrop">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3 id="modalTitle">Entry</h3>
        <small id="modalSub"></small>
      </div>
      <button class="close" type="button" onclick="closeViewModal()">✕</button>
    </div>
    <div class="modal-body" id="modalBody"></div>
    <div class="modal-foot" id="modalFoot"></div>
  </div>
</div>

<div id="toast" class="toast"></div>

<script src="libs/xlsx.full.min.js"></script>
<script>
/* =========================================================
   STORAGE
   ========================================================= */
const DB_KEY = 'oldupai_submissions_v1';
const USER_KEY = 'oldupai_user_name';

let SERVER_CACHE = [];

function getUserName(){ return localStorage.getItem(USER_KEY) || ''; }
function setUserName(name){
  if(name && name.trim()) localStorage.setItem(USER_KEY, name.trim());
}
function getData(){
  try { return JSON.parse(localStorage.getItem(DB_KEY)) || []; }
  catch(e){ return []; }
}
function setData(arr){
  localStorage.setItem(DB_KEY, JSON.stringify(arr));
  updateSavedCount();
}

function getMaterial(){
  const el = document.querySelector('input[name="_material"]:checked');
  return el ? el.value : '';
}
function clearMaterial(){
  document.querySelectorAll('input[name="_material"]').forEach(el => el.checked = false);
}

function getCity(){
  const el = document.querySelector('input[name="_city"]:checked');
  return el ? el.value : '';
}
function clearCity(){
  document.querySelectorAll('input[name="_city"]').forEach(el => el.checked = false);
}

/* =========================================================
   SITE / CONTEXT NORMALIZATION
   ========================================================= */
function normalizeSiteFields(){
  const sel   = document.getElementById('siteName');
  const other = document.getElementById('siteNameOther');
  if (sel && other && sel.value !== '__other__') other.value = '';

  const csel   = document.getElementById('contextSel');
  const cother = document.getElementById('contextOther');
  if (csel && cother && csel.value !== '__other__') cother.value = '';
}

function resolveSite(obsData){
  const sel = obsData.site_code || '';
  if (sel === '__other__') return (obsData.site_code_other || '').trim();
  if (sel) return sel;
  return (obsData.site_code_other || '').trim();
}

function resolveContext(obsData){
  const sel = obsData.context || '';
  if (sel === '__other__') return (obsData.context_other || '').trim();
  if (sel) return sel;
  return (obsData.context_other || '').trim();
}

/* =========================================================
   addEntry (v31) — NO PROMPTS. Every save = a new row.
   ========================================================= */
function addEntry(entry){
  const data = getData();
  const user = entry._user || getUserName() || 'Anonymous';

  entry._id      = entry._id || (Date.now() + '_' + Math.random().toString(36).slice(2,7));
  entry._savedAt = entry._savedAt || new Date().toISOString();
  entry._user    = user;
  entry._synced  = false;

  data.push(entry);
  setData(data);
  return 'added';
}

function deleteEntry(id){
  if(!confirm('Delete this LOCAL entry?')) return;
  setData(getData().filter(e => e._id !== id));
  renderSaved();
}

async function deleteServerEntry(id){
  if(!confirm('Delete this entry from the SERVER permanently? This cannot be undone.')) return;
  try {
    const res = await fetch('api.php?action=delete', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify([id])
    });
    const out = await res.json();
    if (out.ok){
      toast('🗑️ Deleted from server');
      renderSaved();
    } else {
      alert('Delete failed: ' + (out.error || 'unknown'));
    }
  } catch(e){
    alert('Cannot reach server: ' + e.message);
  }
}

/* =========================================================
   FORM HELPERS
   ========================================================= */
function serializeForm(form){
  const fd = new FormData(form);
  const out = {};
  for(const [key, val] of fd.entries()){
    if(out[key] === undefined){
      out[key] = val;
    } else if(Array.isArray(out[key])){
      out[key].push(val);
    } else {
      out[key] = [out[key], val];
    }
  }
  return out;
}

const IGNORE_WHEN_EMPTY = ['_user', 'audit_date', 'auditor'];

function hasData(data, ignoreKeys){
  ignoreKeys = (ignoreKeys && ignoreKeys.length) ? ignoreKeys : IGNORE_WHEN_EMPTY;
  const keys = Object.keys(data).filter(k => !ignoreKeys.includes(k));
  return keys.some(k => {
    const v = data[k];
    if (Array.isArray(v)) return v.length > 0;
    return v !== '' && v !== undefined && v !== null;
  });
}

/* =========================================================
   CASCADING LOCATION DROPDOWNS
   ========================================================= */
function onSiteChange(){
  const sel = document.getElementById('siteName');
  const other = document.getElementById('siteNameOther');
  if(!sel || !other) return;
  if(sel.value === '__other__'){ other.style.display = 'block'; other.focus(); }
  else { other.style.display = 'none'; other.value = ''; }
}
function onContextChange(){
  const sel = document.getElementById('contextSel');
  const other = document.getElementById('contextOther');
  if(!sel || !other) return;
  if(sel.value === '__other__'){ other.style.display = 'block'; other.focus(); }
  else { other.style.display = 'none'; other.value = ''; }
}
function onRoomChange(){
  const roomSel = document.getElementById('roomNo');
  const shelfWrap  = document.getElementById('shelfWrap');
  const shelfSel   = document.getElementById('shelfNo');
  const drawerWrap = document.getElementById('drawerWrap');
  const drawerSel  = document.getElementById('drawerNo');
  if(!roomSel || !shelfWrap || !shelfSel || !drawerWrap || !drawerSel) return;

  const room = roomSel.value;
  drawerWrap.style.display = 'none';
  drawerSel.innerHTML = '<option value="">— Select drawer —</option>';

  if(!room){
    shelfWrap.style.display = 'none';
    shelfSel.innerHTML = '<option value="">— Select shelf —</option>';
    return;
  }
  let opts = '<option value="">— Select shelf —</option>';
  for(let i=1; i<=50; i++) opts += '<option value="' + i + '">' + i + '</option>';
  shelfSel.innerHTML = opts;
  shelfWrap.style.display = 'block';
}
function onShelfChange(){
  const shelfSel   = document.getElementById('shelfNo');
  const drawerWrap = document.getElementById('drawerWrap');
  const drawerSel  = document.getElementById('drawerNo');
  if(!shelfSel || !drawerWrap || !drawerSel) return;

  const shelf = shelfSel.value;
  if(!shelf){
    drawerWrap.style.display = 'none';
    drawerSel.innerHTML = '<option value="">— Select drawer —</option>';
    return;
  }
  let opts = '<option value="">— Select drawer —</option>';
  for(let i=1; i<=50; i++) opts += '<option value="' + i + '">' + i + '</option>';
  drawerSel.innerHTML = opts;
  drawerWrap.style.display = 'block';
}
function resetLocationFields(){
  const shelfWrap  = document.getElementById('shelfWrap');
  const drawerWrap = document.getElementById('drawerWrap');
  const shelfSel   = document.getElementById('shelfNo');
  const drawerSel  = document.getElementById('drawerNo');
  const siteOther  = document.getElementById('siteNameOther');
  const ctxOther   = document.getElementById('contextOther');

  if(shelfWrap) shelfWrap.style.display = 'none';
  if(drawerWrap) drawerWrap.style.display = 'none';
  if(shelfSel) shelfSel.innerHTML = '<option value="">— Select shelf —</option>';
  if(drawerSel) drawerSel.innerHTML = '<option value="">— Select drawer —</option>';
  if(siteOther){ siteOther.style.display = 'none'; siteOther.value = ''; }
  if(ctxOther){ ctxOther.style.display = 'none'; ctxOther.value = ''; }
}
function wireCascade(){
  const roomSel  = document.getElementById('roomNo');
  const shelfSel = document.getElementById('shelfNo');
  const siteSel  = document.getElementById('siteName');
  const ctxSel   = document.getElementById('contextSel');
  if(roomSel)  roomSel.addEventListener('change', onRoomChange);
  if(shelfSel) shelfSel.addEventListener('change', onShelfChange);
  if(siteSel)  siteSel.addEventListener('change', onSiteChange);
  if(ctxSel)   ctxSel.addEventListener('change', onContextChange);
}

/* =========================================================
   SAVE ALL
   ========================================================= */
let saveAllLock = false;
function saveAll(){
  if (saveAllLock) return;
  saveAllLock = true;
  try {
    const userName = document.getElementById('researcherName').value.trim();
    if(!userName){
      alert('Please enter your Researcher Name at the top.');
      document.getElementById('researcherName').focus();
      return;
    }
    const material = getMaterial();
    if(!material){
      alert('Please select what you are auditing (Bones or Rocks).');
      document.getElementById('sec-material').scrollIntoView({behavior:'smooth', block:'start'});
      return;
    }
    const city = getCity();
    if(!city){
      alert('Please select the audit location (Dar es Salaam, Arusha, Dodoma, or Mwanza).');
      document.getElementById('sec-city').scrollIntoView({behavior:'smooth', block:'start'});
      return;
    }
    setUserName(userName);

    normalizeSiteFields();

    const obsForm = document.getElementById('form-tool1');
    const docForm = document.getElementById('form-tool2');
    const intForm = document.getElementById('form-interview');

    const obsData = serializeForm(obsForm);
    const docData = serializeForm(docForm);
    const intData = serializeForm(intForm);

    const hasObs = hasData(obsData);
    const hasDoc = hasData(docData);
    const hasInt = hasData(intData);

    if (!hasObs && !hasDoc && !hasInt){
      alert('No sections filled. Please fill at least one section before saving.');
      return;
    }

    const canonicalSite = resolveSite(obsData);

    const entry = {
      _type: 'Audit Submission',
      _device: navigator.userAgent.slice(0,80),
      _user: userName,
      _material: material,
      _city: city,
      _site: canonicalSite,
      _date: obsData.audit_date || new Date().toISOString().slice(0,10),
      _sections: {
        observation:   hasObs ? obsData : {},
        documentation: hasDoc ? docData : {},
        interview:     hasInt ? intData : {}
      }
    };

    addEntry(entry);
    toast('✅ Saved');

    obsForm.reset(); docForm.reset(); intForm.reset();
    resetLocationFields(); clearMaterial(); clearCity();

    document.getElementById('researcherName').value = userName;
    const d = document.querySelector('input[name="audit_date"]');
    if(d) d.value = new Date().toISOString().slice(0,10);
    const a = document.querySelector('input[name="auditor"]');
    if(a) a.value = 'Mohamed Abdallah';

    renderSaved();
  } finally {
    saveAllLock = false;
  }
}

function clearAllForms(){
  if(!confirm('Clear all fields in the form?')) return;
  document.getElementById('form-tool1').reset();
  document.getElementById('form-tool2').reset();
  document.getElementById('form-interview').reset();
  resetLocationFields(); clearMaterial(); clearCity();
  document.getElementById('researcherName').value = getUserName();
  const d = document.querySelector('input[name="audit_date"]');
  if(d) d.value = new Date().toISOString().slice(0,10);
  const a = document.querySelector('input[name="auditor"]');
  if(a) a.value = 'Mohamed Abdallah';
}

/* =========================================================
   FETCH SERVER ROWS
   ========================================================= */
async function fetchServerRows(){
  try {
    const res = await fetch('api.php?action=list&t=' + Date.now());
    if (!res.ok) return [];
    const rows = await res.json();
    return Array.isArray(rows) ? rows : [];
  } catch(e){
    return [];
  }
}

function resolveRowSite(r){
  const sel = (r.site_code || '').toString();
  if (sel === '__other__') return (r.site_code_other || '').toString().trim();
  if (sel) return sel;
  return (r.site_code_other || r._site || '').toString().trim();
}

function normalizeServerRow(r){
  const canonicalSite = resolveRowSite(r);
  const out = {
    _id:         r._id,
    _type:       r._type || 'Observation (Tool 1)',
    _user:       r._user || 'Anonymous',
    _savedAt:    r._savedAt || new Date().toISOString(),
    _material:   r._material || '',
    _city:       r._city || '',
    _site:       canonicalSite,
    _date:       r.audit_date || r._date || '',
    _fromServer: true
  };
  Object.keys(r).forEach(k => {
    if (!k.startsWith('_')) out[k] = r[k];
  });
  return out;
}

/* =========================================================
   SAVED LIST
   ========================================================= */
function updateSavedCount(){
  const local = getData();
  const localIds = new Set(local.map(x => x._id));
  const fromServer = (SERVER_CACHE || []).filter(s => !localIds.has(s._id)).length;
  document.getElementById('savedCount').textContent = (local.length + fromServer);
}

async function renderSaved(){
  const list = document.getElementById('savedList');
  list.innerHTML = '<p style="color:#888; text-align:center; padding:20px;">⏳ Loading entries…</p>';

  const local = getData();
  SERVER_CACHE = await fetchServerRows();
  const server = SERVER_CACHE.map(normalizeServerRow);

  const localIds = new Set(local.map(x => x._id));
  const merged   = local.concat(server.filter(s => !localIds.has(s._id)));

  updateSavedCount();

  if (merged.length === 0){
    list.innerHTML = '<p style="color:#888; text-align:center; padding:20px;">No entries yet.</p>';
    return;
  }

  merged.sort((a,b) => new Date(b._savedAt || 0) - new Date(a._savedAt || 0));

  list.innerHTML = merged.map(e => {
    const isAudit = /Observation|Documentation|Interview|Audit Submission/i.test(e._type || '');
    const syncTag = e._fromServer ? ' ☁️' : (e._synced ? ' ☁️' : ' ⏳');
    let label, title = e._type || 'Entry';
    let matBadge = '';
    let cityBadge = '';
    let dirtyBadge = '';

    if (isAudit){
      if (e._material === 'Bones') matBadge = '<span class="badge bones">🦴 Bones</span>';
      else if (e._material === 'Rocks') matBadge = '<span class="badge rocks">🪨 Rocks</span>';
      if (e._city) cityBadge = '<span class="badge city">📍 ' + escapeHtml(e._city) + '</span>';
      if (!e._fromServer && e._synced === false){
        dirtyBadge = '<span class="badge dirty">edited — not synced</span>';
      }

      const bits = [];
      if (e._site) bits.push(e._site);
      if (e._date) bits.push(e._date);
      if (e._fromServer){
        bits.push('server');
      } else {
        const secs = e._sections || {};
        const present = [];
        if (secs.observation   && Object.keys(secs.observation).length)   present.push('Obs');
        if (secs.documentation && Object.keys(secs.documentation).length) present.push('Doc');
        if (secs.interview     && Object.keys(secs.interview).length)     present.push('Int');
        if (present.length) bits.push(present.join('+'));
      }
      label = bits.join(' · ') || '—';
    } else {
      label = e.audit_date || e.artifact_id || e.participant_code || 'Entry';
    }

    const viewBtn = '<button type="button" class="view" onclick="openViewModal(\'' + e._id + '\')">✏️ Edit</button>';
    const delBtn = e._fromServer
      ? '<button type="button" style="background:#c0392b;" onclick="deleteServerEntry(\'' + e._id + '\')">Delete from Server</button>'
      : '<button type="button" onclick="deleteEntry(\'' + e._id + '\')">Delete</button>';

    return '<div class="item">' +
      '<div>' +
        '<strong>' + escapeHtml(title) + matBadge + cityBadge + dirtyBadge + syncTag + '</strong>' +
        '<small>' + escapeHtml(String(label)) + ' · ' +
                   escapeHtml(e._user || 'Anonymous') + ' · ' +
                   new Date(e._savedAt).toLocaleString() + '</small>' +
      '</div>' +
      '<div class="item-actions">' + viewBtn + delBtn + '</div>' +
    '</div>';
  }).join('');
}

/* =========================================================
   VIEW / EDIT MODAL
   ========================================================= */
let MODAL_ENTRY = null;

function findEntryById(id){
  if (!id) return { entry: null, fromServer: false };
  const local = getData().find(e => e._id === id);
  if (local) return { entry: local, fromServer: false };
  const srv = (SERVER_CACHE || []).find(r => r._id === id);
  if (srv){
    const norm = normalizeServerRow(srv);
    if (!norm._id) norm._id = id;
    return { entry: norm, fromServer: true };
  }
  return { entry: null, fromServer: false };
}

function openViewModal(id){
  if (!id){ alert('Entry has no id.'); return; }
  const found = findEntryById(id);
  if(!found.entry){ alert('Entry not found.'); return; }
  MODAL_ENTRY = found.entry;
  MODAL_ENTRY._fromServer = found.fromServer;

  document.getElementById('modalTitle').textContent =
    (MODAL_ENTRY._type || 'Entry') + (found.fromServer ? '  ☁️ server' : '  💾 local');
  document.getElementById('modalSub').textContent =
    (MODAL_ENTRY._user || 'Anonymous') + ' · ' +
    new Date(MODAL_ENTRY._savedAt).toLocaleString();

  renderModalBody();
  document.getElementById('viewModal').classList.add('show');
  document.body.style.overflow = 'hidden';
}

function closeViewModal(){
  document.getElementById('viewModal').classList.remove('show');
  document.body.style.overflow = '';
  MODAL_ENTRY = null;
}

function v(v){
  if (v === undefined || v === null || v === '') return '';
  if (Array.isArray(v)) return v.join(', ');
  return String(v);
}

function fieldRow(label, value, editable){
  const has = v(value) !== '';
  const cls = 'field-row' + (has ? '' : ' blank');
  const shown = has ? escapeHtml(v(value)) : '(blank)';
  const attrs = editable
    ? ' class="field-value editable" contenteditable="true" data-key="' + escapeHtml(label) + '"'
    : ' class="field-value"';
  return '<div class="' + cls + '">' +
    '<div class="field-label">' + escapeHtml(label) + '</div>' +
    '<div' + attrs + '>' + shown + '</div>' +
  '</div>';
}

function renderModalBody(){
  const e = MODAL_ENTRY;
  if (!e) return;
  const editable = true;
  const body = document.getElementById('modalBody');
  const foot = document.getElementById('modalFoot');

  let html = '';

  html += '<div class="summary-bar' + (e._fromServer ? ' server' : '') + '">' +
    '📦 Type: <strong>' + escapeHtml(e._type || '—') + '</strong> · ' +
    '👤 ' + escapeHtml(e._user || 'Anonymous') + ' · ' +
    '🕒 ' + new Date(e._savedAt).toLocaleString() +
  '</div>';

  if (e._fromServer){
    html += '<div class="editable-note server">☁️ Server entry — edits save directly to the server (no Sync needed).</div>';
  } else if (e._synced === false){
    html += '<div class="editable-note">✏️ Edited — not synced yet. Tap <strong>Sync to Server</strong> after saving to push to server.</div>';
  } else {
    html += '<div class="editable-note">✏️ Tap any field below to edit it, then press <strong>Save Changes</strong>.</div>';
  }

  html += '<div class="group-head">📌 Entry Metadata</div>';
  html += fieldRow('Material', e._material || '', editable);
  html += fieldRow('Location / City', e._city || '', editable);
  html += fieldRow('Site', e._site || '', editable);
  html += fieldRow('Date', e._date || '', editable);
  html += fieldRow('Synced?', e._synced ? 'Yes' : (e._fromServer ? 'Server' : 'No'), false);

  const obs = (e._sections && e._sections.observation) || {};
  html += '<div class="group-head">① Observation — Metadata & Provenance</div>';
  ['audit_date','site_code','site_code_other','context','context_other',
   'institution','room_no','shelf_no','drawer_no','auditor']
    .forEach(k => { html += fieldRow('obs.' + k, obs[k], editable); });

  html += '<div class="group-head">① Observation — Section A</div>';
  ['material_class','excavation_year','lithic_sub','lithic_sub_other','lithic_raw','faunal_sub',
   'proximal','distal','cut_mark']
    .forEach(k => { html += fieldRow('obs.' + k, obs[k], editable); });

  html += '<div class="group-head">① Observation — Section B</div>';
  ['storage_unit','shelf_box_state','shelf_count','drawer_count','bag_count',
   'bag_sample_count','drawer_status','preservation','exposure',
   'accessibility','accession','original_file_label']
    .forEach(k => { html += fieldRow('obs.' + k, obs[k], editable); });

  html += '<div class="group-head">① Observation — Section C & D</div>';
  ['scan3d','length_mm','width_mm','thickness_mm','mass_g','image_available',
   'specimen_no','image_file_no','post_excavation','metadata_remediation']
    .forEach(k => { html += fieldRow('obs.' + k, obs[k], editable); });

  const doc = (e._sections && e._sections.documentation) || {};
  html += '<div class="group-head">② Documentation</div>';
  ['artifact_id','catalog_no','excavator','horizon','status','verified','citation']
    .forEach(k => { html += fieldRow('doc.' + k, doc[k], editable); });

  const int = (e._sections && e._sections.interview) || {};
  html += '<div class="group-head">③ Interview — Demographics</div>';
  ['participant_code','interview_institution','role','years_experience']
    .forEach(k => { html += fieldRow('int.' + k, int[k], editable); });

  html += '<div class="group-head">③ Interview — Theme 1</div>';
  ['q1_1','q1_2','q1_3','q1_4','q1_5','q1_6']
    .forEach(k => { html += fieldRow('int.' + k, int[k], editable); });

  html += '<div class="group-head">③ Interview — Theme 2</div>';
  ['q2_1','q2_2','q2_3','q2_4','q2_5']
    .forEach(k => { html += fieldRow('int.' + k, int[k], editable); });

  html += '<div class="group-head">③ Interview — Theme 3</div>';
  ['q3_1','q3_2','q3_3','q3_4','q3_5','q3_6']
    .forEach(k => { html += fieldRow('int.' + k, int[k], editable); });

  html += '<div class="group-head">③ Interview — Theme 4</div>';
  ['q4_1','q4_2','q4_3']
    .forEach(k => { html += fieldRow('int.' + k, int[k], editable); });

  body.innerHTML = html;

  if (e._fromServer){
    foot.innerHTML =
      '<button type="button" class="ok" onclick="saveModalEdits()">💾 Save to Server</button>' +
      '<button type="button" class="secondary" onclick="closeViewModal()">Cancel</button>' +
      '<button type="button" class="danger" onclick="closeViewModal();deleteServerEntry(\'' + e._id + '\')">🗑️</button>';
  } else {
    foot.innerHTML =
      '<button type="button" class="ok" onclick="saveModalEdits()">💾 Save Changes</button>' +
      '<button type="button" class="secondary" onclick="closeViewModal()">Cancel</button>';
  }
}

async function saveModalEdits(){
  const entrySnapshot = MODAL_ENTRY;
  if (!entrySnapshot){ closeViewModal(); return; }

  const entryId = entrySnapshot._id;
  if (!entryId){
    alert('This entry has no id — cannot save. Please refresh and try again.');
    closeViewModal();
    return;
  }

  const isServer = !!entrySnapshot._fromServer;

  const edits = {};
  document.querySelectorAll('#modalBody .field-value.editable').forEach(el => {
    const key = el.getAttribute('data-key');
    let text = el.textContent.trim();
    if (text === '(blank)') text = '';
    if (key) edits[key] = text;
  });

  let base = null;
  if (isServer){
    const found = findEntryById(entryId);
    base = (found && found.entry) ? found.entry : entrySnapshot;
  } else {
    base = getData().find(x => x._id === entryId) || null;
  }
  if (!base){
    alert('Entry not found — it may have been deleted. Please refresh.');
    closeViewModal();
    return;
  }

  const updated = Object.assign({}, base);

  if ('Material' in edits)          updated._material = edits['Material'];
  if ('Location / City' in edits)   updated._city     = edits['Location / City'];
  if ('Site' in edits)              updated._site     = edits['Site'];
  if ('Date' in edits)              updated._date     = edits['Date'];

  updated._sections = updated._sections || {};
  Object.keys(edits).forEach(k => {
    const m = k.match(/^(obs|doc|int)\.(.+)$/);
    if (!m) return;
    const sec = m[1] === 'obs' ? 'observation'
              : m[1] === 'doc' ? 'documentation'
              : 'interview';
    updated._sections[sec] = updated._sections[sec] || {};
    const val = edits[k];
    if (val === '') delete updated._sections[sec][m[2]];
    else updated._sections[sec][m[2]] = val;
  });

  /* Keep _site canonical after edits */
  {
    const obs = updated._sections.observation || {};
    const sel = (obs.site_code || '').trim();
    const other = (obs.site_code_other || '').trim();
    if (sel === '__other__') updated._site = other;
    else if (sel)            updated._site = sel;
    else if (other)          updated._site = other;
    else                     updated._site = updated._site || '';
  }

  if (isServer){
    updated._id      = entryId;
    updated._type    = entrySnapshot._type;
    updated._user    = entrySnapshot._user;
    updated._device  = entrySnapshot._device || '';
    updated._savedAt = new Date().toISOString().slice(0,19).replace('T',' ');
    updated._synced  = true;

    const flat = Object.assign({}, updated);
    delete flat._sections;
    ['observation','documentation','interview'].forEach(sec => {
      const s = updated._sections[sec] || {};
      Object.keys(s).forEach(k => { flat[k] = s[k]; });
    });

    console.log('=== SAVE SERVER EDIT ===');
    console.log('entryId =', entryId);
    console.log('flat payload =', JSON.parse(JSON.stringify(flat)));

    try {
      const res = await fetch('api.php?action=save', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify(flat)
      });
      const rawText = await res.text();
      console.log('HTTP status =', res.status);
      console.log('server raw response =', rawText);

      let out;
      try { out = JSON.parse(rawText); }
      catch(e){ alert('Server returned non-JSON:\n' + rawText); return; }

      console.log('server parsed =', out);

      if (out.ok && (out.saved > 0 || (out.errors && out.errors.length === 0))){
        toast('✅ Edit saved to server (no sync needed)');
        closeViewModal();
        await renderSaved();
      } else {
        alert('Save failed:\n' +
          'saved = ' + out.saved + '\n' +
          'errors = ' + JSON.stringify(out.errors) + '\n' +
          'full = ' + JSON.stringify(out));
      }
    } catch(err){
      alert('Cannot reach server: ' + err.message);
      console.error(err);
    }
    return;
  }

  const data = getData();
  const idx = data.findIndex(x => x._id === updated._id);
  if (idx === -1){ alert('Entry not found.'); closeViewModal(); return; }
  updated._synced = false;
  data[idx] = updated;
  setData(data);

  toast('✅ Changes saved — tap Sync to push to server');
  closeViewModal();
  renderSaved();
}

document.addEventListener('click', (ev) => {
  const bd = document.getElementById('viewModal');
  if (bd && ev.target === bd) closeViewModal();
});
document.addEventListener('keydown', (ev) => {
  if (ev.key === 'Escape') closeViewModal();
});

/* =========================================================
   EXCEL EXPORT
   ========================================================= */
function exportExcel(){
  const data = getData();
  if(data.length === 0){ alert('No LOCAL data to export.'); return; }

  const wb = XLSX.utils.book_new();

  const audits  = data.filter(e => e._type === 'Audit Submission');
  const legacy  = data.filter(e => e._type !== 'Audit Submission');

  if (audits.length){
    const colSet = new Set(['_savedAt','_user','_material','_city','_site','_date','_synced']);
    audits.forEach(e => {
      const s = e._sections || {};
      ['observation','documentation','interview'].forEach(sec => {
        const prefix = sec === 'observation' ? 'obs.' :
                       sec === 'documentation' ? 'doc.' : 'int.';
        Object.keys(s[sec] || {}).forEach(k => colSet.add(prefix + k));
      });
    });
    const cols = Array.from(colSet);

    const aoa = [cols];
    audits.forEach(e => {
      const s = e._sections || {};
      const flat = {};
      ['observation','documentation','interview'].forEach(sec => {
        const prefix = sec === 'observation' ? 'obs.' :
                       sec === 'documentation' ? 'doc.' : 'int.';
        Object.keys(s[sec] || {}).forEach(k => {
          const vv = s[sec][k];
          flat[prefix + k] = Array.isArray(vv) ? vv.join('; ') : vv;
        });
      });
      aoa.push(cols.map(c => {
        if (c === '_savedAt')  return e._savedAt || '';
        if (c === '_user')     return e._user || '';
        if (c === '_material') return e._material || '';
        if (c === '_city')     return e._city || '';
        if (c === '_site')     return e._site || '';
        if (c === '_date')     return e._date || '';
        if (c === '_synced')   return e._synced ? 'yes' : 'no';
        const vv = flat[c];
        return vv === undefined ? '' : vv;
      }));
    });
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    ws['!cols'] = cols.map(c => ({wch: Math.max(14, c.length + 2)}));
    XLSX.utils.book_append_sheet(wb, ws, 'Audits');
  }

  if (legacy.length){
    const groups = {};
    legacy.forEach(e => { (groups[e._type] = groups[e._type] || []).push(e); });
    Object.keys(groups).forEach(type => {
      const rows = groups[type];
      const keys = new Set();
      rows.forEach(r => Object.keys(r).forEach(k => {
        if(k !== '_id' && k !== '_device') keys.add(k);
      }));
      const cols = ['_savedAt','_user'].concat(
        Array.from(keys).filter(k => k !== '_savedAt' && k !== '_user')
      );
      const aoa = [cols];
      rows.forEach(r => {
        aoa.push(cols.map(c => {
          const vv = r[c];
          if (Array.isArray(vv)) return vv.join('; ');
          return vv === undefined ? '' : vv;
        }));
      });
      const ws = XLSX.utils.aoa_to_sheet(aoa);
      ws['!cols'] = cols.map(c => ({wch: Math.max(14, c.length + 2)}));
      const sheetName = ('Legacy ' + type).replace(/[\\\/\?\*\[\]:]/g,'').slice(0,31);
      XLSX.utils.book_append_sheet(wb, ws, sheetName);
    });
  }

  const stamp = new Date().toISOString().slice(0,10);
  XLSX.writeFile(wb, 'Oldupai_Local_' + stamp + '.xlsx');
  toast('📊 Excel exported');
}

/* =========================================================
   JSON
   ========================================================= */
function exportJSON(){
  const data = getData();
  const blob = new Blob([JSON.stringify(data, null, 2)], {type:'application/json'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'Oldupai_Backup_' + new Date().toISOString().slice(0,10) + '.json';
  a.click();
}

function importJSON(ev){
  const file = ev.target.files[0];
  if(!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    try {
      const incoming = JSON.parse(e.target.result);
      if(!Array.isArray(incoming)) throw new Error('Invalid format');
      const existing = getData();
      const existingIds = new Set(existing.map(x=>x._id));
      const merged = existing.concat(incoming.filter(x=>!existingIds.has(x._id)));
      setData(merged);
      renderSaved();
      toast('✅ Imported ' + incoming.length + ' entries');
    } catch(err){
      alert('Invalid JSON file: ' + err.message);
    }
  };
  reader.readAsText(file);
}

function clearAll(){
  if(!confirm('⚠️ This will DELETE ALL LOCAL saved data permanently. Server entries are NOT touched. Continue?')) return;
  if(!confirm('Are you ABSOLUTELY sure? Export a backup first!')) return;
  localStorage.removeItem(DB_KEY);
  updateSavedCount();
  renderSaved();
  toast('🗑️ All local data cleared');
}

/* =========================================================
   SYNC
   ========================================================= */
async function syncAll(){
  const all = getData();
  const pending = all.filter(e => !e._synced);

  if(pending.length === 0){
    alert('Nothing new to sync.\n\nNote: editing a SERVER entry (☁️) saves directly to the server — Sync is only needed for LOCAL entries (⏳ or "edited — not synced") that you created or edited offline.');
    return;
  }

  const userName = getUserName() || 'Anonymous';
  pending.forEach(e => { if(!e._user) e._user = userName; });

  const info = document.getElementById('syncInfo');
  info.textContent = '⏳ Uploading ' + pending.length + ' entr' +
                     (pending.length === 1 ? 'y' : 'ies') + '…';
  info.style.background = '#fff8e1';
  info.style.borderLeftColor = '#f39c12';

  try {
    const res = await fetch('api.php?action=save', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(pending)
    });
    const out = await res.json();

    if(out.ok){
      const sentIds = new Set(pending.map(e => e._id));
      const updated = getData().map(e =>
        sentIds.has(e._id) ? Object.assign({}, e, {_synced: true}) : e
      );
      setData(updated);
      await renderSaved();

      info.innerHTML = '✅ Synced <strong>' + out.saved + '</strong> entr' +
                       (out.saved === 1 ? 'y' : 'ies') + ' to server.';
      info.style.background = '#eafaf1';
      info.style.borderLeftColor = '#27ae60';
      toast('🔄 Synced ' + out.saved + ' entries');
    } else {
      info.innerHTML = '❌ Sync failed: ' + (out.error || 'unknown error');
      info.style.background = '#fdecea';
      info.style.borderLeftColor = '#c0392b';
    }
  } catch(err){
    info.innerHTML = '❌ Cannot reach server.<br>' +
                     'Make sure:<br>' +
                     '• Wi-Fi is ON<br>' +
                     '• XAMPP Apache + MySQL are running<br>' +
                     '• You are on the same network';
    info.style.background = '#fdecea';
    info.style.borderLeftColor = '#c0392b';
  }
}

/* =========================================================
   NETWORK STATUS
   ========================================================= */
function updateNetStatus(){
  const el = document.getElementById('netStatus');
  if(navigator.onLine){
    el.textContent = '● Online — tap Sync to upload new entries';
    el.className = 'status-bar online';
  } else {
    el.textContent = '● Offline — data saved locally on this device';
    el.className = 'status-bar offline';
  }
}
window.addEventListener('online', updateNetStatus);
window.addEventListener('offline', updateNetStatus);

/* =========================================================
   TOAST
   ========================================================= */
let toastTimer;
function toast(msg, isError){
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast show' + (isError ? ' err' : '');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(()=>t.classList.remove('show'), 2400);
}

/* =========================================================
   HELPERS
   ========================================================= */
function escapeHtml(s){
  return String(s).replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[c]));
}

/* =========================================================
   INIT
   ========================================================= */
document.addEventListener('DOMContentLoaded', ()=>{
  updateSavedCount();
  const d = document.querySelector('input[name="audit_date"]');
  if(d) d.value = new Date().toISOString().slice(0,10);

  const savedName = getUserName();
  if(savedName) document.getElementById('researcherName').value = savedName;

  const rn = document.getElementById('researcherName');
  if(rn) rn.addEventListener('input', e => setUserName(e.target.value));

  wireCascade();
  renderSaved();
  updateNetStatus();
});
</script>
</body>
</html>