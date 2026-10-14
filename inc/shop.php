<?php
declare(strict_types=1);

// ---- Дүкен баптаулары ----
const DELIVERY_FEE      = 1500;   // үйге жеткізу бағасы (₸). Бірінші тапсырысқа тегін.
const MAX_QTY           = 10;
const PICKUP_ADDRESS    = 'Абай даңғылы, 45, Алматы (SHANYRAQ кітапханасы)';
const PICKUP_HOURS      = 'Дс–Жм 10:00–19:00, Сб 10:00–16:00';

function e(string|int|float|null $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// UTF-8 жолдың ұзындығы (mbstring қажет емес)
function ulen(string $s): int {
    return (int)preg_match_all('/./us', $s);
}

function money(int $n): string {
    return number_format($n, 0, '.', ' ') . ' ₸';
}

// ---- CSRF ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_ok(): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

// ---- Кестелерді автоматты жасау (қолмен SQL орындаудың қажеті жоқ) ----
function ensure_shop_tables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cart_items (
            id        INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            book_id   INT NOT NULL,
            qty       INT NOT NULL DEFAULT 1,
            added_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_member_book (member_id, book_id),
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
            FOREIGN KEY (book_id)   REFERENCES books(id)   ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS orders (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            member_id     INT NOT NULL,
            full_name     VARCHAR(150) NOT NULL,
            phone         VARCHAR(30)  NOT NULL,
            email         VARCHAR(150) NOT NULL,
            delivery_type ENUM(\'home\',\'pickup\') NOT NULL,
            address       VARCHAR(255) NULL,
            subtotal      INT NOT NULL,
            delivery_fee  INT NOT NULL DEFAULT 0,
            total         INT NOT NULL,
            is_first      TINYINT(1) NOT NULL DEFAULT 0,
            status        VARCHAR(30) NOT NULL DEFAULT \'жаңа\',
            created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS order_items (
            id       INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            book_id  INT NULL,
            title    VARCHAR(200) NOT NULL,
            author   VARCHAR(150) NOT NULL,
            price    INT NOT NULL,
            qty      INT NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $done = true;
}

// ---- Кітапты табу; базада жоқ болса, қор каталогынан қосу ----
function find_book(PDO $pdo, int $id, string $title): ?array {
    $cols = 'id, category_code, title, author, keyword, price, status';
    if ($id > 0) {
        $st = $pdo->prepare("SELECT $cols FROM books WHERE id = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }
    if ($title === '') return null;
    $st = $pdo->prepare("SELECT $cols FROM books WHERE title = :t ORDER BY id LIMIT 1");
    $st->execute([':t' => $title]);
    $book = $st->fetch();
    if ($book) return $book;

    $static = require __DIR__ . '/catalog.php';
    if (!isset($static[$title])) return null;
    $s = $static[$title];
    try {
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO books (category_code, title, author, price, keyword)
             VALUES (:c, :t, :a, :p, :k)'
        );
        $ins->execute([':c' => $s['category_code'], ':t' => $title, ':a' => $s['author'], ':p' => $s['price'], ':k' => $s['keyword']]);
        $st->execute([':t' => $title]);
        $book = $st->fetch();
        if ($book) return $book;
    } catch (PDOException $ex) {
        // жазу мүмкін болмаса, уақытша кітап қайтарамыз (id = 0, сатып алу жоқ)
    }
    return ['id' => 0, 'category_code' => $s['category_code'], 'title' => $title, 'author' => $s['author'],
            'keyword' => $s['keyword'], 'price' => $s['price'], 'status' => ''];
}

// ---- Себет ----
function cart_rows(PDO $pdo, int $memberId): array {
    $st = $pdo->prepare(
        'SELECT c.book_id, c.qty, b.title, b.author, b.price, b.category_code
         FROM cart_items c JOIN books b ON b.id = c.book_id
         WHERE c.member_id = :m ORDER BY c.added_at, c.id'
    );
    $st->execute([':m' => $memberId]);
    return $st->fetchAll();
}
function cart_subtotal(array $rows): int {
    $sum = 0;
    foreach ($rows as $r) $sum += (int)$r['price'] * (int)$r['qty'];
    return $sum;
}
function cart_count(PDO $pdo, int $memberId): int {
    $st = $pdo->prepare('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE member_id = :m');
    $st->execute([':m' => $memberId]);
    return (int)$st->fetchColumn();
}
function is_first_order(PDO $pdo, int $memberId): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE member_id = :m');
    $st->execute([':m' => $memberId]);
    return (int)$st->fetchColumn() === 0;
}

// ---- Беттің ортақ бөліктері ----
function shop_head(string $title): void {
    ?><!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=6">
<script src="translations.js" defer></script>
<script src="my-shanyraq.js?v=2" defer></script>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<a href="#main" class="skip-link">Мазмұнға өту</a>
<header class="site-header"><div class="header-inner"><a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a><nav class="main-nav" aria-label="Негізгі навигация"><a href="index.html#catalog">Каталог</a><a href="index.html#books">Кітаптар</a><a href="marketplace.php">Кітап базары</a><a href="my-books.php">Менің кітаптарым</a></nav></div></header>
<?php
}
function shop_foot(): void {
    ?>
<footer class="site-footer">
  <div class="section-inner footer-grid">
    <div><p class="footer-logo">Кітап Шаңырағы</p><p>Әр кітаптың өз оқырманын табатын орны.</p></div>
    <nav aria-label="Төменгі навигация"><h3>Бөлімдер</h3><a href="index.html#catalog">Каталог</a><a href="marketplace.php">Кітап базары</a><a href="cart.php">Себет</a></nav>
    <div><h3>Байланыс</h3><p>Абай даңғылы, 45, Алматы</p><p>+7 727 000 00 00</p></div>
  </div>
</footer>
</body>
</html>
<?php
}

// Қадамдар: 1 — себет, 2 — рәсімдеу, 3 — дайын
function shop_steps(int $active): string {
    $steps = ['Себет', 'Рәсімдеу', 'Тапсырыс қабылданды'];
    $html = '<ol class="shop-steps">';
    foreach ($steps as $i => $label) {
        $n = $i + 1;
        $cls = $n < $active ? 'is-done' : ($n === $active ? 'is-active' : '');
        $html .= '<li class="' . $cls . '"><span>' . ($n < $active ? '✓' : $n) . '</span>' . e($label) . '</li>';
    }
    return $html . '</ol>';
}

function require_member(PDO $pdo, string $back): array {
    $member = current_member($pdo);
    if (!$member) {
        header('Location: login.php?redirect=' . rawurlencode($back));
        exit;
    }
    return $member;
}
