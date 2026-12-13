<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure\Statistics;

use BarPlot;
use GdImage;
use Graph;
use LinePlot;
use mitoteam\jpgraph\MtJpGraph;
use PieGraph;
use PiePlot;

final class JpGraphCharts
{
    private const WIDTH = 840;
    private const HEIGHT = 460;
    private const FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

    public function render(string $kind, array $summary): GdImage
    {
        if (!defined('TTF_DIR')) {
            define('TTF_DIR', dirname(self::FONT) . '/');
        }
        MtJpGraph::load(['bar', 'line', 'pie']);
        $graph = match ($kind) {
            'categories' => $this->categories($summary['categories']),
            'revenue' => $this->revenue($summary['months']),
            'quantity' => $this->quantity($summary['quantities']),
        };
        $image = $graph->Stroke(_IMG_HANDLER);
        imagealphablending($image, true);
        $ink = imagecolorallocatealpha($image, 28, 54, 77, 54);
        imagettftext($image, 17, 0, 589, 443, $ink, self::FONT, 'Кудрявцев А.С.');
        return $image;
    }

    private function axes(string $title, array $labels, string $unit): Graph
    {
        $graph = new Graph(self::WIDTH, self::HEIGHT);
        $graph->ClearTheme();
        $graph->SetScale('textlin');
        $graph->SetMargin(90, 43, 62, 82);
        $graph->SetMarginColor('white');
        $graph->SetFrame(false);
        $graph->title->Set($title);
        $graph->title->SetFont(FF_DV_SANSSERIF, FS_BOLD, 16);
        $graph->title->SetMargin(18);
        $graph->xaxis->SetTickLabels($labels);
        $graph->xaxis->SetFont(FF_DV_SANSSERIF, FS_NORMAL, 10);
        $graph->yaxis->SetFont(FF_DV_SANSSERIF, FS_NORMAL, 10);
        $graph->yaxis->title->Set($unit);
        $graph->yaxis->title->SetFont(FF_DV_SANSSERIF, FS_NORMAL, 10);
        $graph->yaxis->SetTitleMargin(56);
        $graph->ygrid->SetColor('#dce5eb');
        return $graph;
    }

    private function categories(array $counts): Graph
    {
        $graph = $this->axes('Заказы по категориям', array_keys($counts), 'Заказы');
        $bars = new BarPlot(array_values($counts));
        $bars->SetFillColor('#2b6f9c');
        $bars->SetColor('#2b6f9c');
        $graph->Add($bars);
        return $graph;
    }

    private function revenue(array $months): Graph
    {
        $graph = $this->axes('Выручка по месяцам', array_keys($months), 'Рубли');
        $line = new LinePlot(array_values($months));
        $line->SetColor('#176a56');
        $line->SetWeight(3);
        $line->mark->SetType(MARK_FILLEDCIRCLE, '', 0.8);
        $line->mark->SetFillColor('#176a56');
        $graph->Add($line);
        return $graph;
    }

    private function quantity(array $counts): PieGraph
    {
        $graph = new PieGraph(self::WIDTH, self::HEIGHT);
        $graph->ClearTheme();
        $graph->SetFrame(false);
        $graph->title->Set('Заказы по числу единиц товара');
        $graph->title->SetFont(FF_DV_SANSSERIF, FS_BOLD, 16);
        $graph->title->SetMargin(18);
        $pie = new PiePlot(array_values($counts));
        $pie->SetCenter(0.39, 0.53);
        $pie->SetSize(0.29);
        $pie->SetSliceColors(['#2b6f9c', '#9ec6e0', '#176a56', '#9cd0b6', '#a56536', '#f0d496']);
        $pie->SetLegends(array_map(static fn (int $quantity): string => "$quantity шт.", array_keys($counts)));
        $graph->legend->SetFont(FF_DV_SANSSERIF, FS_NORMAL, 11);
        $graph->legend->SetColumns(1);
        $graph->legend->SetPos(0.17, 0.26);
        $graph->Add($pie);
        return $graph;
    }
}
