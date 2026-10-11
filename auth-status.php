<?php
declare(strict_types=1);
require __DIR__ . '/inc/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'loggedIn' => !empty($_SESSION['member_id']),
    'name'     => (string)($_SESSION['member_name'] ?? ''),
], JSON_UNESCAPED_UNICODE);
