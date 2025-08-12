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

$gender = $user['gender'] === 'Male' ? 'His' : 'Her';

// Function to log audit trail
function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
    $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Reusable function to delete file(s)
function deleteFileOrFiles($path, $baseFolder) {
    if (empty($path)) return;

    // Try to decode JSON array
    $decoded = json_decode($path, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        foreach ($decoded as $file) {
            $fullPath = $baseFolder . $file;
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    } else {
        $fullPath = $baseFolder . $path;
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
    }
}

if (isset($_GET['del_by_id'])) {
    $request_id = intval($_GET['del_by_id']);

    $oldResult = mysqli_query($connect, "SELECT * FROM vendor_requests WHERE id = '$request_id'");
    $oldData = mysqli_fetch_assoc($oldResult);
    $oldJson = json_encode($oldData);

    if (!$oldData) {
        $_SESSION['error'] = "Vendor Request not found.";
        header('location: index');
        exit;
    }

    // Folder that holds the uploads (relative to this script)
    $uploadFolder = '../users/';

    // Fields with file paths (including venue_photos which could be array or string)
    $documentFields = [
        'business_license',
        'nida_copy',
        'tin_certificate',
        'ownership_agreement',
        'fire_safety_certificate',
        'verification_document',
        'portfolio',
        'venue_photos'
    ];

    // Delete all related files
    foreach ($documentFields as $field) {
        deleteFileOrFiles($oldData[$field] ?? '', $uploadFolder);
    }

    // Delete from database
    $delete = mysqli_query($connect, "DELETE FROM vendor_requests WHERE id = '$request_id'");

    if ($delete) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $name = $user['fullname'];
        $action = "$name Delete $gender vendor requests Information";
        
        logAudit($connect, $user_id, strtolower($action), 'vendor_requests', $request_id, $oldJson, null, $ip);

        $_SESSION['loggedIn'] = "Vendor Request and associated files have been deleted successfully";
        header('location: index');
        exit;
    } else {
        $_SESSION['error'] = "Failed to delete vendor request.";
        header('location: index');
        exit;
    }
}
?>
