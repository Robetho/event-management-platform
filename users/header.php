    <?php
    $user_id = $_SESSION['user_id'];
    $user_info = mysqli_query($connect, "SELECT * FROM users WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($user_info);
    ?>
    <header class="navbar">
        <h3>EVENT MANAGEMENT SYSTEM: As [ <?= $user['role_as'] === 'Customer' ? 'Customer':'Hall Owner' ?> ]</h3>
        <div>Welcome, <?= $user['fullname'] ?></div>
    </header>
    <script>
        const content = document.getElementById('content');
        let logoutTimer;

        // Auto Logout after inactivity (10 minutes)
        function resetLogoutTimer() {
            clearTimeout(logoutTimer);
            logoutTimer = setTimeout(() => {
                //alert("Your session expired due to inactivity.");
                window.location.href = 'auto-logout.php';
            }, 10 * 60 * 1000); // 10 minutes
        }

        // Reset timer on user actions
        ['mousemove', 'keypress', 'click', 'scroll'].forEach(evt =>
            document.addEventListener(evt, resetLogoutTimer)
        );
        resetLogoutTimer();
    </script>
    <link href="../css/toastr.min.css" rel="stylesheet"/>
    <!-- jQuery -->
    <script src="../css/jquery-3.6.0.min.js"></script>
    <!-- Toastr JS -->
    <script src="../css/toastr.min.js"></script>
    
    <script>
        $(document).ready(function() {
            
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-center",
                "timeOut": "3000",  
            };

            
            $('#logout-button').on('click', function() {
                
                $.ajax({
                    url: 'logout.php',  
                    type: 'GET',  
                    success: function(response) {
                        //toastr.info('logged out successfully.');
                        setTimeout(function() {
                            window.location.href = 'logout.php';  
                        }, 100);  
                    },
                    error: function() {
                        toastr.error('An error occurred while logging out.');
                    }
                });
            });
        });
    </script>