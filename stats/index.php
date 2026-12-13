<?php
declare(strict_types=1);

use Marketplace\Application\Statistics\OrderStatistics;
use Marketplace\Infrastructure\Statistics\FixtureFile;
use Marketplace\Infrastructure\Statistics\JpGraphCharts;
use Marketplace\InterfaceAdapters\Http\StatisticsController;

require '/opt/backend/vendor/autoload.php';

$statistics = new OrderStatistics(new FixtureFile('/opt/backend/orders.json'));
(new StatisticsController($statistics, new JpGraphCharts()))->handle($_GET['chart'] ?? null);
