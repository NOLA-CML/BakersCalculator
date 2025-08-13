<?php
// Authentication system for recipe editing

class RecipeAuth {
    private $db;
    private $sessionTimeout = 3600; // 1 hour in seconds
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Authenticate user with password
     */
    public function authenticateEditor($password) {
        try {
            $stmt = $this->db->prepare("SELECT setting_value FROM admin_config WHERE setting_name = 'edit_password_hash'");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                // No password set, use default
                $storedHash = '$2y$12$Tc2i4sDsn0dPYa8Ob5UjEucAVVCR5kXVIUorTTcsq42gJwe.k7CaW'; // "admin123"
            } else {
                $storedHash = $result['setting_value'];
            }
            
            if (password_verify($password, $storedHash)) {
                $_SESSION['can_edit'] = true;
                $_SESSION['edit_login_time'] = time();
                $_SESSION['edit_last_activity'] = time();
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if user has edit permission and session is valid
     */
    public function checkEditPermission() {
        if (!isset($_SESSION['can_edit']) || !$_SESSION['can_edit']) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['edit_last_activity'])) {
            if (time() - $_SESSION['edit_last_activity'] > $this->sessionTimeout) {
                $this->logoutEditor();
                return false;
            }
            
            // Update last activity
            $_SESSION['edit_last_activity'] = time();
        }
        
        return true;
    }
    
    /**
     * Logout editor and clear session
     */
    public function logoutEditor() {
        unset($_SESSION['can_edit']);
        unset($_SESSION['edit_login_time']);
        unset($_SESSION['edit_last_activity']);
    }
    
    /**
     * Get current editor identifier
     */
    public function getEditorId() {
        if (!$this->checkEditPermission()) {
            return null;
        }
        
        // For now, use session ID as editor identifier
        // In future, could be expanded to proper user system
        return 'editor_' . substr(session_id(), 0, 8);
    }
    
    /**
     * Update admin password
     */
    public function updatePassword($newPassword) {
        if (!$this->checkEditPermission()) {
            throw new Exception('Unauthorized');
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        try {
            $stmt = $this->db->prepare("INSERT INTO admin_config (setting_name, setting_value) VALUES ('edit_password_hash', ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
            $stmt->execute([$hashedPassword, $hashedPassword]);
            return true;
        } catch (Exception $e) {
            error_log("Password update error: " . $e->getMessage());
            throw new Exception('Failed to update password');
        }
    }
    
    /**
     * Check if using default password
     */
    public function isUsingDefaultPassword() {
        try {
            $stmt = $this->db->prepare("SELECT setting_value FROM admin_config WHERE setting_name = 'edit_password_hash'");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                return true; // No password set, using default
            }
            
            // Check if it's the default hash
            $defaultHash = '$2y$12$Tc2i4sDsn0dPYa8Ob5UjEucAVVCR5kXVIUorTTcsq42gJwe.k7CaW';
            return $result['setting_value'] === $defaultHash;
        } catch (Exception $e) {
            error_log("Default password check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get time remaining in session (in minutes)
     */
    public function getSessionTimeRemaining() {
        if (!$this->checkEditPermission()) {
            return 0;
        }
        
        $timeElapsed = time() - $_SESSION['edit_last_activity'];
        $timeRemaining = $this->sessionTimeout - $timeElapsed;
        
        return max(0, round($timeRemaining / 60));
    }
    
    /**
     * Require edit permission or redirect/show error
     */
    public function requireEditPermission($redirectUrl = null) {
        if (!$this->checkEditPermission()) {
            if ($redirectUrl) {
                header("Location: $redirectUrl?auth_required=1");
                exit;
            } else {
                http_response_code(403);
                die('Edit permission required. Please log in with the admin password.');
            }
        }
    }
    
    /**
     * Generate login form HTML
     */
    public function renderLoginForm($returnUrl = '') {
        $error = isset($_GET['auth_error']) ? 'Invalid password. Please try again.' : '';
        $required = isset($_GET['auth_required']) ? 'Authentication required to edit recipes.' : '';
        
        return '
        <div class="auth-modal" id="authModal" style="display: block;">
            <div class="auth-modal-content">
                <h3>🔐 Admin Login</h3>
                <p>Enter the admin password to edit recipes:</p>
                
                ' . ($error ? '<div class="error">' . htmlspecialchars($error) . '</div>' : '') . '
                ' . ($required ? '<div class="info">' . htmlspecialchars($required) . '</div>' : '') . '
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="return_url" value="' . htmlspecialchars($returnUrl) . '">
                    <input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">
                    
                    <div class="form-group">
                        <label for="admin_password">Password:</label>
                        <input type="password" name="admin_password" id="admin_password" required>
                    </div>
                    
                    <button type="submit">Login</button>
                    <button type="button" onclick="window.location.href=\'index.php\'">Cancel</button>
                </form>
                
                <p style="font-size: 0.9em; color: #666; margin-top: 20px;">
                    Default password: <code>admin123</code><br>
                    <strong>Please change this after first login!</strong>
                </p>
            </div>
        </div>';
    }
    
    /**
     * Handle login form submission
     */
    public function handleLoginForm() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
            // CSRF check
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
                return false;
            }
            
            $password = $_POST['admin_password'] ?? '';
            $returnUrl = $_POST['return_url'] ?? '';
            
            if ($this->authenticateEditor($password)) {
                // Successful login
                if ($returnUrl) {
                    header("Location: $returnUrl");
                } else {
                    header("Location: " . $_SERVER['PHP_SELF']);
                }
                exit;
            } else {
                // Failed login
                $redirectUrl = $_SERVER['PHP_SELF'] . '?auth_error=1';
                if ($returnUrl) {
                    $redirectUrl .= '&return_url=' . urlencode($returnUrl);
                }
                header("Location: $redirectUrl");
                exit;
            }
        }
    }
}