<?php
declare(strict_types=1);

require __DIR__ . '/session.php';

function require_login(): void {
    if (empty($_SESSION['member_id'])) {
        header('Location: login.php');
        exit;
    }
}

function current_member(PDO $pdo): ?array {
    if (empty($_SESSION['member_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, full_name, phone, email, created_at FROM members WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['member_id']]);
    $member = $stmt->fetch();
    return $member ?: null;
}