<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/shop.php';

$member = current_member($pdo);

require __DIR__ . '/inc/categories.php';
$catNames = category_names($pdo);
$categories = [];
foreach ($catNames as $code => $name) $categories[] = ['code' => (string)$code, 'title' => $name];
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
<script src="translations.js" defer></script>
<script src="my-shanyraq.js?v=1" defer></script>
<script src="effects.js?v=1" defer></script>
<style>
  .bk-filters { display:grid; grid-template-columns:repeat(12,1fr); gap:14px 16px; margin:0 0 24px; align-items:end; }
  .bk-filters label { display:flex; flex-direction:column; gap:6px; font-size:.85rem; color:var(--ink); }
  .bk-filters input, .bk-filters select {
    height:44px; box-sizing:border-box; font:inherit; padding:0 12px; width:100%;
    border:1px solid var(--rule); background:var(--paper); color:var(--ink);
  }
  .bk-filters input:focus-visible, .bk-filters select:focus-visible { outline:2px solid var(--brass); outline-offset:1px; }
  .bk-q, .bk-cat, .bk-st { grid-column:span 4; }
  .bk-pmin, .bk-pmax, .bk-sort { grid-column:span 3; }
  .bk-actions { grid-column:span 3; display:flex; gap:10px; }
  .bk-actions .btn { flex:1; height:44px; box-sizing:border-box; padding:0 12px; display:flex; align-items:center; justify-content:center; cursor:pointer; white-space:nowrap; }
  .book-card .bk-price { margin:auto 0 0; padding-top:14px; font-family:var(--font-mono); font-size:.95rem; color:var(--ink); }
  .bk-pager { display:flex; gap:8px; flex-wrap:wrap; margin-top:28px; }
  .bk-pager .is-current { background:var(--brass); color:var(--ink); border-color:var(--brass); pointer-events:none; }
  @media (max-width:900px) {
    .bk-filters { grid-template-columns:1fr 1fr; }
    .bk-q, .bk-actions { grid-column:1 / -1; }
    .bk-cat, .bk-st, .bk-pmin, .bk-pmax, .bk-sort { grid-column:span 1; }
  }
  @media (max-width:520px) {
    .bk-filters { grid-template-columns:1fr; }
    .bk-cat, .bk-st, .bk-pmin, .bk-pmax, .bk-sort { grid-column:1 / -1; }
  }
</style>
</head>
<body>
<a href="#main" class="skip-link">Мазмұнға өту</a>
<header class="site-header">
  <div class="header-inner">
    <a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a>
    <input type="checkbox" id="nav-toggle" class="nav-toggle-input">
    <nav class="main-nav" aria-label="Негізгі навигация">
      <a href="index.html#catalog">Каталог</a>
      <a href="books.php">Кітаптар</a>
      <a href="marketplace.php">Кітап базары</a>
      <a href="my-books.php">Менің кітаптарым</a>
    </nav>
    <?php if ($member): ?>
      <span class="header-user"><?= e($member['full_name']) ?></span>
      <a href="logout.php" class="btn btn-outline btn-small">Шығу</a>
    <?php else: ?>
      <a href="index.html#join" class="btn btn-brass btn-small">Оқырман болу</a>
    <?php endif; ?>
    <label for="nav-toggle" class="nav-toggle-label" aria-label="Мәзірді ашу"><span></span><span></span><span></span></label>
  </div>
</header>

<main id="main">
  <section class="market-hero"><div class="section-inner">
    <p class="breadcrumb"><a href="index.html">Басты бет</a> / Кітаптар</p>
    <h1>Кітаптар</h1>
    <p>Атауы, авторы, санаты немесе бағасы бойынша қажетті кітапты табыңыз.</p>
  </div></section>

  <section class="book-list"><div class="section-inner">
    <form method="get" action="books.php" class="bk-filters" role="search" aria-label="Кітаптарды сүзу">
      <label class="bk-q">Іздеу<input type="search" name="q" placeholder="Атауы, автор, кілт сөз" value="<?= e($q) ?>"></label>
      <label class="bk-cat">Санат
        <select name="cat"><option value="">Барлығы</option>
          <?php foreach ($categories as $c): ?><option value="<?= e($c['code']) ?>"<?= $cat === $c['code'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="bk-st">Мәртебе
        <select name="st"><option value="">Барлығы</option>
          <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k) ?>"<?= $sts === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="bk-pmin">Бағасы бастап, ₸<input type="number" name="pmin" min="0" inputmode="numeric" placeholder="0" value="<?= $pmin !== null ? (int)$pmin : '' ?>"></label>
      <label class="bk-pmax">Бағасы дейін, ₸<input type="number" name="pmax" min="0" inputmode="numeric" placeholder="10 000" value="<?= $pmax !== null ? (int)$pmax : '' ?>"></label>
      <label class="bk-sort">Сұрыптау
        <select name="sort"><?php foreach ($sorts as $k => $sdef): ?><option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($sdef[0]) ?></option><?php endforeach; ?></select>
      </label>
      <div class="bk-actions">
        <button class="btn btn-brass" type="submit">Көрсету</button>
        <a class="btn btn-outline-dark" href="books.php">Тазалау</a>
      </div>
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
        <?php for ($pg = 1; $pg <= $pages; $pg++): ?>
          <a class="btn btn-outline-dark btn-small<?= $pg === $page ? ' is-current' : '' ?>" href="<?= e(page_url($pg)) ?>"><?= $pg ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </div></section>
</main>
</body>
</html>
