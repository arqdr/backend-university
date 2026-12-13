<?php
declare(strict_types=1);

namespace Marketplace\Application\Catalog;

use InvalidArgumentException;
use Marketplace\Domain\Catalog\EntryData;
use Marketplace\Domain\Catalog\Resource;
use OutOfBoundsException;

final readonly class Catalog
{
    public function __construct(private CatalogRepository $repository)
    {
    }

    public function get(Resource $resource, ?int $id): array
    {
        if ($id === null) {
            return $this->repository->listing($resource);
        }
        return $this->repository->find($resource, $id) ?? throw new OutOfBoundsException('Запись не найдена');
    }

    public function save(Resource $resource, EntryData $data, ?int $id): array
    {
        if ($id !== null && !$this->repository->exists($resource, $id)) {
            throw new OutOfBoundsException('Запись не найдена');
        }
        if ($data->categoryId !== null && !$this->repository->exists(Resource::Categories, $data->categoryId)) {
            throw new InvalidArgumentException('Указанная категория не существует');
        }
        return $this->repository->save($resource, $data, $id);
    }

    public function delete(Resource $resource, int $id): void
    {
        if (!$this->repository->delete($resource, $id)) {
            throw new OutOfBoundsException('Запись не найдена');
        }
    }
}
