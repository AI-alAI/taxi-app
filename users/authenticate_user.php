<?php
session_start();

// 1. Database connection
$host = 'localhost';
$dbname = 'pfe_test'; // Your database name from the screenshot
$username = 'root';   // Default XAMPP/WAMP username
$password_db = 'nali2006mn';    // Default XAMPP/WAMP password (usually empty)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// 2. Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // 3. Find the user by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 4. Verify user and password
    if ($user && password_verify($password, $user['password'])) {
        
        // Check if account is active
        if ($user['status'] !== 'active') {
            header("Location: login.php?error=" . urlencode("حسابك غير مفعل"));
            exit();
        }

        // Login successful - save session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];

        header("Location: dashboard.php");
        exit();

    } else {
        // Wrong email or password
        header("Location: login.php?error=" . urlencode("البريد الإلكتروني أو كلمة المرور غير صحيحة"));
        exit();
    }
} else {
    // If someone tries to open this file directly
    header("Location: login.php");
    exit();
}
?>