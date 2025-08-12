<?php
  session_start();
  error_reporting(0);
  include('../connect.php');
  

  header("Cache-Control: no-store, no-cache, must-revalidate");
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


  if (isset($_POST['register-hall'])) {
      $hallname       = $_POST['hallname'];
      $location       = $_POST['location'];
      $capacity       = $_POST['capacity'];
      $halltype       = $_POST['halltype'];
      $availability   = $_POST['availability'];
      $price          = $_POST['price'];
      $phone          = $_POST['contactPhone'];
      $hallclass      = $_POST['hallClass'];
      $status         = $_POST['status'];
      $description    = $_POST['description'];
      $fire           = $_POST['fire'];
      $air            = $_POST['air'];
      $wifi           = $_POST['wifi'];
      $parking        = $_POST['parking'];
      $projector      = $_POST['projector'];
      $sound          = $_POST['sound'];
      $catering       = $_POST['catering'];

      $hallname_error     = empty($hallname);
      $location_error     = empty($location);
      $capacity_error     = empty($capacity);
      $halltype_error     = empty($halltype);
      $availability_error = empty($availability);
      $price_error        = empty($price);
      $phone_error        = empty($phone);
      $hallclass_error    = empty($hallclass);
      $status_error       = empty($status);

      
      $allowed_extensions = array(".jpg","jpeg",".png");
      if (!$hallname_error && !$location_error && !$capacity_error && !$halltype_error && !$price_error && !$phone_error && !$availability_error && !$hallclass_error && !$status_error && !$image_error) {
        $imageNames = [];

          $check_hall_by_name = mysqli_query($connect, "SELECT name FROM halls WHERE name = '$name'");
          if (mysqli_num_rows($check_hall_by_name) == 0) {
                foreach ($_FILES['image']['name'] as $key => $name) {
                  $tmpName = $_FILES['image']['tmp_name'][$key];
                  $uniqueName = uniqid() . '_' . basename($name);
                  $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                  if(in_array($extension,$allowed_extensions)){
                      $image_format = "Incorrect Image Format, Allowed format (PNG, JPG, JPEG)";
                  }


                  if (move_uploaded_file($tmpName, 'hall-uploaded-pictures/'.$uniqueName)) {
                      $imageNames[] = $uniqueName;
                  }
                }

                $imagesJson = json_encode($imageNames);

                $insert_hall = mysqli_query($connect, "INSERT INTO halls (owner_id,name, location, capacity, contact_phone, class,type,  price, availability, description, image_path, air_condition, fire_extinguisher, wifi,projector, sound_system, catering,parking ,status) VALUES ('$user_id','$hallname','$location','$capacity','$phone','$hallclass', '$halltype','$price', '$availability', '$description', '$imagesJson', '$air','$fire','$wifi','$projector','$sound','$catering','$parking', '$status')");
                if ($insert_hall) {
                    $_SESSION['success'] = "New Halls has been successfully created";
                    header("location: my-halls");
                }else{
                    $_SESSION['error'] = "Something Went Wrong";
                }
            }else{
                $_SESSION['error'] = "Hall Name already Exist. Please try another name";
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
    .succes{
        color: green;
      }
      .danger {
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
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">

    <?php include('sidebar.php')?>

    <main class="content">
      <?php
        if (isset($_SESSION['error'])) {
            echo "<div class='danger'>".$_SESSION['error']."</div>";

            unset($_SESSION['error']);
        }

        if (isset($_SESSION['success'])) {
            echo "<div class='success'>".$_SESSION['success']."</div>";

            unset($_SESSION['success']);
        }
        
      ?>
      <h2 class="page-title">Add New Hall</h2>

      <form id="addHallForm" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
        <label for="hallName" >Hall Name <span style="color: red;">*</span></label>
        <input type="text" id="hallName" value="<?= htmlspecialchars($hallname) ?>" name="hallname" class="<?= $hallname_error ? 'error' : '' ?>"   />
        <span style="margin-top: -23px;" class="<?= $hallname_error ? 'display' : '' ?>"><?= $hallname_error ? 'Hall Name Field is required' : '' ?></span>

        <label for="location">Location <span style="color: red;">*</span></label>
        <input type="text" id="location" value="<?= htmlspecialchars($location) ?>" name="location" class="<?= $location_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $location_error ? 'display' : '' ?>"><?= $location_error ? 'Location Field is required' : '' ?></span>

        <label for="capacity">Capacity <span style="color: red;">*</span></label>
        <input type="number" id="capacity" value="<?= htmlspecialchars($capacity) ?>" name="capacity" min="1" class="<?= $capacity_error ? 'error' : '' ?>"  />
        <span style="margin-top: -23px;" class="<?= $capacity_error ? 'display' : '' ?>"><?= $capacity_error ? 'Capacity Field is required' : '' ?></span>

        <label for="hallType">Hall Type <span style="color: red;">*</span></label>
        <select id="halltype" name="halltype" class="<?= $halltype_error ? 'error' : '' ?>">
          <option selected disabled>-- Select Type --</option>
          <option value="Conference">Conference</option>
          <option value="Wedding">Wedding</option>
          <option value="Party">Party</option>
          <option value="Concert">Concert</option>
          <option value="Meeting">Meeting</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $halltype_error ? 'display' : '' ?>"><?= $halltype_error ? 'hall type Field is required' : '' ?></span> 

        <label for="price">Price per Hour (TSH) <span style="color: red;">*</span></label>
        <input type="number" id="price" name="price" min="0" value="<?= htmlspecialchars($price) ?>" class="<?= $price_error ? 'error' : '' ?>" />
        <span style="margin-top: -23px;" class="<?= $price_error ? 'display' : '' ?>"><?= $price_error ? 'price Field is required' : '' ?></span>


        <label for="contactPhone">Contact Phone Number <span style="color: red;">*</span></label>
        <input type="tel" id="contactPhone" name="contactPhone" value="<?= htmlspecialchars($phone) ?>"  placeholder="2556XXXXXXXX au 2557XXXXXXXX" class="<?= $phone_error ? 'error' : '' ?>" />
        <span style="margin-top: -23px;" class="<?= $phone_error ? 'display' : '' ?>"><?= $phone_error ? 'phone Field is required' : '' ?></span>
        <div id="message"></div>



        <label for="hallClass">Hall Class <span style="color: red;">*</span></label>
        <select id="hallClass" name="hallClass" class="<?= $hallclass_error ? 'error' : '' ?>">
        <option value="">-- Select Class --</option>
        <option value="Standard">Standard</option>
        <option value="Budget">Budget</option>
        <option value="Premium">Premium</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $hallclass_error ? 'display' : '' ?>"><?= $hallclass_error ? 'hall class Field is required' : '' ?></span>

        

        <label>Amenities</label>
        <div class="amenities-checkboxes">
          <label><input type="checkbox" name="fire" value="1" /> Fire Extinguisher</label>
          <label><input type="checkbox" name="wifi" value="1" /> Wi-Fi</label>
          <label><input type="checkbox" name="parking" value="1" /> Parking</label>
          <label><input type="checkbox" name="air" value="1" /> Air Conditioning</label>
          <label><input type="checkbox" name="projector" value="1" /> Projector</label>
          <label><input type="checkbox" name="catering" value="1" /> Catering</label>
          <label><input type="checkbox" name="sound" value="1" /> Sound System</label>
        </div>

        <label for="availability">Availability <span style="color: red;">*</span></label>
        <textarea id="availability" name="availability" placeholder="E.g. Mon-Fri 9am - 6pm" class="<?= $availability_error ? 'error' : '' ?>" ></textarea>
        <span style="margin-top: -23px;" class="<?= $availability_error ? 'display' : '' ?>"><?= $availability_error ? 'Availability Field is required' : '' ?></span>

        <label for="description">Description (Optional)</label>
        <textarea id="description" name="description" placeholder="Optional hall description..."></textarea>

        <label for="image">Upload Image <span style="color: red;">(Select multiple pictures) *</span></label>
        <input type="file" id="image" name="image[]" multiple accept="image/*" required />
        <?php if (isset($image_format)) {
          echo '<span style="color: red">'.$image_format.'</span>';
        }  ?></span>

        <label>Status <span style="color: red;">*</span></label>
        <select id="status" name="status" class="<?= $status_error ? 'error' : '' ?>" >
          <option value="">-- Select Status --</option>
          <option value="Active">Active</option>
          <option value="Under Maintenance">Under Maintenance</option>
          <option value="Inactive">Inactive</option>
        </select>
        <span style="margin-top: -23px;" class="<?= $status_error ? 'display' : '' ?>"><?= $status_error ? 'hall status Field is required' : '' ?></span><br>

        <button type="submit" name="register-hall" id="submit-btn">Save Hall</button>
      </form>

      <a href="my-halls" class="back-link">&larr; Back to My Halls</a>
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
              const pattern = /^(?:255)(6[1245789]|7[13456789]|8\d|9\d)\d{7}$/;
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
                  message.classList.add('succes');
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
