<?php
/*
 * Database connection settings.
 * Default XAMPP values: host "localhost", user "root", empty password.
 * Change these if your MySQL setup is different.
 */
$DB_HOST = 'localhost';
$DB_NAME = 'pos_db';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    // Use Philippine time for NOW() / CURDATE() so the database matches PHP's date()
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    die('<h3>Database connection failed.</h3>'
      . '<p>Make sure MySQL is running in XAMPP and you imported the <b>.sql</b> file in the <b>database</b> folder.</p>'
      . '<p><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
}
