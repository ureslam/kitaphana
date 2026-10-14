<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/shop.php';

$member = require_member($pdo, 'cart.php');
ensure_shop_tables($pdo);
$mid = (int)$member['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        http_response_code(400);
        die('Сессия ескірген. Бетті жаңартып, қайталап көріңіз.');
    }
    $action = (string)($_POST['action'] ?? '');
    $bookId = (int)($_POST['book_id'] ?? 0);

    if ($action === 'add' || $action === 'buy') {
        $book = $bookId > 0 ? find_book($pdo, $bookId, '') : null;
        if ($book && (int)$book['price'] > 0) {
            $st = $pdo->prepare(
                'INSERT INTO cart_items (member_id, book_id, qty) VALUES (:m, :b, 1)
                 ON DUPLICATE KEY UPDATE qty = LEAST(qty + 1, ' . MAX_QTY . ')'
            );
            $st->execute([':m' => $mid, ':b' => (int)$book['id']]);
        }
        header('Location: ' . ($action === 'buy' ? 'checkout.php' : 'cart.php'));
        exit;
    }
    if ($action === 'inc' || $action === 'dec') {
        $delta = $action === 'inc' ? 1 : -1;
        $st = $pdo->prepare('UPDATE cart_items SET qty = GREATEST(1, LEAST(qty + :d, ' . MAX_QTY . ')) WHERE member_id = :m AND book_id = :b');
        $st->execute([':d' => $delta, ':m' => $mid, ':b' => $bookId]);
    } elseif ($action === 'remove') {
        $st = $pdo->prepare('DELETE FROM cart_items WHERE member_id = :m AND book_id = :b');
        $st->execute([':m' => $mid, ':b' => $bookId]);
    } elseif ($action === 'clear') {
        $st = $pdo->prepare('DELETE FROM cart_items WHERE member_id = :m');
        $st->execute([':m' => $mid]);
    }
    header('Location: cart.php');
    exit;
}

$rows = cart_rows($pdo, $mid);
$subtotal = cart_subtotal($rows);
$first = is_first_order($pdo, $mid);

$totalQty = 0;
foreach ($rows as $r) $totalQty += (int)$r['qty'];

shop_head('Себет');
?>
<main id="main">
  <section class="market-hero"><div class="section-inner">
    <p class="breadcrumb"><a href="index.html">Басты бет</a> / Себет</p>
    <h1>Себет<?php if ($rows): ?> <span class="hero-count"><?= $totalQty ?> кітап</span><?php endif; ?></h1>
  </div></section>

  <section class="book-list"><div class="section-inner">
  <?= shop_steps(1) ?>
  <?php if (!$rows): ?>
    <div class="cart-empty">
      <svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.5l2 11h10l2-8H7"/><circle cx="9.5" cy="19.5" r="1.3"/><circle cx="16.5" cy="19.5" r="1.3"/></svg>
      <h2>Себет бос</h2>
      <p>Каталогтан кітап таңдап, «Себетке салу» батырмасын басыңыз.</p>
      <a class="btn btn-brass" href="index.html#catalog">Каталогқа өту</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-list">
        <?php foreach ($rows as $r): ?>
          <article class="cart-item">
            <a href="book.php?id=<?= (int)$r['book_id'] ?>" class="cart-cover cover-<?= e(strtolower((string)$r['category_code'])) ?>" aria-hidden="true" tabindex="-1">
              <span><?= e($r['category_code']) ?></span>
            </a>
            <div class="cart-info">
              <h2><a href="book.php?id=<?= (int)$r['book_id'] ?>"><?= e($r['title']) ?></a></h2>
              <p class="book-author"><?= e($r['author']) ?></p>
              <p class="cart-unit"><?= e(money((int)$r['price'])) ?> / дана</p>
            </div>
            <form method="post" class="cart-qty" aria-label="Саны">
              <?= csrf_field() ?>
              <input type="hidden" name="book_id" value="<?= (int)$r['book_id'] ?>">
              <button type="submit" name="action" value="dec" aria-label="Азайту">−</button>
              <span><?= (int)$r['qty'] ?></span>
              <button type="submit" name="action" value="inc" aria-label="Көбейту">+</button>
            </form>
            <p class="cart-line"><?= e(money((int)$r['price'] * (int)$r['qty'])) ?></p>
            <form method="post" class="cart-del">
              <?= csrf_field() ?>
              <input type="hidden" name="book_id" value="<?= (int)$r['book_id'] ?>">
              <button type="submit" name="action" value="remove" class="cart-x" aria-label="Себеттен өшіру" title="Өшіру">&times;</button>
            </form>
          </article>
        <?php endforeach; ?>
        <div class="cart-tools">
          <a href="index.html#catalog" class="cart-more">← Кітап қосуды жалғастыру</a>
          <form method="post"><?= csrf_field() ?><button type="submit" name="action" value="clear" class="cart-remove">Себетті тазалау</button></form>
        </div>
      </div>

      <aside class="cart-summary">
        <h2>Тапсырыс құны</h2>
        <?php if ($first): ?>
          <p class="delivery-banner"><strong>Бірінші тапсырыс</strong>Үйге дейін жеткізу тегін!</p>
        <?php endif; ?>
        <div class="sum-row"><span>Кітаптар (<?= $totalQty ?>)</span><span><?= e(money($subtotal)) ?></span></div>
        <div class="sum-row"><span>Үйге жеткізу</span><span><?= $first ? 'тегін' : e(money(DELIVERY_FEE)) ?></span></div>
        <div class="sum-row"><span>Кітапханадан алу</span><span>тегін</span></div>
        <div class="sum-row sum-total"><span>Кітаптар сомасы</span><span><?= e(money($subtotal)) ?></span></div>
        <a class="btn btn-brass cart-go" href="checkout.php">Рәсімдеуге өту →</a>
        <p class="cart-pay-note">Төлем тапсырысты алған кезде жасалады.</p>
      </aside>
    </div>
  <?php endif; ?>
  </div></section>
</main>
<?php shop_foot();
