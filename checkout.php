<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/shop.php';

$member = require_member($pdo, 'checkout.php');
ensure_shop_tables($pdo);
$mid = (int)$member['id'];

$rows = cart_rows($pdo, $mid);
if (!$rows) {
    header('Location: cart.php');
    exit;
}
$subtotal = cart_subtotal($rows);
$first = is_first_order($pdo, $mid);

$values = [
    'full_name' => (string)$member['full_name'],
    'phone'     => (string)$member['phone'],
    'email'     => (string)($member['email'] ?? ''),
    'delivery'  => 'pickup',
    'address'   => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errors[] = 'Сессия ескірген. Бетті жаңартып, қайталап көріңіз.';
    }
    foreach ($values as $k => $_) {
        $values[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if (ulen($values['full_name']) < 3) $errors[] = 'Аты-жөніңізді толық жазыңыз.';
    if (!preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $values['phone'])) $errors[] = 'Телефон нөмірін дұрыс пішімде енгізіңіз.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email мекенжайын дұрыс енгізіңіз.';
    if (!in_array($values['delivery'], ['home', 'pickup'], true)) $errors[] = 'Алу тәсілін таңдаңыз.';
    if ($values['delivery'] === 'home' && ulen($values['address']) < 6) $errors[] = 'Үйге жеткізу үшін толық мекенжайды жазыңыз (қала, көше, үй, пәтер).';

    if (!$errors) {
        $fee = ($values['delivery'] === 'home' && !$first) ? DELIVERY_FEE : 0;
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                'INSERT INTO orders (member_id, full_name, phone, email, delivery_type, address, subtotal, delivery_fee, total, is_first)
                 VALUES (:m, :n, :p, :e, :d, :a, :s, :f, :t, :first)'
            );
            $st->execute([
                ':m' => $mid, ':n' => $values['full_name'], ':p' => $values['phone'], ':e' => $values['email'],
                ':d' => $values['delivery'], ':a' => $values['delivery'] === 'home' ? $values['address'] : null,
                ':s' => $subtotal, ':f' => $fee, ':t' => $subtotal + $fee, ':first' => $first ? 1 : 0,
            ]);
            $orderId = (int)$pdo->lastInsertId();
            $it = $pdo->prepare('INSERT INTO order_items (order_id, book_id, title, author, price, qty) VALUES (:o, :b, :t, :a, :p, :q)');
            foreach ($rows as $r) {
                $it->execute([':o' => $orderId, ':b' => (int)$r['book_id'], ':t' => $r['title'], ':a' => $r['author'], ':p' => (int)$r['price'], ':q' => (int)$r['qty']]);
            }
            $pdo->prepare('DELETE FROM cart_items WHERE member_id = :m')->execute([':m' => $mid]);
            $pdo->commit();
            header('Location: order-success.php?id=' . $orderId);
            exit;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Тапсырысты сақтау мүмкін болмады. Кейінірек қайталап көріңіз.';
        }
    }
}

$homeFee = $first ? 0 : DELIVERY_FEE;
$feeNow = ($values['delivery'] === 'home') ? $homeFee : 0;

shop_head('Тапсырысты рәсімдеу');
?>
<main id="main">
  <section class="market-hero"><div class="section-inner">
    <p class="breadcrumb"><a href="index.html">Басты бет</a> / <a href="cart.php">Себет</a> / Рәсімдеу</p>
    <h1>Тапсырысты рәсімдеу</h1>
  </div></section>

  <section class="book-list"><div class="section-inner">
    <?= shop_steps(2) ?>
    <?php if ($errors): ?>
      <ul class="form-errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <div class="cart-layout">
      <form method="post" class="form-card checkout-form" id="checkout-form" novalidate>
        <?= csrf_field() ?>
        <h2>Байланыс деректері</h2>
        <label class="field"><span>Аты-жөні</span>
          <input type="text" name="full_name" required autocomplete="name" value="<?= e($values['full_name']) ?>"></label>
        <label class="field"><span>Телефон нөмірі</span>
          <input type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="+7 7__ ___ __ __" value="<?= e($values['phone']) ?>"></label>
        <label class="field"><span>Email</span>
          <input type="email" name="email" required autocomplete="email" value="<?= e($values['email']) ?>"></label>

        <h2>Қалай алғыңыз келеді?</h2>
        <label class="delivery-option">
          <input type="radio" name="delivery" value="home" <?= $values['delivery'] === 'home' ? 'checked' : '' ?>>
          <span><strong>Үйге дейін жеткізу</strong>
            <small><?= $first ? 'Бірінші тапсырысыңызға жеткізу тегін!' : 'Жеткізу бағасы: ' . e(money(DELIVERY_FEE)) ?></small></span>
        </label>
        <label class="field" id="address-field" <?= $values['delivery'] === 'home' ? '' : 'hidden' ?>>
          <span>Үйдің мекенжайы</span>
          <input type="text" name="address" autocomplete="street-address" placeholder="Қала, көше, үй, пәтер" value="<?= e($values['address']) ?>">
        </label>
        <label class="delivery-option">
          <input type="radio" name="delivery" value="pickup" <?= $values['delivery'] === 'pickup' ? 'checked' : '' ?>>
          <span><strong>Кітапханаға келіп алып кету</strong>
            <small><?= e(PICKUP_ADDRESS) ?><br><?= e(PICKUP_HOURS) ?> · тегін</small></span>
        </label>

        <p class="form-note">Төлем тапсырысты алған кезде жасалады (кітапханада немесе курьерге). Сайтта карта деректері сұралмайды.</p>
        <button type="submit" class="btn btn-brass">Тапсырысты растау</button>
      </form>

      <aside class="cart-summary">
        <h2>Сіздің тапсырысыңыз</h2>
        <?php foreach ($rows as $r): ?>
          <div class="sum-row"><span><?= e($r['title']) ?> × <?= (int)$r['qty'] ?></span><span><?= e(money((int)$r['price'] * (int)$r['qty'])) ?></span></div>
        <?php endforeach; ?>
        <div class="sum-row"><span>Кітаптар</span><span><?= e(money($subtotal)) ?></span></div>
        <div class="sum-row"><span>Жеткізу</span><span id="sum-fee"><?= $feeNow > 0 ? e(money($feeNow)) : 'тегін' ?></span></div>
        <div class="sum-row sum-total"><span>Барлығы</span><span id="sum-total"><?= e(money($subtotal + $feeNow)) ?></span></div>
        <a class="cart-remove" href="cart.php">← Себетке оралу</a>
      </aside>
    </div>
  </div></section>
</main>
<script>
(function () {
  var form = document.getElementById('checkout-form');
  var field = document.getElementById('address-field');
  var feeEl = document.getElementById('sum-fee');
  var totalEl = document.getElementById('sum-total');
  var subtotal = <?= (int)$subtotal ?>;
  var homeFee = <?= (int)$homeFee ?>;
  function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸'; }
  function update() {
    var home = form.elements.delivery.value === 'home';
    field.hidden = !home;
    var fee = home ? homeFee : 0;
    feeEl.textContent = fee > 0 ? fmt(fee) : 'тегін';
    totalEl.textContent = fmt(subtotal + fee);
  }
  Array.prototype.forEach.call(form.elements.delivery, function (r) { r.addEventListener('change', update); });
  update();
})();
</script>
<?php shop_foot();
