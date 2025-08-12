<?php
session_start();
include('../connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?log_fail=missing");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendor_id = $_POST['vendor_request_id'];
    $new_name = mysqli_real_escape_string($connect, $_POST['business_name']);

    $update_query = "UPDATE vendor_requests SET business_name = '$new_name' WHERE id = '$vendor_id'";
    if (mysqli_query($connect, $update_query)) {
        header("Location: my-request?success=1");
    } else {
        echo "Failed to update business name.";
    }
}
?>
