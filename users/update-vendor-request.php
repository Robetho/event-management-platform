<?php
session_start();
include('../connect.php');

if (!isset($_SESSION['user_id'])) {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login.php?log_fail=missing");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($user_info);

function safe_path($path) {
    return htmlspecialchars($path);
}
function displayFileLink($label, $filePath, $type = 'doc') {
    if (!$filePath) return '';
    $safePath = safe_path($filePath);
    $icon = $type === 'img' ? '🖼️' : '📄';
    return "<a href='?view_{$type}=" . urlencode($safePath) . "'>{$icon} View {$label}</a><br>";
}

// Fetch all vendor requests (no pagination for demo)
$vendor_query1 = "SELECT vr.*, u.fullname, u.email
                 FROM vendor_requests vr
                 JOIN users u ON u.user_id = vr.userid WHERE vr.userid = '$user_id'
                 ORDER BY vr.submitted_at DESC LIMIT 1";

$result1 = mysqli_query($connect, $vendor_query1);
$rows = mysqli_fetch_assoc($result1);
$r_id = $rows['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Vendor Requests - Inline Document View</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet" type="text/css" href="css/all-styles.css">
<style>
    .toggle-btn {
        background-color: #007bff; 
        color: white; 
        border: none; 
        padding: 5px 10px; 
        cursor: pointer;
        border-radius: 4px;
    }
    .document-section {
        display: none;
        padding: 10px;
        background: #fafafa;
        border: 1px solid #ddd;
        margin-top: 10px;
    }
    .document-section img, .document-section iframe {
        max-width: 300px;
        max-height: 200px;
        margin-bottom: 10px;
        border: 1px solid #ccc;
    }
    .reject-btn {
        position: absolute;
        background: #f44336;
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.85rem;
        margin-right: 5px;
        margin-left: 10%;
        margin-top: -2.5%;
    }
    .iframe{
        width: 100%;
    }
    .row {
      display: flex;
    }

    .card {
      float: left;
      width: 50%;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
      max-width: 600px;
      margin: auto;
    }
    .request {
      float: left;
      margin: 0;
      height: 60%;
    }
</style>
<script>
function toggleDocuments(id) {
    const section = document.getElementById('docs-' + id);
    if (section.style.display === 'block') {
        section.style.display = 'none';
    } else {
        section.style.display = 'block';
    }
}
</script>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">

    <?php include('sidebar.php')?>
<main class="content">
<div class="row">
<div class="card request">
<h2>My Requests</h2>
<h3>Update Business Name</h3>
<form method="POST" action="update-business-name.php" style="margin-bottom: 20px;">
    <label for="business_name">New Business Name:</label><br>
    <input type="text" id="business_name" name="business_name" required
           value="<?php echo htmlspecialchars($rows['business_name'] ?? ''); ?>" 
           style="padding: 8px; width: 60%; margin: 10px 0;"><br>
    <input type="hidden" name="vendor_request_id" value="<?php echo $rows['id']; ?>">
    <button type="submit" class="toggle-btn">Update Business Name</button>
</form>

<table>
    <tbody>
    <?php
                        $vendor_query = "SELECT vr.*, u.fullname, u.email
                                         FROM vendor_requests vr
                                         JOIN users u ON u.user_id = vr.userid WHERE vr.userid = '$user_id'
                                         ORDER BY vr.submitted_at DESC LIMIT 1";

                        $result = mysqli_query($connect, $vendor_query);

                        if ($result && mysqli_num_rows($result) > 0) {
                            $count = 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                // Decode venue_photos assuming JSON array or comma-separated
                                $photos = [];
                                if (!empty($row['venue_photos'])) {
                                    // Try JSON decode first
                                    $decoded = json_decode($row['venue_photos'], true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        $photos = $decoded;
                                    } else {
                                        // fallback comma separated
                                        $photos = array_map('trim', explode(',', $row['venue_photos']));
                                    }
                                }

                                echo " <tr> 
                                        <td>";

                                echo displayFileLink('Business License', $row['business_license']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_business_license" required>
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="hidden" name="doc_type" value="business_license">
                                    <input type="submit" name="update_doc" value="Update Business License" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('NIDA Copy', $row['nida_copy']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_nida_copy" required>
                                    <input type="hidden" name="doc_type" value="nida_copy">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Nida Copy" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('TIN Certificate', $row['tin_certificate']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_tin_certificate" required>
                                    <input type="hidden" name="doc_type" value="tin_certificate">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Tin Certificate" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('Ownership Agreement', $row['ownership_agreement']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_tin_certificate" required>
                                    <input type="hidden" name="doc_type" value="tin_certificate">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Ownership Agreement" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('Fire Safety Certificate', $row['fire_safety_certificate']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_fire_safety_certificate" required>
                                    <input type="hidden" name="doc_type" value="fire_safety_certificate">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Fire Safety" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('Verification Document', $row['verification_document']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="verification_document" required>
                                    <input type="hidden" name="doc_type" value="verification_document">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Verification Document" class="toggle-btn">
                                </form>
                                <?php
                                echo displayFileLink('Portfolio', $row['portfolio']);
                                ?>
                                <br>
                                <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                    <input type="file" name="new_portfolio" required>
                                    <input type="hidden" name="doc_type" value="portfolio">
                                    <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                    <input type="submit" name="update_doc" value="Update Portfolio" class="toggle-btn">
                                </form>
                                <?php

                                // Venue photos (multiple images)
                                if (count($photos) > 0) {
                                    echo "<strong>Venue Photos:</strong><br>";
                                    foreach ($photos as $p) {
                                        echo displayFileLink(basename($p), $p, 'img');
                                        ?>
                                        <br>
                                        <form method="POST" action="update-document" enctype="multipart/form-data" style="margin-bottom:10px;">
                                            <input type="file" name="new_venue_photos" required>
                                            <input type="hidden" name="doc_type" value="venue_photos">
                                            <input type="hidden" name="r_id" value="<?= $r_id ?>">
                                            <input type="submit" name="update_doc" value="Update Venue Photo" class="toggle-btn">
                                        </form>
                                        <?php
                                    }
                                }

                                echo "</td></tr><a href='delete-request?del_by_id={$row['id']}' ><button class='reject-btn'>Cancel Request</button></a>";
                                $count++;
                            }
                        } else {
                            echo "<tr><td colspan='8'>No vendor requests found.</td></tr>";
                        }
                        ?>
    </tbody>
</table>
</div>
<div class="card view">
<div class="viewer">
    <?php
        if (isset($_GET['view_doc'])) {
            $doc = safe_path($_GET['view_doc']);
                echo "<h4>📄 Viewing Document:</h4>";
                $ext = strtolower(pathinfo($doc, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    echo "<img src='../users/$doc' alt='Document Image'>";
                } else {
                    echo "<iframe src='../users/$doc' class='iframe' height='600px'></iframe>";
                    
                }
        }
        if (isset($_GET['view_img'])) {
            $img = safe_path($_GET['view_img']);
            echo "<h4>🖼️ Viewing Image:</h4>";
            echo "<img src='../users/$img' width='500' alt='Image'>";
        }
    ?>
    
</div>
</div>
</div>
</main>
  </div>

</body>
</html>