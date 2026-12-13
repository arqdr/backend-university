<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure\Catalog;

use InvalidArgumentException;
use Marketplace\Application\Catalog\CatalogConflict;
use Marketplace\Application\Catalog\CatalogRepository;
use Marketplace\Domain\Catalog\EntryData;
use Marketplace\Domain\Catalog\Resource;
use Marketplace\Infrastructure\MySqlConnection;
use mysqli_sql_exception;
use OutOfBoundsException;

final readonly class MySqlCatalogRepository implements CatalogRepository
{
    public function __construct(private MySqlConnection $connection)
    {
    }

    public function listing(Resource $resource): array
    {
        [$sql, $key] = $this->readQuery($resource);
        return $this->connection->get()->query("$sql ORDER BY $key")->fetch_all(MYSQLI_ASSOC);
    }

    public function find(Resource $resource, int $id): ?array
    {
        [$sql, $key] = $this->readQuery($resource);
        return $this->connection->get()->execute_query("$sql WHERE $key=?", [$id])->fetch_assoc();
    }

    public function exists(Resource $resource, int $id): bool
    {
        $table = $resource->value;
        return (bool)$this->connection->get()->execute_query("SELECT id FROM $table WHERE id=?", [$id])->fetch_row();
    }

    public function save(Resource $resource, EntryData $data, ?int $id): array
    {
        $db = $this->connection->get();
        $table = $resource->value;
        $fields = $resource === Resource::Products ? 'name=?, price=?, category_id=?' : 'name=?';
        $values = $resource === Resource::Products ? [$data->name, $data->price, $data->categoryId] : [$data->name];
        $db->begin_transaction();
        try {
            if ($id === null) {
                $db->execute_query("INSERT INTO $table SET $fields", $values);
                $id = $db->insert_id;
            } else {
                $db->execute_query("UPDATE $table SET $fields WHERE id=?", [...$values, $id]);
            }
            $row = $db->execute_query("SELECT * FROM $table WHERE id=?", [$id])->fetch_assoc();
            if ($row === null) {
                throw new OutOfBoundsException('Запись не найдена');
            }
            $db->commit();
            return $row;
        } catch (\Throwable $error) {
            $db->rollback();
            if ($error instanceof mysqli_sql_exception) {
                $this->translateConstraint($error);
            }
            throw $error;
        }
    }

    public function delete(Resource $resource, int $id): bool
    {
        $db = $this->connection->get();
        $table = $resource->value;
        try {
            $db->execute_query("DELETE FROM $table WHERE id=?", [$id]);
            return $db->affected_rows !== 0;
        } catch (mysqli_sql_exception $error) {
            $this->translateConstraint($error);
        }
    }

    private function readQuery(Resource $resource): array
    {
        return match ($resource) {
            Resource::Categories => ['SELECT id, name FROM categories', 'id'],
            Resource::Products => [
                'SELECT p.id, p.name, p.price, p.category_id, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id',
                'p.id',
            ],
        };
    }

    private function translateConstraint(mysqli_sql_exception $error): never
    {
        throw match ($error->getCode()) {
            1451 => new CatalogConflict('Категория содержит товары. Сначала удалите или перенесите товары', previous: $error),
            1452 => new InvalidArgumentException('Указанная категория не существует', previous: $error),
            1062 => new CatalogConflict('Запись с таким уникальным значением уже существует', previous: $error),
            default => $error,
        };
    }
}
