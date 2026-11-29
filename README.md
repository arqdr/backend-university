# Backend university project — практики 1.1, 1.2, 2 и 3

Один общий проект для практических работ по backend-разработке.

## Запуск

```powershell
docker compose up -d --build
docker compose ps
docker compose exec nginx nginx -t
```

Откройте Docker Desktop и выполните команды в папке проекта. По умолчанию порт
`8080` на локальном компьютере ведёт в NGINX. NGINX отдаёт две HTML-страницы
из своего образа. Остальные запросы он передаёт Apache с PHP по внутренней
сети Compose. PHP обращается к MySQL по имени `db`.

- [Доставка](http://localhost:8080/delivery.html)
- [Контакты и реквизиты](http://localhost:8080/contacts.html)
- [Главная с таблицей пользователей](http://localhost:8080/)
- [Категории](http://localhost:8080/api/categories.php)
- [Товары](http://localhost:8080/api/products.php)

Для сохранения существующей базы запустите обновлённый проект из той же папки
с тем же именем проекта Compose. Том `db_data` хранит данные MySQL.
`init.sql` выполняется при создании пустой базы. Если в томе осталась только
база из первой практики и таблиц `categories` и `products` ещё нет, после
запуска добавьте их командой:

```powershell
docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" < /opt/practice2.sql'
```

Практика 1.2:

- Drawer: http://localhost:8080/drawer/drawer.php?num=2
- Sorting: http://localhost:8080/sorting/sorting.php?array=8,2,5,1,10
- Server Info: http://localhost:8080/server-info/server.php

## Проверка NGINX через PowerShell

```powershell
$base = 'http://localhost:8080'
curl.exe -I "$base/delivery.html"
curl.exe -I "$base/contacts.html"
curl.exe -i "$base/sorting/sorting.php?array=8,2,5,1,10"
curl.exe -i "$base/api/products.php"
```

Первые две команды показывают заголовки статических страниц. Последние две
показывают тело ответа PHP и HTTP-статус. Сделайте снимок `docker compose ps`,
откройте обе HTML-страницы в браузере и сохраните снимки страниц и динамических
ответов для отчёта.

## CRUD для защиты

1. Посмотрите текущее содержимое базы.

   ```powershell
   $base = 'http://localhost:8080'
   $categories = "$base/api/categories.php"
   $products = "$base/api/products.php"
   curl.exe -i $categories
   curl.exe -i $products
   $json = Join-Path ([System.IO.Path]::GetTempPath()) ("market-" + [guid]::NewGuid() + ".json")
   $header = 'Content-Type: application/json'
   ```

2. Создайте категорию и товар. После каждого ответа `201 Created` введите
   фактический `data.id` из соответствующего ответа. Если создание вернуло
   ошибку, исправьте её перед дальнейшими командами.

   ```powershell
   $categoryName = 'Defense-' + (Get-Date -Format 'yyyyMMddHHmmssfff')
   @{name = $categoryName} | ConvertTo-Json | Set-Content -LiteralPath $json -Encoding Ascii
   curl.exe -i -H $header --data-binary "@$json" $categories
   $cid = [int](Read-Host 'ID созданной категории')

   @{name = 'Demo product'; price = 100; category_id = $cid} | ConvertTo-Json | Set-Content -LiteralPath $json -Encoding Ascii
   curl.exe -i -H $header --data-binary "@$json" $products
   $pid = [int](Read-Host 'ID созданного товара')
   ```

3. Получите записи, обновите их через PUT и повторите GET. Для товара PUT
   передаёт имя, цену и идентификатор категории.

   ```powershell
   curl.exe -i "${categories}?id=$cid"
   curl.exe -i "${products}?id=$pid"

   @{name = "$categoryName-updated"} | ConvertTo-Json | Set-Content -LiteralPath $json -Encoding Ascii
   curl.exe -i -X PUT -H $header --data-binary "@$json" "${categories}?id=$cid"
   @{name = 'Updated demo product'; price = 150; category_id = $cid} | ConvertTo-Json | Set-Content -LiteralPath $json -Encoding Ascii
   curl.exe -i -X PUT -H $header --data-binary "@$json" "${products}?id=$pid"
   curl.exe -i "${products}?id=$pid"
   ```

4. Проверьте ограничение базы. Первая попытка удалить категорию возвращает
   `409 Conflict`. Удалите созданный товар, затем категорию. GET удалённого
   товара возвращает `404 Not Found`.

   ```powershell
   curl.exe -i -X DELETE "${categories}?id=$cid"
   curl.exe -i -X DELETE "${products}?id=$pid"
   curl.exe -i -X DELETE "${categories}?id=$cid"
   curl.exe -i "${products}?id=$pid"
   Remove-Item -LiteralPath $json
   ```

В примерах значения состоят из ASCII, чтобы JSON одинаково записывался без BOM
в Windows PowerShell 5.1 и PowerShell 7. Для кириллицы в PowerShell 7
используйте `Set-Content -Encoding utf8NoBOM`.

## Сортировка по варианту

В файле `sorting/sorting.php` есть строка:

```php
const SORTING_VARIANT = 1;
```

Значения:

1. Быстрая сортировка
2. Сортировка вставками
3. Сортировка слиянием
4. Сортировка выбором
5. Сортировка Шелла

Когда известен номер варианта, достаточно поменять одну цифру.

## Проверка простых ошибок

- Drawer без параметра: `/drawer/drawer.php`
- Drawer с нецелым параметром: `/drawer/drawer.php?num=abc`
- Sorting без параметра: `/sorting/sorting.php`
- Sorting с неправильным элементом: `/sorting/sorting.php?array=5,abc,2`
