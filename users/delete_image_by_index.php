<?php
session_start();
  include('../connect.php');
  
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  
  if (!isset($_SESSION['user_id'])) {
      $_SESSION['log_fail'] = "Please Login First";
      header("Location: ../login?log_fail=missing");
      exit;
  }

  $user_id = $_SESSION['user_id'];

$id = $_GET['id'];           
$index = $_GET['index'];     

$result = $connect->query("SELECT image_path FROM halls WHERE id = $id");
$row = $result->fetch_assoc();
$images = json_decode($row['image_path']);


if (isset($images[$index])) {
    $imgToDelete = $images[$index];

    
    @unlink("hall-uploaded-pictures/$imgToDelete");

    
    unset($images[$index]);

    
    $newImages = array_values($images);
    $imagesJson = json_encode($newImages);

    
    $stmt = $connect->prepare("UPDATE halls SET image_path = ? WHERE id = ?");
    $stmt->bind_param("si", $imagesJson, $id);
    $stmt->execute();

    $_SESSION['success'] = "Image at index $index deleted successfully.";
    header("location: edit-picture?id=$id");
} else {
    $_SESSION['error'] = "Image at index $index not found.";
    header("location: edit-picture?id=$id");
}
?>