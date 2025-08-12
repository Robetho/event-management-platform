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
  $user_id = $_SESSION['user_id'];

  if (isset($_GET['id'])) {
      $hall_id = intval($_GET['id']);

      $delete = mysqli_query($connect, "DELETE FROM bookings WHERE b_id = '$hall_id' ");
      if ($delete) {
          $_SESSION['success'] = "Booking has been cancelled";
      }else{
        $_SESSION['error'] = "Something went wrong";
        header("location: my-bookings?id=$hall_id");
      }
  }
 

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title>Customer Dashboard - My Bookings</title>
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <style>

    .main-content {
      flex: 1;
      padding: 30px;
      overflow-y: auto;
    }

    .booking-card {
      background-color: white;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
      padding: 20px;
    }

    .booking-card h3 {
      color: #2a5298;
      margin-bottom: 10px;
    }

    .booking-card p {
      margin-bottom: 8px;
      font-size: 0.95rem;
    }

    .status {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 5px;
      font-size: 0.85rem;
      font-weight: bold;
    }

    .status.upcoming {
      background-color: #e2e3e5;
      color: #41464b;
    }

    .status.completed {
      background-color: #d1e7dd;
      color: #0f5132;
    }

    .status.cancelled {
      background-color: #f8d7da;
      color: #842029;
    }

    @media (max-width: 768px) {
      .dashboard {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
        min-height: auto;
      }
    }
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
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">
    <?php include('sidebar.php')?>

    <main class="main-content">
      <?php
        if (isset($_SESSION['error'])) {
            echo "<div class='danger'>".$_SESSION['error']."</div>";

            unset($_SESSION['error']);
        }

        if (isset($_SESSION['success'])) {
            echo "<div class='success'>".$_SESSION['success']."</div>";

            unset($_SESSION['success']);
        }
        
      ?>
      <h2 style="margin-bottom: 20px;">My Bookings</h2>

      <?php
      $my_booking = mysqli_query($connect, "SELECT bookings.*, halls.* FROM bookings JOIN halls ON halls.id = bookings.hall_id  WHERE user_id = '$user_id' ");
      if (mysqli_num_rows($my_booking) > 0) {
          while ($rows = mysqli_fetch_assoc($my_booking)) {
            ?>
                <div class="booking-card">
                  <h3><?= $rows['name'] ?></h3>
                  <p><strong>Date:</strong> <?= $rows['start_date'] ?> to <?= $rows['end_date'] ?></p>
                  <p><strong>Guests:</strong> <?= $rows['guest_count'] ?> Peoples</p>
                  <p><strong>Location:</strong> <?= $rows['location'] ?></p>
                  <p><strong>Hall Price:</strong> Tsh: <?= number_format($rows['price'],2) ?></p>
                  <p><strong>Total Price:</strong> Tsh: <?= number_format($rows['total_price'],2) ?></p>
                  <p><strong>Status:</strong> 
                    <?php
                    if ($rows['b_status'] === 'pending') {
                      echo '<span class="status upcoming">Upcoming</span> | ';
                      echo '<a class="status cancelled" href="my-bookings?id='.$rows['b_id'].'">Cancel booking</a>';
                    }else if($rows['b_status'] === 'confirmed') {
                      echo '<span class="status completed">Confirmed</span>';
                    }else{
                      echo '<span class="status cancelled">Cancelled</span>';
                    }
                    ?>
                    
                  </p>
                </div>
            <?php
          }
      }else{
        echo'
            <div class="danger">
                <strong></strong>There is no booking hostory
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="close"></button>
            </div>
            ';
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
