<?php
  session_start();
  error_reporting(0);
  include('../connect.php');
  
  
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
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

    function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }


  //password Update
  if (isset($_POST['change-password'])) {
      $action               = "Update Password";
      $old_password         = $_POST['old-password'];
      $new_password         = $_POST['new-password'];
      $confirm_password     = $_POST['confirm-password'];

      $password_error = empty($old_password);
      $npassword_error = empty($new_password);
      $cpassword_error = empty($confirm_password);

      //check old password
      $check_old = mysqli_query($connect, "SELECT password FROM users WHERE user_id = '$user_id' ");
      $rows = mysqli_fetch_assoc($check_old);
      $password = md5($old_password);
      $db_hashed   = $rows['password'];
      if (!$password_error && !$npassword_error && !$cpassword_error ) {
          if($confirm_password != $new_password){
            $_SESSION['error'] = "Confirm Password can not match to password";
          }else if ($password != $db_hashed) {
              $_SESSION['error'] = "Incorrect Current Password";
          }else{
            $oldResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
            $oldData = mysqli_fetch_assoc($oldResult);
            $oldJson = json_encode($oldData);

            $hashed_password = md5($new_password);
            $update_password = mysqli_query($connect, "UPDATE users SET password = '$hashed_password' WHERE user_id = '$user_id' ");
            if ($update_password) {
                $newResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
                  $newData = mysqli_fetch_assoc($newResult);
                  $newJson = json_encode($newData);

                  $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                  logAudit($connect, $user_id, strtolower($action), 'users', $user_id, $oldJson, $newJson, $ip);

                $_SESSION = [];
                if (ini_get("session.use_cookies")) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $params["path"], $params["domain"],
                        $params["secure"], $params["httponly"]
                    );
                }
                session_destroy();
                header('location: ../login?status=password_reset');
                exit();
            }else{
              $_SESSION['error'] = "Something Went Wrong";
            }
          }
      }else{
        echo '';
      }
      
  }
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
    .row {
  display: flex;
}

    .card {
      float: left;
      width: 50%;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
      max-width: 600px;
      margin: auto;
    }
    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: 600;
    }

    .form-group input,
    .form-group select {
      width: 100%;
      padding: 10px;
      font-size: 0.95rem;
      border: 1px solid #ccc;
      border-radius: 6px;
    }

    .form-group button {
      margin-top: 15px;
      padding: 10px 20px;
      background-color: #2a5298;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
    }

    .form-group button:hover {
      background-color: #1e3c72;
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
    .errors{
      color: red;
    }
    .succes{
      color: green;
    }
    .display{
      display: block;
      color: red;
    }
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
    .strength-weak {
      color: red;
    }
    .strength-medium {
      color: orange;
    }
    .strength-strong {
      color: green;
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
        if (isset($_SESSION['error'])) {
            echo "<div class='danger'>".$_SESSION['error']."</div>";

            unset($_SESSION['error']);
        }

        if (isset($_SESSION['success'])) {
            echo "<div class='success'>".$_SESSION['success']."</div>";

            unset($_SESSION['success']);
        }
        
      ?>
        <div class="row">
      <div class="card">
        <h3>Profile Settings</h3>

        <form id="settings-form" method="POST" action="update-profile">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
          <div class="form-group">
            <label for="owner-name">Full Name</label>
            <input type="text" id="name" value="<?php echo $user['fullname']?>" name="fullname">
          </div>

          <div class="form-group">
            <label for="owner-email">Email</label>
            <input type="email" id="email" value="<?php echo $user['email']?>" name="email" >
          </div>

          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone_number" name="phone_number" value="<?php echo $user['phone_number']?>" placeholder="Enter new password">
            <span id="message"></span>
          </div>


          <div class="form-group">
            <button type="submit" name="update-profile" id="submit-btn">Save Settings</button>
          </div>
        </form>
      </div>
      <div class="card">
        <h3>Password Settings</h3>

        <form id="settings-form" method="POST">
          <div class="form-group">
            <label for="change-password">Password</label>
            <input type="password" id="old-password" name="old-password" placeholder="Enter Current password" class="<?= $password_error ? 'error' : '' ?>">
            <span class="<?= $password_error ? 'display' : '' ?>"><?= $password_error ? 'password Field is required' : '' ?></span>

          </div>

          <div class="form-group">
            <label for="change-password">New Password</label>
            <input type="password" id="new-password" name="new-password" placeholder="Enter new password" class="<?= $npassword_error ? 'error' : '' ?>">
            <span class="<?= $password_error ? 'display' : '' ?>"><?= $npassword_error ? 'New password Field is required' : '' ?></span>
            <div id="strength-message"></div>
          </div>

          <div class="form-group">
            <label for="change-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm-password" placeholder="Re-type password" class="<?= $cpassword_error ? 'error' : '' ?>">
            <span class="<?= $password_error ? 'display' : '' ?>"><?= $cpassword_error ? 'Confirm password Field is required' : '' ?></span>
          </div>

          <div class="form-group">
            <button type="submit" name="change-password" id="submitbtn">Save Settings</button>
          </div>
        </form>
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
      document.addEventListener('DOMContentLoaded', function() {
          const passwordInput = document.getElementById('new-password');
          const submitButton = document.getElementById('submitbtn');
          const strengthMessage = document.getElementById('strength-message');

          passwordInput.addEventListener('input', function() {
              const password = passwordInput.value;
              const strength = checkPasswordStrength(password);

              updateStrengthMessage(strength);
              toggleButtonState(strength);
          });

          function checkPasswordStrength(password) {
              const minLength = 8;
              const hasUpperCase = /[A-Z]/.test(password);
              const hasLowerCase = /[a-z]/.test(password);
              const hasNumbers = /[0-9]/.test(password);
              const hasSpecialChars = /[!@#$%^&*(),.?":{}|<>]/.test(password);

              let strength = 'weak';
              if (password.length >= minLength && hasUpperCase && hasLowerCase && hasNumbers && hasSpecialChars) {
                  strength = 'strong';
              } else if (password.length >= minLength && (hasUpperCase || hasLowerCase) && (hasNumbers || hasSpecialChars)) {
                  strength = 'medium';
              }

              return strength;
          }

          function updateStrengthMessage(strength) {
              strengthMessage.textContent = `Password strength: ${strength}`;
              strengthMessage.className = ''; // Reset the class
              if (strength === 'weak') {
                  strengthMessage.classList.add('strength-weak');
              } else if (strength === 'medium') {
                  strengthMessage.classList.add('strength-medium');
              } else if (strength === 'strong') {
                  strengthMessage.classList.add('strength-strong');
              }
          }

          function toggleButtonState(strength) {
              submitButton.disabled = (strength !== 'strong');
          }
      });
    </script>
</body>
</html>
<script>
    // Toggle password visibility
    const togglePassword = document.getElementById('toggle-password');
    togglePassword.addEventListener('change', () => {
      ['current-password', 'new-password', 'confirm-password'].forEach(id => {
        const input = document.getElementById(id);
        input.type = togglePassword.checked ? 'text' : 'password';
      });
    });
  
    // Sidebar menu toggle
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.querySelector('.sidebar');
  
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('active');
    });
  </script>
  
  