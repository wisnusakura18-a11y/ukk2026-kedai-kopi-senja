<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\OrderDetail;
use Illuminate\Support\Collection;

class SalesReportService
{
    public function perMenu(): Collection
    {
        $sales = OrderDetail::query()
            ->selectRaw('menu_id, SUM(quantity) AS quantity_sold, SUM(quantity * price) AS revenue')
            ->whereHas('order', fn ($query) => $query->where('status', '!=', 'dibatalkan'))
            ->groupBy('menu_id')
            ->get()
            ->keyBy('menu_id');

        return Menu::query()
            ->with('recipes.ingredient')
            ->get()
            ->map(function (Menu $menu) use ($sales): array {
                $sale = $sales->get($menu->id);
                $quantitySold = (int) ($sale?->quantity_sold ?? 0);
                $revenue = (float) ($sale?->revenue ?? 0);
                $hppPerPortion = $menu->calculated_hpp;

                return [
                    'menu_id' => $menu->id,
                    'name' => $menu->name,
                    'category' => $menu->category,
                    'quantity_sold' => $quantitySold,
                    'revenue' => round($revenue, 2),
                    'hpp_per_portion' => $hppPerPortion,
                    'margin_per_portion' => round((float) $menu->price - $hppPerPortion, 2),
                    'total_margin' => round($revenue - ($hppPerPortion * $quantitySold), 2),
                ];
            });
    }
}
