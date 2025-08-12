<?php
session_start();
include('../connect.php');

header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['user_id'])) {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit();
}

$user_id = $_SESSION['user_id'];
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
      color: #ffffff;
      background-color: rgba(38,185,154,0.88);
      border-color: rgba(38,185,154,0.88);
    }
    .a-link {
      text-decoration: none;
    }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
    select { padding: 6px; font-size: 16px; }
    button { padding: 6px 12px; font-size: 16px; }
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php'); ?>

  <div class="dashboard">

    <?php include('sidebar.php'); ?>

    <main class="content">
      <?php
      if (isset($_SESSION['success'])) {
          echo "<div class='success'>" . $_SESSION['success'] . "</div>";
          unset($_SESSION['success']);
      }
      ?>
      <div class="card">
        <h3>Search Halls</h3>

        <div class="filters">
          <select id="classSelect" onchange="filterHalls()">
            <option value="">-- Select Class --</option>
            <option value="standard">Standard</option>
            <option value="budget">Budget</option>
            <option value="premium">Premium</option>
          </select>

          <select id="capacitySelect" onchange="filterHalls()">
            <option value="">-- Select Capacity --</option>
            <option value="50">50+</option>
            <option value="100">100+</option>
            <option value="150">150+</option>
            <option value="200">200+</option>
            <option value="300">300+</option>
          </select>

          <button onclick="resetFilters()">Reset</button>
        </div>

        <table id="hallTable">
          <thead>
            <tr>
              <th width="10%">Image</th>
              <th>Hall Name</th>
              <th>Contact Number</th>
              <th>Location</th>
              <th>Capacity</th>
              <th>Others</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $check_hall_info = mysqli_query($connect, "SELECT * FROM halls");
            if (mysqli_num_rows($check_hall_info) > 0) {
                while ($rows = mysqli_fetch_assoc($check_hall_info)) {
                    $images = json_decode($rows['image_path']);
                    ?>
                    <tr data-class="<?= strtolower($rows['class']) ?>" data-capacity="<?= $rows['capacity'] ?>">
                      <td><img src="hall-uploaded-pictures/<?= $images[0] ?>" width="150px"></td>
                      <td><?= $rows['name'] ?></td>
                      <td><?= $rows['contact_phone'] ?></td>
                      <td><?= $rows['location'] ?></td>
                      <td><?= $rows['capacity'] ?></td>
                      <td><?= $rows['class'] . ', ' . $rows['availability'] . ', (Tsh: ' . number_format($rows['price'], 2) ?>)</td>
                      <td><?= $rows['status'] ?></td>
                      <td>
                        <a href="view-more?id=<?= $rows['id'] ?>" class="approve-btn a-link">View More</a>
                      </td>
                    </tr>
                    <?php
                }
            } else {
                echo "<tr><td colspan='9' style='color: red; text-align:center;'><b>There is no hall uploaded yet.</b></td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    function filterHalls() {
      const selectedClass = document.getElementById("classSelect").value.toLowerCase();
      const selectedCapacity = parseInt(document.getElementById("capacitySelect").value);
      const rows = document.querySelectorAll("#hallTable tbody tr");

      rows.forEach(row => {
        const rowClass = row.getAttribute("data-class").toLowerCase();
        const rowCapacity = parseInt(row.getAttribute("data-capacity"));

        const matchClass = !selectedClass || rowClass === selectedClass;
        const matchCapacity = isNaN(selectedCapacity) || rowCapacity >= selectedCapacity;

        if (matchClass && matchCapacity) {
          row.style.display = "";
        } else {
          row.style.display = "none";
        }
      });
    }

    function resetFilters() {
      document.getElementById("classSelect").value = "";
      document.getElementById("capacitySelect").value = "";
      filterHalls();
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
