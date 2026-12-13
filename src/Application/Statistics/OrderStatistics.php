<?php
declare(strict_types=1);

namespace Marketplace\Application\Statistics;

final readonly class OrderStatistics
{
    public function __construct(private OrderSource $source)
    {
    }

    public function summarize(): array
    {
        $orders = $this->source->orders();
        $categoryCounts = [];
        $monthlyRevenue = [];
        $quantities = array_fill(1, 6, 0);
        $totalRevenue = 0;
        foreach ($orders as $order) {
            $category = $order['category'];
            $month = substr($order['orderedAt'], 0, 7);
            $revenue = $order['quantity'] * $order['unitPrice'];
            $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;
            $monthlyRevenue[$month] = ($monthlyRevenue[$month] ?? 0) + $revenue;
            $quantities[$order['quantity']]++;
            $totalRevenue += $revenue;
        }
        ksort($categoryCounts);
        ksort($monthlyRevenue);

        return [
            'count' => count($orders),
            'revenue' => $totalRevenue,
            'categories' => $categoryCounts,
            'months' => $monthlyRevenue,
            'quantities' => $quantities,
            'samples' => array_slice($orders, 0, 4),
        ];
    }
}
