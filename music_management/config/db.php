<?php
declare(strict_types=1);

$host = getenv('MUSIC_DB_HOST') ?: '127.0.0.1';
$database = getenv('MUSIC_DB_NAME') ?: 'music_management';
$username = getenv('MUSIC_DB_USER') ?: 'root';
$password = getenv('MUSIC_DB_PASSWORD') !== false ? getenv('MUSIC_DB_PASSWORD') : '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Database connection failed. Import database.sql and check config/db.php or the MUSIC_DB_* environment variables.');
}
