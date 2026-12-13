<?php
declare(strict_types=1);

namespace Marketplace\Domain\Catalog;

use InvalidArgumentException;

final readonly class EntryData
{
    private function __construct(
        public string $name,
        public int|float|null $price = null,
        public ?int $categoryId = null,
    ) {
    }

    public static function from(Resource $resource, array $fields): self
    {
        if (!isset($fields['name']) || !is_string($fields['name']) || trim($fields['name']) === '') {
            throw new InvalidArgumentException('Укажите непустое строковое name');
        }
        $name = trim($fields['name']);
        if (strlen($name) > 100) {
            throw new InvalidArgumentException('name не более 100 байт UTF-8');
        }
        if ($resource === Resource::Categories) {
            return new self($name);
        }

        $price = $fields['price'] ?? null;
        if (!(is_int($price) || is_float($price)) || !is_finite((float)$price)
            || $price < 0 || $price > 99999999.99 || abs($price * 100 - round($price * 100)) > 0.00001
        ) {
            throw new InvalidArgumentException('price должен быть числом от 0 до 99999999.99 с максимум двумя знаками после точки');
        }
        return new self($name, $price, self::positiveId($fields['category_id'] ?? null));
    }

    public static function positiveId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException('ID должен быть положительным целым числом');
        }
        return $id;
    }
}
