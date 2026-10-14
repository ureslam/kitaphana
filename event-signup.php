<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$events = [
    'children_hour' => [
        'title' => 'Балалар сағаты',
        'schedule' => 'Әр сәрсенбі, 11:00',
        'description' => '5–10 жас аралығындағы балаларға арналған ертегі оқу, сурет салу және қолөнер сабағы.',
    ],
    'reading_club' => [
        'title' => 'Ересектерге арналған оқу клубы',
        'schedule' => 'Әр жұма, 18:00',
        'description' => 'Ай сайынғы ортақ кітап талқылауы мен еркін әңгіме кеші.',
    ],
];

$eventCode = (string)($_POST['event'] ?? $_GET['event'] ?? '');
if (!isset($events[$eventCode])) {
    http_response_code(404);
    exit('Іс-шара табылмады.');
}

$event = $events[$eventCode];
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    if ($name === '') {
        $errors[] = 'Аты-жөніңізді толтырыңыз.';
    }
    if (!preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $phone)) {
        $errors[] = 'Телефон нөмірін дұрыс пішімде енгізіңіз.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email мекенжайын дұрыс енгізіңіз.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO event_registrations (event_code, full_name, phone, email) VALUES (:event, :name, :phone, :email)'
            );
            $stmt->execute([
                ':event' => $eventCode,
                ':name' => $name,
                ':phone' => $phone,
                ':email' => $email !== '' ? $email : null,
            ]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Жазылуды сақтау мүмкін болмады. Кейінірек қайталап көріңіз.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?> — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=5">
<script src="translations.js" defer></script>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<header class="site-header"><div class="header-inner"><a href="index.html" class="logo"><img src="logo-header.png" alt="SHANYRAQ" class="logo-img"></a></div></header>
<main class="form-page">
  <div class="section-inner form-page-grid">
    <div class="form-intro">
      <p class="breadcrumb"><a href="index.html">Басты бет</a> / <a href="index.html#services">Іс-шаралар</a> / <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></p>
      <h1><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8') ?></p>
      <p class="card-code"><?= htmlspecialchars($event['schedule'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="form-card">
      <?php if ($success): ?>
        <span class="card-stamp" style="width:fit-content;">ЖАЗЫЛДЫҢЫЗ</span>
        <h2>Өтінім қабылданды</h2>
        <p>Рақмет, <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>! Сізді <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?> іс-шарасына тіркедік.</p>
        <a class="btn btn-brass" href="index.html#services">Іс-шараларға оралу</a>
      <?php else: ?>
        <h2>Қатысуға жазылу</h2>
        <p class="form-note">Өрістерді толтырыңыз, біз қатысуыңызды растаймыз.</p>
        <?php if ($errors): ?>
          <ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <form method="post" class="form-card" style="border:0;box-shadow:none;padding:0;">
          <input type="hidden" name="event" value="<?= htmlspecialchars($eventCode, ENT_QUOTES, 'UTF-8') ?>">
          <label class="field"><span>Аты-жөні</span><input type="text" name="full_name" required autocomplete="name" value="<?= htmlspecialchars($name ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
          <label class="field"><span>Телефон нөмірі</span><input type="tel" name="phone" required autocomplete="tel" inputmode="tel" pattern="[0-9+() -]{7,20}" value="<?= htmlspecialchars($phone ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
          <label class="field"><span>Email (қалауы бойынша)</span><input type="email" name="email" autocomplete="email" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
          <button class="btn btn-brass" type="submit">Жазылу</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
