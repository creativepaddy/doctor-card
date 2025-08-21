<?php
/**
 * Database Configuration File with Enhanced Security
 * Uses mysqli instead of PDO as requested
 * Includes security configurations and error handling
 */

// Prevent direct access
if (!defined('SECURE_ACCESS')) {
    die('Direct access not allowed');
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'doctor_card');
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_URL', 'http://localhost/doctor-card/');
define('SITE_NAME', 'Digital Doctor Cards');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', SITE_URL . 'uploads/');

// Security configuration
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('SESSION_LIFETIME', 7200); // 2 hours
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour

// Allowed file types for uploads
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'txt']);
define('ALLOWED_FILE_TYPES', array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOCUMENT_TYPES));

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

/**
 * Enhanced Database Connection Class using mysqli
 */
class Database {
    private static $instance = null;
    private $connection = null;
    private $host;
    private $username;
    private $password;
    private $database;
    
    private function __construct() {
        $this->host = DB_HOST;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->database = DB_NAME;
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect() {
        try {
            // Enable mysqli error reporting
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            
            $this->connection = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->database
            );
            
            // Set charset to prevent SQL injection via charset confusion
            $this->connection->set_charset(DB_CHARSET);
            
            // Set SQL mode for strict validation
            $this->connection->query("SET sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
            
        } catch (mysqli_sql_exception $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    
    public function getConnection() {
        // Check if connection is still alive
        if (!$this->connection || !$this->connection->ping()) {
            $this->connect();
        }
        return $this->connection;
    }
    
    /**
     * Secure prepared statement execution
     */
    public function executeQuery($query, $types = '', $params = []) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        if (!empty($params) && !empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $result = $stmt->execute();
        
        if (!$result) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        return $stmt;
    }
    
    /**
     * Get last inserted ID
     */
    public function getLastInsertId() {
        return $this->getConnection()->insert_id;
    }
    
    /**
     * Get affected rows
     */
    public function getAffectedRows() {
        return $this->getConnection()->affected_rows;
    }
    
    /**
     * Escape string for security
     */
    public function escapeString($string) {
        return $this->getConnection()->real_escape_string($string);
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->getConnection()->autocommit(false);
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $this->getConnection()->commit();
        $this->getConnection()->autocommit(true);
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->getConnection()->rollback();
        $this->getConnection()->autocommit(true);
    }
    
    public function __destruct() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}

/**
 * Security Helper Functions
 */
class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token']) || 
            !isset($_SESSION['csrf_token_time']) || 
            (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_LIFETIME) {
            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        if ((time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_LIFETIME) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Sanitize input data
     */
    public static function sanitizeInput($data, $type = 'string') {
        if (is_array($data)) {
            return array_map(function($item) use ($type) {
                return self::sanitizeInput($item, $type);
            }, $data);
        }
        
        // Remove null bytes
        $data = str_replace(chr(0), '', $data);
        
        switch ($type) {
            case 'string':
                return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
            case 'email':
                return filter_var(trim($data), FILTER_SANITIZE_EMAIL);
            case 'url':
                return filter_var(trim($data), FILTER_SANITIZE_URL);
            case 'int':
                return (int) $data;
            case 'float':
                return (float) $data;
            case 'html':
                // Allow safe HTML tags
                $allowed_tags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
                return trim(strip_tags($data, $allowed_tags));
            default:
                return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
        }
    }
    
    /**
     * Validate input data
     */
    public static function validateInput($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = isset($data[$field]) ? $data[$field] : null;
            
            // Required check
            if (isset($rule['required']) && $rule['required'] && empty($value)) {
                $errors[$field] = ucfirst($field) . ' is required';
                continue;
            }
            
            // Skip validation if field is empty and not required
            if (empty($value)) continue;
            
            // Length validation
            if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[$field] = ucfirst($field) . ' must be at least ' . $rule['min_length'] . ' characters';
            }
            
            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = ucfirst($field) . ' must not exceed ' . $rule['max_length'] . ' characters';
            }
            
            // Type validation
            if (isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = 'Invalid email format';
                        }
                        break;
                    case 'url':
                        if (!filter_var($value, FILTER_VALIDATE_URL)) {
                            $errors[$field] = 'Invalid URL format';
                        }
                        break;
                    case 'phone':
                        if (!preg_match('/^[0-9+\-\s\(\)]{7,20}$/', $value)) {
                            $errors[$field] = 'Invalid phone number format';
                        }
                        break;
                    case 'slug':
                        if (!preg_match('/^[a-z0-9\-]+$/', $value)) {
                            $errors[$field] = 'Invalid slug format (only lowercase letters, numbers, and hyphens)';
                        }
                        break;
                }
            }
            
            // Pattern validation
            if (isset($rule['pattern']) && !preg_match($rule['pattern'], $value)) {
                $errors[$field] = isset($rule['pattern_message']) ? $rule['pattern_message'] : 'Invalid format';
            }
        }
        
        return $errors;
    }
    
    /**
     * Generate secure random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Hash password securely
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Rate limiting check
     */
    public static function checkRateLimit($key, $max_attempts = 10, $time_window = 3600) {
        if (!isset($_SESSION['rate_limit'])) {
            $_SESSION['rate_limit'] = [];
        }
        
        $current_time = time();
        $rate_limit = &$_SESSION['rate_limit'];
        
        if (!isset($rate_limit[$key])) {
            $rate_limit[$key] = ['count' => 1, 'time' => $current_time];
            return true;
        }
        
        // Reset counter if time window has passed
        if (($current_time - $rate_limit[$key]['time']) > $time_window) {
            $rate_limit[$key] = ['count' => 1, 'time' => $current_time];
            return true;
        }
        
        // Increment counter
        $rate_limit[$key]['count']++;
        
        return $rate_limit[$key]['count'] <= $max_attempts;
    }
}

/**
 * File Upload Helper
 */
class FileUpload {
    
    /**
     * Secure file upload
     */
    public static function uploadFile($file, $folder = '', $allowed_types = null) {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload error: ' . self::getUploadError($file['error']));
        }
        
        if ($allowed_types === null) {
            $allowed_types = ALLOWED_FILE_TYPES;
        }
        
        // Check file size
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds maximum allowed size of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB');
        }
        
        // Get file extension
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Check if file type is allowed
        if (!in_array($file_extension, $allowed_types)) {
            throw new Exception('File type not allowed. Allowed types: ' . implode(', ', $allowed_types));
        }
        
        // Verify file type by MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mime_types = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'txt' => ['text/plain']
        ];
        
        if (isset($allowed_mime_types[$file_extension]) && 
            !in_array($mime_type, $allowed_mime_types[$file_extension])) {
            throw new Exception('Invalid file type detected');
        }
        
        // Create upload directory if it doesn't exist
        $upload_dir = UPLOAD_PATH . $folder . '/';
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }
        
        // Generate unique filename
        $filename = uniqid() . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            throw new Exception('Failed to move uploaded file');
        }
        
        // Set proper permissions
        chmod($file_path, 0644);
        
        return $folder . '/' . $filename;
    }
    
    /**
     * Get upload error message
     */
    private static function getUploadError($error_code) {
        switch ($error_code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File is too large';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }
    
    /**
     * Delete file
     */
    public static function deleteFile($file_path) {
        $full_path = UPLOAD_PATH . $file_path;
        if (file_exists($full_path)) {
            return unlink($full_path);
        }
        return false;
    }
}

/**
 * Logger class for audit trail
 */
class Logger {
    
    public static function log($action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
        if (!isset($_SESSION['admin_id'])) return;
        
        $db = Database::getInstance();
        
        $query = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $_SESSION['admin_id'],
            $action,
            $table_name,
            $record_id,
            $old_values ? json_encode($old_values) : null,
            $new_values ? json_encode($new_values) : null,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ];
        
        $types = 'issiisss';
        
        try {
            $db->executeQuery($query, $types, $params);
        } catch (Exception $e) {
            error_log("Audit log failed: " . $e->getMessage());
        }
    }
}

/**
 * Helper Functions
 */

/**
 * Generate URL slug
 */
function generateSlug($text) {
    // Replace non-alphanumeric characters with hyphens
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    
    // Transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    
    // Remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    
    // Trim and convert to lowercase
    $text = trim($text, '-');
    $text = strtolower($text);
    
    // Remove consecutive hyphens
    $text = preg_replace('~-+~', '-', $text);
    
    if (empty($text)) {
        return 'item-' . time();
    }
    
    return $text;
}

/**
 * Get setting value from database
 */
function getSetting($key, $default = '') {
    static $settings_cache = [];
    
    if (!isset($settings_cache[$key])) {
        $db = Database::getInstance();
        $stmt = $db->executeQuery("SELECT setting_value FROM settings WHERE setting_key = ?", 's', [$key]);
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $settings_cache[$key] = $row['setting_value'];
        } else {
            $settings_cache[$key] = $default;
        }
    }
    
    return $settings_cache[$key];
}

/**
 * Update setting value
 */
function updateSetting($key, $value) {
    $db = Database::getInstance();
    $db->executeQuery(
        "INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) 
         ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()",
        'sss',
        [$key, $value, $value]
    );
}

/**
 * Format file size
 */
function formatFileSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $power = $size > 0 ? floor(log($size, 1024)) : 0;
    return number_format($size / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
}

/**
 * Get YouTube video ID from URL
 */
function getYouTubeVideoId($url) {
    $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/';
    preg_match($pattern, $url, $matches);
    return isset($matches[1]) ? $matches[1] : false;
}

/**
 * Increment view count for doctor profile
 */
function incrementViews($doctor_id) {
    // Prevent counting views from same IP within 1 hour
    $ip = $_SERVER['REMOTE_ADDR'];
    $cache_key = "view_{$doctor_id}_{$ip}";
    
    if (!isset($_SESSION[$cache_key]) || (time() - $_SESSION[$cache_key]) > 3600) {
        $db = Database::getInstance();
        $db->executeQuery("UPDATE doctors SET views = views + 1 WHERE id = ?", 'i', [$doctor_id]);
        $_SESSION[$cache_key] = time();
    }
}

// Initialize secure session
function initSecureSession() {
    // Configure session security
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Strict');
    
    session_start();
    
    // Session hijacking prevention
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > SESSION_LIFETIME) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// Define secure access constant for included files
define('SECURE_ACCESS', true);
?>
