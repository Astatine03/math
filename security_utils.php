<?php
/**
 * Security utilities for database export/import operations
 * Provides validation, sanitization, and security measures
 */

session_start();

class SecurityUtils {
    
    /**
     * Validate JSON data structure for imports
     */
    public static function validateImportData($data) {
        if (!is_array($data)) {
            return ['valid' => false, 'error' => 'Invalid data format'];
        }
        
        // Check required fields
        $required_fields = ['export_version', 'export_date', 'username', 'user_data'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                return ['valid' => false, 'error' => "Missing required field: $field"];
            }
        }
        
        // Validate export version
        if ($data['export_version'] !== '1.0') {
            return ['valid' => false, 'error' => 'Unsupported export version'];
        }
        
        // Validate username format
        if (!self::validateUsername($data['username'])) {
            return ['valid' => false, 'error' => 'Invalid username format'];
        }
        
        // Validate user data structure
        $user_data = $data['user_data'];

        // Support both legacy (total_score) and new (total_scores) field names
        if (!isset($user_data['total_scores']) && !isset($user_data['total_score'])) {
            return ['valid' => false, 'error' => "Missing user field: total_scores or total_score"];
        }

        $required_user_fields = ['total_correct', 'total_wrong', 'rank_score', 'avatar_seed'];
        foreach ($required_user_fields as $field) {
            if (!isset($user_data[$field])) {
                return ['valid' => false, 'error' => "Missing user field: $field"];
            }
        }
        
        // Validate numeric fields
        $numeric_fields = ['total_correct', 'total_wrong', 'rank_score'];
        if (isset($user_data['total_scores'])) {
            $numeric_fields[] = 'total_scores';
        }
        if (isset($user_data['total_score'])) {
            $numeric_fields[] = 'total_score';
        }
        foreach ($numeric_fields as $field) {
            if (!is_numeric($user_data[$field]) || $user_data[$field] < 0) {
                return ['valid' => false, 'error' => "Invalid numeric value for $field"];
            }
        }
        
        // Validate avatar seed
        if (!self::validateAvatarSeed($user_data['avatar_seed'])) {
            return ['valid' => false, 'error' => 'Invalid avatar seed'];
        }
        
        // Validate recent_matches format
        if (isset($user_data['recent_matches'])) {
            if (!is_string($user_data['recent_matches'])) {
                return ['valid' => false, 'error' => 'Invalid recent_matches format'];
            }
            
            // Try to parse recent_matches JSON
            $recent_matches = json_decode($user_data['recent_matches'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['valid' => false, 'error' => 'Invalid recent_matches JSON'];
            }
        }
        
        // Validate PvP matches if present
        if (isset($data['pvp_matches']) && is_array($data['pvp_matches'])) {
            foreach ($data['pvp_matches'] as $match) {
                if (!self::validateMatchData($match)) {
                    return ['valid' => false, 'error' => 'Invalid match data'];
                }
            }
        }
        
        return ['valid' => true, 'data' => $data];
    }
    
    /**
     * Validate username format
     */
    public static function validateUsername($username) {
        // Username validation: 3-50 characters, alphanumeric and underscores only
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
    }
    
    /**
     * Validate avatar seed
     */
    public static function validateAvatarSeed($seed) {
        // Avatar seed validation: 1-100 characters, alphanumeric and common symbols
        return preg_match('/^[a-zA-Z0-9\-_\.]{1,100}$/', $seed);
    }
    
    /**
     * Validate match data structure
     */
    public static function validateMatchData($match) {
        $required_fields = ['match_id', 'player1', 'player2', 'player1_score', 'player2_score', 'status', 'created_at'];
        
        foreach ($required_fields as $field) {
            if (!isset($match[$field])) {
                return false;
            }
        }
        
        // Validate match_id format
        if (!preg_match('/^[a-zA-Z0-9\-_]{10,50}$/', $match['match_id'])) {
            return false;
        }
        
        // Validate player names
        if (!self::validateUsername($match['player1']) || !self::validateUsername($match['player2'])) {
            return false;
        }
        
        // Validate scores
        if (!is_numeric($match['player1_score']) || !is_numeric($match['player2_score'])) {
            return false;
        }
        
        // Validate status
        $valid_statuses = ['ongoing', 'completed'];
        if (!in_array($match['status'], $valid_statuses)) {
            return false;
        }
        
        // Validate created_at format (YYYY-MM-DD HH:MM:SS)
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $match['created_at'])) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Sanitize user input
     */
    public static function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate file upload for imports
     */
    public static function validateUploadFile($file) {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'File upload error'];
        }
        
        // Check file size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            return ['valid' => false, 'error' => 'File too large (max 5MB)'];
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if ($mime_type !== 'application/json' && $mime_type !== 'text/plain') {
            return ['valid' => false, 'error' => 'Invalid file type (must be JSON)'];
        }
        
        // Check file extension
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($extension) !== 'json') {
            return ['valid' => false, 'error' => 'Invalid file extension (must be .json)'];
        }
        
        return ['valid' => true, 'file' => $file];
    }
    
    /**
     * Rate limiting for operations
     */
    public static function checkRateLimit($operation, $max_attempts = 5, $time_window = 300) {
        $key = "rate_limit_{$operation}_" . session_id();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'first_attempt' => time()];
        }
        
        $session = &$_SESSION[$key];
        $current_time = time();
        
        // Reset counter if time window has passed
        if ($current_time - $session['first_attempt'] > $time_window) {
            $session['count'] = 0;
            $session['first_attempt'] = $current_time;
        }
        
        // Check if limit exceeded
        if ($session['count'] >= $max_attempts) {
            return ['allowed' => false, 'remaining_time' => $time_window - ($current_time - $session['first_attempt'])];
        }
        
        $session['count']++;
        return ['allowed' => true];
    }
    
    /**
     * Log security events
     */
    public static function logSecurityEvent($event, $details = []) {
        $log_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'user' => $_SESSION['username'] ?? 'anonymous',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'details' => $details
        ];
        
        // Log to file
        $log_file = 'security.log';
        $log_entry = json_encode($log_data) . PHP_EOL;
        
        // Ensure log directory exists
        $log_dir = dirname($log_file);
        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
        
        // Also log to error log for critical events
        if (in_array($event, ['import_failed', 'export_failed', 'unauthorized_access'])) {
            error_log("Security Event: $event - " . json_encode($details));
        }
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate admin privileges
     */
    public static function isAdmin() {
        // For now, allow all logged-in users
        // In a real system, check for admin role
        return isset($_SESSION['username']);
    }
    
    /**
     * Backup validation before restore
     */
    public static function validateBackupForRestore($backup_file) {
        if (!file_exists($backup_file)) {
            return ['valid' => false, 'error' => 'Backup file not found'];
        }
        
        // Check file size
        $size = filesize($backup_file);
        if ($size === 0) {
            return ['valid' => false, 'error' => 'Backup file is empty'];
        }
        
        // Check file age (max 30 days old)
        $age = time() - filemtime($backup_file);
        if ($age > 30 * 24 * 60 * 60) { // 30 days
            return ['valid' => false, 'error' => 'Backup file is too old (max 30 days)'];
        }
        
        // Validate JSON structure
        $content = file_get_contents($backup_file);
        $data = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['valid' => false, 'error' => 'Invalid backup file format'];
        }
        
        return ['valid' => true, 'data' => $data];
    }
    
    /**
     * Database integrity check
     */
    public static function checkDatabaseIntegrity($conn) {
        $issues = [];
        
        // Check if tables exist
        $tables = ['userr', 'pvp_match', 'pvp_queues'];
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result->num_rows === 0) {
                $issues[] = "Table '$table' missing";
            }
        }
        
        // Check for orphaned matches (players not in userr table)
        $result = $conn->query("
            SELECT pm.match_id, pm.player1, pm.player2 
            FROM pvp_match pm 
            LEFT JOIN userr u1 ON pm.player1 = u1.username 
            LEFT JOIN userr u2 ON pm.player2 = u2.username 
            WHERE u1.username IS NULL OR u2.username IS NULL
        ");
        
        if ($result->num_rows > 0) {
            $issues[] = "Found {$result->num_rows} matches with orphaned players";
        }
        
        // Check for duplicate usernames
        $result = $conn->query("
            SELECT username, COUNT(*) as count 
            FROM userr 
            GROUP BY username 
            HAVING count > 1
        ");
        
        if ($result->num_rows > 0) {
            $issues[] = "Found duplicate usernames";
        }
        
        return [
            'integrity_ok' => empty($issues),
            'issues' => $issues,
            'total_issues' => count($issues)
        ];
    }
    
    /**
     * Clean old backup files
     */
    public static function cleanOldBackups($directory = 'backups', $max_age_days = 7) {
        if (!file_exists($directory)) {
            return ['success' => true, 'deleted' => 0];
        }
        
        $deleted = 0;
        $max_age = $max_age_days * 24 * 60 * 60;
        $current_time = time();
        
        $files = glob("$directory/*.json");
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $age = $current_time - filemtime($file);
                if ($age > $max_age) {
                    if (unlink($file)) {
                        $deleted++;
                    }
                }
            }
        }
        
        return ['success' => true, 'deleted' => $deleted];
    }
    
    /**
     * Validate export permissions
     */
    public static function canExportData($username) {
        // Check if user is trying to export their own data
        if (!isset($_SESSION['username'])) {
            return ['allowed' => false, 'error' => 'Not logged in'];
        }
        
        // For now, allow users to export their own data
        // In a real system, check admin privileges for exporting all data
        if ($_SESSION['username'] !== $username && !self::isAdmin()) {
            return ['allowed' => false, 'error' => 'Unauthorized access'];
        }
        
        return ['allowed' => true];
    }
}

// Utility functions for common security tasks

/**
 * Get client IP address
 */
function getClientIP() {
    $ip = $_SERVER['REMOTE_ADDR'];
    
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }
    
    return $ip;
}

/**
 * Generate secure random string
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Hash sensitive data
 */
function hashSensitiveData($data) {
    return hash('sha256', $data . SALT);
}

/**
 * Validate date format
 */
function validateDateFormat($date, $format = 'Y-m-d H:i:s') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Define salt for hashing (should be in config)
if (!defined('SALT')) {
    define('SALT', 'alamath_security_salt_' . date('Y'));
}

?>