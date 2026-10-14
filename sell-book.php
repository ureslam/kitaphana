<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$errors = [];
$success = false;
$values = ['title' => '', 'author' => '', 'book_condition' => '', 'price' => '', 'description' => '', 'seller_name' => '', 'seller_phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    if ($values['title'] === '' || $values['author'] === '' || $values['book_condition'] === '' || $values['seller_name'] === '') {
        $errors[] = 'Міндетті өрістерді толтырыңыз.';
    }
    if (filter_var($values['price'], FILTER_VALIDATE_INT) === false || (int)$values['price'] < 1) {
        $errors[] = 'Бағасын теңгемен, 0-ден үлкен сан ретінде енгізіңіз.';
    }
    if (!preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $values['seller_phone'])) {
        $errors[] = 'Телефон нөмірін дұрыс пішімде енгізіңіз.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO marketplace_listings (title, author, book_condition, price, description, seller_name, seller_phone)
                 VALUES (:title, :author, :book_condition, :price, :description, :seller_name, :seller_phone)'
            );
            $stmt->execute([
                ':title' => $values['title'], ':author' => $values['author'], ':book_condition' => $values['book_condition'],
                ':price' => (int)$values['price'], ':description' => $values['description'] ?: null,
                ':seller_name' => $values['seller_name'], ':seller_phone' => $values['seller_phone'],
            ]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Хабарландыруды сақтау мүмкін болмады. Кейінірек қайталап көріңіз.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="kk">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Кітапты сатуға шығару — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css?v=6"><script src="effects.js?v=1" defer></script>
</head>
<script src="translations.js" defer></script>
<body>
<header class="site-header"><div class="header-inner"><a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a></div></header>
<main class="form-page"><div class="section-inner form-page-grid"><div class="form-intro"><p class="breadcrumb"><a href="index.html">Басты бет</a> / <a href="marketplace.php">Кітап базары</a> / Кітап сату</p><h1>Кітапты сатуға шығарыңыз</h1><p>Кітап туралы ақпаратты толтырыңыз. Хабарландыру базар бетінде жарияланады, ал сатып алушылар сізбен телефон арқылы байланыса алады.</p></div><div class="form-card">
<?php if ($success): ?>
  <span class="card-stamp" style="width:fit-content;">ЖАРИЯЛАНДЫ</span><h2>Хабарландыру қосылды</h2><p>Кітабыңыз «Кітап базары» бөліміне орналастырылды.</p><a class="btn btn-brass" href="marketplace.php">Хабарландыруларды көру</a>
<?php else: ?>
  <h2>Кітап туралы мәлімет</h2><p class="form-note">Телефон нөмірі тек хабарландырудағы сатушымен байланысу үшін көрсетіледі.</p>
  <?php if ($errors): ?><ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
  <form method="post" class="form-card" style="border:0;box-shadow:none;padding:0;">
    <label class="field"><span>Кітап атауы</span><input name="title" required maxlength="200" value="<?= htmlspecialchars($values['title'], ENT_QUOTES, 'UTF-8') ?>"></label>
    <label class="field"><span>Автор</span><input name="author" required maxlength="150" value="<?= htmlspecialchars($values['author'], ENT_QUOTES, 'UTF-8') ?>"></label>
    <label class="field"><span>Кітап күйі</span><select name="book_condition" required><option value="">Таңдаңыз</option><?php foreach (['Жаңа', 'Өте жақсы', 'Жақсы', 'Қолданылған'] as $condition): ?><option value="<?= $condition ?>"<?= $values['book_condition'] === $condition ? ' selected' : '' ?>><?= $condition ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Бағасы, ₸</span><input type="number" name="price" required min="1" step="1" inputmode="numeric" value="<?= htmlspecialchars($values['price'], ENT_QUOTES, 'UTF-8') ?>"></label>
    <label class="field"><span>Қысқаша сипаттама (қалауы бойынша)</span><textarea name="description" rows="4" maxlength="1000"><?= htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
    <label class="field"><span>Сатушының аты</span><input name="seller_name" required maxlength="150" autocomplete="name" value="<?= htmlspecialchars($values['seller_name'], ENT_QUOTES, 'UTF-8') ?>"></label>
    <label class="field"><span>Телефон нөмірі</span><input type="tel" name="seller_phone" required inputmode="tel" autocomplete="tel" pattern="[0-9+() -]{7,20}" value="<?= htmlspecialchars($values['seller_phone'], ENT_QUOTES, 'UTF-8') ?>"></label>
    <button class="btn btn-brass" type="submit">Хабарландыруды жариялау</button>
  </form>
<?php endif; ?>
</div></div></main>
</body></html>
