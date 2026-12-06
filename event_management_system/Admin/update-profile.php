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

  if (isset($_POST['update-profile'])) {

      $action       = "Update Profile Informations";
      $fullname     = $_POST['fullname'];
      $email        = $_POST['email'];
      $phone_number = $_POST['phone_number'];
      if (empty($email)) {
        $_SESSION['error'] = "Email required";
        header('location: settings');
      }
      else if (!preg_match("/^[a-zA-Z ]*$/",$fullname)) {
        $_SESSION['error'] = "Full Name Require Only letters and white space";
        header('location: settings');
      }
      else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $_SESSION['error'] = "Incorrect Email Format. Please Try again";
          header('location: settings');
      }else{
          $query = "SELECT * FROM users WHERE email = '$email' AND user_id <> '$user_id'";
          $result_query = mysqli_query($connect, $query);

          if (mysqli_num_rows($result_query) == 0) {
              $oldResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
              $oldData = mysqli_fetch_assoc($oldResult);
              $oldJson = json_encode($oldData);


              $insert_info = mysqli_query($connect, "UPDATE users SET fullname ='$fullname', email='$email',phone_number='$phone_number' WHERE user_id = '$user_id' ");
              if ($insert_info) {
                  $newResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
                  $newData = mysqli_fetch_assoc($newResult);
                  $newJson = json_encode($newData);

                  $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                  logAudit($connect, $user_id, strtolower($action), 'users', $user_id, $oldJson, $newJson, $ip);

                  $_SESSION['success'] = "Profile Information has been updated successfully";
                  header('location: settings');
              }else{
                  $_SESSION['error'] = "Something Went Wrong. Try Again";
                  header('location: settings');
              }
          }else {
            $_SESSION['error'] = "Email Already exist. Please try another";
            header('location: settings');
          }
      }
  }