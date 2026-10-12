<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
function positiveId(mixed $value): int {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) respond(400, ['error' => 'ID должен быть положительным целым числом']);
    return $id;
}
if (!isset($resource) || !in_array($resource, ['categories', 'products'], true)) {
    respond(404, ['error' => 'Ресурс не найден']);
}
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    respond(405, ['error' => 'Метод не поддерживается']);
}
$id = isset($_GET['id']) ? positiveId($_GET['id']) : null;
if (in_array($method, ['PUT', 'DELETE'], true) && $id === null) {
    respond(400, ['error' => 'Укажите id в URL']);
}
$body = [];
if (in_array($method, ['POST', 'PUT'], true)) {
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') respond(415, ['error' => 'Нужен Content-Type application/json']);
    try {
        $decoded = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        respond(400, ['error' => 'Некорректный JSON']);
    }
    if (!$decoded instanceof stdClass) respond(400, ['error' => 'Тело запроса должно быть JSON объектом']);
    $body = (array)$decoded;
    if (!isset($body['name']) || !is_string($body['name']) || trim($body['name']) === '') {
        respond(400, ['error' => 'Укажите непустое строковое name']);
    }
    $name = trim($body['name']);
    if (strlen($name) > 100) respond(400, ['error' => 'name не более 100 байт UTF-8']);
    if ($resource === 'products') {
        $price = $body['price'] ?? null;
        if (!(is_int($price) || is_float($price)) || !is_finite((float)$price)
            || $price < 0 || $price > 99999999.99 || abs($price * 100 - round($price * 100)) > 0.00001) {
            respond(400, ['error' => 'price должен быть числом от 0 до 99999999.99 с максимум двумя знаками после точки']);
        }
        $categoryId = positiveId($body['category_id'] ?? null);
    }
}
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'user',
        getenv('DB_PASSWORD') ?: 'password', getenv('DB_NAME') ?: 'appDB');
    $db->set_charset('utf8mb4');
    // Имя таблицы задаётся только сервером; значения передаются параметрами.
    if ($method === 'GET') {
        $sql = $resource === 'products'
            ? 'SELECT p.id, p.name, p.price, p.category_id, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id'
            : 'SELECT id, name FROM categories';
        $rows = $id === null
            ? $db->query($sql . ' ORDER BY ' . ($resource === 'products' ? 'p.id' : 'id'))->fetch_all(MYSQLI_ASSOC)
            : $db->execute_query($sql . ' WHERE ' . ($resource === 'products' ? 'p.id' : 'id') . '=?', [$id])->fetch_all(MYSQLI_ASSOC);
        if ($id !== null && !$rows) respond(404, ['error' => 'Запись не найдена']);
        respond(200, ['data' => $id === null ? $rows : $rows[0]]);
    }
    if ($method !== 'POST') {
        $found = $db->execute_query("SELECT id FROM $resource WHERE id=?", [$id])->fetch_assoc();
        if (!$found) respond(404, ['error' => 'Запись не найдена']);
    }
    if ($method === 'DELETE') {
        $db->execute_query("DELETE FROM $resource WHERE id=?", [$id]);
        respond(200, ['message' => 'Запись удалена', 'id' => $id]);
    }
    if ($resource === 'products') {
        if (!$db->execute_query('SELECT id FROM categories WHERE id=?', [$categoryId])->fetch_assoc()) {
            respond(400, ['error' => 'Указанная категория не существует']);
        }
        if ($method === 'POST') {
            $db->execute_query('INSERT INTO products (name, price, category_id) VALUES (?, ?, ?)', [$name, $price, $categoryId]);
        } else {
            $db->execute_query('UPDATE products SET name=?, price=?, category_id=? WHERE id=?', [$name, $price, $categoryId, $id]);
        }
    } else {
        if ($method === 'POST') $db->execute_query('INSERT INTO categories (name) VALUES (?)', [$name]);
        else $db->execute_query('UPDATE categories SET name=? WHERE id=?', [$name, $id]);
    }
    if ($method === 'POST') {
        $id = $db->insert_id;
        header('Location: /api/' . $resource . '.php?id=' . $id);
    }
    $row = $db->execute_query("SELECT * FROM $resource WHERE id=?", [$id])->fetch_assoc();
    respond($method === 'POST' ? 201 : 200, ['data' => $row]);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1451) respond(409, ['error' => 'Категория содержит товары. Сначала удалите или перенесите товары']);
    if ($e->getCode() === 1452) respond(400, ['error' => 'Указанная категория не существует']);
    if ($e->getCode() === 1062) respond(409, ['error' => 'Запись с таким уникальным значением уже существует']);
    error_log($e->getMessage());
    respond(500, ['error' => 'Ошибка базы данных. Проверьте настройки и SQL инициализацию']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'Внутренняя ошибка сервера']);
}
