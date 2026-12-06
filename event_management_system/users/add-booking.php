<?php
   header("Expires: Thu, 01 Jan 1990 00:00:00 GMT");
  header("Last-modified: " . gmdate("D, d M Y H:i:s") . " GMT");
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");

  session_start();
  include('../connect.php');
  if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  
  
  if (!isset($_SESSION['user_id'])) {
      $_SESSION['log_fail'] = "Please Login First";
      header("Location: ../login?log_fail=missing");
      exit();
  }
  $user_id = $_SESSION['user_id'];

  if (isset($_POST['book'])) {
      $hall_id         = $_POST['hall_id'];
      $owner_id        = $_POST['owner_id'];
      $event_name      = $_POST['event_name'];
      $fromdate        = $_POST['eventDate'];
      $todate          = $_POST['eventEnd'];
      $event_time      = $_POST['eventTime'];
      $guests          = $_POST['guests'];
      $price           = $_POST['price'];
      $additionalInfo  = $_POST['additionalInfo'];
      $date_from_obj   = new dateTime($fromdate);
      $date_to_obj     = new dateTime($todate);
      $interval        = $date_from_obj->diff($date_to_obj);
      $days            = $interval->days+1;
      $total_price     = $days * $price;

      $sql = mysqli_query($connect, "SELECT * FROM bookings WHERE hall_id = '$hall_id' AND (start_date <= '$fromdate' AND end_date >= '$todate') OR 
            (start_date <= '$fromdate' AND end_date >= '$todate') OR (start_date >= '$fromdate' AND end_date <= '$todate')");
      if (mysqli_num_rows($sql) > 0) {
          $_SESSION['error'] = "There is a date conflict. Choose another Date";
          header("location: add-booking?id=$hall_id");
      }else{
        $sql= mysqli_query($connect, "INSERT INTO  bookings(owner_id,user_id,hall_id,event_name,start_date,end_date,guest_count,total_price,extra_requests,b_status) VALUES('$owner_id','$user_id', '$hall_id','$event_name','$fromdate','$todate','$guests','$total_price','$additionalInfo','pending')");
        if ($sql) {
            $_SESSION['success'] = "Booking successfull.";
            header('location: my-bookings');
        }
        else{
            $_SESSION['error'] = "Something went wrong. Please try again";
            header("location: add-booking?id=$hall_id");
        }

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
  <title>Book a Hall</title>
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <style>

    .main-content {
      flex: 1;
      padding: 40px;
    }

    .booking-form {
      background: white;
      padding: 30px;
      border-radius: 10px;
      max-width: 1200px;
      margin: auto;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
    }

    .booking-form h2 {
      color: #2a5298;
      margin-bottom: 20px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 1rem;
      font-family: 'Segoe UI', sans-serif;
    }

    .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }

    .submit-btn {
      background-color: #2a5298;
      color: white;
      border: none;
      padding: 12px 25px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
      transition: background-color 0.3s;
    }

    .submit-btn:hover {
      background-color: #1e3c72;
    }

    @media (max-width: 768px) {
      .dashboard {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
        min-height: auto;
      }

      .main-content {
        padding: 20px;
      }

      .booking-form {
        padding: 20px;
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
<?php
  $id = intval($_GET['id']);
  $hall_info = mysqli_query($connect, "SELECT * FROM halls WHERE id = '$id' ");
  $rows      = mysqli_fetch_assoc($hall_info);
?>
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
      <div class="booking-form">
        <h2>Book a Hall</h2>
        <form id="bookingForm" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
          <input type="hidden" id="hall_id" name="hall_id" value="<?= $rows['id']?>" placeholder="e.g. Grand Palace" readonly />
          <input type="hidden" id="owner_id" name="owner_id" value="<?= $rows['owner_id']?>" placeholder="e.g. Grand Palace" readonly />
          <div class="form-group">
            <label for="hallName">Hall Name</label>
            <input type="text" id="hallName" name="hallName" value="<?= $rows['name']?>" placeholder="e.g. Grand Palace" readonly />
          </div>

          <div class="form-group">
            <label for="fullName">My Full Name</label>
            <input type="text" id="fullName" name="fullName" value="<?= $user['fullname']?>" readonly />
          </div>

          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" value="<?= $user['phone_number']?>" readonly  />
          </div>

          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?= $user['email']?>" readonly />
          </div>

          <div class="form-group">
            <label for="email">Price</label>
            <input type="text"  name="price" id="PricePerDay" value="<?php echo htmlentities($rows['price']);?>" readonly />
          </div>

          <div class="form-group">
            <label for="fullName">Event Name</label>
            <input type="text" id="event_name" name="event_name" required />
          </div>

          <div class="form-group">
            <label for="eventDate">Event Start Date</label>
            <input type="date" name="eventDate" id="from_date" onchange="calculatetotal()" required />
          </div>
        
          <div class="form-group">
            <label for="eventEnd">Event End Date</label>
            <input type="date" name="eventEnd" id="to_date" onchange="calculatetotal()" required />
          </div>

          <div class="form-group">
            <label for="eventEnd">Total Amount</label>
            <p style="font-size: 20px; color: #cc3300; font-weight: bold;" id="total_cost" >Total Cost: Tsh: 0</p> 
          </div>

          <div class="form-group">
            <label for="eventTime">Event Time</label>
            <input type="time" id="eventTime" name="eventTime" required />
          </div>

          <div class="form-group">
            <label for="hallName">Hall Capacity</label>
            <input type="text" value="<?= $rows['capacity']?>" id="capacity_check_1"  readonly />
          </div>

          <div class="form-group">
            <label for="guests">Number of Guests</label>
            <input type="text" id="guests" name="guests" onchange="checkCapacity()" placeholder="Number of guests" required />
          </div>
          <div class="form-group">
            <label for="eventEnd">Message</label>
            <p style="font-size: 20px; color: #cc3300; font-weight: bold;" id="capacity_check" ></p> 
          </div>

          <!-- <div class="form-group">
            <label for="upload">Upload Event Documents/Images</label>
            <input type="file" id="upload" name="uploadFiles[]" multiple />
          </div> -->

          <div class="form-group">
            <label for="additionalInfo">Additional Information</label>
            <textarea id="additionalInfo" name="additionalInfo" placeholder="Any special requests or details..."></textarea>
          </div>

          <button type="submit" class="submit-btn" name="book" id="submit-btn">Submit Booking</button>
        </form>
      </div>
    </main>
  </div>

 
  <script>
    document.getElementById('bookingForm').addEventListener('submit', function (e) {
      const start = new Date(document.getElementById('eventDate').value);
      const end = new Date(document.getElementById('eventEnd').value);
      if (end < start) {
        alert('End date cannot be before start date.');
        e.preventDefault();
      }
    });
  </script>
  <script type="text/javascript">
        function calculatetotal() {
          const fromDate = new Date(document.getElementById('from_date').value);
          const toDate = new Date(document.getElementById('to_date').value);
          const priceperday = document.getElementById('PricePerDay').value;

          if (fromDate && toDate && fromDate <= toDate) {
            const timediff = toDate.getTime() - fromDate.getTime();
            const days = Math.ceil(timediff / (1000 * 3600 * 24)) + 1;
            const totalcost = days * priceperday;

            const formatedTotal = new Intl.NumberFormat('en-US', {
              style: 'currency',
              currency: 'Tzs'
            }).format(totalcost);
            document.getElementById('total_cost').textContent = `Total Cost: Tsh. ${formatedTotal}`;
            document.getElementById('submit-btn').disabled = false;
          }else{
            document.getElementById('total_cost').textContent = 'Invalid Date Range';
            document.getElementById('submit-btn').disabled = true;
          }
        }
    </script>

    <script type="text/javascript">
        function checkCapacity() {
          const capacity_c =document.getElementById('guests').value;
          const capacity_check_1 = document.getElementById('capacity_check_1').value;

          if (capacity_c && capacity_check_1 && capacity_c <= capacity_check_1) {
            
            document.getElementById('capacity_check').textContent = `Handled Hall`;
            document.getElementById('submit-btn').disabled = false;
          }else{
            document.getElementById('capacity_check').textContent = 'Invalid Capacity';
            document.getElementById('submit-btn').disabled = true;
          }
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
