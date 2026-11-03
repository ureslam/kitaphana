<?php
declare(strict_types=1);

// Санат атаулары. Дерекқордағы categories.title бүлінген болса да (? таңбалары),
// негізгі 6 санаттың атауы дұрыс шығады. Басқа санаттар үшін базадағы атау алынады.
function category_names(PDO $pdo): array {
    $fixed = [
        'PL' => 'Қазақ классикасы',
        'PZ' => 'Әлем әдебиеті',
        'D'  => 'Тарих және мәдениет',
        'Q'  => 'Ғылым және техника',
        'J'  => 'Балалар әлемі',
        'N'  => 'Өнер және музыка',
    ];
    $names = [];
    foreach ($pdo->query('SELECT code, title FROM categories ORDER BY id') as $r) {
        $code = (string)$r['code'];
        $names[$code] = $fixed[$code] ?? (string)$r['title'];
    }
    return $names;
}
