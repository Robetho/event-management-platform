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


if (isset($_GET['approve'])) {
    $approve_id = intval($_GET['approve']);
    $approve_booking = mysqli_query($connect, "UPDATE bookings SET b_status = 'confirmed' WHERE b_id = '$approve_id'");
    if ($approve_booking) {
        $_SESSION['success'] = "Booking Successfully Approved";
    } else {
        $_SESSION['error'] = "Something Went Wrong";
    }
}

if (isset($_GET['reject'])) {
    $cancel_id = intval($_GET['reject']);
    $cancel_booking = mysqli_query($connect, "UPDATE bookings SET b_status = 'cancelled' WHERE b_id = '$cancel_id'");
    if ($cancel_booking) {
        $_SESSION['success'] = "Booking Successfully Cancelled";
    } else {
        $_SESSION['error'] = "Something Went Wrong";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Bookings | Hall Owner Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <style>
    main.content {
  flex: 1;
  padding: 30px;
}

/* Card Styling */
.card {
  background: white;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
}

/* Heading */
h3 {
  margin-bottom: 10px;
}

/* Filter Form */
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

/* Table Container */
.table-container {
  overflow-x: auto;
  margin-top: 20px;
}

/* Table */
table {
  width: 100%;
  border-collapse: collapse;
}

table thead {
  background-color: #2a5298;
  color: white;
}

table th,
table td {
  padding: 12px 15px;
  border: 1px solid #ccc;
  text-align: left;
  font-size: 0.95rem;
}

table tbody tr:nth-child(even) {
  background-color: #f9f9f9;
}

/* Action Buttons */
.approve-btn {
  background: #4caf50;
  color: white;
  padding: 6px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.85rem;
  margin-right: 5px;
}

.reject-btn {
  background: #f44336;
  color: white;
  padding: 6px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.85rem;
  margin-right: 5px;
}

.reject-btn:disabled {
  background: #ef9a9a;
  cursor: not-allowed;
}

/* Alerts */
.danger,
.success {
  padding: 10px;
  margin-bottom: 10px;
  border-radius: 5px;
  height: 5vh;
}

.danger {
  background: #f8d7da;
  color: #721c24;
}

.success {
  background: rgba(38, 185, 154, 0.88);
  color: white;
}

/* Responsive Layout */
@media (max-width: 768px) {
  .filter-form {
    flex-direction: column;
    align-items: flex-start;
  }
}

  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php'); ?>
  <div class="dashboard">
    <?php include('sidebar.php'); ?>

    <main class="content">
      <?php
      if (isset($_SESSION['error'])) {
          echo "<div class='danger'>{$_SESSION['error']}</div>";
          unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
          echo "<div class='success'>{$_SESSION['success']}</div>";
          unset($_SESSION['success']);
      }
      ?>

      <div class="card">
        <h3>Filter Bookings</h3>
        <form class="filter-form" method="GET" action="">
          <input type="text" name="hallName" placeholder="Enter hall name" value="<?= isset($_GET['hallName']) ? htmlspecialchars($_GET['hallName']) : '' ?>">
          <select name="status">
            <option value="all" <?= ($_GET['status'] ?? '') === 'all' ? 'selected' : '' ?>>All</option>
            <option value="confirmed" <?= ($_GET['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
            <option value="pending" <?= ($_GET['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="cancelled" <?= ($_GET['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
          <input type="date" name="from-date" value="<?= isset($_GET['from-date']) ? htmlspecialchars($_GET['from-date']) : '' ?>">
          <input type="date" name="to-date" value="<?= isset($_GET['to-date']) ? htmlspecialchars($_GET['to-date']) : '' ?>">
          <button type="submit">Search</button>
        </form>
      </div>

      <div class="card">
        <h3>Bookings List</h3>
        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>User</th>
                <th>Hall</th>
                <th>Date</th>
                <th>Hall Price</th>
                <th>Total Price</th>
                <th>Message</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $hallName = mysqli_real_escape_string($connect, $_GET['hallName'] ?? '');
              $status = $_GET['status'] ?? 'all';
              $fromDate = $_GET['from-date'] ?? '';
              $toDate = $_GET['to-date'] ?? '';

              $sql = "SELECT bookings.*, users.fullname, halls.name, halls.price 
                      FROM bookings
                      JOIN users ON bookings.user_id = users.user_id
                      JOIN halls ON bookings.hall_id = halls.id
                      WHERE bookings.owner_id = '$user_id'";

              if (!empty($hallName)) {
                  $sql .= " AND halls.name LIKE '%$hallName%'";
              }
              if ($status !== 'all') {
                  $sql .= " AND bookings.b_status = '$status'";
              }
              if (!empty($fromDate)) {
                  $sql .= " AND bookings.start_date >= '$fromDate'";
              }
              if (!empty($toDate)) {
                  $sql .= " AND bookings.end_date <= '$toDate'";
              }

              $sql .= " ORDER BY bookings.b_id DESC";

              $result = mysqli_query($connect, $sql);
              $i = 1;

              if ($result && mysqli_num_rows($result) > 0) {
                  while ($row = mysqli_fetch_assoc($result)) {
                      echo "<tr>";
                      echo "<td>{$i}</td>";
                      echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
                      echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                      echo "<td>" . htmlspecialchars($row['start_date']) . ' -  ' . htmlspecialchars($row['end_date']) ."</td>";
                      echo "<td>Tsh: " . htmlspecialchars(number_format($row['price'],2)) . "</td>";
                      echo "<td>Tsh: " . htmlspecialchars(number_format($row['total_price'],2)) . "</td>";
                      echo "<td>" . htmlspecialchars($row['extra_requests']) . "</td>";
                      echo "<td>" . htmlspecialchars($row['b_status']) . "</td>";
                      echo "<td>";
                      if ($row['b_status'] === 'pending') {
                          echo "<a class='approve-btn' href='?approve={$row['b_id']}' onclick='return confirm(\"Approve this booking?\")'>Approve</a>";
                          echo "<a class='reject-btn' href='?reject={$row['b_id']}' onclick='return confirm(\"Cancel this booking?\")'>Reject</a>";
                      } else {
                          echo "<button class='reject-btn' disabled>No Actions</button>";
                      }
                      echo "</td></tr>";
                      $i++;
                  }
              } else {
                  echo "<tr><td colspan='9' style='color: red;'><center><b>No bookings found with current filters.</b></center></td></tr>";
              }
              ?>
            </tbody>
          </table>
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
