<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/inc/auth.php';

$redirect = (string)($_GET['redirect'] ?? $_POST['redirect'] ?? 'my-books.php');
if (!preg_match('/^[a-zA-Z0-9\-_]+\.php(\?(id=\d+|t=[A-Za-z0-9%._~\-]+))?$/', $redirect)) {
    $redirect = 'my-books.php';
}

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

function json_reply(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!empty($_SESSION['member_id'])) {
    if ($isAjax) {
        json_reply(['ok' => true, 'redirect' => $redirect]);
    }
    header('Location: ' . $redirect);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($phone === '' || $password === '') {
        $errors[] = 'Телефон нөмірі мен құпия сөзді толтырыңыз.';
    } else {
        // Телефон нөмірін пробелсіз де, пробелмен де іздеу
        $clean_phone = str_replace([' ', '-', '(', ')'], '', $phone);
        $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM members WHERE phone = :phone OR REPLACE(REPLACE(REPLACE(REPLACE(phone, " ", ""), "-", ""), "(", ""), ")", "") = :clean_phone');
        $stmt->execute([
            ':phone'       => $phone,
            ':clean_phone' => $clean_phone
        ]);
        $member = $stmt->fetch();

        if (!$member || empty($member['password_hash']) || !password_verify($password, $member['password_hash'])) {
            $errors[] = 'Телефон нөмірі немесе құпия сөз қате.';
        } else {
            session_regenerate_id(true);
            $_SESSION['member_id']   = (int)$member['id'];
            $_SESSION['member_name'] = $member['full_name'];
            if ($isAjax) {
                json_reply(['ok' => true, 'redirect' => $redirect]);
            }
            header('Location: ' . $redirect);
            exit;
        }
    }
}

if ($isAjax && $errors) {
    json_reply(['ok' => false, 'errors' => $errors], 422);
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кіру — Кітап Шаңырағы</title>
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
  <div class="section-inner" style="max-width:440px;">
    <p class="breadcrumb"><a href="index.html">Басты бет</a> / Кіру</p>
    <h1>Аккаунтқа кіру</h1>
    <?php if ($errors): ?>
      <ul class="form-errors">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form method="post" class="form-card">
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') ?>">
      <label class="field">
        <span>Телефон нөмірі</span>
        <input type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="+7 7__ ___ __ __" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
      </label>
      <label class="field">
        <span>Құпия сөз</span>
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button type="submit" class="btn btn-brass">Кіру</button>
    </form>
    <p class="form-note" style="margin-top:16px;">
      Аккаунтыңыз жоқ па?
      <a href="index.html#join" style="color:var(--brass-dark);">Тіркеліңіз</a>.
    </p>
  </div>
</main>
</body>
</html> 