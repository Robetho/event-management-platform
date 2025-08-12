<?php
session_start();
include('../connect.php');

if (!isset($_SESSION['user_id'])) {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($user_info);

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action'];

    $status = ($action === 'approve') ? 'approved' : 'rejected';

// Update status of the request
    $update = mysqli_query($connect, "UPDATE vendor_requests SET status = '$status', reviewed_at = NOW(), reviewed_by = $user_id WHERE id = $request_id");

    if ($update && $action === 'approve') {
        // Get userid from the vendor_requests table
        $reqResult = mysqli_query($connect, "SELECT userid FROM vendor_requests WHERE id = $request_id");
        if ($reqResult && $row = mysqli_fetch_assoc($reqResult)) {
            $vendor_userid = intval($row['userid']);
            // Update role_as in users table
            mysqli_query($connect, "UPDATE users SET role_as = 'vendor' WHERE user_id = $vendor_userid");
        }
    }

$msg = $update ? "Vendor request has been $status." : "Error updating vendor request.";

}

function safe_path($path) {
    return htmlspecialchars($path);
}

function displayFileLink($label, $filePath, $type = 'doc') {
    if (!$filePath) return '';
    $safePath = safe_path($filePath);
    $icon = $type === 'img' ? '🖼️' : '📄';
    $idPart = isset($_GET['id']) ? '&id=' . intval($_GET['id']) : '';
    return "<a href='?view_{$type}=" . urlencode($safePath) . "{$idPart}'>{$icon} View {$label}</a><br>";
}

$requestsPerPage = 2;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $requestsPerPage;

$singleView = false;
if (isset($_GET['id'])) {
    $request_id = intval($_GET['id']);
    $vendor_query = "SELECT vr.*, u.fullname, u.email
                     FROM vendor_requests vr
                     JOIN users u ON u.user_id = vr.userid
                     WHERE vr.id = $request_id";
    $singleView = true;
} else {
    $countResult = mysqli_query($connect, "SELECT COUNT(*) AS total FROM vendor_requests");
    $totalRow = mysqli_fetch_assoc($countResult);
    $totalRequests = $totalRow['total'];
    $totalPages = ceil($totalRequests / $requestsPerPage);

    $vendor_query = "SELECT vr.*, u.fullname, u.email
                     FROM vendor_requests vr
                     JOIN users u ON u.user_id = vr.userid WHERE vr.userid = '$user_id'
                     ORDER BY vr.submitted_at DESC
                     LIMIT $requestsPerPage OFFSET $offset";
}

$result = mysqli_query($connect, $vendor_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Vendor Requests</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="css/all-styles.css" />
    <style>
        .approve-btn {
            background-color: #28a745;
            color: white;
            padding: 5px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .reject-btn {
            background-color: #dc3545;
            color: white;
            padding: 5px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        table th, table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
        }

        .viewer {
            margin-top: 30px;
        }

        .viewer iframe, .viewer img {
            width: 100%;
            border: 1px solid #ccc;
        }

        .viewer img {
            max-height: 600px;
            object-fit: contain;
        }

        .pagination {
            margin-top: 20px;
            text-align: center;
        }

        .pagination a, .pagination span {
            display: inline-block;
            margin: 0 4px;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            border: 1px solid #ddd;
            color: #007bff;
        }

        .pagination a:hover {
            background-color: #e9ecef;
        }

        .pagination .current-page {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }

        .pagination .disabled {
            color: #6c757d;
            border-color: #ddd;
            background-color: #f8f9fa;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 10px;
            background-color: #6c757d;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
        }
        #danger {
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
<body>
<header class="navbar">
    <h1>Event Management System</h1>
    <div>Welcome, <?php echo htmlspecialchars($user['fullname']); ?></div>
</header>

<div class="dashboard">
    <?php include('sidebar.php'); ?>

    <main class="content">
        <?php
            if (isset($_SESSION['error'])) {
                echo "<div id='danger'>".$_SESSION['error']."</div>";

                unset($_SESSION['error']);
            }

            if (isset($_GET['success']) && $_GET['success'] === '1') {
                echo "<div class='success'>Business Name Has been successfully updated</div>";
            }
            if (isset($_GET['success']) && $_GET['success'] === '2') {
                echo "<div class='success'>Document updated successfully Has been successfully updated</div>";
            }
        
        ?>
        <div class="card">
            <h3>Vendor Requests</h3>
            

            <?php if ($singleView): ?>
                <a href="my-request" class="back-link">← Back to All Requests</a>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Business Name</th>
                            <th>Submitted At</th>
                            <th>Status</th>
                            <th>Documents & Photos</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result && mysqli_num_rows($result) > 0) {
                            $count = $offset + 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                $photos = [];
                                if (!empty($row['venue_photos'])) {
                                    $decoded = json_decode($row['venue_photos'], true);
                                    $photos = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : array_map('trim', explode(',', $row['venue_photos']));
                                }

                                echo "<tr>
                                        <td>{$count}</td>
                                        <td>" . htmlspecialchars($row['fullname']) . "</td>
                                        <td>" . htmlspecialchars($row['email']) . "</td>
                                        <td>" . htmlspecialchars($row['business_name']) . "</td>
                                        <td>" . htmlspecialchars($row['submitted_at']) . "</td>
                                        <td style='text-transform:capitalize;'>" . htmlspecialchars($row['status']) . "</td>
                                        <td>";

                                echo displayFileLink('Business License', $row['business_license']);
                                echo displayFileLink('NIDA Copy', $row['nida_copy']);
                                echo displayFileLink('TIN Certificate', $row['tin_certificate']);
                                echo displayFileLink('Ownership Agreement', $row['ownership_agreement']);
                                echo displayFileLink('Fire Safety Certificate', $row['fire_safety_certificate']);
                                echo displayFileLink('Verification Document', $row['verification_document']);
                                echo displayFileLink('Portfolio', $row['portfolio']);

                                if (count($photos) > 0) {
                                    echo "<strong>Venue Photos:</strong><br>";
                                    foreach ($photos as $p) {
                                        echo displayFileLink(basename($p), $p, 'img');
                                    }
                                }

                                echo "</td><td>";
                                    echo "<em>No action Needed</em>";

                                echo "</td></tr>";
                                $count++;
                            }
                        } else {
                            echo "<tr><td colspan='8'>No requests found Yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?php if (!$singleView): ?>
            <div class="pagination">
                <?php
                $baseUrl = strtok($_SERVER["REQUEST_URI"], '?');
                parse_str($_SERVER['QUERY_STRING'], $queryParams);
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                $queryString = $queryString ? $queryString . '&' : '';

                if ($page > 1) {
                    echo '<a href="' . $baseUrl . '?' . $queryString . 'page=' . ($page - 1) . '">&laquo; Prev</a>';
                } else {
                    echo '<span class="disabled">&laquo; Prev</span>';
                }

                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                if ($page <= 3) $end = min(5, $totalPages);
                if ($page >= $totalPages - 2) $start = max(1, $totalPages - 4);

                for ($i = $start; $i <= $end; $i++) {
                    if ($i == $page) {
                        echo '<span class="current-page">' . $i . '</span>';
                    } else {
                        echo '<a href="' . $baseUrl . '?' . $queryString . 'page=' . $i . '">' . $i . '</a>';
                    }
                }

                if ($page < $totalPages) {
                    echo '<a href="' . $baseUrl . '?' . $queryString . 'page=' . ($page + 1) . '">Next &raquo;</a>';
                } else {
                    echo '<span class="disabled">Next &raquo;</span>';
                }
                ?>
            </div>
            <?php endif; ?>

            <div class="viewer">
                <?php
                if (isset($_GET['view_doc'])) {
                    $doc = safe_path($_GET['view_doc']);
                    echo "<h4>📄 Viewing Document:</h4>";
                    $ext = strtolower(pathinfo($doc, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                        echo "<img src='../users/$doc' alt='Document Image'>";
                    } else {
                        echo "<iframe src='../users/$doc' height='600px'></iframe>";
                    }
                }

                if (isset($_GET['view_img'])) {
                    $img = safe_path($_GET['view_img']);
                    echo "<h4>🖼️ Viewing Image:</h4>";
                    echo "<img src='../users/$img' alt='Image'>";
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
