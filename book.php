<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/texts.php';
require __DIR__ . '/inc/shop.php';

$categoryNames = [
    'PL' => 'Қазақ классикасы',
    'PZ' => 'Әлем әдебиеті',
    'D'  => 'Тарих және мәдениет',
    'Q'  => 'Ғылым және техника',
    'J'  => 'Балалар әлемі',
    'N'  => 'Өнер және музыка',
];

// Мәтінді (қарапайым Markdown) HTML-ге айналдыру
function render_reader(string $md): array {
    $lines = preg_split('/\R/u', trim($md));
    $html = '';
    $toc = [];
    $words = 0;
    $para = [];
    $quote = [];
    $n = 0;

    $flushPara = function () use (&$para, &$html, &$words) {
        if ($para) {
            $text = implode(' ', $para);
            $words += count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY));
            $html .= '<p>' . e($text) . '</p>';
            $para = [];
        }
    };
    $flushQuote = function () use (&$quote, &$html, &$words) {
        if ($quote) {
            $html .= '<blockquote>';
            foreach ($quote as $q) {
                $words += count(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY));
                $html .= '<p>' . e($q) . '</p>';
            }
            $html .= '</blockquote>';
            $quote = [];
        }
    };

    foreach ($lines as $line) {
        $line = rtrim($line);
        if (preg_match('/^##\s+(.+)$/u', $line, $m)) {
            $flushPara(); $flushQuote();
            $n++;
            $toc[] = ['id' => 's' . $n, 'title' => $m[1]];
            $html .= '<h2 id="s' . $n . '">' . e($m[1]) . '</h2>';
        } elseif (preg_match('/^#\s+/u', $line)) {
            continue; // негізгі атау бетте бөлек көрсетіледі
        } elseif (preg_match('/^>\s?(.*)$/u', $line, $m)) {
            $flushPara();
            $quote[] = $m[1];
        } elseif (trim($line) === '') {
            $flushPara(); $flushQuote();
        } else {
            $flushQuote();
            $para[] = trim($line);
        }
    }
    $flushPara(); $flushQuote();
    return ['html' => $html, 'toc' => $toc, 'words' => $words];
}

$member = current_member($pdo);

// Кітапты табу (id немесе атауы бойынша; базада жоқ болса — қор каталогынан қосылады)
$id = (int)($_GET['id'] ?? 0);
$title = trim((string)($_GET['t'] ?? ''));
$book = null;
if ($id > 0 || $title !== '') {
    try {
        $book = find_book($pdo, $id, $title);
    } catch (PDOException $ex) {
        $book = null;
    }
}

if (!$book) {
    http_response_code(404);
}

$textPath = $book ? book_text_path($book) : '';
$hasText = $book && $textPath !== '';
$reader = null;
if ($hasText && $member) {
    $reader = render_reader((string)file_get_contents($textPath));
}
if ($reader && (int)$book['id'] > 0) {
    // Оқуды ашқанда кітап «оқып жатыр» мәртебесін алады (кабинетте көрінеді)
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO reading_status (member_id, book_id, status) VALUES (:m, :b, "оқып жатыр")
             ON DUPLICATE KEY UPDATE status = "оқып жатыр"'
        );
        $stmt->execute([':m' => $member['id'], ':b' => $book['id']]);
    } catch (PDOException $ex) {
        // reading_status кестесі жоқ болса, бетті бұзбаймыз
    }
}
if ($book && !$member) {
    $_SESSION['return_to'] = (int)$book['id'] > 0 ? 'book.php?id=' . (int)$book['id'] : 'book.php?t=' . rawurlencode((string)$book['title']);
}

$pageTitle = $book ? $book['title'] : 'Кітап табылмады';
$loginBack = $book ? ((int)$book['id'] > 0 ? 'book.php?id=' . (int)$book['id'] : 'book.php?t=' . rawurlencode((string)$book['title'])) : 'my-books.php';
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700;9..144,900&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=4">
<script src="translations.js" defer></script>
<script src="my-shanyraq.js?v=2" defer></script>
<script src="effects.js?v=1" defer></script>
<?php if ($reader): ?><script src="reader.js?v=1" defer></script><?php endif; ?>
</head>
<body data-login-redirect="<?= e($loginBack) ?>">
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
    <?php if ($member): ?>
      <span class="header-user"><?= e($member['full_name']) ?></span>
      <a href="logout.php" class="btn btn-outline btn-small">Шығу</a>
    <?php else: ?>
      <a href="index.html#join" class="btn btn-brass btn-small">Оқырман болу</a>
    <?php endif; ?>
    <label for="nav-toggle" class="nav-toggle-label" aria-label="Мәзірді ашу">
      <span></span><span></span><span></span>
    </label>
  </div>
</header>

<main id="main">
<?php if (!$book): ?>
  <section class="book-missing">
    <div class="section-inner">
      <h1>Кітап табылмады</h1>
      <p>Мұндай кітап каталогта жоқ немесе сілтеме ескірген.</p>
      <a href="index.html#catalog" class="btn btn-brass">Каталогқа оралу</a>
    </div>
  </section>
<?php else: ?>
  <section class="hero profile-hero book-hero">
    <div class="hero-inner">
      <div class="hero-text">
        <p class="breadcrumb"><a href="index.html">Басты бет</a> / <a href="index.html#books">Кітаптар</a> / <?= e($book['title']) ?></p>
        <h1><?= e($book['title']) ?></h1>
        <p class="hero-lead book-author-line"><?= e($book['author']) ?></p>
        <ul class="book-chips">
          <li><?= e($categoryNames[$book['category_code']] ?? $book['category_code']) ?></li>
          <li class="mono"><?= e($book['category_code']) ?><?= (int)$book['id'] > 0 ? ' №' . (int)$book['id'] : '' ?></li>
          <?php if ($hasText): ?><li class="chip-online">Онлайн оқу</li><?php endif; ?>
          <?php if ((int)($book['price'] ?? 0) > 0): ?><li class="mono"><?= e(money((int)$book['price'])) ?></li><?php endif; ?>
          <?php if ($reader): ?><li class="mono"><?= max(1, (int)ceil($reader['words'] / 180)) ?> мин</li><?php endif; ?>
        </ul>
        <div class="hero-actions">
          <?php if ($reader): ?>
            <a href="#reader" class="btn btn-brass">Оқуды бастау</a>
          <?php elseif ($hasText): ?>
            <button type="button" class="btn btn-brass" data-open-login>Оқу үшін кіру</button>
            <a href="index.html#join" class="btn btn-outline">Тіркелу</a>
          <?php else: ?>
            <a href="index.html#contact" class="btn btn-brass">Кітапханаға хабарласу</a>
          <?php endif; ?>
          <a href="index.html#catalog" class="btn btn-outline">Каталогқа оралу</a>
        </div>
      </div>
      <div class="hero-card">
        <div class="book-cover cover-<?= e(strtolower($book['category_code'])) ?>" aria-hidden="true">
          <span class="cover-code"><?= e($book['category_code']) ?><?= (int)$book['id'] > 0 ? ' №' . (int)$book['id'] : '' ?></span>
          <span class="cover-title"><?= e($book['title']) ?></span>
          <span class="cover-author"><?= e($book['author']) ?></span>
        </div>
      </div>
    </div>
  </section>

  <section class="reader-section" id="reader">
    <div class="section-inner">
    <?php if ($reader): ?>
      <div class="reader-shell" data-book="<?= (int)$book['id'] ?>" data-theme="paper">
        <div class="reader-bar">
          <?php if (count($reader['toc']) > 1): ?>
            <label class="reader-toc">
              <span class="sr-only">Бөлімдер</span>
              <select id="reader-toc">
                <option value="">Бөлімдер</option>
                <?php foreach ($reader['toc'] as $t): ?>
                  <option value="<?= e($t['id']) ?>"><?= e($t['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endif; ?>
          <div class="reader-tools">
            <button type="button" data-size="-1" aria-label="Әріпті кішірейту">A−</button>
            <button type="button" data-size="1" aria-label="Әріпті үлкейту">A+</button>
            <span class="reader-sep"></span>
            <button type="button" class="theme-dot theme-paper" data-theme-set="paper" aria-label="Ашық тема"></button>
            <button type="button" class="theme-dot theme-sepia" data-theme-set="sepia" aria-label="Сепия тема"></button>
            <button type="button" class="theme-dot theme-night" data-theme-set="night" aria-label="Түнгі тема"></button>
          </div>
          <button type="button" class="reader-resume" id="reader-resume" hidden>Соңғы орыннан жалғастыру</button>
          <div class="reader-progress" aria-hidden="true"><span></span></div>
        </div>
        <article class="reader-text" id="reader-text">
          <?= $reader['html'] ?>
        </article>
        <div class="reader-end">
          <p>Оқу аяқталды. Рақмет!</p>
          <a href="my-books.php" class="btn btn-brass btn-small">Менің кітаптарым</a>
          <a href="#main" class="btn btn-outline-dark btn-small">Жоғарыға</a>
        </div>
      </div>
    <?php elseif ($hasText): ?>
      <div class="reader-locked">
        <div class="locked-lines" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="locked-card">
          <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="1.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
          <h2>Оқу үшін аккаунтқа кіріңіз</h2>
          <p>Кітаптың толық мәтіні тек тіркелген оқырмандарға ашық. Тіркелу тегін және бір минутқа да жетпейді.</p>
          <div class="locked-actions">
            <button type="button" class="btn btn-brass" data-open-login>Кіру</button>
            <a href="index.html#join" class="btn btn-outline-dark">Тіркелу</a>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="reader-info">
        <h2>Электронды мәтін әлі қосылмаған</h2>
        <p>Бұл кітаптың қағаз нұсқасы кітапхана қорында бар. Қолжетімділігін тексеру немесе қорға сұраныс беру үшін кітапханаға хабарласыңыз.</p>
        <a href="index.html#contact" class="btn btn-outline-dark">Байланыс</a>
      </div>
    <?php endif; ?>
    </div>
  </section>

  <?php $price = (int)($book['price'] ?? 0); $bookId = (int)$book['id']; ?>
  <section class="buy-section" id="buy">
    <div class="section-inner">
      <div class="buy-panel">
        <div class="buy-info">
          <p class="buy-label">Қағаз нұсқасы</p>
          <?php if ($price > 0): ?>
            <p class="buy-price"><?= e(money($price)) ?></p>
            <p class="buy-note">Бірінші тапсырысқа үйге жеткізу тегін. Кітапханадан алу — әрқашан тегін.</p>
          <?php else: ?>
            <p class="buy-price">Тегін</p>
            <p class="buy-note">Бұл кітап онлайн оқуға тегін ашық.</p>
          <?php endif; ?>
        </div>
        <?php if ($price > 0 && $bookId > 0): ?>
          <?php if ($member): ?>
            <form method="post" action="cart.php" class="buy-actions">
              <?= csrf_field() ?>
              <input type="hidden" name="book_id" value="<?= $bookId ?>">
              <button type="submit" name="action" value="add" class="btn btn-outline-dark">Себетке салу</button>
              <button type="submit" name="action" value="buy" class="btn btn-brass">Сатып алу</button>
            </form>
          <?php else: ?>
            <div class="buy-actions">
              <button type="button" class="btn btn-outline-dark" data-open-login>Себетке салу</button>
              <button type="button" class="btn btn-brass" data-open-login>Сатып алу</button>
            </div>
            <p class="buy-note buy-login-note">Сатып алу үшін алдымен аккаунтыңызға кіріңіз. Аккаунтыңыз жоқ болса, <a href="index.html#join">тіркеліңіз</a>.</p>
          <?php endif; ?>
        <?php elseif ($price > 0): ?>
          <a href="index.html#contact" class="btn btn-brass">Кітапханаға хабарласу</a>
        <?php endif; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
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
</footer>
</body>
</html>
