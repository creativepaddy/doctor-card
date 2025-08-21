<?php
/**
 * Authentication and Session Management System
 * Enhanced security with mysqli
 */

require_once __DIR__ . '/config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        initSecureSession();
    }
    
    /**
     * Authenticate user login
     */
    public function login($username, $password) {
        // Rate limiting check
        if (!Security::checkRateLimit('login_' . $_SERVER['REMOTE_ADDR'], MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME)) {
            throw new Exception('Too many failed login attempts. Please try again later.');
        }
        
        // Validate input
        $username = Security::sanitizeInput($username);
        $password = trim($password);
        
        if (empty($username) || empty($password)) {
            throw new Exception('Username and password are required');
        }
        
        // Get user from database
        $stmt = $this->db->executeQuery(
            "SELECT id, username, password, email, full_name, role, is_active, failed_attempts, locked_until 
             FROM admin_users WHERE username = ?",
            's',
            [$username]
        );
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user) {
            Logger::log('LOGIN_FAILED', 'admin_users', null, null, ['username' => $username, 'reason' => 'User not found']);
            throw new Exception('Invalid username or password');
        }
        
        // Check if user is active
        if (!$user['is_active']) {
            Logger::log('LOGIN_FAILED', 'admin_users', $user['id'], null, ['reason' => 'Account disabled']);
            throw new Exception('Account is disabled');
        }
        
        // Check if user is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            throw new Exception("Account is locked. Try again in {$remaining} minutes.");
        }
        
        // Verify password
        if (!Security::verifyPassword($password, $user['password'])) {
            $this->handleFailedLogin($user['id']);
            Logger::log('LOGIN_FAILED', 'admin_users', $user['id'], null, ['reason' => 'Invalid password']);
            throw new Exception('Invalid username or password');
        }
        
        // Reset failed attempts on successful login
        $this->resetFailedAttempts($user['id']);
        
        // Create session
        $this->createSession($user);
        
        // Update last login
        $this->updateLastLogin($user['id']);
        
        Logger::log('LOGIN_SUCCESS', 'admin_users', $user['id']);
        
        return $user;
    }
    
    /**
     * Handle failed login attempt
     */
    private function handleFailedLogin($user_id) {
        $this->db->executeQuery(
            "UPDATE admin_users SET failed_attempts = failed_attempts + 1 WHERE id = ?",
            'i',
            [$user_id]
        );
        
        // Lock account after max attempts
        $stmt = $this->db->executeQuery(
            "SELECT failed_attempts FROM admin_users WHERE id = ?",
            'i',
            [$user_id]
        );
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['failed_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $lock_until = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
            $this->db->executeQuery(
                "UPDATE admin_users SET locked_until = ? WHERE id = ?",
                'si',
                [$lock_until, $user_id]
            );
        }
    }
    
    /**
     * Reset failed login attempts
     */
    private function resetFailedAttempts($user_id) {
        $this->db->executeQuery(
            "UPDATE admin_users SET failed_attempts = 0, locked_until = NULL WHERE id = ?",
            'i',
            [$user_id]
        );
    }
    
    /**
     * Create user session
     */
    private function createSession($user) {
        session_regenerate_id(true);
        
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['admin_name'] = $user['full_name'];
        $_SESSION['admin_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Store session in database
        $session_data = json_encode([
            'user_id' => $user['id'],
            'login_time' => $_SESSION['login_time'],
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT']
        ]);
        
        $this->db->executeQuery(
            "INSERT INTO sessions (id, user_id, ip_address, user_agent, payload, created_at) 
             VALUES (?, ?, ?, ?, ?, NOW()) 
             ON DUPLICATE KEY UPDATE 
             user_id = ?, payload = ?, last_activity = NOW()",
            'sisssis',
            [
                session_id(),
                $user['id'],
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT'],
                $session_data,
                $user['id'],
                $session_data
            ]
        );
    }
    
    /**
     * Update last login time
     */
    private function updateLastLogin($user_id) {
        $this->db->executeQuery(
            "UPDATE admin_users SET last_login = NOW() WHERE id = ?",
            'i',
            [$user_id]
        );
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['login_time'])) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Check user permissions
     */
    public function hasPermission($permission) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $role = $_SESSION['admin_role'];
        
        $permissions = [
            'super_admin' => ['all'],
            'admin' => ['manage_doctors', 'manage_content', 'view_reports'],
            'editor' => ['manage_content']
        ];
        
        return isset($permissions[$role]) && 
               (in_array('all', $permissions[$role]) || in_array($permission, $permissions[$role]));
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['admin_id'])) {
            Logger::log('LOGOUT', 'admin_users', $_SESSION['admin_id']);
            
            // Remove session from database
            $this->db->executeQuery(
                "DELETE FROM sessions WHERE id = ?",
                's',
                [session_id()]
            );
        }
        
        // Clear session data
        session_unset();
        session_destroy();
        
        // Start new session
        initSecureSession();
    }
    
    /**
     * Get current user info
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'email' => $_SESSION['admin_email'],
            'name' => $_SESSION['admin_name'],
            'role' => $_SESSION['admin_role']
        ];
    }
    
    /**
     * Change password
     */
    public function changePassword($current_password, $new_password, $confirm_password) {
        if (!$this->isLoggedIn()) {
            throw new Exception('Not authenticated');
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception('Passwords do not match');
        }
        
        if (strlen($new_password) < 8) {
            throw new Exception('Password must be at least 8 characters long');
        }
        
        // Verify current password
        $stmt = $this->db->executeQuery(
            "SELECT password FROM admin_users WHERE id = ?",
            'i',
            [$_SESSION['admin_id']]
        );
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!Security::verifyPassword($current_password, $user['password'])) {
            throw new Exception('Current password is incorrect');
        }
        
        // Update password
        $hashed_password = Security::hashPassword($new_password);
        
        $this->db->executeQuery(
            "UPDATE admin_users SET password = ?, updated_at = NOW() WHERE id = ?",
            'si',
            [$hashed_password, $_SESSION['admin_id']]
        );
        
        Logger::log('PASSWORD_CHANGED', 'admin_users', $_SESSION['admin_id']);
    }
    
    /**
     * Clean expired sessions
     */
    public function cleanExpiredSessions() {
        $expiry_time = date('Y-m-d H:i:s', time() - SESSION_LIFETIME);
        $this->db->executeQuery(
            "DELETE FROM sessions WHERE last_activity < ?",
            's',
            [$expiry_time]
        );
    }
}

/**
 * Authentication middleware function
 */
function requireAuth() {
    $auth = new Auth();
    if (!$auth->isLoggedIn()) {
        if (isAjaxRequest()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            exit;
        } else {
            header('Location: login.php');
            exit;
        }
    }
    return $auth;
}

/**
 * Permission middleware function
 */
function requirePermission($permission) {
    $auth = requireAuth();
    if (!$auth->hasPermission($permission)) {
        if (isAjaxRequest()) {
            http_response_code(403);
            echo json_encode(['error' => 'Permission denied']);
            exit;
        } else {
            header('Location: dashboard.php?error=permission_denied');
            exit;
        }
    }
    return $auth;
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Check CSRF token for forms
 */
function checkCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!Security::verifyCSRFToken($token)) {
            if (isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['error' => 'Invalid CSRF token']);
                exit;
            } else {
                die('Invalid CSRF token');
            }
        }
    }
}

/**
 * Generate CSRF token HTML input
 */
function csrfTokenInput() {
    $token = Security::generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get CSRF token value
 */
function csrfToken() {
    return Security::generateCSRFToken();
}

?>
