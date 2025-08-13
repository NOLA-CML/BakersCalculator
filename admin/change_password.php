<?php
require_once '../includes/bootstrap.php';

// Initialize authentication
$auth = new RecipeAuth();

// Handle login form first
$auth->handleLoginForm();

// Require authentication for this page
if (!$auth->checkEditPermission()) {
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Change Password</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 20px; background-color: #f5f5f5; }
            .auth-modal-content { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .form-group { margin-bottom: 20px; }
            label { display: block; margin-bottom: 5px; font-weight: bold; }
            input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 5px; font-size: 16px; box-sizing: border-box; }
            button { background-color: #8B4513; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px; }
            button:hover { background-color: #A0522D; }
            .error { background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .info { background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        </style>
    </head>
    <body>';
    
    echo $auth->renderLoginForm($_SERVER['REQUEST_URI']);
    
    echo '</body></html>';
    exit;
}

$message = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validate current password first
        if (!$auth->authenticateEditor($currentPassword)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } elseif ($newPassword === $currentPassword) {
            $error = 'New password must be different from current password.';
        } elseif ($newPassword === 'admin123') {
            $error = 'Please choose a password other than the default "admin123".';
        } else {
            try {
                $auth->updatePassword($newPassword);
                $message = 'Password changed successfully! You are now using a secure password.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate new token
            } catch (Exception $e) {
                $error = 'Failed to update password: ' . $e->getMessage();
                error_log("Password change error: " . $e->getMessage());
            }
        }
    }
}

$isUsingDefault = $auth->isUsingDefaultPassword();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Recipe Editor</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #8B4513;
            text-align: center;
            margin-bottom: 30px;
        }
        <?php renderNavigationCSS(); ?>
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 20px;
            }
            h1 {
                font-size: 1.5em;
            }
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        button {
            background-color: #8B4513;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin-right: 10px;
        }
        button:hover {
            background-color: #A0522D;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .warning {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }
        .auth-info {
            background-color: #e2e3e5;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .password-requirements {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #007bff;
        }
        .password-requirements ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .show-password {
            margin-top: 5px;
        }
        .show-password input[type="checkbox"] {
            width: auto;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Change Password</h1>
        
        <?php renderNavigation('change_password.php'); ?>
        
        <div class="auth-info">
            ✅ Authenticated as Editor | Session expires in <?= $auth->getSessionTimeRemaining() ?> minutes | 
            <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
        
        <?php if ($isUsingDefault): ?>
            <div class="warning">
                ⚠️ <strong>Security Warning:</strong> You are currently using the default password "admin123". 
                For security reasons, please change it to a strong, unique password immediately.
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="password-requirements">
            <h3>Password Requirements:</h3>
            <ul>
                <li>At least 6 characters long</li>
                <li>Different from your current password</li>
                <li>Should not be "admin123" (the default)</li>
                <li>Recommended: Use a mix of letters, numbers, and symbols</li>
            </ul>
        </div>
        
        <form method="POST" id="passwordForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" name="current_password" id="current_password" required>
                <div class="show-password">
                    <input type="checkbox" id="show_current" onchange="togglePassword('current_password', this)">
                    <label for="show_current">Show password</label>
                </div>
            </div>
            
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" name="new_password" id="new_password" minlength="6" required>
                <div class="show-password">
                    <input type="checkbox" id="show_new" onchange="togglePassword('new_password', this)">
                    <label for="show_new">Show password</label>
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" name="confirm_password" id="confirm_password" minlength="6" required>
                <div class="show-password">
                    <input type="checkbox" id="show_confirm" onchange="togglePassword('confirm_password', this)">
                    <label for="show_confirm">Show password</label>
                </div>
            </div>
            
            <button type="submit" onclick="return validateForm()">Change Password</button>
            <button type="button" onclick="window.location.href='edit_recipe.php'">Cancel</button>
        </form>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;">
            <p><strong>Note:</strong> After changing your password, you will remain logged in with your current session. 
            Make sure to remember your new password for future logins.</p>
        </div>
    </div>

    <script>
        function togglePassword(fieldId, checkbox) {
            const field = document.getElementById(fieldId);
            if (checkbox.checked) {
                field.type = 'text';
            } else {
                field.type = 'password';
            }
        }
        
        function validateForm() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword.length < 6) {
                alert('New password must be at least 6 characters long.');
                return false;
            }
            
            if (newPassword !== confirmPassword) {
                alert('New password and confirmation do not match.');
                return false;
            }
            
            if (newPassword === 'admin123') {
                alert('Please choose a password other than the default "admin123".');
                return false;
            }
            
            return confirm('Are you sure you want to change your password?');
        }
        
        // Add real-time password matching validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && newPassword !== confirmPassword) {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#ddd';
            }
        });
    </script>
</body>
</html>