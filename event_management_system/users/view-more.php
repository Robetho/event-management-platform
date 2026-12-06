<?php
  session_start();
  include('../connect.php');
  
  
  header("Cache-Control: no-store, no-cache, must-revalidate");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  
  
  if (!isset($_SESSION['user_id'])) {
      $_SESSION['log_fail'] = "Please Login First";
      header("Location: ../login?log_fail=missing");
      exit();
  }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Customer Dashboard - Browse Halls</title>
  <link rel="stylesheet" type="text/css" href="css/all-styles.css">
  <style>

    .main-content {
      flex: 1;
      padding: 30px;
      overflow-y: auto;
    }

    .hall-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 20px;
    }

    .hall-card {
      background-color: white;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    .hall-card img {
      width: 100%;
      height: 180px;
      object-fit: cover;
    }

    .hall-details {
      padding: 15px;
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .hall-details h3 {
      margin-bottom: 10px;
      color: #2a5298;
    }

    .hall-details p {
      margin-bottom: 10px;
      font-size: 0.95rem;
    }

    .book-btn {
      background-color: #2a5298;
      color: white;
      border: none;
      padding: 10px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
      transition: background-color 0.3s;
      width: 100%;
    }

    .book-btn:hover {
      background-color: #1e3c72;
    }

    @media (max-width: 768px) {
      .dashboard {
        flex-direction: column;
      }

      .sidebar {
        width: 100%;
        min-height: auto;
      }

      .hall-grid {
        grid-template-columns: 1fr;
      }
    }

    .filter-form {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
      margin-bottom: 30px;
    }

    .filter-form input,
    .filter-form select,
    .filter-form button {
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }

    .filter-form button {
      background-color: #2a5298;
      color: white;
      border: none;
      cursor: pointer;
    }

    .filter-form button:hover {
      background-color: #1e3c72;
    }
    .danger {
      padding: 10px;
      margin-bottom: 10px;
      border-radius: 5px;
      height: 5vh;
      background: #f8d7da;
      color: #721c24;
    }
    .tab {
          overflow: hidden;
          border: 1px solid #ccc;
          background-color: #f1f1f1;
        }

        /* Style the buttons inside the tab */
        .tab button {
          background-color: inherit;
          float: left;
          border: none;
          outline: none;
          cursor: pointer;
          padding: 14px 16px;
          transition: 0.3s;
          font-size: 17px;
        }

        /* Change background color of buttons on hover */
        .tab button:hover {
          background-color: #ddd;
        }

        /* Create an active/current tablink class */
        .tab button.active {
          background-color: #ccc;
        }

        /* Style the tab content */
        .tabcontent {
          display: none;
          padding: 6px 12px;
          -webkit-animation: fadeEffect 1s;
          animation: fadeEffect 1s;
        }

        /* Fade in tabs */
        @-webkit-keyframes fadeEffect {
          from {opacity: 0;}
          to {opacity: 1;}
        }

        @keyframes fadeEffect {
          from {opacity: 0;}
          to {opacity: 1;}
        }
        .row {
          margin-left:-5px;
          margin-right:-5px;
        }
          
        .column {
          float: left;
          width: 100%;
          padding: 5px;
        }

        /* Clearfix (clear floats) */
        .row::after {
          content: "";
          clear: both;
          display: table;
        }

        table, th, td {
          border-collapse: collapse;
          border-spacing: 0;
          width: 100%;
          border: 1px solid #ddd;
        }

        th, td {
          text-align: left;
          padding: 16px;
        }

        tr:nth-child(even) {
          background-color: #f2f2f2;
        }
  </style>
</head>
<body oncontextmenu="return false" id="content">

  <?php include('header.php');?>

  <div class="dashboard">
    <?php include('sidebar.php')?>

    <main class="main-content">
      <h2 style="margin-bottom: 20px;">Hall Information</h2>
      <!-- <div class="hall-grid" > -->
      <div class="tab">
          <button class="tablinks" onclick="openCity(event, 'Hall_overview')" id="defaultOpen">Hall Overview</button>
          <button class="tablinks" onclick="openCity(event, 'Accessories')">Accessories</button>
        </div>
        <!-- Tab content -->
        <div id="Hall_overview" class="tabcontent">
          <!-- <h3>London</h3> -->
          <?php
            if (isset($_GET['id'])) {
                $id = intval($_GET['id']); // usalama kwa kutumia intval

                $stmt = $connect->prepare("SELECT * FROM halls WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();


                    if ($row) {
                        $img = json_decode($row['image_path']);
                        ?><div class="hall-grid">
                            <div class="hall-card">
                                <div class="hall-content" style="height: auto">
                                <img src="hall-uploaded-pictures/<?= $img[0] ?>" alt="Hall 2" >
                                    <h3 style="margin-left: 2%;">Hall Name: <?= $row['name'] ?></h3>
                                    <p style="margin-left: 2%;"><strong>Location:</strong> <?= $row['location']?></p>
                                    <p style="margin-left: 2%;"><strong>Capacity:</strong> <?= $row['capacity']?> people</p>
                                    <p style="margin-left: 2%;"><strong>Class:</strong> <?= $row['class'].' - Type: '. $row['type'] ?></p>
                                    <p style="margin-left: 2%;"><strong>Price:</strong> Tsh: <?= number_format($row['price'],2)?> people</p>
                                    <p style="margin-left: 2%;"><strong>Available:</strong> <?= $row['availability']?></p><br>
                                    <p style="margin-left: 2%;"><?= $row['description'] ?></p>
                                    <a href="add-booking?id=<?= $row['id']?>" ><button class="book-btn">Book Now</button></a>
                                </div>
                            <?php
                            
                        echo'</div></div><br>
                        <h2>Other Photos</h2>
                        <div style="display: flex;">
                         '; 
                        $images = json_decode($row['image_path']);
                                foreach ($images as $img) {
                            echo "<img src='hall-uploaded-pictures/$img' width='200' style='margin:4px; display: flex;'>";
                        }
                        echo'</div>';

                        
                    } else {
                        echo "Record not found.";
                    }
                }else{
                echo'
                    <div class="danger">
                            <strong></strong>Error on Missing ID
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="close"></button>
                    </div>
                ';
            }
            ?>
        </div>

        <div id="Accessories" class="tabcontent">
            <div class="row">
              <div class="column">
                <?php

                $id = intval($_GET['id']);
                $stmt = $connect->prepare("SELECT * FROM halls WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                ?>
                <table>
                    <tr>
                        <th>Accessory Name</th>
                        <th>Status</th>
                    </tr>
                    <tr>
                        <td>Air Condition</td>
                        <?php
                          if ($row['air_condition'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Fire Extinguisher</td>
                        <?php
                          if ($row['fire_extinguisher'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Wi-Fi</td>
                        <?php

                          if ($row['wifi'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Sound System</td>
                        <?php

                          if ($row['sound_system'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Projector</td>
                        <?php
                          if ($row['projector'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Catering</td>
                        <?php
                          if ($row['catering'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>
                    <tr>
                        <td>Parking</td>
                        <?php

                          if ($row['parking'] == 1) {
                            echo '<td><label>✅</label></td>';
                          }else{
                            echo '<td><label>❌</label></td>';
                          }

                        ?>
                    </tr>

                </table>
              </div>
            </div>
          
        </div>

      <!-- </div> -->
    </main>
  </div>

  <script>
    document.getElementById('filterForm').addEventListener('submit', function (e) {
      e.preventDefault();

      const location = document.getElementById('searchLocation').value.toLowerCase();
      const capacity = document.getElementById('searchCapacity').value;
      const feature = document.getElementById('searchFeature').value;

      const cards = document.querySelectorAll('.hall-card');
      cards.forEach(card => {
        const hallLocation = card.dataset.location.toLowerCase();
        const hallCapacity = parseInt(card.dataset.capacity);
        const hallFeatures = card.dataset.features.toLowerCase();

        const matchesLocation = hallLocation.includes(location);
        const matchesCapacity = !capacity || hallCapacity <= parseInt(capacity);
        const matchesFeature = !feature || hallFeatures.includes(feature.toLowerCase());

        if (matchesLocation && matchesCapacity && matchesFeature) {
          card.style.display = 'flex';
        } else {
          card.style.display = 'none';
        }
      });
    });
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
    <script>
    document.getElementById("defaultOpen").click();
    function openCity(evt, cityName) {
  // Declare all variables
      var i, tabcontent, tablinks;

      // Get all elements with class="tabcontent" and hide them
      tabcontent = document.getElementsByClassName("tabcontent");
      for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
      }

      // Get all elements with class="tablinks" and remove the class "active"
      tablinks = document.getElementsByClassName("tablinks");
      for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace(" active", "");
      }

      // Show the current tab, and add an "active" class to the button that opened the tab
      document.getElementById(cityName).style.display = "block";
      evt.currentTarget.className += " active";
}
</script>

</body>
</html>
