<?php
session_start();
include('../connect.php');

// Ensure only logged-in users can view this
if (!isset($_SESSION['user_id'])) {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['email'];
$user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($user_info);

$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$count_query = mysqli_query($connect, "SELECT COUNT(*) as total FROM user_logs WHERE user_email = '$user_email' ");
$total_rows = mysqli_fetch_assoc($count_query)['total'];
$total_pages = ceil($total_rows / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login History | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <link href="../css/toastr.min.css" rel="stylesheet" />
  <script src="../css/jquery-3.6.0.min.js"></script>
  <script src="../css/toastr.min.js"></script>
  <style>
    .log-table { width: 100%; border-collapse: collapse; }
    .log-table th, .log-table td { border: 1px solid #ddd; padding: 8px; }
    .log-table th { background-color:  #1e3c72; text-align: left; }
    .status-success { color: green; font-weight: bold; }
    .status-failed { color: red; font-weight: bold; }
    .pagination { margin-top: 1px; text-align: center; }
    .pagination a {
      margin: 0 5px; padding: 5px 10px; text-decoration: none;
      background: #1e3c72; color: white; border-radius: 3px;
    }
    .pagination a.active { background: #16325c; font-weight: bold; }
    /* Filter Form */
    .filter-form {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
      margin-top: 15px;
      align-items: center;
    }

    .filter-form input,
    .filter-form select {
      padding: 6px 10px;
      font-size: 0.9rem;
      border: 1px solid #ccc;
      border-radius: 6px;
      min-width: 150px;
    }

    .filter-form button {
      padding: 8px 16px;
      font-size: 0.9rem;
      background-color: #2a5298;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }

    .filter-form button:hover {
      background-color: #1e3c72;
    }
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

<div class="dashboard">
  <?php include('sidebar.php') ?>

  <main class="content">
      <div class="card">
        <h3>Filter Logs</h3>
        <form class="filter-form" method="GET" action="">
          <input type="date" name="from-date" value="<?= isset($_GET['from-date']) ? htmlspecialchars($_GET['from-date']) : '' ?>">
          <input type="date" name="to-date" value="<?= isset($_GET['to-date']) ? htmlspecialchars($_GET['to-date']) : '' ?>">
          <button type="submit">Search</button>
        </form>
      </div>
    <div class="card">
      <h3>Login History</h3>
      <div class="table-container">
        <table class="log-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Email</th>
              <th>IP Address</th>
              <th>Status</th>
              <th>Date & Time</th>
              <th>Device</th>
              <th>Browser</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $email = $user['email'];
              $fromDate = $_GET['from-date'] ?? '';
              $toDate = $_GET['to-date'] ?? '';

              $logs_query = "SELECT * FROM user_logs WHERE user_email = '$email'";
              
              if (!empty($fromDate)) {
                  $logs_query .= " AND user_logs.log_time >= '$fromDate'";
              }
              if (!empty($toDate)) {
                  $logs_query .= " AND user_logs.log_time <= '$toDate'";
              }

              $logs_query .= " ORDER BY log_time DESC LIMIT $limit OFFSET $offset";
              $logs_result = mysqli_query($connect, $logs_query);
              if ($logs_result && mysqli_num_rows($logs_result) > 0) {
                  $count = 1;
                  while ($log = mysqli_fetch_assoc($logs_result)) {
                      $statusClass = strpos(strtolower($log['status']), 'success') !== false ? 'status-success' : 'status-failed';
                      echo "<tr>
                              <td>{$count}</td>
                              <td>" . htmlspecialchars($log['user_email']) . "</td>
                              <td>" . htmlspecialchars($log['ip_address']) . "</td>
                              <td class='{$statusClass}'>" . htmlspecialchars($log['status']) . "</td>
                              <td>" . date('d M Y H:i:s', strtotime($log['log_time'])) . "</td>
                              <td>" . htmlspecialchars($log['device_name']) . "</td>
                              <td>" . htmlspecialchars($log['browser_type']) . "</td>
                            </tr>";
                      $count++;
                  }
              } else {
                  echo "<tr><td colspan='7'>No login history available.</td></tr>";
              }
            ?>
          </tbody>
        </table><br>
        <div class="pagination">
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </main>
</div>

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
