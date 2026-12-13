<?php
declare(strict_types=1);

use Marketplace\Application\Catalog\Catalog;
use Marketplace\Domain\Catalog\Resource;
use Marketplace\Infrastructure\Catalog\MySqlCatalogRepository;
use Marketplace\Infrastructure\MySqlConnection;
use Marketplace\InterfaceAdapters\Http\CatalogController;
use Marketplace\InterfaceAdapters\Http\JsonView;

require_once '/opt/backend/vendor/autoload.php';

$catalog = new Catalog(new MySqlCatalogRepository(new MySqlConnection()));
(new CatalogController($catalog, new JsonView()))->handle(Resource::tryFrom($resource ?? ''), $_SERVER, $_GET);
