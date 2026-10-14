<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/shop.php';

$member = require_member($pdo, 'my-books.php');
ensure_shop_tables($pdo);

$st = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND member_id = :m');
$st->execute([':id' => (int)($_GET['id'] ?? 0), ':m' => (int)$member['id']]);
$order = $st->fetch();
if (!$order) {
    header('Location: cart.php');
    exit;
}
$st = $pdo->prepare('SELECT title, author, price, qty FROM order_items WHERE order_id = :o');
$st->execute([':o' => (int)$order['id']]);
$items = $st->fetchAll();

shop_head('Тапсырыс қабылданды');
?>
<main id="main">
  <section class="market-hero"><div class="section-inner">
    <p class="breadcrumb"><a href="index.html">Басты бет</a> / Тапсырыс</p>
    <h1>Рахмет! Тапсырыс қабылданды</h1>
    <p>Тапсырыс нөмірі: <strong>№<?= (int)$order['id'] ?></strong>. Жақын арада сізбен <?= e($order['phone']) ?> нөмірі арқылы байланысамыз.</p>
  </div></section>
  <section class="book-list"><div class="section-inner">
    <?= shop_steps(4) ?>
    <div class="cart-summary success-card">
      <?php foreach ($items as $it): ?>
        <div class="sum-row"><span><?= e($it['title']) ?> × <?= (int)$it['qty'] ?></span><span><?= e(money((int)$it['price'] * (int)$it['qty'])) ?></span></div>
      <?php endforeach; ?>
      <div class="sum-row"><span>Жеткізу</span><span><?= (int)$order['delivery_fee'] > 0 ? e(money((int)$order['delivery_fee'])) : 'тегін' ?></span></div>
      <div class="sum-row sum-total"><span>Барлығы</span><span><?= e(money((int)$order['total'])) ?></span></div>
      <p class="form-note">
        <?php if ($order['delivery_type'] === 'home'): ?>
          <strong>Үйге жеткізу:</strong> <?= e($order['address']) ?>
        <?php else: ?>
          <strong>Кітапханадан алу:</strong> <?= e(PICKUP_ADDRESS) ?> · <?= e(PICKUP_HOURS) ?>
        <?php endif; ?>
        <br>Төлем тапсырысты алған кезде жасалады.
      </p>
      <a class="btn btn-brass" href="index.html#catalog">Каталогқа оралу</a>
    </div>
  </div></section>
</main>
<?php shop_foot();
