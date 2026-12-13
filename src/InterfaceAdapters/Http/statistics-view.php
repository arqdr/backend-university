<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Статистика заказов</title>
    <link rel="stylesheet" href="/stats/style.css">
</head>
<body>
<main>
    <header>
        <a href="/">На главную</a>
        <h1>Статистика заказов</h1>
        <p>Учебная выборка за январь–июнь 2026 г.</p>
        <dl class="totals">
            <div><dt>Заказов</dt><dd><?= $summary['count'] ?></dd></div>
            <div><dt>Выручка</dt><dd><?= number_format($summary['revenue'], 0, '.', ' ') ?> ₽</dd></div>
        </dl>
    </header>
    <section class="charts" aria-label="Графики заказов">
        <?php foreach ($charts as $key => [$title, $type]): ?>
            <figure>
                <figcaption><?= $h($type) ?></figcaption>
                <a href="?chart=<?= $h($key) ?>"><img src="?chart=<?= $h($key) ?>" width="840" height="460" alt="<?= $h($title) ?>"></a>
            </figure>
        <?php endforeach; ?>
    </section>
    <section class="samples">
        <h2>Пример исходных заказов</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>ID</th><th>Дата</th><th>Категория</th><th>Город</th><th>Кол-во</th><th>Цена, ₽</th></tr></thead>
                <tbody>
                <?php foreach ($summary['samples'] as $order): ?>
                    <tr>
                        <td><?= $order['id'] ?></td><td><?= $h($order['orderedAt']) ?></td>
                        <td><?= $h($order['category']) ?></td><td><?= $h($order['city']) ?></td>
                        <td><?= $order['quantity'] ?></td><td><?= $order['unitPrice'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
