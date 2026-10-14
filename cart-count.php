<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/session.php';
require __DIR__ . '/inc/shop.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$count = 0;
if (!empty($_SESSION['member_id'])) {
    try {
        ensure_shop_tables($pdo);
        $count = cart_count($pdo, (int)$_SESSION['member_id']);
    } catch (PDOException $ex) {
        $count = 0;
    }
}
echo json_encode(['count' => $count]);
