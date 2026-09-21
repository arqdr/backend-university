<?php

declare(strict_types=1);
require_once __DIR__ . '/drawer_functions.php';

$error = null;
$figure = null;
$svg = null;
$numRaw = $_GET['num'] ?? null;

if ($numRaw === null || $numRaw === '') {
    $error = 'Параметр num не указан.';
} elseif (filter_var($numRaw, FILTER_VALIDATE_INT) === false) {
    $error = 'Параметр num должен быть целым числом.';
} else {
    $num = (int)$numRaw;
    if ($num < 0 || $num > MAX_DRAWER_NUM) {
        $error = 'Параметр num должен быть в диапазоне от 0 до ' . MAX_DRAWER_NUM . '.';
    } else {
        $figure = decodeFigure($num);
        $svg = renderSvg($figure);
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Drawer</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Drawer — SVG-фигура из одного целого числа</h1>
<nav><a href="/">На главную</a></nav>

<form method="get" class="form-row">
    <label for="num">num:</label>
    <input id="num" name="num" type="number" min="0" max="<?= MAX_DRAWER_NUM ?>" value="<?= htmlspecialchars((string)($numRaw ?? '2')) ?>" required>
    <button type="submit">Нарисовать</button>
</form>

<small class="muted">Биты 0–1: форма; 2–4: цвет; 5–12: ширина; 13–20: высота.</small>

<?php if ($error !== null): ?>
    <div class="error"><strong>Ошибка:</strong> <?= htmlspecialchars($error) ?></div>
<?php elseif ($figure !== null): ?>
    <div class="result">
        <p><strong>Форма:</strong> <?= htmlspecialchars($figure['shape']) ?></p>
        <p><strong>Цвет:</strong> <?= htmlspecialchars($figure['color']) ?></p>
        <p><strong>Размер ограничивающего прямоугольника:</strong> <?= (int)$figure['width'] ?> × <?= (int)$figure['height'] ?></p>
        <?= $svg ?>
    </div>
<?php endif; ?>
</body>
</html>
