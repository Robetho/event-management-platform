<?php
session_start();
include('../connect.php');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// if (!isset($_SESSION['user_id']) && isset($_SESSION['role_as']) === 'Admin' ) {
//     $_SESSION['log_fail'] = "Please Login First";
//     header("Location: ../login");
//     exit;
// }
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Admin') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}
    $user_id = $_SESSION['user_id'];
    $user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($user_info);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="all-style.css">
  <link href="../css/toastr.min.css" rel="stylesheet"/>
  <script src="../css/jquery-3.6.0.min.js"></script>
  <script src="../css/toastr.min.js"></script>
  <style>
    .danger {
      padding: 10px;
      margin-bottom: 10px;
      border-radius: 5px;
      height: 5vh;
      background: #f8d7da;
      color: #721c24;
    }
    .success {
      padding: 10px;
      margin-bottom: 10px;
      border-radius: 5px;
      height: 5vh;
      color:#ffffff;
      background-color:rgba(38,185,154,0.88);
      border-color:rgba(38,185,154,0.88);
    }
    .card.notifications-card {
      background: white;
      padding: 20px;
      border-radius: 10px;
      margin-top: 30px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      color: #333;
    }

    .notifications-card h3 {
      margin-bottom: 15px;
      color: #2a5298;
    }

    .notification-summary {
      font-size: 1rem;
      margin-bottom: 10px;
    }

    .notification-list {
      list-style: none;
      padding-left: 0;
      margin-bottom: 15px;
    }

    .notification-list li {
      padding: 10px;
      background-color: #f2f5fa;
      border-radius: 6px;
      margin-bottom: 8px;
      font-size: 0.95rem;
    }

    .vendor-name {
      font-weight: bold;
      color: #1e3c72;
    }

    .request-date {
      float: right;
      font-style: italic;
      font-size: 0.85rem;
      color: #777;
    }

    .btn-view-all {
      display: inline-block;
      background-color: #2a5298;
      color: white;
      padding: 10px 16px;
      text-decoration: none;
      border-radius: 6px;
      transition: background-color 0.3s ease;
    }

    .btn-view-all:hover {
      background-color: #1e3c72;
    }

    .no-notification {
      font-style: italic;
      color: #555;
    }

  </style>
</head>
<body oncontextmenu="return false" id="content">

  <header class="navbar">
    <h1>Event Management System</h1>
    <div>Welcome, <?php echo $user['fullname']?></div>
  </header>

  <div class="dashboard">
    <?php include('sidebar.php') ?>

    <main class="content">
      <?php
      if (isset($_SESSION['loggedIn'])) {
          $msg = $_SESSION['loggedIn'];
          unset($_SESSION['loggedIn']);
          echo "<script>
            $(function() {
              toastr.success(" . json_encode($msg) . ", '', {timeOut: 3000, positionClass: 'toast-top-center'});
            });
          </script>";
      }
      ?>

      <div class="card notifications-card">
          <h3>System Notifications</h3>
          <?php 
            $check_notification = mysqli_query($connect, "SELECT vendor_requests.*, users.* FROM vendor_requests JOIN users ON users.user_id = vendor_requests.userid WHERE status = 'pending' ORDER BY id DESC");
            $count = mysqli_num_rows($check_notification);

            if ($count > 0) {
                echo "<p class='notification-summary'>You have <strong>$count</strong> pending vendor request(s):</p>";
                echo "<ul class='notification-list'>";
                while ($row = mysqli_fetch_assoc($check_notification)) {
                    echo "<li><span > <img src='image/new.gif'></span>
            <span class='vendor-name'> {$row['fullname']}</span> requested access on 
            <span class='request-date'>{$row['submitted_at']}</span>
            <a href='view-request?id={$row['id']}' class='btn-view' style='margin-left:10px; font-size: 13px; padding: 2px 8px; background: #007bff; color: white; border-radius: 4px; text-decoration: none;'>View</a>
          </li>"; 
                }
                echo "</ul>";
                echo '<a href="vendor-request" class="btn-view-all">View All Requests</a>';
            } else {
                echo "<p class='no-notification'>No pending vendor requests.</p>";
            }
          ?>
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
