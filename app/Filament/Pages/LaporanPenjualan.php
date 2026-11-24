<?php

namespace App\Filament\Pages;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LaporanPenjualan extends Page
{
    public string $startDate = '';

    public string $endDate = '';

    public string $appliedStartDate = '';

    public string $appliedEndDate = '';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Laporan Penjualan';

    protected static ?string $title = 'Laporan Penjualan';

    protected string $view = 'filament.pages.laporan-penjualan';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->appliedStartDate = $this->startDate;
        $this->appliedEndDate = $this->endDate;
    }

    public function applyDateFilter(): void
    {
        $dates = $this->validate([
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:startDate'],
        ]);

        $this->appliedStartDate = $dates['startDate'];
        $this->appliedEndDate = $dates['endDate'];
    }

    public function getLaporanMenus(): Collection
    {
        $salesByMenu = OrderDetail::query()
            ->select('menu_id')
            ->selectRaw('SUM(quantity) as qty_sold')
            ->selectRaw('SUM(quantity * price) as revenue')
            ->whereHas('order', fn (Builder $query) => $this->constrainOrdersToPeriod(
                $query->where('status', '!=', 'dibatalkan'),
            ))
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
        return $this->constrainOrdersToPeriod(Order::query())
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

    private function constrainOrdersToPeriod(Builder $query): Builder
    {
        return $query
            ->whereDate('created_at', '>=', $this->appliedStartDate)
            ->whereDate('created_at', '<=', $this->appliedEndDate);
    }
}
