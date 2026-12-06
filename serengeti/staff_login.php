<?php
// serengeti/staff_login.php
require_once '../smart_recommendation/config.php';
require_once '../smart_recommendation/functions.php';
session_start();

global $pdo;

if (isset($_SESSION['user_id']) && isParkStaff($_SESSION['user_id'])) {
    header('Location: park_dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id, fullname, email, password, role FROM users WHERE email = ? AND role = 'park_staff'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];
        header('Location: park_dashboard.php');
        exit;
    } else {
        $error = "Invalid credentials or not park staff";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serengeti National Park - Staff Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0a0a0a;
            position: relative;
            overflow: hidden;
        }

        /* Background with African Sunset Gradient */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(180deg, 
                    rgba(180, 60, 20, 0.3) 0%,
                    rgba(200, 80, 30, 0.2) 20%,
                    rgba(26, 71, 42, 0.85) 50%,
                    rgba(13, 37, 22, 0.95) 100%
                ),
                radial-gradient(ellipse at 30% 20%, rgba(255, 150, 50, 0.15) 0%, transparent 60%);
            z-index: 0;
        }

        /* Floating Wildlife - MUCH CLEARER */
        .wildlife {
            position: fixed;
            z-index: 0;
            pointer-events: none;
            opacity: 0.15;
            filter: drop-shadow(0 0 20px rgba(255, 200, 100, 0.1));
            animation: float 25s ease-in-out infinite;
        }

        .wildlife-1 { 
            top: 8%; 
            left: 3%; 
            font-size: 140px; 
            animation-delay: 0s;
            opacity: 0.18;
        }
        
        .wildlife-2 { 
            bottom: 12%; 
            right: 5%; 
            font-size: 100px; 
            animation-delay: -7s;
            opacity: 0.15;
        }
        
        .wildlife-3 { 
            top: 45%; 
            left: 75%; 
            font-size: 70px; 
            animation-delay: -14s;
            opacity: 0.12;
        }

        .wildlife-4 { 
            top: 20%; 
            right: 20%; 
            font-size: 55px; 
            animation-delay: -3s;
            opacity: 0.10;
        }

        .wildlife-5 { 
            bottom: 30%; 
            left: 10%; 
            font-size: 80px; 
            animation-delay: -10s;
            opacity: 0.12;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg) scale(1); }
            25% { transform: translateY(-20px) rotate(2deg) scale(1.02); }
            50% { transform: translateY(-35px) rotate(-1deg) scale(0.98); }
            75% { transform: translateY(-15px) rotate(3deg) scale(1.01); }
        }

        /* Login Container */
        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            padding: 20px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 48px 40px 40px;
            box-shadow: 
                0 30px 80px rgba(0, 0, 0, 0.7),
                0 0 0 1px rgba(255, 255, 255, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #f59e0b, #1a472a, #f59e0b, #1a472a);
            background-size: 300% 100%;
            animation: shimmer 4s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { background-position: 0% 0%; }
            50% { background-position: 100% 0%; }
        }

        .login-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.8);
        }

        /* Brand Section */
        .brand {
            text-align: center;
            margin-bottom: 36px;
        }

        .brand-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #1a472a, #2d7a3a);
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 38px;
            color: white;
            box-shadow: 0 12px 40px rgba(26, 71, 42, 0.35);
            position: relative;
        }

        .brand-logo::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 25px;
            background: linear-gradient(135deg, #f59e0b, #1a472a);
            z-index: -1;
            opacity: 0.3;
        }

        .brand h1 {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a1a;
            letter-spacing: -0.5px;
        }

        .brand h1 span {
            color: #1a472a;
        }

        .brand p {
            color: #6b7280;
            font-size: 14px;
            font-weight: 400;
            margin-top: 4px;
        }

        .brand .badge {
            display: inline-block;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 16px;
            border-radius: 20px;
            margin-top: 10px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
        }

        /* Error Message */
        .error-message {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #dc2626;
            font-size: 14px;
            font-weight: 500;
        }

        .error-message i {
            font-size: 18px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #1a472a;
            width: 16px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #fafafa;
            color: #1a1a1a;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #1a472a;
            background: white;
            box-shadow: 0 0 0 4px rgba(26, 71, 42, 0.1);
        }

        .input-wrapper input::placeholder {
            color: #9ca3af;
            font-weight: 400;
        }

        .input-wrapper .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
        }

        /* Login Button */
        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #1a472a, #2d7a3a);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 4px;
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(26, 71, 42, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn i {
            font-size: 18px;
        }

        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #f3f4f6;
        }

        .login-footer p {
            color: #6b7280;
            font-size: 13px;
        }

        .login-footer .demo-credentials {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .login-footer .demo-credentials span {
            background: #f3f4f6;
            padding: 4px 14px;
            border-radius: 6px;
            font-size: 12px;
            color: #374151;
            font-weight: 500;
        }

        .login-footer .demo-credentials i {
            color: #1a472a;
            margin-right: 4px;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px 28px;
            }
            .brand h1 {
                font-size: 22px;
            }
            .brand-logo {
                width: 64px;
                height: 64px;
                font-size: 30px;
            }
            .wildlife {
                display: none;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Wildlife - NOW MUCH CLEARER -->
    <div class="wildlife wildlife-1">🦒</div>
    <div class="wildlife wildlife-2">🐘</div>
    <div class="wildlife wildlife-3">🦁</div>
    <div class="wildlife wildlife-4">🦓</div>
    <div class="wildlife wildlife-5">🐆</div>

    <div class="login-wrapper">
        <div class="login-card">

            <!-- Brand -->
            <div class="brand">
                <div class="brand-logo">
                    <i class="fas fa-tree"></i>
                </div>
                <h1>Serengeti <span>National Park</span></h1>
                <p>Staff Management Portal</p>
                <span class="badge"><i class="fas fa-shield-alt"></i> Secure Access</span>
            </div>

            <!-- Error -->
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" placeholder="staff@serengeti.go.tz" required autofocus>
                        <span class="input-icon"><i class="fas fa-user"></i></span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <span class="input-icon"><i class="fas fa-eye-slash" id="togglePassword" style="cursor: pointer;"></i></span>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    Sign In
                </button>
            </form>

            <!-- Footer -->
            <div class="login-footer">
                <p><i class="fas fa-shield-halved"></i> Protected by Serengeti Security</p>
                <div class="demo-credentials">
                    <span><i class="fas fa-user"></i> parkstaff@serengeti.go.tz</span>
                    <span><i class="fas fa-key"></i> password123</span>
                </div>
            </div>

        </div>
    </div>

    <!-- Toggle Password Visibility -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>

</body>
</html>