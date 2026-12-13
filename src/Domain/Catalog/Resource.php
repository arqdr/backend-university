<?php
declare(strict_types=1);

namespace Marketplace\Domain\Catalog;

enum Resource: string
{
    case Categories = 'categories';
    case Products = 'products';
}
