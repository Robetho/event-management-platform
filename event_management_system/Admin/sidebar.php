    <aside class="sidebar">
      <h2>Admin Menu</h2>
      <ul>
        <li><a href="index">Dashboard</a></li>
        <li><a href="users-list">Manage Users</a></li>
        <li><a href="manage-hall">Manage Halls</a></li>
        <li><a href="settings">Settings</a></li>
        <li><a href="audit-history">Audit History</a></li>
        <li><a href="login-history">Login History</a></li>
        <li><a id="logout-button" style="cursor: pointer;">Logout</a></li>
      </ul>
    </aside>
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
    <script>
        $(document).ready(function() {
            
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-center",
                "timeOut": "100",  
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