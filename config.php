<?php
    /*****************************************************************
     * DATABASE CONFIGURATION
     *****************************************************************/

    define('DB_HOST', 'mysql.hostinger.fr');
    define('DB_NAME', 'u656092642_VBTransport');
    define('DB_USER', 'u656092642_crubbens');
    define('DB_PASS', 'rub01BENS!');

    /*****************************************************************
     * DATABASE CONNECTION
     *****************************************************************/

    try {

        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]
        );

    } catch (PDOException $e) {

        die("Database connection failed.");
    }

// fonction d’auth
function current_user() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_auth($role = null) {
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
    if ($role && current_user()['role'] !== $role) {
        http_response_code(403);
        echo "Accès refusé";
        exit;
    }
}
?>