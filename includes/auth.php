<?php
/**
 * Authentication & Session Management
 */

require_once __DIR__ . '/db.php';

class Auth {
    private $db;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
        $this->db = Database::getInstance();
        $this->checkTimeout();
    }

    /**
     * Authenticate user
     */
    public function login($username, $password) {
        $user = $this->db->selectOne(
            "SELECT * FROM users WHERE (username = :u1 OR email = :u2) AND status = 'active'",
            ['u1' => $username, 'u2' => $username]
        );

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['profile_photo'] = $user['profile_photo'];
            $_SESSION['last_activity'] = time();
            $_SESSION['logged_in'] = true;

            // Update last login
            $this->db->execute(
                "UPDATE users SET last_login = NOW() WHERE id = :id",
                ['id' => $user['id']]
            );

            // Get profile details
            $this->loadProfileData($user['id'], $user['role']);

            return ['success' => true, 'role' => $user['role']];
        }

        return ['success' => false, 'message' => 'Invalid username or password'];
    }

    /**
     * Load additional profile data based on role
     */
    private function loadProfileData($userId, $role) {
        if ($role === 'student') {
            $profile = $this->db->selectOne(
                "SELECT s.*, d.name as department_name, d.code as department_code 
                 FROM students s 
                 JOIN departments d ON s.department_id = d.id 
                 WHERE s.user_id = :uid",
                ['uid' => $userId]
            );
            if ($profile) {
                $_SESSION['student_id'] = $profile['id'];
                $_SESSION['full_name'] = $profile['first_name'] . ' ' . $profile['last_name'];
                $_SESSION['enrollment_no'] = $profile['enrollment_no'];
                $_SESSION['department_id'] = $profile['department_id'];
                $_SESSION['department_name'] = $profile['department_name'];
                $_SESSION['semester'] = $profile['semester'];
            }
        } elseif ($role === 'teacher') {
            $profile = $this->db->selectOne(
                "SELECT t.*, d.name as department_name, d.code as department_code 
                 FROM teachers t 
                 JOIN departments d ON t.department_id = d.id 
                 WHERE t.user_id = :uid",
                ['uid' => $userId]
            );
            if ($profile) {
                $_SESSION['teacher_id'] = $profile['id'];
                $_SESSION['full_name'] = $profile['first_name'] . ' ' . $profile['last_name'];
                $_SESSION['employee_id'] = $profile['employee_id'];
                $_SESSION['department_id'] = $profile['department_id'];
                $_SESSION['department_name'] = $profile['department_name'];
                $_SESSION['designation'] = $profile['designation'];
            }
        } elseif ($role === 'admin') {
            $_SESSION['full_name'] = 'Administrator';
        }
    }

    /**
     * Logout user
     */
    public function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Get current user role
     */
    public function getRole() {
        return $_SESSION['role'] ?? null;
    }

    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Check session timeout
     */
    private function checkTimeout() {
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            $this->logout();
            return;
        }
        if (isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = time();
        }
    }

    /**
     * Require authentication - redirect if not logged in
     */
    public function requireLogin($role = null) {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php?error=Please login to continue');
            exit;
        }
        if ($role && $this->getRole() !== $role) {
            header('Location: ' . BASE_URL . '/login.php?error=Unauthorized access');
            exit;
        }
    }

    /**
     * Generate CSRF token
     */
    public function generateCSRF() {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    /**
     * Validate CSRF token
     */
    public function validateCSRF($token) {
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }

    /**
     * Change password
     */
    public function changePassword($userId, $currentPass, $newPass) {
        $user = $this->db->selectOne("SELECT password FROM users WHERE id = :id", ['id' => $userId]);
        if (!$user || !password_verify($currentPass, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $this->db->execute("UPDATE users SET password = :p WHERE id = :id", ['p' => $hashed, 'id' => $userId]);
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
}

// Helper functions
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function sanitizeOutput($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

function generateUniqueId($prefix = 'ID') {
    return $prefix . date('Ymd') . strtoupper(substr(uniqid(), -5));
}

function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'd M Y h:i A') {
    return date($format, strtotime($datetime));
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y', $time);
}

function uploadFile($file, $directory, $allowedTypes = null) {
    if (!$allowedTypes) {
        $allowedTypes = array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOC_TYPES);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error occurred'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds limit (10MB)'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $directory . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }

    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

function getSettingValue($key) {
    $db = Database::getInstance();
    $result = $db->selectOne("SELECT setting_value FROM settings WHERE setting_key = :k", ['k' => $key]);
    return $result ? $result['setting_value'] : null;
}

// Initialize Auth
$auth = new Auth();
