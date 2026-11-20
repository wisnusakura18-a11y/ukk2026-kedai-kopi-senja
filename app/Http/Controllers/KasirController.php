<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class KasirController extends Controller
{
    // 1. READ: Melihat daftar menu aktif + status resep & ketersediaan bahan 1 porsi
    public function index()
    {
        $menus = Menu::query()
            ->where('is_active', true)
            ->with(['recipes.ingredient'])
            ->get()
            ->map(function (Menu $menu) {
                $menu->recipes_count = $menu->recipes->count();

                $isSoldOut = false;
                if ($menu->recipes_count > 0) {
                    foreach ($menu->recipes as $recipe) {
                        $availableStock = (float) ($recipe->ingredient?->stock ?? 0);
                        $requiredForOnePortion = (float) $recipe->quantity;

                        if ($availableStock < $requiredForOnePortion) {
                            $isSoldOut = true;
                            break;
                        }
                    }
                }

                $menu->is_sold_out = $isSoldOut;

                return $menu;
            });

        // Generate kode pesanan otomatis
        $orderCode = '#RSJ-' . rand(100, 999) . '-' . strtoupper(Str::random(3));

        return view('kasir.dashboard', compact('menus', 'orderCode'));
    }

    // 2. CREATE: Membuat pesanan multi-item + validasi menu/resep + potong stok (resep x porsi)
    public function storeOrder(Request $request)
    {
        $request->validate([
            'order_code'     => 'required|string|unique:orders,order_code',
            'table_number'   => 'required|integer|min:1|max:15',
            'customer_name'  => 'required|string|max:100',
            'payment_method' => 'required|in:tunai,qris',
            'items'          => 'required|array|min:1',
            'items.*.id'     => 'required|exists:menus,id',
            'items.*.qty'    => 'required|integer|min:1',
            'items.*.note'   => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $orderItems = [];
            $requiredIngredients = []; // [ingredient_id => total_quantity_needed]

            foreach ($request->items as $item) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($item['id']);

                if (! $menu->is_active) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Menu \"{$menu->name}\" sedang nonaktif dan tidak dapat dipesan.",
                    ], 422);
                }

                if ($menu->recipes->isEmpty()) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Menu \"{$menu->name}\" belum memiliki resep dan belum dapat dipesan.",
                    ], 422);
                }

                foreach ($menu->recipes as $recipe) {
                    $availableStock = (float) ($recipe->ingredient?->stock ?? 0);
                    $requiredForOnePortion = (float) $recipe->quantity;

                    if ($availableStock < $requiredForOnePortion) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Menu \"{$menu->name}\" sedang habis (bahan \"{$recipe->ingredient?->name}\" tidak cukup untuk 1 porsi).",
                        ], 422);
                    }
                }

                $qty = (int) $item['qty'];
                $lineTotal = (float) $menu->price * $qty;
                $subtotal += $lineTotal;

                $orderItems[] = [
                    'menu_id'  => $menu->id,
                    'quantity' => $qty,
                    'price'    => $menu->price,
                    'note'     => $item['note'] ?? null,
                ];

                // Akumulasi kebutuhan bahan: takaran resep x jumlah porsi
                foreach ($menu->recipes as $recipe) {
                    $ingredientId = (int) $recipe->ingredient_id;
                    $needed = (float) $recipe->quantity * $qty;

                    $requiredIngredients[$ingredientId] = round(
                        ($requiredIngredients[$ingredientId] ?? 0.0) + $needed,
                        2
                    );
                }
            }

            // Kunci & periksa ketersediaan stok seluruh bahan yang dibutuhkan
            $ingredients = Ingredient::query()
                ->whereIn('id', array_keys($requiredIngredients))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requiredIngredients as $ingredientId => $neededQty) {
                /** @var \App\Models\Ingredient|null $ingredient */
                $ingredient = $ingredients->get($ingredientId);

                if (! $ingredient) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Bahan baku dengan ID #{$ingredientId} tidak ditemukan.",
                    ], 422);
                }

                $availableStock = (float) $ingredient->stock;
                if ($availableStock < $neededQty) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Stok bahan \"{$ingredient->name}\" tidak mencukupi (tersedia: {$availableStock} {$ingredient->unit}, dibutuhkan: {$neededQty} {$ingredient->unit}).",
                    ], 422);
                }
            }

            // Kurangi stok bahan baku sesuai total kebutuhan resep x porsi
            foreach ($requiredIngredients as $ingredientId => $neededQty) {
                /** @var \App\Models\Ingredient $ingredient */
                $ingredient = $ingredients->get($ingredientId);
                $newStock = round((float) $ingredient->stock - $neededQty, 2);
                $ingredient->update(['stock' => $newStock]);
            }

            $serviceFee = round($subtotal * 0.15, 2); // Biaya service 15%
            $tax = round($subtotal * 0.10, 2);        // Pajak 10%
            $totalAmount = round($subtotal + $serviceFee + $tax, 2);

            $order = Order::create([
                'order_code'     => $request->order_code,
                'user_id'        => Auth::id(),
                'table_number'   => $request->table_number,
                'customer_name'  => $request->customer_name,
                'subtotal'       => $subtotal,
                'service_fee'    => $serviceFee,
                'tax'            => $tax,
                'total_amount'   => $totalAmount,
                'payment_method' => $request->payment_method,
                'status'         => 'pending',
            ]);

            foreach ($orderItems as $detail) {
                $order->details()->create($detail);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat dan stok bahan telah diperbarui!',
                'order'   => $order,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function receipt($id)
    {
        $order = Order::with('details.menu')->findOrFail($id);

        return view('kasir.struk', compact('order'));
    }

    // READ: Halaman Daftar Pesanan
    public function listOrders()
    {
        $orders = Order::with('details.menu')->latest()->get();

        return view('kasir.pesanan', compact('orders'));
    }

    // 3. UPDATE: Mengubah status pesanan berjenjang (pending -> diproses -> selesai), loncat ditolak
    public function updateOrderStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,diproses,selesai',
        ]);

        if (Auth::user()?->role !== 'kasir') {
            return back()->with('error', 'Hanya kasir yang dapat mengubah status pesanan.');
        }

        $order = Order::findOrFail($id);
        $currentStatus = $order->status;
        $nextStatus = $request->status;

        if ($currentStatus === 'dibatalkan' || $currentStatus === 'selesai') {
            return back()->with('error', 'Status pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $allowedTransitions = [
            'pending'  => ['diproses'],
            'diproses' => ['selesai'],
            'selesai'  => [],
        ];

        if (! in_array($nextStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
            return back()->with('error', "Transisi status dari \"{$currentStatus}\" ke \"{$nextStatus}\" tidak diizinkan (harus berjenjang).");
        }

        $order->update(['status' => $nextStatus]);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    // 4. UPDATE (Cancel): Batal hanya saat status Baru (pending), hanya oleh Kasir, dan stok dikembalikan
    public function cancelOrder($id)
    {
        if (Auth::user()?->role !== 'kasir') {
            return back()->with('error', 'Hanya kasir yang dapat membatalkan pesanan.');
        }

        DB::beginTransaction();
        try {
            $order = Order::with('details.menu.recipes')->lockForUpdate()->findOrFail($id);

            if ($order->status !== 'pending') {
                DB::rollBack();
                return back()->with('error', 'Pesanan hanya dapat dibatalkan saat berstatus Baru (pending).');
            }

            $restoredIngredients = [];
            foreach ($order->details as $detail) {
                $qty = (int) $detail->quantity;
                $recipes = $detail->menu?->recipes ?? collect();

                foreach ($recipes as $recipe) {
                    $ingredientId = (int) $recipe->ingredient_id;
                    $restoreQty = (float) $recipe->quantity * $qty;

                    $restoredIngredients[$ingredientId] = round(
                        ($restoredIngredients[$ingredientId] ?? 0.0) + $restoreQty,
                        2
                    );
                }
            }

            if (! empty($restoredIngredients)) {
                $ingredients = Ingredient::query()
                    ->whereIn('id', array_keys($restoredIngredients))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($restoredIngredients as $ingredientId => $restoreQty) {
                    /** @var \App\Models\Ingredient|null $ingredient */
                    $ingredient = $ingredients->get($ingredientId);
                    if ($ingredient) {
                        $ingredient->update([
                            'stock' => round((float) $ingredient->stock + $restoreQty, 2),
                        ]);
                    }
                }
            }

            $order->update(['status' => 'dibatalkan']);
            DB::commit();

            return back()->with('success', 'Pesanan ' . $order->order_code . ' telah dibatalkan dan stok bahan dikembalikan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }

    public function changePasswordView()
    {
        return view('kasir.password');
    }

    // Memproses perubahan password akun Kasir yang sedang login
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Password akun kasir berhasil diperbarui.');
    }

    // Menampilkan Daftar Pelanggan dari tabel 'customers'
    public function resetPasswordView()
    {
        $customers = Customer::latest()->get();

        return view('kasir.reset_password', compact('customers'));
    }

    // Mereset Password Pelanggan menjadi Password Sementara (Min. 8 karakter)
    public function resetCustomerPassword(Request $request, $id)
    {
        $request->validate([
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'new_password.min'       => 'Password sementara minimal harus 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $customer = Customer::findOrFail($id);
        $customer->update([
            'password'             => Hash::make($request->new_password),
            'must_change_password' => true, // Wajib ganti password saat pelanggan login berikutnya di APK
        ]);

        return back()->with('success', "Password sementara untuk {$customer->name} ({$customer->phone}) berhasil diatur. Pelanggan wajib menggantinya saat login berikutnya.");
    }
}