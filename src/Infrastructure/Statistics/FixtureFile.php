<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure\Statistics;

use Marketplace\Application\Statistics\OrderSource;

final readonly class FixtureFile implements OrderSource
{
    public function __construct(private string $path)
    {
    }

    public function orders(): array
    {
        $json = file_get_contents($this->path);
        if ($json === false) {
            throw new \RuntimeException('Cannot read order fixtures');
        }
        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }
}
