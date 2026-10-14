<?php
declare(strict_types=1);

// Кітаптың мәтін файлының жолын қайтарады (жоқ болса — бос жол).
// Алдымен texts/<id>.md, содан кейін texts/map.php бойынша кітап атауымен іздейді.
function book_text_path(array $book): string {
    $dir = __DIR__ . '/../texts/';
    $byId = $dir . (int)$book['id'] . '.md';
    if (is_file($byId)) return $byId;
    $map = is_file($dir . 'map.php') ? require $dir . 'map.php' : [];
    $title = (string)($book['title'] ?? '');
    if ($title !== '' && isset($map[$title]) && is_file($dir . $map[$title])) {
        return $dir . $map[$title];
    }
    return '';
}
