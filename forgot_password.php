<?php
session_start();
include 'config.php';

$error = '';
$success = '';
$step = $_GET['step'] ?? 'email'; // 'email' or 'reset'
$token = $_GET['token'] ?? '';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_POST) {
    if ($step === 'email') {
        // Step 1: Verify email and generate reset token
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = "Please enter your email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Check if email exists in database
            $check_sql = "SELECT user_id, username, full_name FROM users WHERE email = ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$email]);
            $user = $check_stmt->fetch();
            
            if ($user) {
                // Generate a simple reset token (in production, use more secure methods)
                $reset_token = md5($user['user_id'] . time() . 'reset_salt');
                
                // Store reset token in database with expiration (1 hour)
                $token_sql = "UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE user_id = ?";
                $token_stmt = $pdo->prepare($token_sql);
                $token_stmt->execute([$reset_token, $user['user_id']]);
                
                // Redirect to reset password step
                header("Location: forgot_password.php?step=reset&token=" . $reset_token);
                exit();
            } else {
                $error = "No account found with that email address.";
            }
        }
    } elseif ($step === 'reset') {
        // Step 2: Reset the password
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($new_password) || empty($confirm_password)) {
            $error = "Please fill in all fields.";
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            // Verify reset token
            $verify_sql = "SELECT user_id, username, full_name FROM users WHERE reset_token = ? AND reset_token_expires > NOW()";
            $verify_stmt = $pdo->prepare($verify_sql);
            $verify_stmt->execute([$token]);
            $user = $verify_stmt->fetch();
            
            if ($user) {
                // Update password and clear reset token
                $hashed_password = md5($new_password); // Note: In production, use password_hash()
                $update_sql = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?";
                $update_stmt = $pdo->prepare($update_sql);
                
                if ($update_stmt->execute([$hashed_password, $user['user_id']])) {
                    $success = "Password reset successfully! You can now log in with your new password.";
                    $password_reset_complete = true;
                    // Auto-redirect to login after 3 seconds
                    echo '<script>setTimeout(function(){ window.location.href = "login.php"; }, 3000);</script>';
                } else {
                    $error = "Error updating password. Please try again.";
                }
            } else {
                $error = "Invalid or expired reset token. Please start the password reset process again.";
            }
        }
    }
}

// If we're on reset step, verify token exists (only if password hasn't been reset yet)
if ($step === 'reset' && !empty($token) && !isset($password_reset_complete)) {
    $verify_sql = "SELECT username, full_name FROM users WHERE reset_token = ? AND reset_token_expires > NOW()";
    $verify_stmt = $pdo->prepare($verify_sql);
    $verify_stmt->execute([$token]);
    $reset_user = $verify_stmt->fetch();
    
    if (!$reset_user) {
        $error = "Invalid or expired reset link. Please start the password reset process again.";
        $step = 'email';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Student Routine Organizer</title>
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
            padding: 40px 60px;
            position: relative;
            overflow-y: auto;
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
        }
        
        .logo-section {
            margin-bottom: 24px;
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
        
        .progress-steps {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
            gap: 12px;
        }
        
        .step {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #374151;
            color: #9CA3AF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            position: relative;
            transition: all 0.3s ease;
            border: 2px solid #374151;
        }
        
        .step.active {
            background: linear-gradient(135deg, #8B5CF6 0%, #A855F7 100%);
            color: white;
            border-color: #8B5CF6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.2);
        }
        
        .step.completed {
            background: #10B981;
            color: white;
            border-color: #10B981;
        }
        
        .step-connector {
            width: 40px;
            height: 2px;
            background: #374151;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .step-connector.active {
            background: #10B981;
        }
        
        .step-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 12px;
            font-size: 12px;
            font-weight: 600;
            color: #6B7280;
        }
        
        .step-label.active {
            color: #8B5CF6;
        }
        
        .step-label.completed {
            color: #10B981;
        }
        
        .form-group {
            margin-bottom: 16px;
            width: 100%;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #F3F4F6;
            margin-bottom: 6px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #374151;
            border-radius: 8px;
            font-size: 14px;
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
            right: 12px;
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
            padding: 12px 18px;
            background: linear-gradient(135deg, #8B5CF6 0%, #A855F7 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 20px 0 16px 0;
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
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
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
        
        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            width: 100%;
        }
        
        .info-box h4 {
            color: #93C5FD;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .info-box p {
            color: #BFDBFE;
            font-size: 12px;
            line-height: 1.5;
        }
        
        .user-info {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            width: 100%;
        }
        
        .user-info h4 {
            color: #86EFAC;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .user-info p {
            color: #BBF7D0;
            font-size: 12px;
            margin: 4px 0;
            font-weight: 500;
        }
        
        .user-info strong {
            color: #A7F3D0;
            font-weight: 700;
        }
        
        .password-requirements {
            background: rgba(249, 115, 22, 0.1);
            border: 1px solid rgba(249, 115, 22, 0.3);
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            width: 100%;
        }
        
        .password-requirements h4 {
            color: #FDBA74;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .password-requirements ul {
            color: #FED7AA;
            font-size: 12px;
            margin-left: 14px;
            font-weight: 500;
        }
        
        .password-requirements li {
            margin: 4px 0;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 16px;
        }
        
        .back-to-login a {
            color: #8B5CF6;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid rgba(139, 92, 246, 0.3);
            background: rgba(139, 92, 246, 0.1);
        }
        
        .back-to-login a:hover {
            color: #A855F7;
            background: rgba(139, 92, 246, 0.2);
            border-color: rgba(139, 92, 246, 0.5);
            transform: translateY(-1px);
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
        
        .security-features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 40px;
            opacity: 0.8;
        }
        
        .security-feature {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .security-feature:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .security-feature i {
            font-size: 24px;
            margin-bottom: 12px;
            display: block;
        }
        
        .security-feature h4 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        
        .security-feature p {
            font-size: 12px;
            opacity: 0.8;
            line-height: 1.4;
        }
        
        .countdown {
            font-size: 13px;
            color: #86EFAC;
            margin-top: 8px;
            font-style: italic;
            font-weight: 600;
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
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
            }
            
            .auth-left {
                order: 1;
                padding: 20px;
                min-height: 60vh;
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
            
            .security-features {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .progress-steps {
                gap: 12px;
            }
            
            .step {
                width: 40px;
                height: 40px;
                font-size: 14px;
            }
            
            .step-connector {
                width: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-form-container">
                <div class="logo-section">
                    <a href="login.php" class="logo">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Student Organizer</span>
                    </a>
                    <p class="logo-tagline">Organize your academic journey</p>
                </div>
                
                <div class="auth-header">
                    <h1><?php echo $step === 'email' ? 'Forgot Password?' : 'Reset Password'; ?></h1>
                    <p>
                        <?php 
                        echo $step === 'email' 
                            ? 'No worries! Enter your email and we\'ll help you reset it.' 
                            : 'Enter your new password to complete the reset.'; 
                        ?>
                    </p>
                </div>
                
                <div class="progress-steps">
                    <div class="step <?php echo $step === 'email' ? 'active' : 'completed'; ?>">1</div>
                    <div class="step-connector <?php echo $step === 'reset' ? 'active' : ''; ?>"></div>
                    <div class="step <?php echo $step === 'reset' ? 'active' : ''; ?>">2</div>
                </div>
                
                <?php if($error): ?>
                    <div class="error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                        <div class="countdown">Redirecting to login in <span id="countdown">3</span> seconds...</div>
                    </div>
                <?php endif; ?>
                
                <?php if ($step === 'email'): ?>
                    <div class="info-box">
                        <h4><i class="fas fa-info-circle"></i> How it works</h4>
                        <p>Enter your registered email address below. If found in our system, you'll be able to reset your password immediately.</p>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-input" placeholder="Enter your email address" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        
                        <button type="submit" class="auth-btn">
                            <i class="fas fa-search"></i> Find My Account
                        </button>
                    </form>
                    
                <?php elseif ($step === 'reset' && (isset($reset_user) || isset($password_reset_complete))): ?>
                    <?php if (!isset($password_reset_complete)): ?>
                    <div class="user-info">
                        <h4><i class="fas fa-user-check"></i> Account Found</h4>
                        <p>Username: <strong><?php echo htmlspecialchars($reset_user['username']); ?></strong></p>
                        <p>Name: <strong><?php echo htmlspecialchars($reset_user['full_name']); ?></strong></p>
                    </div>
                    
                    <form method="POST">
                        <div class="password-requirements">
                            <h4><i class="fas fa-shield-alt"></i> Password Requirements</h4>
                            <ul>
                                <li>At least 6 characters long</li>
                                <li>Make it memorable but secure</li>
                                <li>Both password fields must match</li>
                            </ul>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <div class="password-toggle">
                                <input type="password" name="new_password" class="form-input" placeholder="Enter your new password" required id="new_password">
                                <button type="button" class="password-toggle-btn" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye" id="new_password-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <div class="password-toggle">
                                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm your new password" required id="confirm_password">
                                <button type="button" class="password-toggle-btn" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye" id="confirm_password-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <button type="submit" class="auth-btn">
                            <i class="fas fa-key"></i> Reset Password
                        </button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
                
                <div class="back-to-login">
                    <a href="login.php">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            </div>
        </div>
        
        <div class="auth-right">
        <div class="right-content">
            <h2>Reset Your</h2>
            <div class="subtitle">Student Account</div>
            <p>Secure password recovery for your Student Routine Organizer account. Your academic journey continues here.</p>
            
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
        
        // Password confirmation validation
        const newPassword = document.querySelector('input[name="new_password"]');
        const confirmPassword = document.querySelector('input[name="confirm_password"]');
        
        if (confirmPassword) {
            confirmPassword.addEventListener('input', function() {
                if (newPassword.value !== this.value) {
                    this.style.borderColor = '#EF4444';
                } else {
                    this.style.borderColor = '#10B981';
                }
            });
        }
        
        // Countdown timer for success redirect
        const countdownElement = document.getElementById('countdown');
        if (countdownElement) {
            let seconds = 3;
            const timer = setInterval(() => {
                seconds--;
                countdownElement.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(timer);
                }
            }, 1000);
        }
        
        // Auto-focus first input
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.querySelector('input');
            if (firstInput) {
                firstInput.focus();
            }
        });
    </script>
</body>
</html>