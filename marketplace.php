<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$stmt = $pdo->query(
    "SELECT id, title, author, book_condition, price, description, seller_name, seller_phone, created_at
     FROM marketplace_listings WHERE status = 'active' ORDER BY created_at DESC, id DESC"
);
$listings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кітап базары — SHANYRAQ</title>
<link rel="icon" type="image/png" href="favicon.png">
<meta name="description" content="Оқырмандардың қолданылған кітаптарын сату және сатып алу алаңы.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=4">
<script src="translations.js" defer></script>
<script src="my-shanyraq.js?v=1" defer></script>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<a href="#main" class="skip-link">Мазмұнға өту</a>
<header class="site-header"><div class="header-inner"><a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a><nav class="main-nav" aria-label="Негізгі навигация"><a href="index.html#catalog">Каталог</a><a href="index.html#books">Кітаптар</a><a href="my-books.php">Менің кітаптарым</a><a href="index.html#services">Қызметтер</a><a href="index.html#contact">Байланыс</a></nav><a href="sell-book.php" class="btn btn-brass btn-small">Кітап сату</a></div></header>
<main id="main">
  <section class="market-hero"><div class="section-inner"><p class="breadcrumb"><a href="index.html">Басты бет</a> / Кітап базары</p><h1>Кітап базары</h1><p>Оқырмандар өз кітаптарын осы жерде сата алады. Хабарландыру иесімен тікелей хабарласып, кітапты келісіп алыңыз.</p></div></section>
  <section class="book-list"><div class="section-inner">
    <div class="market-actions"><p class="section-lead" style="margin:0;">Барлық жарияланған кітаптар</p><a class="btn btn-brass" href="sell-book.php">Кітапты сатуға шығару</a></div>
    <?php if (!$listings): ?>
      <div class="market-empty"><p>Әзірге хабарландыру жоқ. Алғашқы кітабыңызды сатуға шығарыңыз.</p><a class="btn btn-outline-dark" href="sell-book.php">Хабарландыру қосу</a></div>
    <?php else: ?>
      <div class="market-listings">
      <?php foreach ($listings as $listing): ?>
        <article class="market-card">
          <p class="market-meta"><?= htmlspecialchars($listing['book_condition'], ENT_QUOTES, 'UTF-8') ?> · <?= date('d.m.Y', strtotime($listing['created_at'])) ?></p>
          <h2><?= htmlspecialchars($listing['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p class="book-author"><?= htmlspecialchars($listing['author'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php if ($listing['description']): ?><p><?= nl2br(htmlspecialchars($listing['description'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
          <p class="market-price"><?= number_format((int)$listing['price'], 0, '.', ' ') ?> ₸</p>
          <?php $phone = (string)$listing['seller_phone']; $digits = preg_replace('/[^0-9+]/', '', $phone); ?>
          <button type="button" class="market-contact" data-show-phone>Сатушыға қоңырау: <?= htmlspecialchars($listing['seller_name'], ENT_QUOTES, 'UTF-8') ?></button>
          <span class="market-phone" hidden>
            <span><?= htmlspecialchars($listing['seller_name'], ENT_QUOTES, 'UTF-8') ?>:</span>
            <a href="tel:<?= htmlspecialchars($digits, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?></a>
          </span>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div></section>
</main>
<script>
document.querySelectorAll('[data-show-phone]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var box = btn.nextElementSibling;
    if (!box) return;
    box.hidden = false;
    btn.hidden = true;
  });
});
</script>
</body>
</html>
