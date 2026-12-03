<?php
require_once __DIR__ . "/../includes/bootstrap.php";
// Copy this file to config/database.php, then put in your own database settings.
// Never upload config/database.php to GitHub.
function database(): PDO {
    static $connection = null;
    if ($connection === null) {
        $host = getenv('PIZZAHUB_DB_HOST') ?: '127.0.0.1';
        $port = getenv('PIZZAHUB_DB_PORT') ?: '3306';
        $name = getenv('PIZZAHUB_DB_NAME') ?: 'pizzahub';
        $user = getenv('PIZZAHUB_DB_USER') ?: 'root';
        $password = getenv('PIZZAHUB_DB_PASSWORD') ?: '';
        $connection = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Show and save times in Philippine time.
        $connection->exec("SET time_zone = '+08:00'");
    }
    return $connection;
}

function databaseUnavailable(Throwable $error): never {
    error_log((string)$error);
    friendlyError(503, 'We’ll be right back.', 'We’re unable to load the menu right now. Please try again in a moment.');
}
