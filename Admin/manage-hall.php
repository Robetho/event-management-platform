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
$count_query = mysqli_query($connect, "SELECT COUNT(*) as total FROM halls");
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
    if (isset($_GET['id'])) {
      $id = intval($_GET['id']);

      $oldResult = mysqli_query($connect, "SELECT * FROM halls WHERE id = '$id'");
      $oldData = mysqli_fetch_assoc($oldResult);
      $oldJson = json_encode($oldData);
      $name = $oldData['name'];
      $action = "Delete $name Hall Details";

      // Step 1: Fetch image paths
      $hallResult = mysqli_query($connect, "SELECT image_path FROM halls WHERE id = '$id' AND owner_id = '$user_id'");
      if ($hallResult && mysqli_num_rows($hallResult) > 0) {
          $hall = mysqli_fetch_assoc($hallResult);
          $images = json_decode($hall['image_path'], true);

          // Step 2: Delete each image from folder
          if (is_array($images)) {
              foreach ($images as $image) {
                  $filePath = "hall-uploaded-pictures/" . $image;
                  if (file_exists($filePath)) {
                      @unlink($filePath); // Suppress error if file not found
                  }
              }
          }

          // Step 3: Delete hall from database
          $delete_hall = mysqli_query($connect, "DELETE FROM halls WHERE id = '$id' AND owner_id = '$user_id'");
          if ($delete_hall) {
              $newResult = mysqli_query($connect, "SELECT * FROM halls WHERE id = '$id'");
              $newData = mysqli_fetch_assoc($newResult);
              $newJson = json_encode($newData);

              $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
              logAudit($connect, $user_id, strtolower($action), 'halls', $id, $oldJson, $newJson, $ip);
              $_SESSION['success'] = "Hall and associated images have been deleted successfully.";
          } else {
              $_SESSION['error'] = "Failed to delete hall from database.";
          }
      } else {
          $_SESSION['error'] = "Hall not found or unauthorized access.";
      }

      header('location: my-halls');
      exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Manage Halls | Event Management System</title>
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
      <h3>Manage Halls</h3>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Hall Name</th>
              <th>Owner</th>
              <th>Location</th>
              <th>Capacity</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // Query halls with owner name
            $sql = "SELECT h.id, h.name, h.location, h.capacity, h.status, u.fullname AS owner_name
                    FROM halls h
                    LEFT JOIN users u ON h.owner_id = u.user_id
                    ORDER BY h.created_at DESC LIMIT $limit OFFSET $offset";

            $result = mysqli_query($connect, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                $count = $offset + 1;
                while ($hall = mysqli_fetch_assoc($result)) {
                    $hallId = (int)$hall['id'];
                    $hallName = htmlspecialchars($hall['name']);
                    $ownerName = htmlspecialchars($hall['owner_name'] ?? 'N/A');
                    $location = htmlspecialchars($hall['location']);
                    $capacity = (int)$hall['capacity'];
                    $status = htmlspecialchars($hall['status']);

                    echo "<tr>
                            <td>{$count}</td>
                            <td>{$hallName}</td>
                            <td>{$ownerName}</td>
                            <td>{$location}</td>
                            <td>{$capacity}</td>
                            <td>{$status}</td>
                            <td>";

                    // Show Approve button only if status is not Active
                    if ($status !== 'Active') {
                        echo "<button class='approve-btn' data-id='{$hallId}'>Approve</button> ";
                    }

                    echo "<a href='?id={$hallId}'><button class='delete-btn'>Delete</button>
                          </td>
                        </tr>";

                    $count++;
                }
            } else {
                echo "<tr><td colspan='7'>No halls found</td></tr>";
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
    window.history.pushState(null, "", window.location.href);
    location.reload();
  };

  // Also reload page if navigation is via back/forward (extra safety)
  window.onload = function() {
    if (performance.navigation.type === 2) {
      window.location.reload(true);
    }
  };

  // Example: Handle approve/edit/delete clicks (you can expand this)
  // $(document).on('click', '.approve-btn', function() {
  //   var hallId = $(this).data('id');
  //   if (confirm('Approve this hall?')) {
  //     // Call your approve handler here, e.g. AJAX request or redirect
  //     alert('Approve hall ID ' + hallId + ' (implement AJAX or redirect)');
  //   }
  // });
   // echo "<button class='edit-btn' data-id='{$hallId}'>Edit</button> 
   //                        <button class='delete-btn' data-id='{$hallId}'>Delete</button>
   //                        </td>

  // $(document).on('click', '.edit-btn', function() {
  //   var hallId = $(this).data('id');
  //   // Redirect to edit page or open modal
  //   window.location.href = 'edit_hall.php?id=' + hallId;
  // });

  // $(document).on('click', '.delete-btn', function() {
  //   var hallId = $(this).data('id');
  //   if (confirm('Delete this hall?')) {
  //     // Call your delete handler here, e.g. AJAX request or redirect
  //     alert('Delete hall ID ' + hallId + ' (implement AJAX or redirect)');
  //   }
  // });
</script>

</body>
</html>
