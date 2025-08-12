<?php
session_start();
  include('../connect.php');
  
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  
  if (!isset($_SESSION['user_id'])) {
      $_SESSION['log_fail'] = "Please Login First";
      header("Location: ../login.php?log_fail=missing");
      exit;
  }

  $user_id = $_SESSION['user_id'];

if (isset($_POST['id'], $_POST['index']) && isset($_FILES['new_image'])) {
    $id = intval($_POST['id']);
    $index = intval($_POST['index']);

    
    $result = $connect->query("SELECT image_path FROM halls WHERE id = $id");
    $row = $result->fetch_assoc();
    $images = json_decode($row['image_path']);

    if (!isset($images[$index])) {
        die("Invalid image index.");
    }

    
    $allowedExtensions = ['jpg', 'jpeg', 'png'];
    $fileName = $_FILES['new_image']['name'];
    $tmpName = $_FILES['new_image']['tmp_name'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExtensions)) {
        $_SESSION['error'] = "Invalid file type.";
    }


    $newName = uniqid() . '_' . basename($fileName);
    $targetPath = 'hall-uploaded-pictures/' . $newName;

    if (move_uploaded_file($tmpName, $targetPath)) {
        
        @unlink("hall-uploaded-pictures/" . $images[$index]);

        
        $images[$index] = $newName;
        $imagesJson = json_encode($images);

        
        $stmt = $connect->prepare("UPDATE halls SET image_path = ? WHERE id = ?");
        $stmt->bind_param("si", $imagesJson, $id);
        $stmt->execute();

        $_SESSION['success'] = "Image at index $index updated successfully..";
        header("location: edit-picture.php?id=$id");
    } else {
        $_SESSION['error'] = "Failed to upload new image.";
        header("location: edit-picture.php?id=$id");
    }
} else {
    $_SESSION['error'] = "Image at index $_POST[index] not found.";
    header("location: edit-picture.php?id=$_POST[id]");
}
?>