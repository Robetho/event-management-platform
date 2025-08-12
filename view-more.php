<?php 
ini_set('display_errors', 0);
error_reporting(E_ALL);
?>
<?php
  session_start();
  error_reporting(0);
  include('connect.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Halls</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            background: #f2f2f2;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            padding: 40px 20px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #2a5298;
        }

        .hall-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .hall-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }

        .hall-card:hover {
            transform: scale(1.02);
        }

        .hall-card img {
            width: 100%;
            height: 350px;
            object-fit: cover;
        }

        .hall-content {
            padding: 15px;
        }

        .hall-content h3 {
            margin: 0 0 10px;
            font-size: 1.2em;
        }

        .hall-content p {
            font-size: 0.95em;
            margin-bottom: 6px;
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
<body>
    <header class="hero-section">
        <div class="hero-content">
            <h1>Welcome to the Event Management System</h1>
            <p>Easily manage, promote, and control your events in one place.</p>
            <a href="index.php" class="btn">Home</a>
        </div>
    </header>
    <div class="container">
        <h2>Available Event Halls</h2>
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
                        echo '<div class="hall-grid">
                            <div class="hall-card">
                                <div class="hall-content" style="height: auto">
                                <img src="users/hall-uploaded-pictures/'.$img[0].'" alt="Hall 2" >
                                <h3>Hall Name: '.$row['name'].'</h3>
                                    <p><strong>Location:</strong> '. $row['location'].'</p>
                                    <p><strong>Capacity:</strong> '. $row['capacity'].' people</p>
                                    <p><strong>Class:</strong> '. $row['class'].' - Type: '. $row['type'] .'</p>
                                    <p><strong>Price:</strong> Tsh: '. number_format($row['price'],2).' people</p>
                                    <p><strong>Available:</strong> '. $row['availability'].'</p><br>
                                    <a href="login" class="btn" style="background-color: #0066cc;">Login Now</a>
                                </div>';
                            
                        echo'</div></div><br>
                        <h2>Other Photos</h2>
                        <div style="display: flex;">
                         '; 
                        $images = json_decode($row['image_path']);
                                foreach ($images as $img) {
                            echo "<img src='users/hall-uploaded-pictures/$img' width='200' style='margin:4px; display: flex;'>";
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
    </div>

    <footer class="footer">
        <p>&copy;  Event Management System. All rights reserved.</p>
    </footer>

</body>
</html>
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
