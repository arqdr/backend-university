# Backend university project — практики 1.1–5.2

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
- [Профиль и PDF](http://localhost:8080/practice4/)
- [Статистика заказов](http://localhost:8080/stats/)

Для сохранения существующей базы запустите обновлённый проект из той же папки
с тем же именем проекта Compose. Том `db_data` хранит данные MySQL.
`init.sql` выполняется при создании пустой базы. Если в томе осталась только
база из первой практики и таблиц `categories` и `products` ещё нет, после
запуска добавьте их командой:

```powershell
docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" < /opt/practice2.sql'
```

## Практика 4

Если том MySQL уже использовался, добавьте новые таблицы после запуска
контейнеров. Команду можно повторить, существующие таблицы и записи сохранятся.
При первом запуске с пустым томом этот SQL выполняется автоматически.

```powershell
docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" < /docker-entrypoint-initdb.d/zz-practice4.sql'
```

1. Откройте [профиль](http://localhost:8080/practice4/). Введите имя для
   приветствия, выберите тёмную тему и English, затем сохраните настройки.
2. Обновите страницу. Сохранённые имя, тема и язык применяются сервером.
   Окно InPrivate или другой браузер покажет настройки новой сессии.
3. Загрузите PDF до 5 МБ. Нажмите **Download** или **Скачать** в списке
   документов. Другой браузер с отдельной сессией получит `404` по той же ссылке.

Браузер передаёт cookie `MARKETSESSID` с идентификатором сессии. PHP хранит
данные `$_SESSION` в таблице `practice4_sessions`. Имя используется для
приветствия. Байты PDF хранятся в `practice4_pdfs.content` как `MEDIUMBLOB`
и доступны сессии, в которой файл был загружен. Сессия истекает через два часа
без запросов к профилю. Когда сборщик удаляет истёкшую сессию из базы,
MySQL удаляет и связанные PDF.

Чтобы на защите показать проверку MySQL, выведите только сводные данные:

```powershell
$sql = 'SELECT COUNT(*) AS active_sessions FROM practice4_sessions WHERE expires_at > UNIX_TIMESTAMP();'
$sql += ' SELECT filename, size_bytes, OCTET_LENGTH(content) AS blob_bytes FROM practice4_pdfs;'
$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER $MYSQL_DATABASE --table'
```

## Практика 5.1

`docker compose up -d --build --wait` собирает образ Apache/PHP с GD и
FreeType. Composer устанавливает FakerPHP и JpGraph из `composer.lock`.
Скрипт `bin/generate-fixtures.php` при сборке создаёт 60 учебных заказов
с шестью полями. Набор воспроизводится из фиксированного seed и хранится в
`/opt/backend/orders.json` отдельно от товаров в MySQL.

Откройте [статистику](http://localhost:8080/stats/) и щёлкните по графикам.
Столбцы показывают число заказов по категориям, линия — выручку по месяцам,
секторы — доли заказов по количеству единиц. JpGraph строит три изображения
840 × 460, а GD наносит на каждое полупрозрачную подпись «Кудрявцев А.С.».

```powershell
docker compose exec -T web php /opt/backend/bin/generate-fixtures.php
docker compose exec -T web composer --working-dir=/opt/backend check-platform-reqs
curl.exe -I 'http://localhost:8080/stats/?chart=categories'
curl.exe -I 'http://localhost:8080/stats/?chart=revenue'
curl.exe -I 'http://localhost:8080/stats/?chart=quantity'
```

Для разработки зависимостей используйте `composer require`, а для установки
уже зафиксированных версий — `composer install`. В этом проекте зависимости
устанавливаются внутри Docker. `vendor/` хранится в образе.

## Практика 5.2

Каталог разделён по принципу чистой архитектуры. `EntryData` проверяет поля,
`Catalog` выполняет сценарии и зависит от интерфейса `CatalogRepository`,
а `MySqlCatalogRepository` реализует этот интерфейс. Связь между классами
настраивается в `api/common.php`. Composer загружает классы по PSR-4.

В HTTP-слое используется MVC. Контроллеры принимают запросы, модель хранит
правила и выполняет сценарии, представления формируют JSON или HTML. В профиле
SQL для PDF вынесен в `PdfRepository`. Статистика читает заказы через
интерфейс `OrderSource`, а построение графиков осталось в адаптере JpGraph.

После обновления пересоберите образ. У практик 5.1–5.2 нет новых миграций.
Маршруты и ответы API сохранены. Для быстрой проверки откройте
`/api/products.php`, `/practice4/` и `/stats/`, а затем выполните сценарий
CRUD из раздела ниже.

## Предыдущие практики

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
