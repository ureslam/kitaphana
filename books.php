<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/shop.php';

$member = current_member($pdo);

$categories = $pdo->query('SELECT code, title FROM categories ORDER BY title')->fetchAll();
$catNames = [];
foreach ($categories as $c) $catNames[$c['code']] = $c['title'];
$statuses = ['available' => 'Қолжетімді', 'borrowed' => 'Қарызда'];
$sorts = [
    'title'      => ['Атауы (А–Я)', 'title ASC'],
    'author'     => ['Авторы (А–Я)', 'author ASC, title ASC'],
    'price_asc'  => ['Бағасы: өсу', 'price ASC, title ASC'],
    'price_desc' => ['Бағасы: кему', 'price DESC, title ASC'],
    'new'        => ['Жаңадан қосылған', 'id DESC'],
];

$q     = trim((string)($_GET['q'] ?? ''));
$cat   = (string)($_GET['cat'] ?? '');
$sts   = (string)($_GET['st'] ?? '');
$sort  = isset($sorts[(string)($_GET['sort'] ?? '')]) ? (string)$_GET['sort'] : 'title';
$pmin  = ($_GET['pmin'] ?? '') !== '' && ctype_digit((string)$_GET['pmin']) ? (int)$_GET['pmin'] : null;
$pmax  = ($_GET['pmax'] ?? '') !== '' && ctype_digit((string)$_GET['pmax']) ? (int)$_GET['pmax'] : null;
$page  = max(1, (int)($_GET['page'] ?? 1));
$per   = 12;

$where = []; $args = [];
if ($q !== '') { $where[] = '(title LIKE :q OR author LIKE :q OR keyword LIKE :q)'; $args[':q'] = '%' . $q . '%'; }
if (isset($catNames[$cat])) { $where[] = 'category_code = :cat'; $args[':cat'] = $cat; }
if (isset($statuses[$sts])) { $where[] = 'status = :st'; $args[':st'] = $sts; }
if ($pmin !== null) { $where[] = 'price >= :pmin'; $args[':pmin'] = $pmin; }
if ($pmax !== null) { $where[] = 'price <= :pmax'; $args[':pmax'] = $pmax; }
$cond = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$cnt = $pdo->prepare('SELECT COUNT(*) FROM books' . $cond);
$cnt->execute($args);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);

$st = $pdo->prepare('SELECT id, category_code, title, author, price, status FROM books' . $cond
    . ' ORDER BY ' . $sorts[$sort][1] . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
$st->execute($args);
$books = $st->fetchAll();

function page_url(int $p): string {
    $params = $_GET; $params['page'] = $p;
    return 'books.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кітаптар — SHANYRAQ</title>
<link rel="icon" type="image/png" href="favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=6">
<style>
  .bk-wrap { max-width:1100px; margin:0 auto; padding:32px 20px 60px; }
  .bk-filters { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:10px; margin:18px 0; align-items:end; }
  .bk-filters label { display:flex; flex-direction:column; gap:4px; font-size:.85rem; }
  .bk-filters input, .bk-filters select { font:inherit; padding:9px 12px; border:1px solid var(--rule); background:var(--paper); }
  .bk-price { margin-top:8px; font-family:'IBM Plex Mono',monospace; }
  .bk-pager { display:flex; gap:8px; flex-wrap:wrap; margin-top:28px; }
  .bk-pager .is-current { background:var(--brass); color:#fff; pointer-events:none; }
</style>
</head>
<body>
<header class="site-header"><div class="header-inner">
  <a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a>
  <nav class="main-nav" aria-label="Негізгі навигация">
    <a href="index.html#catalog">Каталог</a><a href="books.php">Кітаптар</a><a href="marketplace.php">Кітап базары</a><a href="my-books.php">Менің кітаптарым</a>
  </nav>
  <?php if ($member): ?>
    <span class="header-user"><?= e($member['full_name']) ?></span>
    <a href="logout.php" class="btn btn-outline btn-small">Шығу</a>
  <?php else: ?>
    <a href="index.html#join" class="btn btn-brass btn-small">Оқырман болу</a>
  <?php endif; ?>
</div></header>

<main class="bk-wrap">
  <p class="breadcrumb"><a href="index.html">Басты бет</a> / Кітаптар</p>
  <h1>Кітаптар</h1>

  <form method="get" action="books.php" class="bk-filters" role="search">
    <label>Іздеу<input type="search" name="q" placeholder="Атауы, автор, кілт сөз" value="<?= e($q) ?>"></label>
    <label>Санат
      <select name="cat"><option value="">Барлығы</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['code']) ?>"<?= $cat === $c['code'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Мәртебе
      <select name="st"><option value="">Барлығы</option>
        <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k) ?>"<?= $sts === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Бағасы бастап, ₸<input type="number" name="pmin" min="0" value="<?= $pmin !== null ? (int)$pmin : '' ?>"></label>
    <label>Бағасы дейін, ₸<input type="number" name="pmax" min="0" value="<?= $pmax !== null ? (int)$pmax : '' ?>"></label>
    <label>Сұрыптау
      <select name="sort"><?php foreach ($sorts as $k => $s): ?><option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select>
    </label>
    <button class="btn btn-brass" type="submit">Көрсету</button>
    <a class="btn btn-outline-dark" href="books.php">Тазалау</a>
  </form>

  <p class="book-results" aria-live="polite"><?= $total ? $total . ' кітап табылды' : 'Сұранысыңызға сай кітап табылмады' ?></p>

  <div class="book-grid">
    <?php foreach ($books as $b): ?>
      <article class="book-card" data-status="<?= e($b['status']) ?>">
        <div class="book-top">
          <span class="book-code"><?= e($b['category_code']) ?> №<?= (int)$b['id'] ?></span>
          <span class="book-status status-<?= e($b['status']) ?>"><?= e($statuses[$b['status']] ?? $b['status']) ?></span>
        </div>
        <h3 class="book-title"><a href="book.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a></h3>
        <p class="book-author"><?= e($b['author']) ?></p>
        <p class="book-tag"><?= e($catNames[$b['category_code']] ?? $b['category_code']) ?></p>
        <?php if ((int)$b['price'] > 0): ?><p class="bk-price"><?= money((int)$b['price']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="bk-pager" aria-label="Беттер">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="btn btn-outline-dark btn-small<?= $p === $page ? ' is-current' : '' ?>" href="<?= e(page_url($p)) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</main>
</body>
</html>
