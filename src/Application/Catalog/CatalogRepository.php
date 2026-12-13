<?php
declare(strict_types=1);

namespace Marketplace\Application\Catalog;

use Marketplace\Domain\Catalog\EntryData;
use Marketplace\Domain\Catalog\Resource;

interface CatalogRepository
{
    public function listing(Resource $resource): array;
    public function find(Resource $resource, int $id): ?array;
    public function exists(Resource $resource, int $id): bool;
    public function save(Resource $resource, EntryData $data, ?int $id): array;
    public function delete(Resource $resource, int $id): bool;
}
