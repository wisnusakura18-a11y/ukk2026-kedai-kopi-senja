<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Support\IngredientUnitConverter;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    private const SERVICE_FEE_RATE = 0.05;

    private const TAX_RATE = 0.10;

    public function create(array $data, int $cashierId): Order
    {
        return DB::transaction(function () use ($data, $cashierId): Order {
            $menuIds = collect($data['items'])->pluck('id')->unique();
            $menus = Menu::query()
                ->with('recipes.ingredient')
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy('id');

            $details = [];
            $requiredIngredients = [];
            $subtotal = 0.0;

            foreach ($data['items'] as $item) {
                $menu = $menus->get($item['id']);

                if (! $menu) {
                    throw new DomainException('Menu yang dipilih tidak ditemukan.');
                }

                if (! $menu->is_active) {
                    throw new DomainException("Menu \"{$menu->name}\" sedang nonaktif.");
                }

                if ($menu->recipes->isEmpty()) {
                    throw new DomainException("Menu \"{$menu->name}\" belum memiliki resep.");
                }

                $quantity = (int) $item['qty'];
                $price = (float) $menu->price;
                $subtotal += $price * $quantity;

                $details[] = [
                    'menu_id' => $menu->id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'note' => $item['note'] ?? null,
                ];

                foreach ($menu->recipes as $recipe) {
                    $ingredientId = (int) $recipe->ingredient_id;
                    $requiredIngredients[$ingredientId] = round(
                        ($requiredIngredients[$ingredientId] ?? 0.0)
                            + ((float) $recipe->quantity * $quantity),
                        2,
                    );
                }
            }

            $ingredients = Ingredient::query()
                ->whereIn('id', array_keys($requiredIngredients))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requiredIngredients as $ingredientId => $requiredQuantity) {
                $ingredient = $ingredients->get($ingredientId);

                if (! $ingredient) {
                    throw new DomainException("Bahan baku ID #{$ingredientId} tidak ditemukan.");
                }

                $availableQuantity = $this->stockQuantityInBase($ingredient);

                if ($availableQuantity < $requiredQuantity) {
                    throw new DomainException(
                        "Stok bahan \"{$ingredient->name}\" tidak mencukupi "
                            ."(tersedia: {$availableQuantity} "
                            .IngredientUnitConverter::baseUnit($ingredient->unit).', '
                            ."dibutuhkan: {$requiredQuantity} "
                            .IngredientUnitConverter::baseUnit($ingredient->unit).').',
                    );
                }
            }

            foreach ($requiredIngredients as $ingredientId => $requiredQuantity) {
                $ingredient = $ingredients->get($ingredientId);
                $remainingQuantity = $this->stockQuantityInBase($ingredient) - $requiredQuantity;

                $ingredient->update([
                    'stock' => IngredientUnitConverter::fromBase(
                        $remainingQuantity,
                        $ingredient->unit,
                    ),
                ]);
            }

            $subtotal = round($subtotal, 2);
            $serviceFee = round($subtotal * self::SERVICE_FEE_RATE, 2);
            $tax = round(($subtotal + $serviceFee) * self::TAX_RATE, 2);

            $order = Order::create([
                'order_code' => $data['order_code'],
                'user_id' => $cashierId,
                'table_number' => $data['table_number'],
                'customer_name' => $data['customer_name'],
                'subtotal' => $subtotal,
                'service_fee' => $serviceFee,
                'tax' => $tax,
                'total_amount' => round($subtotal + $serviceFee + $tax, 2),
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
            ]);

            $order->details()->createMany($details);

            return $order;
        });
    }

    public function cancel(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()
                ->with('details.menu.recipes')
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->status !== 'pending') {
                throw new DomainException('Pesanan hanya dapat dibatalkan saat berstatus Baru.');
            }

            $restoredIngredients = [];

            foreach ($order->details as $detail) {
                foreach ($detail->menu?->recipes ?? [] as $recipe) {
                    $ingredientId = (int) $recipe->ingredient_id;
                    $restoredIngredients[$ingredientId] = round(
                        ($restoredIngredients[$ingredientId] ?? 0.0)
                            + ((float) $recipe->quantity * (int) $detail->quantity),
                        2,
                    );
                }
            }

            $ingredients = Ingredient::query()
                ->whereIn('id', array_keys($restoredIngredients))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($restoredIngredients as $ingredientId => $quantity) {
                $ingredient = $ingredients->get($ingredientId);

                if (! $ingredient) {
                    throw new DomainException("Bahan baku ID #{$ingredientId} tidak ditemukan.");
                }

                $restoredQuantity = $this->stockQuantityInBase($ingredient) + $quantity;

                $ingredient->update([
                    'stock' => IngredientUnitConverter::fromBase(
                        $restoredQuantity,
                        $ingredient->unit,
                    ),
                ]);
            }

            $order->update(['status' => 'dibatalkan']);

            return $order;
        });
    }

    private function stockQuantityInBase(Ingredient $ingredient): float
    {
        if (IngredientUnitConverter::normalize($ingredient->unit) === null) {
            throw new DomainException(
                "Satuan bahan \"{$ingredient->name}\" tidak didukung: {$ingredient->unit}.",
            );
        }

        return IngredientUnitConverter::toBase(
            (float) $ingredient->stock,
            $ingredient->unit,
        );
    }
}
