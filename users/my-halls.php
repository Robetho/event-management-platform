<?php
  session_start();
  include('../connect.php');
  
  
  header("Cache-Control: no-store, no-cache, must-revalidate");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  
  
   if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Vendor') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

  $user_id = $_SESSION['user_id'];
  $user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
  $user = mysqli_fetch_assoc($user_info);
  // if (isset($_GET['id'])) {
  //     $id = intval($_GET['id']);
  //     $delete_hall = mysqli_query($connect, "DELETE FROM halls WHERE id = '$id' ");
  //     if ($delete_hall) {
  //         $_SESSION['success'] = "Hall Information has been deleted successfully";
  //         header('location: my-halls');
  //     }else{
  //         $_SESSION['error'] = "Something Went Wrong during deletion";
  //         header('location: my-halls');
  //     }
  // }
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
      $fullname = $user['fullname'];
      $action = "$fullname Delete own Hall $name Details";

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
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Halls | Hall Owner</title>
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
    .a-link{
      text-decoration: none;
    }
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">

    <?php include('sidebar.php')?>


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
      <div class="card">
        <h3>Search Halls</h3>
        <div class="search-bar">
          <input type="text" id="searchInput" placeholder="Enter hall name..." onkeyup="searchHalls()" />
        </div>
        <a href="add-hall.php">
            <button style="
              padding: 10px 20px;
              background-color: #2a5298;
              color: white;
              border: none;
              border-radius: 6px;
              font-size: 0.9rem;
              cursor: pointer;">
              + Add New Hall
            </button>
          </a>

        <table id="hallTable">
          <thead>
            <tr>
              <th width="10%">Image</th>
              <th>Hall Name</th>
              <th>Location</th>
              <th>Capacity</th>
              <th>Others</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $check_hall_info = mysqli_query($connect, "SELECT * FROM halls WHERE owner_id = '$user_id' ");
            if (mysqli_num_rows($check_hall_info) > 0) {
                while ($rows = mysqli_fetch_assoc($check_hall_info)) {
                  $images = json_decode($rows['image_path']);
                  ?>
                      <tr>
                        <td><img src="hall-uploaded-pictures/<?= $images[0] ?>" width="150px"> <a style="text-decoration: none;" href="edit-picture.php?id=<?= $rows['id']?>">Edit picture(s)</a> </td>
                        <td><?= $rows['name'] ?></td>
                        <td><?= $rows['location'] ?></td>
                        <td><?= $rows['capacity'] ?></td>
                        <td><?= $rows['class'] . ', '.  $rows['availability'] . ', (Tsh: ' . number_format($rows['price'], 2)?>)</td>
                        <td><?= $rows['status'] ?></td>
                        <td>
                          <a  href="edit-hall-info?id=<?= $rows['id']?>" class="approve-btn a-link">Edit</a>
                          <!-- <a href="edit-hall.php?id=<?= $rows['id']?>" class="view-btn">View</a> -->
                          <a href="my-halls?id=<?= $rows['id']?>" class="reject-btn a-link">Delete</a>
                          </td>
                      </tr>
                  <?php
                }
            }else{
              echo "<td colspan='9' style='color: red;'><center><b>There is no hall Uploaded Yet </b></center></td>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    function searchHalls() {
      const input = document.getElementById('searchInput').value.toLowerCase();
      const table = document.getElementById('hallTable');
      const rows = table.getElementsByTagName('tr');

      for (let i = 1; i < rows.length; i++) {
        const hallName = rows[i].getElementsByTagName('td')[1].textContent.toLowerCase();
        rows[i].style.display = hallName.includes(input) ? '' : 'none';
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
