<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/confing.php';

class Auth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function loginDriver($email, $password) {
        try {
            $stmt = $this->conn->prepare("SELECT u.id, u.password, u.fullname, d.id as driver_id 
                                        FROM users u
                                        JOIN drivers d ON u.id = d.user_id
                                        WHERE u.email = ? AND u.role = 'driver'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($password, $user['password'])) {
                return false;
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['driver_id'] = $user['driver_id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['logged_in'] = true;
            $_SESSION['role'] = 'driver';
            
            return true;
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    public function isDriverLoggedIn() {
        return isset($_SESSION['logged_in']) && 
               $_SESSION['logged_in'] === true && 
               isset($_SESSION['role']) && 
               $_SESSION['role'] === 'driver';
    }
    
    public function logout() {
        $_SESSION = array();
        session_destroy();
    }
}

$auth = new Auth($conn);

function is_driver_logged_in() {
    global $auth;
    return $auth->isDriverLoggedIn();
}
?>