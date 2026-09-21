<?php

declare(strict_types=1);
require_once __DIR__ . '/sorting_functions.php';

// Поставь сюда свой номер варианта 1..5.
const SORTING_VARIANT = 1;

$error = null;
$source = null;
$sorted = null;
$arrayRaw = $_GET['array'] ?? null;

if ($arrayRaw === null) {
    $error = 'Параметр array не указан.';
} else {
    try {
        $source = parseNumberArray($arrayRaw);
        $sorted = sortByVariant($source, SORTING_VARIANT);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Sorting</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Sorting</h1>
<nav><a href="/">На главную</a></nav>

<div class="info-card">
    <strong>Текущий вариант:</strong> <?= SORTING_VARIANT ?> — <?= htmlspecialchars(sortingName(SORTING_VARIANT)) ?>
</div>

<form method="get" class="form-row">
    <label for="array">Массив:</label>
    <input id="array" name="array" type="text" value="<?= htmlspecialchars((string)($arrayRaw ?? '8,2,5,1,10')) ?>" placeholder="8,2,5,1,10" required>
    <button type="submit">Сортировать</button>
</form>

<?php if ($error !== null): ?>
    <div class="error"><strong>Ошибка:</strong> <?= htmlspecialchars($error) ?></div>
<?php else: ?>
    <div class="result">
        <p><strong>Исходный массив:</strong> <?= htmlspecialchars(implode(', ', $source)) ?></p>
        <p><strong>Отсортированный массив:</strong> <?= htmlspecialchars(implode(', ', $sorted)) ?></p>
    </div>
<?php endif; ?>
</body>
</html>
