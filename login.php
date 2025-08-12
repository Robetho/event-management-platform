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

$max_attempts = 3;
$lockout_time = 180;


if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_login_attempt'] = 0;
}

// Get IP address
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    else return $_SERVER['REMOTE_ADDR'];
}

// Get device name
function getDeviceName() {
    return gethostname(); // server-side hostname (for logging server device)
}

// Get browser info from user agent
function getBrowserInfo() {
    return $_SERVER['HTTP_USER_AGENT'];
}

// Log attempt
function logLoginAttempt($email, $status, $ip, $connect, $device, $browser) {
    $query = "INSERT INTO user_logs (user_email, ip_address, status, device_name, browser_type) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connect, $query);
    mysqli_stmt_bind_param($stmt, "sssss", $email, $ip, $status, $device, $browser);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Lockout check
$locked = false;
$remaining = 0;
if ($_SESSION['login_attempts'] >= $max_attempts) {
    $passed = time() - $_SESSION['last_login_attempt'];
    if ($passed < $lockout_time) {
        $locked = true;
        $remaining = $lockout_time - $passed;
    } else {
        $_SESSION['login_attempts'] = 0;
    }
}

$email_error = false;
$password_error = false;

if (isset($_POST['login']) && !$locked) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $email_error = empty($email);
    $password_error = empty($password);

    if (!$email_error && !$password_error) {
        $query = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($connect, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result_query = mysqli_stmt_get_result($stmt);

        $ip = getUserIP();
        $device = getDeviceName();
        $browser = getBrowserInfo();

        if (mysqli_num_rows($result_query) > 0) {
            $row = mysqli_fetch_assoc($result_query);
            $hashed_password = md5($password);

            if ($row['password'] === $hashed_password) {
                $_SESSION['login_attempts'] = 0;
                logLoginAttempt($email, 'Success', $ip, $connect, $device, $browser);

                $_SESSION['loggedIn'] = "Logged In Successfully";
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['fullname'] = $row['fullname'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role_as'] = $row['role_as'];
                session_regenerate_id();

                if ($row['role_as'] === 'Admin') {
                    header("location: Admin/index");
                } else {
                    header("location: users/index");
                }
                exit;
            } else {
                $_SESSION['login_attempts'] += 1;
                $_SESSION['last_login_attempt'] = time();
                logLoginAttempt($email, 'Failed - Incorrect Password', $ip, $connect, $device, $browser);
                $_SESSION['error'] = "Incorrect password";
            }
        } else {
            $_SESSION['login_attempts'] += 1;
            $_SESSION['last_login_attempt'] = time();
            logLoginAttempt($email, 'Failed - Email Not Found', $ip, $connect, $device, $browser);
            $_SESSION['error'] = "Email not found";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!-- HTML below unchanged except for PHP logic -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Login | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="css/login-css.css" />
  <style>
    .danger { padding: 10px; margin-bottom: 10px; border-radius: 5px; background: #f8d7da; color: #721c24; }
    .success { padding: 10px; margin-bottom: 10px; border-radius: 5px; color:#fff; background-color:rgba(38,185,154,0.88); }
    #countdown { font-weight: bold; color: red; }
    input:disabled { background-color: #ddd; cursor: not-allowed; }
    .error { border-color: red; }
    .display { display: block; color: red; }
  </style>
</head>
<body>
  <div class="login-container"> 
    <h2>Login</h2>

    <?php
      if (isset($_SESSION['error'])) {
          echo "<div class='danger'>".$_SESSION['error']."</div>";
          unset($_SESSION['error']);
      }

      if (isset($_SESSION['success'])) {
          echo "<div class='success'>".$_SESSION['success']."</div>";
          unset($_SESSION['success']);
      }

      if (isset($_GET['message']) && $_GET['message'] === 'logged_out') {
          echo "<div class='danger'>Logged out successfully.</div>";
      }
      if (isset($_GET['status']) && $_GET['status'] === 'password_reset') {
          echo "<div class='success'>Password Successfully updated. Login with your new password.</div>";
      }
      if (isset($_GET['register']) && $_GET['register'] === 'registration_success') {
          echo "<div class='success'>Successfully Registered. Please Login to your account.</div>";
      }
      if (isset($_GET['auto_logout']) && $_GET['auto_logout'] === 'auto_logged_out') {
          echo "<div class='danger'>Your session expired due to inactivity. Please Login to continue</div>";
      }
      if (isset($_GET['log_fail']) && $_GET['log_fail'] === 'missing') {
          echo "<div class='danger'>Please Login First.</div>";
      }
    ?>

    <?php if ($locked): ?>
      <div class="danger">
        Too many login attempts. Please wait <span id="countdown"><?= $remaining ?></span> seconds before trying again.
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
      <div class="form-group">
        <label for="email">Email Address</label>
        <input
          type="email" id="email" name="email" placeholder="Enter your email" class="<?= $email_error ? 'error' : '' ?>" <?= $locked ? 'disabled' : '' ?>
          value="<?= isset($email) ? htmlspecialchars($email) : '' ?>"
        />
        <span class="<?= $email_error ? 'display' : '' ?>">
          <?= $email_error ? 'Email Field is required!' : '' ?>
        </span>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input
          type="password" id="password" name="password" placeholder="Enter your password" class="<?= $password_error ? 'error' : '' ?>"
          <?= $locked ? 'disabled' : '' ?>
        />
        <span class="<?= $password_error ? 'display' : '' ?>">
          <?= $password_error ? 'Password Field is required!' : '' ?>
        </span>
      </div>

      <input type="submit" name="login" value="Login" id="loginBtn" <?= $locked ? 'disabled' : '' ?> />

      <div class="bottom-text">
        Don't have an account? <a href="register">Register</a>
      </div><br />
      <center><p>Go <a href="./" style="text-decoration: none;">Back to Home</a></p></center>
    </form>
  </div>

  <script>
    <?php if ($locked): ?>
      let countdown = <?= $remaining ?>;
      const countdownEl = document.getElementById('countdown');
      const loginBtn = document.getElementById('loginBtn');
      const emailInput = document.getElementById('email');
      const passwordInput = document.getElementById('password');

      const interval = setInterval(() => {
        countdown--;
        if (countdown <= 0) {
          clearInterval(interval);
          countdownEl.textContent = '0';
          loginBtn.disabled = false;
          emailInput.disabled = false;
          passwordInput.disabled = false;
        } else {
          countdownEl.textContent = countdown;
        }
      }, 1000);
    <?php endif; ?>
  </script>
</body>
</html>
