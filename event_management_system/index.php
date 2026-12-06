<?php 
ini_set('display_errors', 0);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Event Management System</title>
  <link rel="stylesheet" href="assets/css/styles.css" />
  <link href="css/toastr.min.css" rel="stylesheet"/>
  <script src="css/jquery-3.6.0.min.js"></script>
  <script src="css/toastr.min.js"></script>

  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f9f9f9;
      color: #333;
    }

    .hero-section {
      background: linear-gradient(to right, #2a5298, #1e3c72);
      color: white;
      padding: 60px 20px;
      text-align: center;
    }

    .hero-section h1 {
      margin-bottom: 10px;
      font-size: 2.5rem;
    }

    .hero-section p {
      margin-bottom: 20px;
      font-size: 1.1rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .hero-section .btn {
      display: inline-block;
      padding: 10px 20px;
      margin: 10px 5px;
      background-color: #ffffff;
      color: #2a5298;
      border: none;
      border-radius: 5px;
      text-decoration: none;
      font-weight: bold;
      transition: background 0.3s;
    }

    .hero-section .btn:hover {
      background-color: #e1e8f0;
    }

    .about-section, .features-section {
      padding: 50px 20px;
      background-color: white;
      margin-top: 20px;
    }

    .container {
      max-width: 1000px;
      margin: 0 auto;
    }

    .about-section h2, .features-section h2 {
      color: #2a5298;
      margin-bottom: 20px;
      text-align: center;
    }

    .about-section p {
      font-size: 1rem;
      line-height: 1.6;
      text-align: justify;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      list-style: none;
      padding: 0;
      font-size: 1rem;
      line-height: 1.6;
    }

    .features-grid li {
      background: #f0f6ff;
      padding: 15px;
      border-left: 4px solid #2a5298;
      border-radius: 4px;
    }

    .footer {
      text-align: center;
      padding: 15px 10px;
      background: #1e3c72;
      color: white;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>

  <header class="hero-section">
    <div class="hero-content">
      <h1>Welcome to the Event Management System</h1>
      <p>
        A powerful platform designed to simplify event creation, venue management,
        and guest booking — all in one place.
      </p>
      <a href="list" class="btn">Browse Halls</a>
      <a href="login" class="btn">Login</a>
    </div>
  </header>

  <section class="about-section">
    <div class="container">
      <h2>About the System</h2>
      <p>
        The Event Management System is your all-in-one solution for planning and organizing events.
        Whether you're a hall owner offering venues, or a customer looking to book a perfect space for your special day,
        this platform helps you manage everything seamlessly.
      </p>
      <p>
        Users can register, browse available halls, and make real-time bookings. Hall owners can upload photos, set pricing,
        and manage booking requests. Admins oversee the whole system and ensure smooth operations.
      </p>
    </div>
  </section>

  <section class="features-section">
    <div class="container">
      <h2>Key Features</h2>
      <ul class="features-grid">
        <li>✔️ Secure User Registration & Login</li>
        <li>✔️ Role-Based Access (Admin, Hall Owner, Customer)</li>
        <li>✔️ Easy Hall Upload with Images</li>
        <li>✔️ Real-Time Booking with Availability Check</li>
        <li>✔️ Admin Dashboard to Manage Everything</li>
        <li>✔️ Search & Filter Halls by Location, Capacity, or Price</li>
        <li>✔️ Email Notifications for Booking Confirmation (optional)</li>
        <li>✔️ Clean & Responsive UI — Works Great on Mobile</li>
      </ul>
    </div>
  </section>

  <footer class="footer">
    <p>&copy; <?= date('Y') ?> Event Management System. All rights reserved.</p>
  </footer>

</body>
</html>
