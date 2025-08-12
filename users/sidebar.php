<aside class="sidebar">
  <h2>Menu</h2>
  <ul>
    <li><a href="index.php">Dashboard</a></li>

    <?php 
    if($_SESSION['role_as'] === 'Vendor' || $_SESSION['role_as'] === 'Customer') {
      
        if($_SESSION['role_as'] === 'Vendor') {
            echo '<span style="color: #669999;">Vendor Panel</span>
                  <li><a href="my-halls">My Halls <span class="badge vendor">Vendor</span></a></li>';
            echo '<li><a href="bookings">Bookings <span class="badge vendor">Vendor</span></a></li>';
        }
        if($_SESSION['role_as'] === 'Customer') {
            $vendor_info = mysqli_query($connect, "SELECT * FROM vendor_requests WHERE userid = '$user_id'");
            if (mysqli_num_rows($vendor_info) == 0) {
                echo '<span style="color: #669999;">Request</span>
                        <li><a href="make-vendor-request">Vendor Request <span class="badge customer">Customer</span></a></li>';
            }else{
                $row = mysqli_fetch_assoc($vendor_info);
                if ($row['status'] === 'pending') {
                    echo ' <span style="color: #669999;">Request</span>
                            <li><a href="update-vendor-request">Update Request <span class="badge customer">Customer</span></a></li>';
                }else if ($row['status'] === 'rejected') {
                    echo '<span style="color: #669999;">Request</span>
                            <li><a href="make-vendor-request">Retry Request <span class="badge customer">Customer</span></a></li>';
                }else{
                  echo "";
                }
            }
        }

        // Customer menu items
        echo '<span style="color: #669999;">Customer Panel</span>
              <li><a href="my-request">request History <span class="badge customer">Customer</span></a></li>';
        echo '<li><a href="browse-halls">Browse Halls <span class="badge customer">Customer</span></a></li>';
        echo '<li><a href="my-bookings">My Bookings <span class="badge customer">Customer</span></a></li>';
        echo '<li><a href="settings">Settings <span class="badge common">User</span></a></li>'; // Common for both
        echo '<li><a href="login-history">Login History <span class="badge common">User</span></a></li>';// Common for both
    }

    
    ?>

    <li><a id="logout-button" style="cursor: pointer;">Logout</a></li>
  </ul>

  <style>
    .badge {
      font-size: 0.75rem;
      font-weight: bold;
      padding: 2px 6px;
      margin-left: 6px;
      border-radius: 3px;
      color: white;
      vertical-align: middle;
    }
    .badge.customer {
      background-color: #007bff; /* blue */
    }
    .badge.vendor {
      background-color: #28a745; /* green */
    }
    .badge.common {
      background-color: #6c757d; /* gray */
    }
  </style>
</aside>
