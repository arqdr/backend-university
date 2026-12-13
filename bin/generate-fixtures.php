<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$faker = Faker\Factory::create('ru_RU');
$faker->seed(501);
$categories = ['Электроника', 'Книги', 'Дом', 'Спорт'];
$orders = [];
for ($id = 1; $id <= 60; $id++) {
    $orders[] = [
        'id' => $id,
        'orderedAt' => $faker->dateTimeBetween('2026-01-01', '2026-06-30 23:59:59', 'UTC')->format('Y-m-d'),
        'category' => $faker->randomElement($categories),
        'city' => $faker->city(),
        'quantity' => $faker->numberBetween(1, 6),
        'unitPrice' => $faker->numberBetween(200, 4000),
    ];
}

$target = $root . '/orders.json';
$json = json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
if (file_put_contents($target, $json . PHP_EOL) === false) {
    throw new RuntimeException('Cannot write order fixtures');
}
echo count($orders) . " order fixtures written\n";
