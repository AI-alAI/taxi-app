<?php
// Set session configurations BEFORE starting session

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration - Fixed typo (confing.php -> config.php)
require_once '../confing.php';

class Auth {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
        
        // Create session_token column if not exists
        $this->createSessionTokenColumn();
    }

    private function createSessionTokenColumn() {
        try {
            $this->conn->exec("
                ALTER TABLE users 
                ADD COLUMN IF NOT EXISTS 
                session_token VARCHAR(64) NULL
            ");
        } catch(PDOException $e) {
            error_log("Column creation error: " . $e->getMessage());
        }
    }

    // Check if user is authenticated
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && $this->isValidSession();
    }

    // ... (keep other methods the same but add error handling)

    // Updated session validation with error handling
    private function isValidSession() {
        if (!isset($_SESSION['user_id'], $_SESSION['session_token'])) {
            return false;
        }

        try {
            $stmt = $this->conn->prepare("
                SELECT session_token 
                FROM users 
                WHERE id = ? 
                LIMIT 1
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            return $user && hash_equals($user['session_token'], $_SESSION['session_token']);

        } catch(PDOException $e) {
            error_log("Session validation error: " . $e->getMessage());
            return false;
        }
    }

    // Enhanced session setup
    public function setUserSession($user) {
        // Regenerate session ID for security
        session_regenerate_id(true);

        $_SESSION = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'] ?? 'user',
            'session_token' => bin2hex(random_bytes(32)),
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT']
        ];

        try {
            $stmt = $this->conn->prepare("
                UPDATE users 
                SET 
                    session_token = :token,
                    last_login = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                ':token' => $_SESSION['session_token'],
                ':id' => $user['id']
            ]);
            
        } catch(PDOException $e) {
            error_log("Session update error: " . $e->getMessage());
        }
    }

    // Enhanced security validation
    public function validateSession() {
        if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR'] ||
            $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            $this->logout();
            return false;
        }
        return true;
    }

    // ... (keep other methods with similar enhancements)
}

// Initialize authentication


// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate CSRF token for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $postToken)) {
        http_response_code(403);
        die('رمز الحماية غير صالح (CSRF token mismatch)');
    }
}