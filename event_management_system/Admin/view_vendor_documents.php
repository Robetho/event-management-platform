<?php
session_start();
include('../connect.php');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Admin') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

function safe_path($path) {
    return htmlspecialchars($path);
}

function displayFile($label, $path, $type = 'doc') {
    if (!$path) return '';
    $safePath = safe_path($path);
    $fullPath = "../users/" . $safePath;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    
    echo "<div style='margin-bottom:20px;'>";
    echo "<h4>$label</h4>";
    
    if ($type === 'img' || in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        echo "<img src='$fullPath' alt='$label' style='max-width:100%; max-height:400px; border:1px solid #ccc;' />";
    } else {
        echo "<iframe src='$fullPath' width='100%' height='500px' style='border:1px solid #ccc;'></iframe>";
    }
    
    echo "</div>";
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid request ID.";
    exit;
}

$request_id = intval($_GET['id']);

$query = mysqli_query($connect, "SELECT vr.*, u.fullname, u.email 
                                 FROM vendor_requests vr 
                                 JOIN users u ON u.user_id = vr.userid 
                                 WHERE vr.id = $request_id");

if (!$query || mysqli_num_rows($query) == 0) {
    echo "Vendor request not found.";
    exit;
}

$row = mysqli_fetch_assoc($query);
$photos = [];
if (!empty($row['venue_photos'])) {
    $decoded = json_decode($row['venue_photos'], true);
    $photos = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : array_map('trim', explode(',', $row['venue_photos']));
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Documents - <?php echo htmlspecialchars($row['business_name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        h2 {
            border-bottom: 1px solid #ccc;
            padding-bottom: 8px;
        }
    </style>
</head>
<body>
    <h2>Documents for <?php echo htmlspecialchars($row['fullname']) . " (" . htmlspecialchars($row['business_name']) . ")"; ?></h2>

    <?php
    displayFile('Business License', $row['business_license']);
    displayFile('NIDA Copy', $row['nida_copy']);
    displayFile('TIN Certificate', $row['tin_certificate']);
    displayFile('Ownership Agreement', $row['ownership_agreement']);
    displayFile('Fire Safety Certificate', $row['fire_safety_certificate']);
    displayFile('Verification Document', $row['verification_document']);
    displayFile('Portfolio', $row['portfolio']);

    if (count($photos) > 0) {
        echo "<h3>Venue Photos</h3>";
        foreach ($photos as $p) {
            displayFile(basename($p), $p, 'img');
        }
    } else {
        echo "<p><em>No venue photos provided.</em></p>";
    }
    ?>
</body>
</html>
