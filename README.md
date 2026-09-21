# Backend university project — практики 1.1 и 1.2

Один общий проект для практических работ по backend-разработке.

## Запуск

```bash
docker compose up --build
```

Главная страница:

- http://localhost:8080/

Практика 1.2:

- Drawer: http://localhost:8080/drawer/drawer.php?num=2
- Sorting: http://localhost:8080/sorting/sorting.php?array=8,2,5,1,10
- Server Info: http://localhost:8080/server-info/server.php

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
