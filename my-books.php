<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require_login();

$member = current_member($pdo);
if (!$member) {
    header('Location: login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');

    if ($bookId > 0 && in_array($status, ['оқып жатыр', 'оқыған жоқ'], true)) {
        $stmt = $pdo->prepare(
            'INSERT INTO reading_status (member_id, book_id, status)
             VALUES (:member_id, :book_id, :status)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        );
        $stmt->execute([
            ':member_id' => $member['id'],
            ':book_id'   => $bookId,
            ':status'    => $status,
        ]);
        $message = 'Мәртебе сақталды.';
    }
}

$stmt = $pdo->prepare(
    'SELECT b.id, b.title, b.author, b.category_code,
            COALESCE(rs.status, "оқыған жоқ") AS my_status
     FROM books b
     LEFT JOIN reading_status rs ON rs.book_id = b.id AND rs.member_id = :member_id
     ORDER BY b.category_code, b.title'
);
$stmt->execute([':member_id' => $member['id']]);
$books = $stmt->fetchAll();

$categoryNames = [
    'PL' => 'Қазақ классикасы',
    'PZ' => 'Әлем әдебиеті',
    'D'  => 'Тарих және мәдениет',
    'Q'  => 'Ғылым және техника',
    'J'  => 'Балалар әлемі',
    'N'  => 'Өнер және музыка',
];

$grouped = [];
foreach ($books as $b) {
    $grouped[$b['category_code']][] = $b;
}

$readingCount = 0;
foreach ($books as $b) {
    if ($b['my_status'] === 'оқып жатыр') {
        $readingCount++;
    }
}

// Қазір оқып жатқан кітап (оқырман соңғы белгілегені)
$stmt = $pdo->prepare(
    'SELECT b.id, b.title, b.author, b.category_code
     FROM reading_status rs
     JOIN books b ON b.id = rs.book_id
     WHERE rs.member_id = :member_id AND rs.status = "оқып жатыр"
     ORDER BY rs.updated_at DESC, rs.id DESC
     LIMIT 1'
);
$stmt->execute([':member_id' => $member['id']]);
$current = $stmt->fetch() ?: null;

// Ештеңе таңдалмаса — «Абай жолы» кітабын ұсынамыз
$suggested = null;
if (!$current) {
    $stmt = $pdo->prepare('SELECT id, title, author, category_code FROM books WHERE title = :title LIMIT 1');
    $stmt->execute([':title' => 'Абай жолы']);
    $suggested = $stmt->fetch() ?: null;
}
$card = $current ?? $suggested;
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Менің кітаптарым — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png">
<meta name="description" content="Қай кітапты оқып жатырсыз, қайсысын оқыған жоқсыз — өзіңіз белгілеңіз.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700;9..144,900&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=3">
<script src="translations.js" defer></script>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<a href="#main" class="skip-link">Мазмұнға өту</a>

<header class="site-header">
  <div class="header-inner">
    <a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a>
    <input type="checkbox" id="nav-toggle" class="nav-toggle-input">
    <nav class="main-nav" aria-label="Негізгі навигация">
      <a href="index.html#catalog">Каталог</a>
      <a href="index.html#books">Кітаптар</a>
      <a href="marketplace.php">Кітап базары</a>
      <a href="my-books.php">Менің кітаптарым</a>
    </nav>
    <span style="color:var(--paper);opacity:.8;font-size:.85rem;white-space:nowrap;">
      <?= htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8') ?>
    </span>
    <a href="logout.php" class="btn btn-outline btn-small">Шығу</a>
    <label for="nav-toggle" class="nav-toggle-label" aria-label="Мәзірді ашу">
      <span></span><span></span><span></span>
    </label>
  </div>
</header>

<main id="main">

  <section class="hero profile-hero">
    <div class="hero-inner">
      <div class="hero-text">
        <p class="breadcrumb"><a href="index.html">Басты бет</a> / Менің кітаптарым</p>
        <h1>Менің кітаптарым</h1>
        <p class="hero-lead"><span>Сәлем,</span> <strong><?= htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>!</p>
        <p class="hero-lead">Қазір оқып жатырсыз: <strong><?= (int)$readingCount ?></strong> кітап. Әр кітаптың астындағы түймені басып, мәртебесін өзгертіңіз.</p>
      </div>
      <div class="hero-card">
        <p class="card-label"><?= $current ? 'Қазір оқып жатқан кітап' : 'Оқуды бастаңыз' ?></p>
        <div class="card-index">
          <?php if ($card): ?>
            <div class="card-index-top">
              <span class="card-code"><?= htmlspecialchars($card['category_code'], ENT_QUOTES, 'UTF-8') ?> №<?= (int)$card['id'] ?></span>
              <span class="card-stamp"><?= $current ? 'ОҚЫЛУДА' : 'ҰСЫНЫС' ?></span>
            </div>
            <p class="card-title"><a href="book.php?id=<?= (int)$card['id'] ?>"><?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?></a></p>
            <p class="card-author"><?= htmlspecialchars($card['author'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="card-rule"></div>
            <div class="card-row"><span>Бөлім</span><span><?= htmlspecialchars($categoryNames[$card['category_code']] ?? $card['category_code'], ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="card-row"><span>Қор нөмірі</span><span>№ <?= str_pad((string)(int)$card['id'], 5, '0', STR_PAD_LEFT) ?></span></div>
            <?php if (is_file(__DIR__ . '/texts/' . (int)$card['id'] . '.md')): ?>
              <a href="book.php?id=<?= (int)$card['id'] ?>" class="card-read">Оқуды жалғастыру →</a>
            <?php endif; ?>
            <form method="post" class="card-action">
              <input type="hidden" name="book_id" value="<?= (int)$card['id'] ?>">
              <input type="hidden" name="status" value="<?= $current ? 'оқыған жоқ' : 'оқып жатыр' ?>">
              <button type="submit" class="btn btn-brass btn-small"><?= $current ? 'Тізімнен алып тастау' : 'Оқып бастау' ?></button>
            </form>
          <?php else: ?>
            <p class="card-title">Әзірге кітап таңдалмаған</p>
            <p class="card-author">Төмендегі тізімнен «Оқып жатырмын» түймесін басыңыз.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="book-list">
    <div class="section-inner">
      <?php if ($message): ?>
        <p class="form-note" style="color:var(--brass-dark);margin-bottom:24px;"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <?php if (!$grouped): ?>
        <p>Дерекқорда кітап табылмады.</p>
      <?php endif; ?>

      <?php foreach ($grouped as $code => $items): ?>
        <h2 style="margin-top:40px;"><?= htmlspecialchars($categoryNames[$code] ?? $code, ENT_QUOTES, 'UTF-8') ?></h2>
        <div class="book-grid">
          <?php foreach ($items as $book): ?>
            <?php $isReading = $book['my_status'] === 'оқып жатыр'; ?>
            <article class="book-card" data-status="<?= $isReading ? 'reading' : 'not-reading' ?>">
              <div class="book-top">
                <span class="book-code">№<?= (int)$book['id'] ?></span>
                <span class="book-status <?= $isReading ? 'status-available' : 'status-borrowed' ?>">
                  <?= htmlspecialchars($book['my_status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>
              <h3 class="book-title"><a href="book.php?id=<?= (int)$book['id'] ?>"><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?></a></h3>
              <?php if (is_file(__DIR__ . '/texts/' . (int)$book['id'] . '.md')): ?>
                <a href="book.php?id=<?= (int)$book['id'] ?>" class="read-link">Оқу →</a>
              <?php endif; ?>
              <p class="book-author"><?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?></p>
              <div class="status-toggle">
                <form method="post">
                  <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                  <input type="hidden" name="status" value="оқып жатыр">
                  <button type="submit" class="status-btn<?= $isReading ? ' is-active' : '' ?>">Оқып жатырмын</button>
                </form>
                <form method="post">
                  <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                  <input type="hidden" name="status" value="оқыған жоқ">
                  <button type="submit" class="status-btn<?= !$isReading ? ' is-active' : '' ?>">Оқыған жоқпын</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

</main>

<footer class="site-footer">
  <div class="section-inner footer-grid">
    <div>
      <p class="footer-logo">Кітап Шаңырағы</p>
      <p>Әр кітаптың өз оқырманын табатын орны.</p>
    </div>
    <nav aria-label="Төменгі навигация">
      <h3>Бөлімдер</h3>
      <a href="index.html#about">Кітапхана туралы</a>
      <a href="index.html#catalog">Каталог</a>
      <a href="marketplace.php">Кітап базары</a>
    </nav>
    <div>
      <h3>Байланыс</h3>
      <p>Абай даңғылы, 45, Алматы</p>
      <p>+7 727 000 00 00</p>
      <p>info@kitapshanyragy.kz</p>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© 2026 Кітап Шаңырағы. Барлық құқықтар қорғалған.</p>
  </div>
</footer>
</body>
</html>
