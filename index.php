<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Backend project</title>
    <link rel="stylesheet" href="style.css" type="text/css">
</head>
<body>
<h1>Backend project</h1>
<nav>
    <a href="/delivery.html">Доставка</a>
    <a href="/contacts.html">Контакты</a>
    <a href="/drawer/drawer.php?num=2">Drawer</a>
    <a href="/sorting/sorting.php?array=8,2,5,1,10">Sorting</a>
    <a href="/server-info/server.php">Server Info</a>
    <a href="/practice4/">Профиль и PDF</a>
    <a href="/stats/">Статистика</a>
</nav>

<h2>Таблица пользователей данного продукта</h2>
<table>
    <tr><th>Id</th><th>Name</th><th>Surname</th></tr>
<?php
$mysqli = new mysqli("db", "user", "password", "appDB");
if ($mysqli->connect_error) {
    echo '<tr><td colspan="3">Ошибка подключения к БД: ' . htmlspecialchars($mysqli->connect_error) . '</td></tr>';
} else {
    $result = $mysqli->query("SELECT * FROM users");
    if ($result) {
        foreach ($result as $row) {
            echo '<tr><td>' . (int)$row['ID'] . '</td><td>'
                . htmlspecialchars($row['name']) . '</td><td>'
                . htmlspecialchars($row['surname']) . '</td></tr>';
        }
    }
    $mysqli->close();
}
?>
</table>

<?php phpinfo(); ?>
</body>
</html>
