<?php 
ini_set('display_errors', 0);
error_reporting(E_ALL);
?>
<?php
  session_start();
  error_reporting(0);
  include('connect.php');
  if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  $email_error = $password_error = false;
  
    function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
          $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
          $stmt = mysqli_prepare($connect, $sql);
          mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
          mysqli_stmt_execute($stmt);
          mysqli_stmt_close($stmt);
      }
 
  if (isset($_POST['register'])) {
      $name = $_POST['name'];
      $email = $_POST['email'];
      $gender = $_POST['gender'];
      $phone_number = $_POST['phone_number'];
      $password = $_POST['password'];
      $cpassword = $_POST['comfirm_password'];

      $name_error = empty($name);
      $gender_error = empty($gender);
      $email_error = empty($email);
      $password_error = empty($password);
      $phone_number_error = empty($phone_number);
      $cpassword_error = empty($cpassword);

      if (!preg_match("/^[a-zA-Z ]*$/",$name)) {
        $_SESSION['error'] = "Full Name Require Only letters and white space";
      }
      else if($cpassword != $password){
        $_SESSION['error'] = "Comfirm Password can not match to password";
      }   
      else if (!$email_error && !$password_error && !$name_error && !$gender_error && !$phone_number_error && !$cpassword_error) {

          if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
              $_SESSION['error'] = "Incorrect Email Format. Please Try again";
          }else{
              $query = "SELECT * FROM users WHERE email = '$email'";
              $result_query = mysqli_query($connect, $query);
              if (mysqli_num_rows($result_query) == 0) {
                  $oldResult = mysqli_query($connect, "SELECT * FROM users WHERE email = '$email'");
                  $oldData = mysqli_fetch_assoc($oldResult);
                  $oldJson = json_encode($oldData);
                  

                  $hashed_password = md5($password);
                  $insert_info = mysqli_query($connect, "INSERT INTO users (fullname, email, password, gender, phone_number, role_as ) VALUES ('$name','$email','$hashed_password','$gender','$phone_number','Customer')");
                  if ($insert_info) {
                      $newResult = mysqli_query($connect, "SELECT * FROM users WHERE email = '$email'");
                      $newData = mysqli_fetch_assoc($newResult);
                      $newJson = json_encode($newData);
                      $id      = $newData['user_id'];
                      $action = "User Account $email Successfully Created";

                      $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                      logAudit($connect, $id, strtolower($action), 'users', $id, $oldJson, $newJson, $ip);
                      header('location: login?register=registration_success');
                  }else{
                      $_SESSION['error'] = "Something Went Wrong. Try Again";
                  }
              }else {
                $_SESSION['error'] = "Email Already exist. Please try another";
              }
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
  <title>Register | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" type="text/css" href="css/register-css.css">
  <style>
    .display{
      display: block;
      color: red;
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
<body>

  <div class="register-container">
    <h2>Create Account</h2>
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
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" class="<?= $name_error ? 'error' : '' ?>"  placeholder="Enter your name" />
        <span class="<?= $name_error ? 'display' : '' ?>"><?= $name_error ? 'name Field is required' : '' ?></span>
      </div>

      <div class="form-group">
        <label for="email" >Email Address</label>
        <input type="email" id="email" name="email" class="<?= $email_error ? 'error' : '' ?>"  placeholder="Enter your email" />
        <span class="<?= $email_error ? 'display' : '' ?>"><?= $email_error ? 'email Field is required' : '' ?></span>

      </div>

      <div class="form-group">
        <label for="gender" >Gender</label>
        <select id="gender" name="gender" class="<?= $gender_error ? 'error' : '' ?>" >
          <option value="" >-- Choose your gender --</option>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
        </select>
        <span class="<?= $gender_error ? 'display' : '' ?>"><?= $gender_error ? 'gender Field is required' : '' ?></span>
      </div>

      <div class="form-group">
        <label for="phone_number" >Phone Number</label>
        <input type="number" id="phone_number" name="phone_number" class="<?= $phone_number_error ? 'error' : '' ?>"  placeholder="Eg: 2556XXXXXXXX au 2557XXXXXXXX" />
        <span class="<?= $phone_number_error ? 'display' : '' ?>"><?= $phone_number_error ? 'phone number Field is required' : '' ?></span>
        <span id="message"></span>
      </div>

      <div class="form-group">
        <label for="password" >Create Password</label>
        <input type="password" id="password" name="password" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" class="<?= $password_error ? 'error' : '' ?>"  placeholder="Enter password" />
        <span class="<?= $password_error ? 'display' : '' ?>"><?= $password_error ? 'password Field is required' : '' ?></span>
        
        <div id="strength-message"></div>
        <p id="letter" class="invalid">Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters</p>
        
      </div>

      <div class="form-group">
        <label for="confirm_password" >Comfirm Password</label>
        <input type="password" id="comfirm_password" name="comfirm_password" class="<?= $cpassword_error ? 'error' : '' ?>"  placeholder="Repeat password" />
        <span class="<?= $cpassword_error ? 'display' : '' ?>"><?= $cpassword_error ? 'comfirm password Field is required' : '' ?></span>
      </div>

      <div class="form-group show-password">
        <input type="checkbox" id="togglePassword" />
        <label for="togglePassword">Show Password</label>
      </div>


      <button type="submit" id="submit-btn" name="register">Register</button>

      <div class="bottom-text">
        Already have an account? <a href="login">Login</a>
      </div><br>

      
    </form>
    <center><p>Go <a href="./" style="text-decoration: none;">Back to Home</a></p></center>
  </div>

  <script>
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    toggle.addEventListener('change', function () {
      const type = this.checked ? 'text' : 'password';
      password.type = type;
      confirmPassword.type = type;
    });
  </script>

</body>
</html>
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
          const passwordInput = document.getElementById('password');
          const submitButton = document.getElementById('submit-btn');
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
   
