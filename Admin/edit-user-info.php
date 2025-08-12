<?php
  session_start();
  error_reporting(0);
  include('../connect.php');
  

  header("Cache-Control: no-store, no-cache, must-revalidate");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  
  
 if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Admin') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

  $user_id = $_SESSION['user_id'];
  $user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($user_info);
    
  $uid = $_GET['user_id'];

    function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }


  if (isset($_POST['update-user'])) {
      $fullname       = $_POST['fullname'];
      $email       = $_POST['email'];
      $phone_number       = $_POST['phone_number'];

      $fullname_error     = empty($fullname);
      $email_error     = empty($email);
      $phone_number_error     = empty($phone_number);

      $oldResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$uid'");
      $oldData = mysqli_fetch_assoc($oldResult);
      $oldJson = json_encode($oldData);

      $action = "Update User Information";

      
      if (!$fullname_error && !$email_error && !$phone_number_error ) {

          $check_user_by_name = mysqli_query($connect, "SELECT * FROM users WHERE (fullname = '$fullname' || email = '$email') AND user_id <> '$uid' ");
          if (mysqli_num_rows($check_user_by_name) == 0) {
                
                $update_user = mysqli_query($connect, "UPDATE users SET fullname = '$fullname', email ='$email', phone_number ='$phone_number' WHERE user_id = '$uid'");
                if ($update_user) {
                    $newResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$uid'");
                    $newData = mysqli_fetch_assoc($newResult);
                    $newJson = json_encode($newData);

                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    logAudit($connect, $user_id, strtolower($action), 'users', $uid, $oldJson, $newJson, $ip);

                    $_SESSION['succIn'] = "Users Information has been successfully Updated";
                    header("location: users-list");
                }else{
                    $_SESSION['error'] = "Something Went Wrong";
                }
            }else{
                $_SESSION['error'] = "Fullname or Email already Exist. Please try another";
            }

            

      }else{
        echo "";
      }
      

  }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Add New Hall | Hall Owner</title>
  <link rel="stylesheet" type="text/css" href="all-style.css">
  <style>
    .error {
      border-color: red !important;
    }

    .error-label {
      color: red;
    }

    ::placeholder {
      color: #999;
    }

    .error::placeholder {
      color: red;
    }

    .error-message {
      color: red;
      margin-bottom: 15px;
      text-align: center;
      font-size: 0.95rem;
    }
    .display{
      display: block;
      color: red;
    }
    .errors{
        color: red;
      }
    .succes{
        color: green;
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
    h2.page-title {
      margin-bottom: 25px;
      color: #2a5298;
    }
    main.content {
      flex: 1;
      padding: 30px;
      background: white;
      border-radius: 10px;
      margin: 20px;
      box-shadow: 0 3px 8px rgba(0,0,0,0.1);
      max-width: 100%;
      align-self: flex-start;
    }

    form label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
    }

    form input, form select, form textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 20px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 1rem;
      font-family: inherit;
      box-sizing: border-box;
    }

    form textarea {
      resize: vertical;
      min-height: 100px;
    }

    .amenities-checkboxes label {
      font-weight: normal;
      margin-right: 15px;
      display: inline-block;
    }

    button {
      background-color: #2a5298;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      cursor: pointer;
      font-weight: 700;
      width: 100%;
      transition: background-color 0.3s ease;
    }

    button:hover {
      background-color: #1a3a6e;
    }

    .back-link {
      display: inline-block;
      margin-top: 10px;
      color: #2a5298;
      text-decoration: none;
      font-weight: 600;
    }

    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<?php
  $uid = $_GET['user_id'];
  $select_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$uid' ");
  $value = mysqli_fetch_assoc($select_info);
?>
<body oncontextmenu="return false" id="content">

  <header class="navbar">
  <h1>Event Management System</h1>
  <div>Welcome, <?= htmlspecialchars($user['fullname']) ?></div>
</header>

<div class="dashboard">
  <?php include('sidebar.php') ?>

    <main class="content">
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
      <h2 class="page-title">Add New Hall</h2>

      <form id="addHallForm" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
        <label for="hallName" >Full Name <span style="color: red;">*</span></label>
        <input type="text" id="fullname" value="<?= htmlspecialchars($value['fullname']) ?>" name="fullname" class="<?= $fullname_error ? 'error' : '' ?>"   />
        <span style="margin-top: -23px;" class="<?= $fullname_error ? 'display' : '' ?>"><?= $fullname_error ? 'Full Name Field is required' : '' ?></span>

        <label for="location">email <span style="color: red;">*</span></label>
        <input type="email" id="email" value="<?= htmlspecialchars($value['email']) ?>" name="email" class="<?= $email_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $email_error ? 'display' : '' ?>"><?= $email_error ? 'email Field is required' : '' ?></span>

        <label for="phone_number">phone number <span style="color: red;">*</span></label>
        <input type="number" id="phone_number" value="<?= htmlspecialchars($value['phone_number']) ?>" name="phone_number" min="1" class="<?= $phone_number_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $phone_number_error ? 'display' : '' ?>"><?= $phone_number_error ? 'phone number Field is required' : '' ?></span>
        <span id="message"></span><br>

        
        <button type="submit" name="update-user" id="submit-btn">Save Data</button>
      </form>

      <a href="users-list" class="back-link">&larr; Back to Users Lists</a>
    </main>
  </div>

  <script>
      document.addEventListener('DOMContentLoaded', function() {
          const phoneInput = document.getElementById('phone_number');
          const submitbtn  = document.getElementById('submit-btn');
          const message = document.getElementById('message');

          phoneInput.addEventListener('input', function() {
              const phone = phoneInput.value;
              const msg   = CheckPhonevalidity(phone);

              displayMessage(msg);
              submitbutton(msg);
          });

          function CheckPhonevalidity(phone){
              const pattern = /^(?:255)(6[1245789]|7[13456789]|8\d|9\d)\d{7}$/;
              let msg = 'invalid';
              if (phone.length > 0) {
                  if (pattern.test(phone)) {
                      msg = 'valid';
                  }else{
                      msg = 'invalid';
                  }
              }else{
                msg = "";
              }

              return msg;
          }

          function displayMessage(msg){
              message.textContent = `Phone number is ${msg}`;
              message.className = '';

              if (msg === 'valid') {
                  message.classList.add('succes');
              }else if (msg === 'invalid') {
                  message.classList.add('errors');
              }
          }

          function submitbutton(msg){
              submitbtn.disabled = (msg !== 'valid');
          }
      })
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
