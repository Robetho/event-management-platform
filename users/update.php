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

function displayDocumentPreview($label, $filePath) {
    if (!$filePath) return '';
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $safePath = safe_path($filePath);
    $fullPath = "../users/$safePath";

    $html = "<div style='margin-bottom:10px; width:100%;'>";
    $html .= "<strong>$label:</strong><br>";

    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        $html .= "<img src='$fullPath' alt='$label' style='max-width:300px; max-height:200px; border:1px solid #ccc;'/>";
    } elseif (in_array($ext, ['pdf'])) {
        $html .= "<iframe src='$fullPath' style='width:100%; height:400px; border:1px solid #ccc;'></iframe><a>Edit $label </a>";
    } else {
        // For other docs (doc, docx, xls, xlsx, txt), just link to download/open
        $html .= "<a href='$fullPath' target='_blank'>Download/View $label</a>";
    }

    $html .= "</div>";
    return $html;
}

// Fetch all vendor requests (no pagination for demo)
$vendor_query = "SELECT vr.*, u.fullname, u.email
                 FROM vendor_requests vr
                 JOIN users u ON u.user_id = vr.userid WHERE vr.userid = '$user_id'
                 ORDER BY vr.submitted_at DESC LIMIT 1";

$result = mysqli_query($connect, $vendor_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Vendor Requests - Inline Document View</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet" type="text/css" href="css/all-styles.css">
<style>
    /*table { border-collapse: collapse; width: 100%; margin-bottom: 30px; }
    th, td { border: 1px solid #ddd; padding: 10px; vertical-align: top; }
    th { background: #f4f4f4; }*/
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
      background: #f44336;
      color: white;
      padding: 6px 12px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 0.85rem;
      margin-right: 5px;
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

<h2>My Requests</h2>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Business Name</th>
            <th>Submitted At</th>
            <th>Status</th>
            <th width="60%">Documents & Photos</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php
    if ($result && mysqli_num_rows($result) > 0) {
        $count = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            // Decode venue photos JSON or CSV
            $photos = [];
            if (!empty($row['venue_photos'])) {
                $decoded = json_decode($row['venue_photos'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $photos = $decoded;
                } else {
                    $photos = array_map('trim', explode(',', $row['venue_photos']));
                }
            }

            echo "<tr>
                <td>{$count}</td>
                <td>" . htmlspecialchars($row['business_name']) . "</td>
                <td>" . htmlspecialchars($row['submitted_at']) . "</td>
                <td style='text-transform:capitalize;'>" . htmlspecialchars($row['status']) . "</td>
                <td>
                    <button class='toggle-btn' onclick='toggleDocuments({$row['id']})'>Show/Hide Documents</button>
                    <div id='docs-{$row['id']}' class='document-section'>
                        " . displayDocumentPreview('Business License', $row['business_license']) . "
                        " . displayDocumentPreview('NIDA Copy', $row['nida_copy']) . "
                        " . displayDocumentPreview('TIN Certificate', $row['tin_certificate']) . "
                        " . displayDocumentPreview('Ownership Agreement', $row['ownership_agreement']) . "
                        " . displayDocumentPreview('Fire Safety Certificate', $row['fire_safety_certificate']) . "
                        " . displayDocumentPreview('Verification Document', $row['verification_document']) . "
                        " . displayDocumentPreview('Portfolio', $row['portfolio']) . "
                        <strong>Venue Photos:</strong><br>";
                        foreach ($photos as $p) {
                            echo displayDocumentPreview(basename($p), $p);
                        }
            echo "</div>
                </td>
                <td><a href='delete-request?del_by_id={$row['id']}'><button class='reject-btn'>Cancel Request</button></a>
            </tr>";
            $count++;
        }
    } else {
        echo "<tr><td colspan='8'>No vendor requests found.</td></tr>";
    }
    ?>
    </tbody>
</table>
</main>
  </div>

</body>
</html>