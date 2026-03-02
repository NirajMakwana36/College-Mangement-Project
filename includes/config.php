<?php
/**
 * College Management System - Configuration
 */

// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3307);
define('DB_NAME', 'college_ms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'College Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/CMS');
define('ADMIN_URL', BASE_URL . '/admin');
define('STUDENT_URL', BASE_URL . '/student');
define('TEACHER_URL', BASE_URL . '/teacher');
define('PUBLIC_URL', BASE_URL . '/public');

// File paths
define('ROOT_PATH', dirname(__DIR__) . '/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');
define('UPLOADS_URL', BASE_URL . '/uploads');

// Upload directories
define('UPLOAD_PHOTOS', UPLOADS_PATH . 'photos/');
define('UPLOAD_ASSIGNMENTS', UPLOADS_PATH . 'assignments/');
define('UPLOAD_SUBMISSIONS', UPLOADS_PATH . 'submissions/');
define('UPLOAD_MATERIALS', UPLOADS_PATH . 'materials/');
define('UPLOAD_NOTICES', UPLOADS_PATH . 'notices/');
define('UPLOAD_DOCUMENTS', UPLOADS_PATH . 'documents/');

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('SESSION_NAME', 'CMS_SESSION');

// Security
define('CSRF_TOKEN_NAME', 'cms_csrf_token');

// File upload limits
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation']);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
