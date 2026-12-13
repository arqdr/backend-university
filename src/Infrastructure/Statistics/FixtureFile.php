<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure\Statistics;

final readonly class FixtureFile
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
