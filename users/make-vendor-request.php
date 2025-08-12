<?php
session_start();
include('../connect.php');

header("Cache-Control: no-store, no-cache, must-revalidate");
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
function uploadFile($field, $uploadPath = "uploads/") {
  $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
  if (!empty($_FILES[$field]['name'])) {
    $originalName = basename($_FILES[$field]['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
      echo "<script>alert('Invalid file type for $field. Only PDF, JPG, JPEG, PNG allowed.'); window.history.back();</script>";
      exit();
    }

    $uniqueName = uniqid() . '_' . $originalName;
    $targetFile = $uploadPath . $uniqueName;
    move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile);
    return $targetFile;
  }
  return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $userId = $_SESSION['user_id'] ?? 1;
  $businessName = mysqli_real_escape_string($connect, $_POST['business_name']);

  $businessLicense = uploadFile('business_license');
  $nidaCopy = uploadFile('nida_copy');
  $tinCertificate = uploadFile('tin_certificate');
  $ownershipAgreement = uploadFile('ownership_agreement');
  $venuePhotos = uploadFile('venue_photos');
  $fireSafetyCertificate = uploadFile('fire_safety_certificate');
  $verificationDocument = uploadFile('verification_document');
  $portfolio = uploadFile('portfolio');

  $sql = "INSERT INTO vendor_requests (
      userid, business_name, business_license, nida_copy, tin_certificate,
      ownership_agreement, venue_photos, fire_safety_certificate,
      verification_document, portfolio, submitted_at,status
    ) VALUES (
      '$userId', '$businessName', '$businessLicense', '$nidaCopy', '$tinCertificate',
      '$ownershipAgreement', '$venuePhotos', '$fireSafetyCertificate',
      '$verificationDocument', '$portfolio', NOW(),'pending'
    )";

  if (mysqli_query($connect, $sql)) {
    echo "<script>alert('Vendor request submitted successfully!'); window.location='index.php';</script>";
    exit();
  } else {
    echo "<script>alert('Error submitting request.');</script>";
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
form {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    form h2 {
      margin-bottom: 20px;
      color: #2a5298;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      font-weight: 600;
      display: block;
      margin-bottom: 5px;
    }

    .form-group input[type="text"],
    .form-group input[type="file"] {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 1rem;
    }

    button[type="submit"] {
      background-color: #2a5298;
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 6px;
      font-size: 1rem;
      cursor: pointer;
    }

    button[type="submit"]:hover {
      background-color: #1e3c72;
    }

    @media (max-width: 768px) {
      .dashboard {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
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
      <form method="POST" enctype="multipart/form-data" id="vendorForm">
      <h2>Vendor Request Form</h2>
      
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
      <div class="form-group">
        <label>Business Name</label>
        <input type="text" name="business_name" required>
      </div>

      <div class="form-group">
        <label>Business License (PDF/JPG/PNG)</label>
        <input type="file" name="business_license" required>
      </div>

      <div class="form-group">
        <label>NIDA Copy</label>
        <input type="file" name="nida_copy" required>
      </div>

      <div class="form-group">
        <label>TIN Certificate</label>
        <input type="file" name="tin_certificate">
      </div>

      <div class="form-group">
        <label>Ownership Agreement</label>
        <input type="file" name="ownership_agreement" required>
      </div>

      <div class="form-group">
        <label>Venue Photos</label>
        <input type="file" name="venue_photos" required>
      </div>

      <div class="form-group">
        <label>Fire Safety Certificate</label>
        <input type="file" name="fire_safety_certificate">
      </div>

      <div class="form-group">
        <label>Verification Document</label>
        <input type="file" name="verification_document" required>
      </div>

      <div class="form-group">
        <label>Portfolio (Optional)</label>
        <input type="file" name="portfolio">
      </div>

      <button type="submit">Submit Request</button>
    </form>

      
    </main>
  </div>
  <script>
  document.getElementById('vendorForm').addEventListener('submit', function(e) {
    const allowed = ['pdf', 'jpg', 'jpeg', 'png'];
    const fileInputs = document.querySelectorAll('input[type="file"]');

    for (let input of fileInputs) {
      if (input.files.length > 0) {
        const ext = input.files[0].name.split('.').pop().toLowerCase();
        if (!allowed.includes(ext)) {
          alert(`Invalid file type for ${input.name}. Only PDF, JPG, JPEG, PNG allowed.`);
          e.preventDefault();
          return false;
        }
      }
    }
  });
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
