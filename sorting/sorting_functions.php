<?php

declare(strict_types=1);

function quickSort(array $items): array
{
    $count = count($items);
    if ($count < 2) {
        return $items;
    }

    $pivot = $items[0];
    $left = [];
    $right = [];

    for ($i = 1; $i < $count; $i++) {
        if ($items[$i] <= $pivot) {
            $left[] = $items[$i];
        } else {
            $right[] = $items[$i];
        }
    }

    return array_merge(quickSort($left), [$pivot], quickSort($right));
}

function insertionSort(array $items): array
{
    for ($i = 1, $n = count($items); $i < $n; $i++) {
        $value = $items[$i];
        $j = $i - 1;
        while ($j >= 0 && $items[$j] > $value) {
            $items[$j + 1] = $items[$j];
            $j--;
        }
        $items[$j + 1] = $value;
    }
    return $items;
}

function mergeSort(array $items): array
{
    if (count($items) < 2) {
        return $items;
    }

    $middle = intdiv(count($items), 2);
    $left = mergeSort(array_slice($items, 0, $middle));
    $right = mergeSort(array_slice($items, $middle));

    $result = [];
    while ($left !== [] && $right !== []) {
        if ($left[0] <= $right[0]) {
            $result[] = array_shift($left);
        } else {
            $result[] = array_shift($right);
        }
    }

    return array_merge($result, $left, $right);
}

function selectionSort(array $items): array
{
    $n = count($items);
    for ($i = 0; $i < $n - 1; $i++) {
        $minIndex = $i;
        for ($j = $i + 1; $j < $n; $j++) {
            if ($items[$j] < $items[$minIndex]) {
                $minIndex = $j;
            }
        }
        if ($minIndex !== $i) {
            [$items[$i], $items[$minIndex]] = [$items[$minIndex], $items[$i]];
        }
    }
    return $items;
}

function shellSort(array $items): array
{
    $n = count($items);
    for ($gap = intdiv($n, 2); $gap > 0; $gap = intdiv($gap, 2)) {
        for ($i = $gap; $i < $n; $i++) {
            $temp = $items[$i];
            $j = $i;
            while ($j >= $gap && $items[$j - $gap] > $temp) {
                $items[$j] = $items[$j - $gap];
                $j -= $gap;
            }
            $items[$j] = $temp;
        }
    }
    return $items;
}

function sortByVariant(array $items, int $variant): array
{
    return match ($variant) {
        1 => quickSort($items),
        2 => insertionSort($items),
        3 => mergeSort($items),
        4 => selectionSort($items),
        5 => shellSort($items),
        default => throw new InvalidArgumentException('Неизвестный вариант сортировки.'),
    };
}

function sortingName(int $variant): string
{
    return match ($variant) {
        1 => 'Быстрая сортировка',
        2 => 'Сортировка вставками',
        3 => 'Сортировка слиянием',
        4 => 'Сортировка выбором',
        5 => 'Сортировка Шелла',
        default => 'Неизвестная сортировка',
    };
}

function parseNumberArray(string $raw): array
{
    if (trim($raw) === '') {
        throw new InvalidArgumentException('Массив не должен быть пустым.');
    }

    $parts = array_map('trim', explode(',', $raw));
    $result = [];

    foreach ($parts as $part) {
        if ($part === '' || !is_numeric($part)) {
            throw new InvalidArgumentException('Элементы массива должны быть числами, разделёнными запятыми.');
        }
        $result[] = $part + 0;
    }

    return $result;
}
