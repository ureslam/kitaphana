<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/admin.php';

$member = require_admin($pdo, 'admin-books.php');

require __DIR__ . '/inc/categories.php';
$catNames = category_names($pdo);
$categories = [];
foreach ($catNames as $code => $name) $categories[] = ['code' => (string)$code, 'title' => $name];
$statuses = ['available' => 'Қолжетімді', 'borrowed' => 'Қарызда'];

$errors = [];
$empty = ['id' => 0, 'category_code' => '', 'title' => '', 'author' => '', 'price' => '0', 'keyword' => '', 'status' => 'available'];
$form = $empty;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        http_response_code(400);
        die('Сессия ескірген. Бетті жаңартып, қайталап көріңіз.');
    }
    $action = (string)($_POST['action'] ?? '');

    // ---- DELETE ----
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $st = $pdo->prepare('DELETE FROM books WHERE id = :id');
            $st->execute([':id' => $id]);
            header('Location: admin-books.php?msg=' . ($st->rowCount() ? 'deleted' : 'notfound'));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Кітапты өшіру мүмкін болмады (ол тапсырыстарға байланысты болуы мүмкін).';
        }
    }

    // ---- ADD / EDIT ----
    if ($action === 'save') {
        $form = [
            'id'            => (int)($_POST['id'] ?? 0),
            'category_code' => trim((string)($_POST['category_code'] ?? '')),
            'title'         => trim((string)($_POST['title'] ?? '')),
            'author'        => trim((string)($_POST['author'] ?? '')),
            'price'         => trim((string)($_POST['price'] ?? '0')),
            'keyword'       => trim((string)($_POST['keyword'] ?? '')),
            'status'        => (string)($_POST['status'] ?? 'available'),
        ];
        if ($form['title'] === '' || ulen($form['title']) > 200) $errors[] = 'Атауы міндетті (ең көбі 200 таңба).';
        if ($form['author'] === '' || ulen($form['author']) > 150) $errors[] = 'Автор міндетті (ең көбі 150 таңба).';
        if (!isset($catNames[$form['category_code']])) $errors[] = 'Санатты тізімнен таңдаңыз.';
        if (filter_var($form['price'], FILTER_VALIDATE_INT) === false || (int)$form['price'] < 0) $errors[] = 'Баға — 0 немесе одан үлкен бүтін сан болуы керек.';
        if (ulen($form['keyword']) > 100) $errors[] = 'Кілт сөз 100 таңбадан аспауы керек.';
        if (!isset($statuses[$form['status']])) $errors[] = 'Мәртебе дұрыс емес.';

        if (!$errors) {
            $params = [
                ':cat' => $form['category_code'], ':title' => $form['title'], ':author' => $form['author'],
                ':price' => (int)$form['price'], ':kw' => $form['keyword'] !== '' ? $form['keyword'] : null,
                ':status' => $form['status'],
            ];
            try {
                if ($form['id'] > 0) {
                    $params[':id'] = $form['id'];
                    $st = $pdo->prepare('UPDATE books SET category_code=:cat, title=:title, author=:author, price=:price, keyword=:kw, status=:status WHERE id=:id');
                    $st->execute($params);
                    header('Location: admin-books.php?msg=updated');
                } else {
                    $st = $pdo->prepare('INSERT INTO books (category_code, title, author, price, keyword, status) VALUES (:cat,:title,:author,:price,:kw,:status)');
                    $st->execute($params);
                    header('Location: admin-books.php?msg=added');
                }
                exit;
            } catch (PDOException $e) {
                $errors[] = ($e->getCode() === '23000')
                    ? 'Бұл санатта осындай атаумен кітап бұрыннан бар.'
                    : 'Сақтау мүмкін болмады. Кейінірек қайталап көріңіз.';
            }
        }
    }
}

// ---- EDIT: пішінді таңдалған кітаппен толтыру ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT id, category_code, title, author, price, keyword, status FROM books WHERE id = :id');
    $st->execute([':id' => (int)$_GET['edit']]);
    $row = $st->fetch();
    if ($row) { $form = $row; $form['price'] = (string)$row['price']; $form['keyword'] = (string)$row['keyword']; }
}

// ---- Тізім (іздеу + сүзгі) ----
$q   = trim((string)($_GET['q'] ?? ''));
$cat = (string)($_GET['cat'] ?? '');
$sts = (string)($_GET['st'] ?? '');
$where = []; $args = [];
if ($q !== '') { $where[] = '(title LIKE :q OR author LIKE :q OR keyword LIKE :q)'; $args[':q'] = '%' . $q . '%'; }
if (isset($catNames[$cat])) { $where[] = 'category_code = :cat'; $args[':cat'] = $cat; }
if (isset($statuses[$sts])) { $where[] = 'status = :st'; $args[':st'] = $sts; }
$sql = 'SELECT id, category_code, title, author, price, status FROM books'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY category_code, title';
$st = $pdo->prepare($sql);
$st->execute($args);
$books = $st->fetchAll();

$flash = [
    'added' => 'Кітап қосылды.', 'updated' => 'Өзгерістер сақталды.',
    'deleted' => 'Кітап өшірілді.', 'notfound' => 'Кітап табылмады.',
][(string)($_GET['msg'] ?? '')] ?? '';
$editing = (int)$form['id'] > 0;
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кітаптарды басқару — SHANYRAQ</title>
<link rel="icon" type="image/png" href="favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=6">
<style>
  .adm-wrap { max-width:1180px; margin:0 auto; padding:40px 32px 64px; display:grid; gap:28px; }
  .adm-flash { background:#e8f2e4; border:1px solid #9bbf8f; padding:12px 16px; }
  .adm-table { width:100%; border-collapse:collapse; background:var(--paper-card); }
  .adm-table th, .adm-table td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--rule); vertical-align:middle; }
  .adm-table th { font-family:'IBM Plex Mono',monospace; font-size:.78rem; text-transform:uppercase; letter-spacing:.04em; }
  .adm-scroll { overflow-x:auto; }
  .adm-actions { display:flex; gap:8px; white-space:nowrap; }
  .adm-actions form { margin:0; }
  .adm-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
  .adm-filters input, .adm-filters select { font:inherit; padding:9px 12px; border:1px solid var(--rule); background:var(--paper); }
  .btn-danger { background:#a33a2d; color:#fff; border:1px solid #a33a2d; cursor:pointer; }
  .btn-danger:hover { background:#7f2b21; }
</style>
<script src="translations.js" defer></script>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<header class="site-header">
  <div class="header-inner">
    <a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a>
    <input type="checkbox" id="nav-toggle" class="nav-toggle-input">
    <nav class="main-nav" aria-label="Негізгі навигация">
      <a href="books.php">Кітаптар</a><a href="marketplace.php">Кітап базары</a><a href="my-books.php">Менің кітаптарым</a>
    </nav>
    <span class="header-user"><?= e($member['full_name']) ?></span>
    <a href="logout.php" class="btn btn-outline btn-small">Шығу</a>
    <label for="nav-toggle" class="nav-toggle-label" aria-label="Мәзірді ашу"><span></span><span></span><span></span></label>
  </div>
</header>

<section class="market-hero"><div class="section-inner">
  <p class="breadcrumb"><a href="index.html">Басты бет</a> / Кітаптарды басқару</p>
  <h1>Кітаптарды басқару</h1>
  <p>Кітап қосу, өңдеу және өшіру.</p>
</div></section>

<main class="adm-wrap">
  <?php if ($flash): ?><p class="adm-flash"><?= e($flash) ?></p><?php endif; ?>

  <section>
    <form method="post" class="form-card" action="admin-books.php">
      <h2><?= $editing ? 'Кітапты өңдеу №' . (int)$form['id'] : 'Жаңа кітап қосу' ?></h2>
      <?php if ($errors): ?><ul class="form-errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
      <label class="field"><span>Атауы</span><input name="title" required maxlength="200" value="<?= e($form['title']) ?>"></label>
      <label class="field"><span>Автор</span><input name="author" required maxlength="150" value="<?= e($form['author']) ?>"></label>
      <label class="field"><span>Санат</span>
        <select name="category_code" required>
          <option value="">Таңдаңыз</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['code']) ?>"<?= $form['category_code'] === $c['code'] ? ' selected' : '' ?>><?= e($c['title']) ?> (<?= e($c['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Бағасы, ₸</span><input type="number" name="price" min="0" step="1" required value="<?= e($form['price']) ?>"></label>
      <label class="field"><span>Кілт сөз (қалауы бойынша)</span><input name="keyword" maxlength="100" value="<?= e($form['keyword']) ?>"></label>
      <label class="field"><span>Мәртебесі</span>
        <select name="status">
          <?php foreach ($statuses as $k => $label): ?>
            <option value="<?= e($k) ?>"<?= $form['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="adm-actions">
        <button class="btn btn-brass" type="submit"><?= $editing ? 'Сақтау' : 'Қосу' ?></button>
        <?php if ($editing): ?><a class="btn btn-outline-dark" href="admin-books.php">Бас тарту</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section>
    <h2>Барлық кітаптар (<?= count($books) ?>)</h2>
    <form method="get" class="adm-filters" action="admin-books.php">
      <input type="search" name="q" placeholder="Атауы, автор, кілт сөз" value="<?= e($q) ?>">
      <select name="cat"><option value="">Барлық санат</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['code']) ?>"<?= $cat === $c['code'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
      </select>
      <select name="st"><option value="">Барлық мәртебе</option>
        <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k) ?>"<?= $sts === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-outline-dark btn-small" type="submit">Іздеу</button>
    </form>
    <div class="adm-scroll">
      <table class="adm-table">
        <thead><tr><th>№</th><th>Атауы</th><th>Автор</th><th>Санат</th><th>Баға</th><th>Мәртебе</th><th></th></tr></thead>
        <tbody>
        <?php if (!$books): ?><tr><td colspan="7">Кітап табылмады.</td></tr><?php endif; ?>
        <?php foreach ($books as $b): ?>
          <tr>
            <td><?= (int)$b['id'] ?></td>
            <td><a href="book.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a></td>
            <td><?= e($b['author']) ?></td>
            <td><?= e($catNames[$b['category_code']] ?? $b['category_code']) ?></td>
            <td><?= money((int)$b['price']) ?></td>
            <td><?= e($statuses[$b['status']] ?? $b['status']) ?></td>
            <td class="adm-actions">
              <a class="btn btn-outline-dark btn-small" href="admin-books.php?edit=<?= (int)$b['id'] ?>">Өңдеу</a>
              <form method="post" action="admin-books.php" onsubmit="return confirm('«<?= e(addslashes($b['title'])) ?>» кітабын өшіруге сенімдісіз бе?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-danger btn-small" type="submit">Өшіру</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
