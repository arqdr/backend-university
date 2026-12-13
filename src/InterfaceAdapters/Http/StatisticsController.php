<?php
declare(strict_types=1);

namespace Marketplace\InterfaceAdapters\Http;

use Marketplace\Application\Statistics\OrderStatistics;
use Marketplace\Infrastructure\Statistics\JpGraphCharts;

final readonly class StatisticsController
{
    private const CHARTS = [
        'categories' => ['Заказы по категориям', 'Столбчатая диаграмма'],
        'revenue' => ['Выручка по месяцам', 'Линейный график'],
        'quantity' => ['Заказы по числу единиц товара', 'Круговая диаграмма'],
    ];

    public function __construct(private OrderStatistics $statistics, private JpGraphCharts $renderer)
    {
    }

    public function handle(mixed $kind): void
    {
        $charts = self::CHARTS;
        if ($kind !== null && (!is_string($kind) || !isset($charts[$kind]))) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('График не найден');
        }
        $summary = $this->statistics->summarize();
        if ($kind !== null) {
            $image = $this->renderer->render($kind, $summary);
            header('Content-Type: image/png');
            imagepng($image);
            return;
        }
        require __DIR__ . '/statistics-view.php';
    }
}
