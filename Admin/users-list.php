<?php
session_start();
include('../connect.php');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Admin') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}
$user_id = $_SESSION['user_id'];
    $user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($user_info);

    $limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$count_query = mysqli_query($connect, "SELECT COUNT(*) as total FROM users ");
$total_rows = mysqli_fetch_assoc($count_query)['total'];
$total_pages = ceil($total_rows / $limit);

  function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
  if (isset($_GET['del_by_id'])) {
    $id = intval($_GET['del_by_id']);

    $oldResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$id'");
    $oldData = mysqli_fetch_assoc($oldResult);
    $oldJson = json_encode($oldData);
    $name = $oldData['fullname'];
    $action = "Delete $name Account";

    $delete_user = mysqli_query($connect, "DELETE FROM users WHERE user_id = '$id' ");
    if ($delete_user) {
        $newResult = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$id'");
        $newData = mysqli_fetch_assoc($newResult);
        $newJson = json_encode($newData);

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    logAudit($connect, $user_id, strtolower($action), 'users', $id, $oldJson, $newJson, $ip);

        $_SESSION['succIn'] = "User Successfull Deleted";
    }
  }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Dashboard | Event Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="all-style.css" />
  <link href="../css/toastr.min.css" rel="stylesheet" />
  <script src="../css/jquery-3.6.0.min.js"></script>
  <script src="../css/toastr.min.js"></script>
  <style>
    .pagination { margin-top: 1px; text-align: center; }
    .pagination a {
      margin: 0 5px; padding: 5px 10px; text-decoration: none;
      background: #1e3c72; color: white; border-radius: 3px;
    }
    .pagination a.active { background: #16325c; font-weight: bold; }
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

  <header class="navbar">
    <h1>Event Management System</h1>
    <div>Welcome, <?php echo $user['fullname']?></div>
  </header>

<div class="dashboard">
  <?php include('sidebar.php') ?>

  <main class="content">
    <?php
      if (isset($_SESSION['succIn'])) {
          $msg = $_SESSION['succIn'];
          unset($_SESSION['succIn']);
          echo "<script>
            $(function() {
              toastr.success(" . json_encode($msg) . ", '', {timeOut: 3000, positionClass: 'toast-top-center'});
            });
          </script>";
      }
      if (isset($_SESSION['error'])) {
            echo "<div class='danger'>".$_SESSION['error']."</div>";

            unset($_SESSION['error']);
        }

        if (isset($_SESSION['success'])) {
            echo "<div class='success'>".$_SESSION['success']."</div>";

            unset($_SESSION['success']);
        }

    ?>
    <div class="card">
        <h3>Filter Users</h3>
        <form class="filter-form" method="GET" action="">
          <input type="text" name="fullname" placeholder="Enter Full name" value="<?= isset($_GET['fullname']) ? htmlspecialchars($_GET['fullname']) : '' ?>">
          <button type="submit">Search</button>
        </form>
      </div>
    <div class="card">
      <h3>Manage Users</h3>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Full Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Role</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $fullname = mysqli_real_escape_string($connect, $_GET['fullname'] ?? '');
            $users_lists = " SELECT * FROM users ";
              if (!empty($fullname)) {
                  $users_lists .= "WHERE users.fullname LIKE '%$fullname%'";
              }
              
              $users_lists .="ORDER BY CASE role_as
                WHEN 'Admin' THEN 1
                WHEN 'Vendor' THEN 2
                WHEN 'Customer' THEN 3
                ELSE 4
              END 
            ";
            $users_lists .=",fullname ASC LIMIT $limit OFFSET $offset";
            $userslists = mysqli_query($connect, $users_lists);
            if ($users_lists && mysqli_num_rows($userslists) > 0) {
                $count = $offset + 1;
                while ($user = mysqli_fetch_assoc($userslists)) {
                    $status = ($user['status'] ?? 'Active'); 
                    echo "<tr>
                      <td>" . $count++ . "</td>
                      <td>" . htmlspecialchars($user['fullname']) . "</td>
                      <td>" . htmlspecialchars($user['email']) . "</td>
                      <td>" . htmlspecialchars($user['phone_number']) . "</td>
                      <td>" . htmlspecialchars($user['role_as']) . "</td>
                      <td>" . htmlspecialchars($status) . "</td>
                      <td>";
                      if ($user['role_as'] === 'Admin') {
                        echo "<button class='edit-btn' disabled>disabled</button>";
                      }else{
                        echo "<a href='edit-user-info?user_id=".$user['user_id']."'><button class='edit-btn' data-user-id='" . $user['user_id'] . "'>Edit</button></a>
                        <a href='?del_by_id=".$user['user_id']."'><button class='delete-btn' data-user-id='" . $user['user_id'] . "'>Delete</button></a>";
                      }

                        
                      echo"</td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No users found</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div><br>
      <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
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
