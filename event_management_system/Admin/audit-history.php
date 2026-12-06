<?php
session_start();
include('../connect.php');

// Only allow logged-in users
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Admin') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($user_info);

// Pagination setup
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$count_query = mysqli_query($connect, "SELECT COUNT(*) as total FROM audit_logs");
$total_rows = mysqli_fetch_assoc($count_query)['total'];
$total_pages = ceil($total_rows / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Audit Logs | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="all-style.css" />
  <style>
    .log-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    .log-table th, .log-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    .log-table th { background-color: #1e3c72; color: white; }
    .pagination { margin-top: 15px; text-align: center; }
    .pagination a {
      margin: 0 5px; padding: 5px 10px; text-decoration: none;
      background: #1e3c72; color: white; border-radius: 3px;
    }
    .pagination a.active { background: #16325c; font-weight: bold; }
    .btn-view {
      background: #0a5f98; color: white; padding: 3px 8px; text-decoration: none;
      border-radius: 3px; font-size: 12px;
    }
  </style>
</head>
<body>

<header class="navbar">
  <h1>Event Management System</h1>
  <div>Welcome, <?= htmlspecialchars($user['fullname']) ?></div>
</header>

<div class="dashboard">
  <?php include('sidebar.php') ?>

  <main class="content">
    <div class="card">
      <h3>Audit Logs</h3>
      <div class="table-container">
        <table class="log-table">
          <thead>
            <tr>
              <th>#</th>
              <th>User</th>
              <th>Action</th>
              <th>Table</th>
              <th>Record ID</th>
              <th>Old Data</th>
              <th>New Data</th>
              <th>IP Address</th>
              <th>Timestamp</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $audit_query = "SELECT a.*, u.fullname FROM audit_logs a 
                              LEFT JOIN users u ON a.user_id = u.user_id
                              ORDER BY log_time DESC LIMIT $limit OFFSET $offset";
              $audit_result = mysqli_query($connect, $audit_query);

              if ($audit_result && mysqli_num_rows($audit_result) > 0) {
                  $count = $offset + 1;
                  while ($log = mysqli_fetch_assoc($audit_result)) {
                      echo "<tr>
                              <td>{$count}</td>
                              <td>" . htmlspecialchars($log['fullname']) . "</td>
                              <td>" . htmlspecialchars($log['action']) . "</td>
                              <td>" . htmlspecialchars($log['table_name']) . "</td>
                              <td>" . htmlspecialchars($log['record_id']) . "</td>";
                              ?>
                                <td><button class='btn-view' onclick='showDataModal("<?= $log['log_id'] ?>", "old")'>View</button></td>
                                <td><button class='btn-view' onclick='showDataModal("<?= $log['log_id'] ?>", "new")'>View</button></td>
                              <?php

                              echo "<td>" . htmlspecialchars($log['ip_address']) . "</td>
                              <td>" . date('d M Y H:i:s', strtotime($log['log_time'])) . "</td>
                            </tr>";
                      $count++;
                  }
              } else {
                  echo "<tr><td colspan='9'>No audit logs available.</td></tr>";
              }
            ?>
          </tbody>
        </table>
        </div><br>
        <div class="pagination">
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </main>
</div>
<!-- Modal Structure -->
<div id="dataModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%;
  background:rgba(0,0,0,0.6); z-index:1000; justify-content:center; align-items:center;">
  <div style="background:white; padding:20px; border-radius:5px; max-width:80%; max-height:80%; overflow:auto; position:relative;">
    <button onclick="closeModal()" style="position:absolute; top:10px; right:10px; background:red; color:white; border:none; padding:5px 10px; cursor:pointer;">X</button>
    <h3 id="modalTitle">Viewing Data</h3>
    <pre id="modalContent" style="background:#f4f4f4; padding:15px; border:1px solid #ccc; font-family:monospace;"></pre>
  </div>
</div>


<script>
function showDataModal(logId, type) {
    const modal = document.getElementById('dataModal');
    const modalContent = document.getElementById('modalContent');
    const modalTitle = document.getElementById('modalTitle');

    modalTitle.innerText = type === 'old' ? 'Old Data' : 'New Data';
    modal.style.display = 'flex';
    modalContent.innerText = 'Loading...';

    fetch(`view-data.php?id=${logId}&type=${type}`)
        .then(res => res.json())
        .then(data => {
            modalContent.textContent = JSON.stringify(data, null, 2);
        })
        .catch(err => {
            modalContent.textContent = 'Failed to load data.';
            console.error(err);
        });
}

function closeModal() {
    document.getElementById('dataModal').style.display = 'none';
}
</script>
<script>
    // Prevent back navigation to cached page
    window.history.pushState(null, "", window.location.href);
    window.onpopstate = function() {
      // Force reload page when user tries to go back
      window.history.pushState(null, "", window.location.href);
      location.reload();
    };

    // Also reload page if navigation is via back/forward (extra safety)
    window.onload = function(){
      if (performance.navigation.type === 2) {
        window.location.reload(true);
      }
    }
  </script>

</body>
</html>
