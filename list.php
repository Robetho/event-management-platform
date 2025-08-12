<?php
  session_start();
  error_reporting(0);
  include('connect.php');
?>
<?php 
ini_set('display_errors', 0);
error_reporting(E_ALL);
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
            height: 180px;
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
    </style>
</head>
<body>
    <header class="hero-section">
        <div class="hero-content">
            <h1>Welcome to the Event Management System</h1>
            <p>Easily manage, promote, and control your events in one place.</p>
            <a href="index" class="btn">Home</a>
        </div>
    </header>
    <div class="container">
        <h2>Available Event Halls</h2>

        <div class="hall-grid">

            <?php
            $hal_info = mysqli_query($connect, "SELECT * FROM halls ORDER BY id DESC");
            if (mysqli_num_rows($hal_info) > 0) {
                while ($rows = mysqli_fetch_assoc($hal_info)) {
                    $images = json_decode($rows['image_path']);
                    ?>
                        <div class="hall-card">
                            <img src="users/hall-uploaded-pictures/<?= $images[0]?>" alt="Hall 2">
                            <div class="hall-content">
                                <h3>Hall Name: <?php echo $rows['name']?></h3>
                                <p><strong>Location:</strong> <?php echo $rows['location']?></p>
                                <p><strong>Capacity:</strong> <?php echo $rows['capacity']?> people</p>
                                <p>Perfect for weddings and large social events with beautiful decor.</p>
                                <a href='view-more?id=<?= $rows['id']?>' ><button class="btn">View More</button></a>
                            </div>
                        </div>
                    <?php
                }
            }else{
                echo'
                    <div class="danger">
                            <strong></strong>There is no Hall uploaded yet
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="close"></button>
                    </div>
                ';
            }
            ?>
        </div>
    </div>

    <footer class="footer">
        <p>&copy;  Event Management System. All rights reserved.</p>
    </footer>

</body>
</html>
