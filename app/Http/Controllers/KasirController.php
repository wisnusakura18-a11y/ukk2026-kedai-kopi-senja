<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\SalesReportService;
use App\Support\IngredientUnitConverter;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function index(): View
    {
        $menus = Menu::query()
            ->where('is_active', true)
            ->withCount('recipes')
            ->with('recipes.ingredient')
            ->get()
            ->each(function (Menu $menu): void {
                $hasUnsupportedUnit = false;
                $isSoldOut = $menu->recipes->contains(function (MenuRecipe $recipe) use (&$hasUnsupportedUnit): bool {
                    $ingredient = $recipe->ingredient;
                    if (! $ingredient) {
                        return true;
                    }

                    if (IngredientUnitConverter::normalize($ingredient->unit) === null) {
                        $hasUnsupportedUnit = true;

                        return true;
                    }

                    return IngredientUnitConverter::toBase(
                        (float) $ingredient->stock,
                        $ingredient->unit,
                    ) < (float) $recipe->quantity;
                });

                $menu->setAttribute('is_sold_out', $isSoldOut);
                $menu->setAttribute('has_unsupported_unit', $hasUnsupportedUnit);
            });

        $orderCode = '#RSJ-'.random_int(100, 999).'-'.Str::upper(Str::random(3));

        return view('kasir.dashboard', compact('menus', 'orderCode'));
    }

    public function storeOrder(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'order_code' => ['required', 'string', 'unique:orders,order_code'],
            'table_number' => ['required', 'integer', 'min:1', 'max:15'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:tunai,qris'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $order = $orders->create($data, (int) Auth::id());
        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat dan stok bahan telah diperbarui!',
            'order' => $order,
        ]);
    }

    public function receipt(int $id): View
    {
        $order = Order::with('details.menu')->findOrFail($id);

        return view('kasir.struk', compact('order'));
    }

    public function listOrders(): View
    {
        $orders = Order::with('details.menu')->latest()->get();

        return view('kasir.pesanan', compact('orders'));
    }

    public function updateOrderStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,diproses,selesai'],
        ]);

        if (Auth::user()->role !== 'kasir') {
            return back()->with('error', 'Hanya kasir yang dapat mengubah status pesanan.');
        }

        $order = Order::findOrFail($id);
        $allowedTransitions = [
            'pending' => 'diproses',
            'diproses' => 'selesai',
        ];

        if (($allowedTransitions[$order->status] ?? null) !== $data['status']) {
            return back()->with('error', 'Status pesanan hanya dapat dilanjutkan satu tahap.');
        }

        $order->update(['status' => $data['status']]);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function cancelOrder(int $id, OrderService $orders): RedirectResponse
    {
        if (Auth::user()->role !== 'kasir') {
            return back()->with('error', 'Hanya kasir yang dapat membatalkan pesanan.');
        }

        try {
            $order = $orders->cancel($id);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            "Pesanan {$order->order_code} dibatalkan dan stok bahan dikembalikan.",
        );
    }

    public function salesReport(SalesReportService $reports): View
    {
        return view('kasir.laporan', [
            'rows' => $reports->perMenu(),
        ]);
    }
}
