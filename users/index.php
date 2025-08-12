<?php
  
  
  
  header("Expires: Thu, 01 Jan 1990 00:00:00 GMT");
  header("Last-modified: " . gmdate("D, d M Y H:i:s") . " GMT");
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");

  session_start();
  include('../connect.php');
  
  
  if (!isset($_SESSION['user_id'])) {
      $_SESSION['log_fail'] = "Please Login First";
      header("Location: ../login?log_fail=missing");
      exit();
  }


  //vendors Info
  //1:Total Booking
  $vendor_id = $_SESSION['user_id'];
  $user_id = $_SESSION['user_id'];
  $count_booking = mysqli_query($connect, "SELECT * FROM bookings WHERE owner_id = '$vendor_id' ");
  $total_booking = mysqli_num_rows($count_booking);

  //2:Upcomming Event
  $count_upcoming = mysqli_query($connect, "SELECT * FROM bookings WHERE owner_id = '$vendor_id' AND b_status = 'pending' ");
  $total_upcoming = mysqli_num_rows($count_upcoming);

  //3:Comfirmed Event
  $count_comfirmed = mysqli_query($connect, "SELECT * FROM bookings WHERE owner_id = '$vendor_id' AND b_status = 'confirmed' ");
  $total_comfirmed = mysqli_num_rows($count_comfirmed);

  //3:Total Hall
  $count_hall = mysqli_query($connect, "SELECT * FROM halls WHERE owner_id = '$vendor_id'");
  $total_hall = mysqli_num_rows($count_hall);


  //Customer Info
  $c_count_booking = mysqli_query($connect, "SELECT * FROM bookings WHERE user_id = '$user_id' ");
  $c_total_booking = mysqli_num_rows($c_count_booking);

  //2:Upcomming Event
  $c_count_upcoming = mysqli_query($connect, "SELECT * FROM bookings WHERE user_id = '$user_id' AND b_status = 'pending' ");
  $c_total_upcoming = mysqli_num_rows($c_count_upcoming);

  //3:Comfirmed Event
  $c_count_comfirmed = mysqli_query($connect, "SELECT * FROM bookings WHERE user_id = '$user_id' AND b_status = 'confirmed' ");
  $c_total_comfirmed = mysqli_num_rows($c_count_comfirmed);

  $c_count_cancelled = mysqli_query($connect, "SELECT * FROM bookings WHERE user_id = '$user_id' AND b_status = 'rejected' ");
  $c_total_cancel = mysqli_num_rows($c_count_cancelled);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title><?= $_SESSION['role_as'] ?> | Dashboard</title>
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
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
    .status {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 5px;
      font-size: 0.85rem;
      font-weight: bold;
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

  <?php include('header.php');?>

  <div class="dashboard">
    <?php include('sidebar.php')?>

    <main class="content">
      <?php
      if (isset($_SESSION['loggedIn'])) {
            echo "<div class='success'>".$_SESSION['loggedIn']."</div>";

            unset($_SESSION['loggedIn']);
        }
      ?>

      <?php
      if ($user['role_as'] === 'Vendor') {
          ?>
              <div class="card">
                <h3>Quick Overview</h3>
                <div class="summary-cards">
                  <div class="summary-card">
                    <h4>Total Bookings</h4>
                    <p><?= $total_booking ?></p>
                  </div>
                  <div class="summary-card">
                    <h4>Upcoming Events</h4>
                    <p><?= $total_upcoming ?></p>
                  </div>
                  <div class="summary-card">
                    <h4>Total Comfirmed</h4>
                    <p><?= $total_comfirmed ?></p>
                  </div>
                  <div class="summary-card">
                    <h4>Total Halls Listed</h4>
                    <p><?= $total_hall ?></p>
                  </div>
                </div>
              </div>
              <div class="card">
                <h3>Recent Bookings</h3>
                <table style="width:100%; border-collapse: collapse;">
                  <thead style="background-color: #2a5298; color: white;">
                    <tr>
                      <th style="padding: 10px; text-align: left;">Event Name</th>
                      <th style="padding: 10px; text-align: left;">Start Date</th>
                      <th style="padding: 10px; text-align: left;">End Date</th>
                      <th style="padding: 10px; text-align: left;">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $check_info = mysqli_query($connect, "SELECT * FROM bookings WHERE owner_id = '$user_id' ORDER BY b_id DESC LIMIT 5 ");
                    if (mysqli_num_rows($check_info) > 0) {
                        while ($rows = mysqli_fetch_assoc($check_info)) {
                          ?>
                              <tr style="background-color: #f9f9f9;">
                                <td style="padding: 10px;"><?= $rows['event_name']?></td>
                                <td style="padding: 10px;"><?= $rows['start_date']?></td>
                                <td style="padding: 10px;"><?= $rows['end_date']?></td>
                                <td style="padding: 10px;">
                                  <?php
                                  if ($rows['b_status'] === 'pending') {
                                      echo "<b><span class='status' style='background-color: #d1e7dd;color: #0f5132;'>Pending</b></span>";
                                  }else if($rows['b_status'] === 'confirmed') {
                                      echo "<b><span class='status' style='background-color: #e2e3e5;color: #41464b;'>Confirmed</b></span>";
                                  }else{
                                      echo "<b><span class='status' style='background-color: #f8d7da;color: #842029;'>Cancelled</b></span>";
                                  }
                                  ?>
                                </td>
                              </tr>
                          <?php
                        }
                    }else{
                      echo "<td colspan='6' style='color: red;'><center><b>There is no booking Found </b></center></td>";
                    }
                    ?>
                    
                  </tbody>
                </table>
              </div>

          <?php
      }else if ($user['role_as'] === 'Customer') {
        ?>
            <div class="card">
              <h3>Welcome Back!</h3>
              <div class="summary-cards">
                <div class="summary-card">
                  <h4>Total Bookings</h4>
                  <p><?= $c_total_booking?></p>
                </div>
                <div class="summary-card">
                  <h4>Upcoming Events</h4>
                  <p><?= $c_total_upcoming?></p>
                </div>
                <div class="summary-card">
                  <h4>Total Comfirmed</h4>
                  <p><?= $c_total_comfirmed?></p>
                </div>
                <div class="summary-card">
                  <h4>Total Cancelled</h4>
                  <p><?= $c_total_cancel?></p>
                </div>
              </div>
            </div>
            <div class="card">
                <h3>Recent Bookings</h3>
                <table style="width:100%; border-collapse: collapse;">
                  <thead style="background-color: #2a5298; color: white;">
                    <tr>
                      <th style="padding: 10px; text-align: left;">Event Name</th>
                      <th style="padding: 10px; text-align: left;">Start Date</th>
                      <th style="padding: 10px; text-align: left;">End Date</th>
                      <th style="padding: 10px; text-align: left;">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $check_info = mysqli_query($connect, "SELECT * FROM bookings WHERE user_id = '$user_id' ORDER BY b_id DESC LIMIT 5 ");
                    if (mysqli_num_rows($check_info) > 0) {
                        while ($rows = mysqli_fetch_assoc($check_info)) {
                          ?>
                              <tr style="background-color: #f9f9f9;">
                                <td style="padding: 10px;"><?= $rows['event_name']?></td>
                                <td style="padding: 10px;"><?= $rows['start_date']?></td>
                                <td style="padding: 10px;"><?= $rows['end_date']?></td>
                                <td style="padding: 10px;"><?php
                                  if ($rows['b_status'] === 'pending') {
                                      echo "<b><span class='status' style='background-color: #d1e7dd;color: #0f5132;'>Pending</b></span>";
                                  }else if($rows['b_status'] === 'confirmed') {
                                      echo "<b><span class='status' style='background-color: #e2e3e5;color: #41464b;'>Confirmed</b></span>";
                                  }else{
                                      echo "<b><span class='status' style='background-color: #f8d7da;color: #842029;'>Cancelled</b></span>";
                                  }
                                 ?></td>
                              </tr>
                          <?php
                        }
                    }else{
                      echo "<td colspan='6' style='color: red;'><center><b>There is no Recent booking Found </b></center></td>";
                    }
                    ?>
                    
                  </tbody>
                </table>
              </div>
              <div class="card notifications-card">
                <h3>System Notifications</h3>
                <?php 
                  $check_notification = mysqli_query($connect, "SELECT vendor_requests.*, users.* FROM vendor_requests JOIN users ON users.user_id = vendor_requests.userid WHERE status = 'pending' AND vendor_requests.userid = '$user_id' ORDER BY id DESC");
                  $count = mysqli_num_rows($check_notification);

                  if ($count > 0) {
                      echo "<p class='notification-summary'>You have <strong>$count</strong> pending vendor request(s):</p>";
                      echo "<ul class='notification-list'>";
                      while ($row = mysqli_fetch_assoc($check_notification)) {
                          echo "<li>
                                  <span class='vendor-name'>{$row['fullname']}</span> requested access on 
                                  <span class='request-date'>{$row['submitted_at']}</span>
                                </li>";
                      }
                      echo "</ul>";
                      echo '<a href="my-request" class="btn-view-all">View All Requests</a>';
                  } else {
                      echo "<p class='no-notification'>No pending requested yet.</p>";
                  }
                ?>
              </div>
        <?php
      }else{
        echo "";
      }
      ?>
      

      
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
