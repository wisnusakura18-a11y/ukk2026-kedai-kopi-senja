<?php

namespace App\Filament\Pages;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LaporanPenjualan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Laporan Penjualan';

    protected static ?string $title = 'Laporan Penjualan';

    protected string $view = 'filament.pages.laporan-penjualan';

    public function getLaporanMenus(): Collection
    {
        $salesByMenu = OrderDetail::query()
            ->select('menu_id')
            ->selectRaw('SUM(quantity) as qty_sold')
            ->selectRaw('SUM(quantity * price) as revenue')
            ->whereHas('order', fn ($query) => $query->where('status', '!=', 'dibatalkan'))
            ->groupBy('menu_id')
            ->get()
            ->keyBy('menu_id');

        return Menu::query()
            ->get()
            ->map(function (Menu $menu) use ($salesByMenu): array {
                $sales = $salesByMenu->get($menu->id);

                return [
                    'name' => $menu->name,
                    'category' => $menu->category,
                    'qty_sold' => (int) ($sales?->qty_sold ?? 0),
                    'revenue' => round((float) ($sales?->revenue ?? 0), 2),
                ];
            });
    }

    public function getRiwayatPesanan(): LengthAwarePaginator
    {
        return Order::query()
            ->with(['details.menu', 'user'])
            ->latest()
            ->paginate(15);
    }

    public function getHppMarginMenus(): Collection
    {
        return Menu::query()
            ->with('recipes.ingredient')
            ->get()
            ->map(fn (Menu $menu): array => [
                'name' => $menu->name,
                'category' => $menu->category,
                'price' => (float) $menu->price,
                'hpp' => $menu->calculated_hpp,
                'margin' => $menu->margin_amount,
                'margin_percent' => $menu->margin_percent,
            ]);
    }

    public function getLowStockIngredients(): Collection
    {
        return Ingredient::query()->lowStock()->get();
    }
}
