<?php

declare(strict_types=1);
require_once __DIR__ . '/server_functions.php';

$information = getServerInformation();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Server Info</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<h1>Информационно-административная страница сервера</h1>
<nav><a href="/">На главную</a></nav>

<?php foreach ($information as $command => $output): ?>
    <section class="info-card">
        <h2><?= htmlspecialchars($command) ?></h2>
        <pre><?= htmlspecialchars($output) ?></pre>
    </section>
<?php endforeach; ?>
</body>
</html>
