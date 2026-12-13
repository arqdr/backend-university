<?php
declare(strict_types=1);

namespace Marketplace\Application\Statistics;

interface OrderSource
{
    public function orders(): array;
}
