<?php
  session_start();
  include('../connect.php');
  
  
  header("Expires: Thu, 01 Jan 1990 00:00:00 GMT");
  header("Last-modified: " . gmdate("D, d M Y H:i:s") . " GMT");
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");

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
  $pic_id = $_GET['id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Hall Owner Dashboard</title>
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
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">
    <?php include('sidebar.php')?>

    <main class="content">
      <?php
        if (isset($_SESSION['success'])) {
            echo "<div class='success'>".$_SESSION['success']."</div>";

            unset($_SESSION['success']);
        }
        if (isset($_SESSION['error'])) {
            echo "<div class='danger'>".$_SESSION['error']."</div>";

            unset($_SESSION['error']);
        }
      ?>
        <div class="card">
            <h3>Quick Overview</h3>
              <div class="summary-cards">
                <?php
                $pic_id = $_GET['id'];
                $info = mysqli_query($connect, "SELECT * FROM halls WHERE id = '$pic_id' ");
                $row = mysqli_fetch_assoc($info);

                $images = json_decode($row['image_path'],true);
                foreach ($images as $i => $img) {
                  ?>
                    <div class="summary-card">
                    <img src="hall-uploaded-pictures/<?= $img?>" width="220px"><br>
                    <a href="delete_image_by_index?id=<?= $pic_id?>&index=<?= $i?>">Delete Picture</a> |
                    <form method="POST" action="update-picture-by-index" enctype="multipart/form-data">
                      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
                      <input type="hidden" name="id" value="<?= $pic_id?>">
                      <input type="hidden" name="index" value="<?= $i?>">
                      <input type="file" name="new_image" required>
                      <button type="submit" >Replace Image</button>
                    </form>
                  </div>
                  <?php
                }
                ?>
                  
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
