<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/shop.php';

// members кестесіне is_admin бағанын автоматты қосады (бір рет).
function ensure_admin_column(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $st = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'members' AND COLUMN_NAME = 'is_admin'"
    );
    if ((int)$st->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE members ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0');
    }
    $done = true;
}

// Тек кірген және is_admin = 1 болған қолданушыға рұқсат береді.
function require_admin(PDO $pdo, string $back): array {
    $member = require_member($pdo, $back);
    ensure_admin_column($pdo);
    $st = $pdo->prepare('SELECT is_admin FROM members WHERE id = :id');
    $st->execute([':id' => $member['id']]);
    if ((int)$st->fetchColumn() !== 1) {
        http_response_code(403);
        die('Бұл бет тек әкімшіге арналған. schema-update-admin.sql файлындағы нұсқауды орындаңыз.');
    }
    return $member;
}
