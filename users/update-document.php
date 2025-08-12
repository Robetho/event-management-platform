<?php
session_start();
include('../connect.php');

if (!isset($_SESSION['user_id'])) {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}
$user_id = $_SESSION['user_id'];
    function logAudit($connect, $user_id, $action, $table, $record_id, $old_data, $new_data, $ip) {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $sql);
        mysqli_stmt_bind_param($stmt, "ississs", $user_id, $action, $table, $record_id, $old_data, $new_data, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_doc'])) {
    $allowedFields = [
        'business_license',
        'nida_copy',
        'tin_certificate',
        'ownership_agreement',
        'fire_safety_certificate',
        'verification_document',
        'portfolio',
        'venue_photos'
    ];
    $r_id = $_POST['r_id'];

    $docType = $_POST['doc_type'];

    if (!in_array($docType, $allowedFields)) {
        die("Invalid document type.");
    }

    if (!isset($_FILES["new_$docType"])) {
        die("No file uploaded.");
    }

    $file = $_FILES["new_$docType"];
    $targetDir = "uploads/";
    $filename = uniqid() . "_" . basename($file["name"]);
    $targetFile = $targetDir . $filename;

    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        $relativePath = 'uploads/'.basename($filename); // just the file name
        $update = mysqli_query($connect, "UPDATE vendor_requests SET $docType = '$relativePath' WHERE id = '$r_id'");

        if ($update) {
            // Optional: log update to audit table
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $oldVal = $rows[$docType];
            $newVal = $relativePath;
            logAudit($connect, $user_id, "update documents", 'vendor_requests', $r_id, 
            json_encode([$docType => $oldVal]), json_encode([$docType => $newVal]), $ip);
            header("Location: my-request?success=2");
           // echo "<script>alert('Document updated successfully'); window.location.href = 'index.php';</script>";
        } else {
            echo "<script>alert('Failed to update document');</script>";
        }
    } else {
        echo "<script>alert('File upload failed');</script>";
    }
}


?>