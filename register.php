<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html#join');
    exit;
}

$name     = trim((string)($_POST['full_name'] ?? ''));
$phone    = trim((string)($_POST['phone'] ?? ''));
$email    = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

$errors = [];

if ($name === '') {
    $errors[] = 'Аты-жөніңізді толтырыңыз.';
}
if ($phone === '') {
    $errors[] = 'Телефон нөмірін толтырыңыз.';
} elseif (!preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $phone)) {
    $errors[] = 'Телефон нөмірінің пішімі дұрыс емес.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email мекенжайы дұрыс емес.';
}
if (strlen($password) < 6) {
    $errors[] = 'Құпия сөз кемінде 6 таңбадан тұруы керек.';
}

$success = false;

if (!$errors) {
    try {
        $check = $pdo->prepare('SELECT id FROM members WHERE phone = :phone');
        $check->execute([':phone' => $phone]);

        if ($check->fetch()) {
            $errors[] = 'Бұл телефон нөмірімен тіркелген оқырман бар. Кіру бетін қолданыңыз.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO members (full_name, phone, email, password_hash, created_at)
                 VALUES (:name, :phone, :email, :password_hash, NOW())'
            );
            $stmt->execute([
                ':name'          => $name,
                ':phone'         => $phone,
                ':email'         => $email !== '' ? $email : null,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            $_SESSION['member_id']   = (int)$pdo->lastInsertId();
            $_SESSION['member_name'] = $name;
            $success = true;
        }
    } catch (PDOException $e) {
        $errors[] = 'Дерекқор қатесі: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $success ? 'Тіркелу сәтті аяқталды' : 'Тіркеу аяқталмады' ?> — Кітап Шаңырағы</title>
<link rel="icon" type="image/png" href="favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=5">
<script src="translations.js" defer></script>
<style>
  .result-wrap{min-height:70vh;display:flex;align-items:center;justify-content:center;padding:48px 24px;background:var(--paper);}
  .result-card{max-width:440px;width:100%;background:var(--paper-card);border:1px solid var(--brass);box-shadow:var(--shadow);padding:40px 32px;text-align:center;}
  .result-card h1{font-size:1.5rem;}
  .result-card ul{text-align:left;color:var(--stamp-red);margin:16px 0;padding-left:18px;list-style:disc;}
  .result-card li{margin-bottom:8px;font-size:0.92rem;}
  .result-card .btn{margin-top:20px;}
</style>
<script src="effects.js?v=1" defer></script>
</head>
<body>
<div class="result-wrap">
  <div class="result-card">
    <?php if ($success): ?>
      <span class="card-stamp" style="display:inline-block;margin-bottom:14px;">ТІРКЕЛДІ</span>
      <h1>Рахмет, <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>!</h1>
      <p>Сіз кітапхана мүшелігіне тіркелдіңіз. Кітапхана картаңызды алу үшін жеке куәлігіңізбен кітапханаға келуіңізді сұраймыз.</p>
      <?php if (!empty($_SESSION['return_to']) && preg_match('/^book\.php\?id=\d+$/', $_SESSION['return_to'])): ?>
        <a href="<?= htmlspecialchars($_SESSION['return_to'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-brass">Кітапты оқуды жалғастыру</a>
        <a href="my-books.php" class="btn btn-outline-dark">Менің кітаптарым</a>
      <?php else: ?>
        <a href="my-books.php" class="btn btn-brass">Менің кітаптарым</a>
      <?php endif; ?>
    <?php else: ?>
      <h1>Тіркеу аяқталмады</h1>
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <a href="index.html#join" class="btn btn-brass">Басты бетке оралу</a>
  </div>
</div>
</body>
</html>
