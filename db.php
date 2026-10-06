<?php
// Дерекқорға қосылу баптаулары.
// Төмендегі 4 мәнді өз хостингіңіздің/localhost-тың
// деректеріне ауыстырыңыз.

$host   = 'localhost';
$dbname = 'kitaphana';
$user   = 'root';   // хостингіңіздегі MySQL пайдаланушысы
$pass   = '';       // хостингіңіздегі MySQL паролі

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Нақты қатені пайдаланушыға көрсетпейміз (қауіпсіздік үшін).
    http_response_code(500);
    die('Дерекқорға қосылу мүмкін болмады. Кейінірек қайталап көріңіз.');
}
