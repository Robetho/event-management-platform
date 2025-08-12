<?php
  session_start();
  error_reporting(0);
  include('../connect.php');
  

  header("Expires: Thu, 01 Jan 1990 00:00:00 GMT");
  header("Last-modified: " . gmdate("D, d M Y H:i:s") . " GMT");
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");

  if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  
   if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_as']) || $_SESSION['role_as'] !== 'Vendor') {
    $_SESSION['log_fail'] = "Please Login First";
    header("Location: ../login?log_fail=missing");
    exit;
}
  $user_id = $_SESSION['user_id'];
  $id  = $_GET['id'];

  if (isset($_POST['register-hall'])) {
      $hall_id            = $_POST['hall_id'];
      $hallname           = $_POST['hallname'];
      $location           = $_POST['location'];
      $capacity           = $_POST['capacity'];
      $halltype           = $_POST['halltype'];
      $availability       = $_POST['availability'];
      $price              = $_POST['price'];
      $phone              = $_POST['contactPhone'];
      $hallclass          = $_POST['hallClass'];
      $status             = $_POST['status'];
      $description        = $_POST['description'];
      $fire               = $_POST['fire'];
      $air                = $_POST['air'];
      $wifi               = $_POST['wifi'];
      $parking            = $_POST['parking'];
      $projector          = $_POST['projector'];
      $sound              = $_POST['sound'];
      $catering           = $_POST['catering'];

      $hallname_error     = empty($hallname);
      $location_error     = empty($location);
      $capacity_error     = empty($capacity);
      $halltype_error     = empty($halltype);
      $availability_error = empty($availability);
      $price_error        = empty($price);
      $phone_error        = empty($phone);
      $hallclass_error    = empty($hallclass);
      $status_error       = empty($status);

      if (!$hallname_error && !$location_error && !$capacity_error && !$halltype_error && !$price_error && !$phone_error && !$availability_error && !$hallclass_error && !$status_error) {
        
            $insert_hall = mysqli_query($connect, "UPDATE halls SET owner_id = '$user_id',name='$hallname', location='$location', capacity='$capacity', contact_phone='$phone', class='$hallclass' ,type='$halltype',  price='$price', availability='$availability',fire_extinguisher='$fire', air_condition='$air',wifi='$wifi', parking='$parking',sound_system='$sound',projector='$projector',catering='$catering', status='$status' WHERE id = '$hall_id' ");
              if ($insert_hall) {
                  $_SESSION['success'] = "Halls has been successfully updated";
                  header("location: my-halls");
              }else{
                  $_SESSION['error'] = "Something Went Wrong";
                  header("location: my-halls");
              }

      }else{
        echo "";
      }
      

  }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Add New Hall | Hall Owner</title>
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <link rel="stylesheet" type="text/css" href="css/hall-style.css">
  <style>
    .error {
      border-color: red !important;
    }

    .error-label {
      color: red;
    }

    ::placeholder {
      color: #999;
    }

    .error::placeholder {
      color: red;
    }

    .error-message {
      color: red;
      margin-bottom: 15px;
      text-align: center;
      font-size: 0.95rem;
    }
    .display{
      display: block;
      color: red;
    }
    .errors{
        color: red;
      }
    .success{
        color: green;
      }
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">

    <?php include('sidebar.php')?>

    <main class="content">
      <h2 class="page-title">Edit Hall</h2>
      <?php
      $id  = $_GET['id'];
      $info = mysqli_query($connect, "SELECT * FROM halls WHERE id = '$id' ");
      $value = mysqli_fetch_assoc($info);
      ?>

      <form id="addHallForm" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
        <input type="hidden" id="hall_id" value="<?= htmlspecialchars($_GET['id']) ?>" name="hall_id"  />
        <label for="hallName" >Hall Name <span style="color: red;">*</span></label>
        <input type="text" id="hallName" value="<?= htmlspecialchars($value['name']) ?>" name="hallname" class="<?= $hallname_error ? 'error' : '' ?>"   />
        <span style="margin-top: -23px;" class="<?= $hallname_error ? 'display' : '' ?>"><?= $hallname_error ? 'Hall Name Field is required' : '' ?></span>

        <label for="location">Location <span style="color: red;">*</span></label>
        <input type="text" id="location" value="<?= htmlspecialchars($value['location']) ?>" name="location" class="<?= $location_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $location_error ? 'display' : '' ?>"><?= $location_error ? 'Location Field is required' : '' ?></span>

        <label for="capacity">Capacity <span style="color: red;">*</span></label>
        <input type="number" id="capacity" value="<?= htmlspecialchars($value['capacity']) ?>" name="capacity" min="1" class="<?= $capacity_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $capacity_error ? 'display' : '' ?>"><?= $capacity_error ? 'Capacity Field is required' : '' ?></span>

        <label for="hallType">Hall Type <span style="color: red;">*</span></label>
        <select id="halltype" name="halltype" class="<?= $halltype_error ? 'error' : '' ?>">
          <option value="<?php echo htmlentities($value['type'])  ? $value['type'] : '';?>"><?php echo htmlentities($value['type'])?></option>
          <option value="Conference">Conference</option>
          <option value="Wedding">Wedding</option>
          <option value="Party">Party</option>
          <option value="Concert">Concert</option>
          <option value="Meeting">Meeting</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $halltype_error ? 'display' : '' ?>"><?= $halltype_error ? 'hall type Field is required' : '' ?></span> 

        <label for="price">Price per Hour (TSH) <span style="color: red;">*</span></label>
        <input type="number" id="price" name="price" min="0"  value="<?= htmlspecialchars($value['price']) ?>" class="<?= $price_error ? 'error' : '' ?>" />
        <span style="margin-top: -23px;" class="<?= $price_error ? 'display' : '' ?>"><?= $price_error ? 'price Field is required' : '' ?></span>


        <label for="contactPhone">Contact Phone Number <span style="color: red;">*</span></label>
        <input type="tel" id="contactPhone" name="contactPhone" value="<?= htmlspecialchars($value['contact_phone']) ?>"  placeholder="06XXXXXXXX au 07XXXXXXXX" class="<?= $phone_error ? 'error' : '' ?>" />
        <span style="margin-top: -23px;" class="<?= $phone_error ? 'display' : '' ?>"><?= $phone_error ? 'phone Field is required' : '' ?></span>
        <div id="message"></div>



        <label for="hallClass">Hall Class <span style="color: red;">*</span></label>
        <select id="hallClass" name="hallClass" class="<?= $hallclass_error ? 'error' : '' ?>">
        <option value="<?php echo htmlentities($value['class'])  ? $value['class'] : '';?>"><?php echo htmlentities($value['class'])?></option>
        <option value="Standard">Standard</option>
        <option value="Budget">Budget</option>
        <option value="Premium">Premium</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $hallclass_error ? 'display' : '' ?>"><?= $hallclass_error ? 'hall class Field is required' : '' ?></span>

        

        <label>Amenities</label>
        <div class="amenities-checkboxes">
          <?php
          if ($value['fire_extinguisher'] == 1) {
            echo '<label><input checked type="checkbox" name="fire" value="1" /> Fire Extinguisher</label>';
          }else{
            echo '<label><input type="checkbox" name="fire" value="1" /> Fire Extinguisher</label>';
          }

          if ($value['air_condition'] == 1) {
            echo '<label><input type="checkbox" name="air" value="1" checked/> Air Conditioning</label>';
          }else{
;            echo '<label><input type="checkbox" name="air" value="1" /> Air Conditioning</label>';
          }

          if ($value['wifi'] == 1) {
           echo '<label><input type="checkbox" name="wifi" value="1" checked/> Wi-Fi</label>';
          }else{
            echo '<label><input type="checkbox" name="wifi" value="1" /> Wi-Fi</label>';
          }

          if ($value['projector'] == 1) {
            echo'<label><input type="checkbox" name="projector" value="1" checked/> Projector</label>';
          }else{
            echo '<label><input type="checkbox" name="projector" value="1" /> Projector</label>';
          }

          if ($value['catering'] == 1) {
            echo'<label><input type="checkbox" name="catering" value="1" checked/> Catering</label>';
          }else{
            echo '<label><input type="checkbox" name="catering" value="1" /> Projector</label>';
          }

          if ($value['sound_system'] == 1) {
            echo '<label><input type="checkbox" name="sound" value="1" checked/> Sound System</label>';
          }else{
            echo '<label><input type="checkbox" name="sound" value="1" /> Sound System</label>';
          }

          if ($value['parking'] == 1) {
            echo '<label><input type="checkbox" name="parking" value="1" checked/> Parking</label>';
          }else{
            echo'<label><input type="checkbox" name="parking" value="1" /> Parking</label>';
          }

          ?>
        </div>

        <label for="availability">Availability <span style="color: red;">*</span></label>
        <textarea id="availability" name="availability" placeholder="E.g. Mon-Fri 9am - 6pm" class="<?= $availability_error ? 'error' : '' ?>" ><?= htmlspecialchars($value['availability']) ?></textarea>
        <span style="margin-top: -23px;" class="<?= $availability_error ? 'display' : '' ?>"><?= $availability_error ? 'Availability Field is required' : '' ?></span>

        <label for="description">Description (Optional)</label>
        <textarea id="description" name="description" placeholder="Optional hall description..."><?= htmlspecialchars($value['description']) ?></textarea>


        <label>Status <span style="color: red;">*</span></label>
        <select id="status" name="status" class="<?= $status_error ? 'error' : '' ?>" >
          <option value="<?php echo htmlentities($value['status'])  ? $value['status'] : '';?>"><?php echo htmlentities($value['status'])?></option>
          <option value="Active">Active</option>
          <option value="Under Maintenance">Under Maintenance</option>
          <option value="Inactive">Inactive</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $status_error ? 'display' : '' ?>"><?= $status_error ? 'hall status Field is required' : '' ?></span><br>

        <button type="submit" name="register-hall" id="submit-btn">Save Hall</button>
      </form>

      <a href="my-halls.php" class="back-link">&larr; Back to My Halls</a>
    </main>
  </div>

  <script>
      document.addEventListener('DOMContentLoaded', function() {
          const phoneInput = document.getElementById('contactPhone');
          const submitbtn  = document.getElementById('submit-btn');
          const message = document.getElementById('message');

          phoneInput.addEventListener('input', function() {
              const phone = phoneInput.value;
              const msg   = CheckPhonevalidity(phone);

              displayMessage(msg);
              submitbutton(msg);
          });

          function CheckPhonevalidity(phone){
              const pattern = /^(?:255)?(6[1245789]|7[13456789]|8\d|9\d)\d{7}$/;
              let msg = 'invalid';
              if (phone.length > 0) {
                  if (pattern.test(phone)) {
                      msg = 'valid';
                  }else{
                      msg = 'invalid';
                  }
              }else{
                msg = "";
              }

              return msg;
          }

          function displayMessage(msg){
              message.textContent = `Phone number is ${msg}`;
              message.className = '';

              if (msg === 'valid') {
                  message.classList.add('success');
              }else if (msg === 'invalid') {
                  message.classList.add('errors');
              }
          }

          function submitbutton(msg){
              submitbtn.disabled = (msg !== 'valid');
          }
      })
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
