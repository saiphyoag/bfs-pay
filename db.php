<?php
// Database connection for BFS. Change these values to match your MySQL setup.
$DB = ['host' => '127.0.0.1', 'name' => 'bfs_db', 'user' => 'root', 'pass' => ''];

try {
  $pdo = new PDO("mysql:host={$DB['host']};dbname={$DB['name']};charset=utf8mb4", $DB['user'], $DB['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  http_response_code(500);
  die('Database connection failed. Check db.php and make sure MySQL is running and bfs_db is imported.');
}