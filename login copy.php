<?php
session_start();
include 'config.php';

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'login'; // 'login' or 'register'

if ($_POST) {
    if ($mode === 'register') {
        // Registration logic
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Validation
        if (empty($username) || empty($password) || empty($confirm_password) || empty($full_name) || empty($email)) {
            $error = "Please fill in all required fields.";
        } elseif (strlen($username) < 3) {
            $error = "Username must be at least 3 characters long.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Check if username already exists
            $check_sql = "SELECT username FROM users WHERE username = ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$username]);

            if ($check_stmt->fetch()) {
                $error = "Username already exists. Please choose a different username.";
            } else {
                // Check if email already exists
                $email_check_sql = "SELECT email FROM users WHERE email = ?";
                $email_check_stmt = $pdo->prepare($email_check_sql);
                $email_check_stmt->execute([$email]);

                if ($email_check_stmt->fetch()) {
                    $error = "Email already exists. Please use a different email address.";
                } else {
                    // Create new user
                    try {
                        $hashed_password = md5($password); // Note: In production, use password_hash()
                        $insert_sql = "INSERT INTO users (username, password, full_name, email, created_at) VALUES (?, ?, ?, ?, NOW())";
                        $insert_stmt = $pdo->prepare($insert_sql);

                        if ($insert_stmt->execute([$username, $hashed_password, $full_name, $email])) {
                            // FIXED: Redirect to login page with success message instead of just changing mode
                            header("Location: login.php?mode=login&registered=1");
                            exit();
                        }
                    } catch (PDOException $e) {
                        $error = "Error creating account. Please try again.";
                    }
                }
            }
        }
    } else {
        // Login logic
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = "Please enter both username and password.";
        } else {
            // Special case for admin
            if ($username === 'admin' && $password === 'admin') {
                $_SESSION['is_admin'] = true;
                $_SESSION['username'] = 'admin';
                $_SESSION['user_id'] = 0; // optional
                header("Location: admin_dashboard.php");
                exit();
            }

            // Otherwise check from database (normal users)
            $hashed_password = md5($password); // ⚠️ use password_hash in production
            $sql = "SELECT * FROM users WHERE username = ? AND password = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $hashed_password]);

            if ($user = $stmt->fetch()) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['is_admin'] = false;
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        }
    }
}

// FIXED: Check if user was just registered
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = "Account created successfully! You can now log in.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $mode === 'login' ? 'Login' : 'Sign Up'; ?> - Student Routine Organizer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            height: 100vh;
            overflow: hidden;
            background: #1a1a1a;
        }

        .auth-container {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        .auth-left {
            flex: 1;
            background: #1a1a1a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 60px;
            position: relative;
            overflow-y: hidden;
            min-height: 100vh;
        }

        .auth-right {
            flex: 1;
            background: linear-gradient(135deg, #8B5CF6 0%, #A855F7 50%, #C084FC 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: white;
            padding: 60px;
            overflow: hidden;
        }

        .auth-right::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            opacity: 0.3;
        }

        .auth-form-container {
            width: 100%;
            max-width: 320px;
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            margin: auto;
        }

        .logo-section {
            margin-bottom: 20px;
            text-align: center;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 800;
            color: white;
            text-decoration: none;
            margin-bottom: 6px;
            justify-content: center;
        }

        .logo i {
            font-size: 24px;
            color: #8B5CF6;
        }

        .logo-tagline {
            color: #9CA3AF;
            font-size: 12px;
            font-weight: 400;
        }

        .auth-header {
            margin-bottom: 20px;
            text-align: center;
        }

        .auth-header h1 {
            font-size: 26px;
            font-weight: 800;
            color: white;
            margin-bottom: 6px;
            line-height: 1.2;
        }

        .auth-header p {
            color: #9CA3AF;
            font-size: 14px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 14px;
            width: 100%;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #F3F4F6;
            margin-bottom: 5px;
        }

        .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #374151;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.3s ease;
            background: #111827;
            color: white;
            font-weight: 500;
        }

        .form-input:focus {
            outline: none;
            border-color: #8B5CF6;
            background: #1F2937;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1);
        }

        .form-input::placeholder {
            color: #6B7280;
            font-weight: 400;
        }

        .password-toggle {
            position: relative;
        }

        .password-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6B7280;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: #9CA3AF;
        }

        .auth-btn {
            width: 100%;
            padding: 11px 16px;
            background: linear-gradient(135deg, #8B5CF6 0%, #A855F7 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 18px 0 14px 0;
            position: relative;
            overflow: hidden;
        }

        .auth-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .auth-btn:hover::before {
            left: 100%;
        }

        .auth-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4);
        }

        .auth-btn:active {
            transform: translateY(0);
        }

        .forgot-password {
            text-align: right;
            margin-bottom: 14px;
            width: 100%;
        }

        .forgot-password a {
            color: #8B5CF6;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .forgot-password a:hover {
            color: #A855F7;
            text-decoration: underline;
        }

        .switch-mode {
            text-align: center;
            font-size: 12px;
            color: #9CA3AF;
            margin-top: 14px;
        }

        .switch-mode a {
            color: #8B5CF6;
            text-decoration: none;
            font-weight: 700;
            transition: color 0.2s ease;
        }

        .switch-mode a:hover {
            color: #A855F7;
            text-decoration: underline;
        }

        .error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #FCA5A5;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #86EFAC;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .right-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 500px;
        }

        .right-content h2 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 16px;
            line-height: 1.1;
        }

        .right-content .subtitle {
            font-size: 24px;
            font-weight: 600;
            opacity: 0.9;
            margin-bottom: 32px;
            line-height: 1.3;
        }

        .right-content p {
            font-size: 18px;
            opacity: 0.8;
            margin-bottom: 48px;
            line-height: 1.6;
        }

        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }

        .floating-element {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .floating-element:nth-child(1) {
            width: 20px;
            height: 20px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .floating-element:nth-child(2) {
            width: 15px;
            height: 15px;
            top: 60%;
            right: 15%;
            animation-delay: 2s;
        }

        .floating-element:nth-child(3) {
            width: 25px;
            height: 25px;
            bottom: 30%;
            left: 20%;
            animation-delay: 4s;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
            }

            .auth-left {
                order: 1;
                padding: 15px;
                min-height: 60vh;
                display: flex;
                align-items: flex-start;
                padding-top: 30px;
            }

            .auth-right {
                order: 2;
                min-height: 300px;
                padding: 30px 20px;
            }

            .right-content h2 {
                font-size: 32px;
            }

            .right-content .subtitle {
                font-size: 18px;
            }

            .right-content p {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-form-container">
                <div class="logo-section">
                    <a href="#" class="logo">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Student Organizer</span>
                    </a>
                    <p class="logo-tagline">Organize your academic journey</p>
                </div>

                <div class="auth-header">
                    <h1><?php echo $mode === 'login' ? 'Login' : 'Sign Up'; ?></h1>
                    <p><?php echo $mode === 'login' ? 'Enter your account details' : 'Create your account to get started'; ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?php if ($mode === 'register'): ?>
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-input" placeholder="Enter your full name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-input" placeholder="Enter your username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>

                    <?php if ($mode === 'register'): ?>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" placeholder="Enter your email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="password-toggle">
                            <input type="password" name="password" class="form-input" placeholder="Enter your password" required id="password">
                            <button type="button" class="password-toggle-btn" onclick="togglePassword('password')">
                                <i class="fas fa-eye" id="password-eye"></i>
                            </button>
                        </div>
                    </div>

                    <?php if ($mode === 'register'): ?>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <div class="password-toggle">
                                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm your password" required id="confirm_password">
                                <button type="button" class="password-toggle-btn" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye" id="confirm_password-eye"></i>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="forgot-password">
                            <a href="forgot_password.php">Forgot Password?</a>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="auth-btn">
                        <?php echo $mode === 'login' ? 'Login' : 'Sign Up'; ?>
                    </button>
                </form>

                <div class="switch-mode">
                    <?php if ($mode === 'login'): ?>
                        Don't have an account? <a href="?mode=register">Sign Up</a>
                    <?php else: ?>
                        Already have an account? <a href="?mode=login">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <div class="right-content">
                <h2>Welcome to</h2>
                <div class="subtitle">Student Routine Organizer</div>
                <p>Track your journey, organize your life, and achieve your academic goals.</p>

                <div class="floating-elements">
                    <div class="floating-element"></div>
                    <div class="floating-element"></div>
                    <div class="floating-element"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const eye = document.getElementById(inputId + '-eye');

            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.remove('fa-eye');
                eye.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.remove('fa-eye-slash');
                eye.classList.add('fa-eye');
            }
        }

        // Auto-focus first input
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.querySelector('input');
            if (firstInput) {
                firstInput.focus();
            }

            // Password confirmation validation
            const password = document.querySelector('input[name="password"]');
            const confirmPassword = document.querySelector('input[name="confirm_password"]');

            if (confirmPassword) {
                confirmPassword.addEventListener('input', function() {
                    if (password.value !== this.value) {
                        this.style.borderColor = '#EF4444';
                    } else {
                        this.style.borderColor = '#10B981';
                    }
                });
            }

            // Username validation
            const username = document.querySelector('input[name="username"]');
            if (username) {
                username.addEventListener('input', function() {
                    if (this.value.length < 3) {
                        this.style.borderColor = '#EF4444';
                    } else {
                        this.style.borderColor = '#10B981';
                    }
                });
            }
        });
    </script>
</body>

</html>