<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class KasirController extends Controller
{
    // 1. READ: Melihat daftar menu (tanpa resep, HPP, dan margin)
    public function index()
    {
        // Hanya mengambil kolom yang aman untuk kasir
        $menus = Menu::select('id', 'name', 'description', 'category', 'price')->get();
        
        // Generate kode pesanan otomatis
        $orderCode = '#RSJ-' . rand(100, 999) . '-' . strtoupper(Str::random(3));

        return view('kasir.dashboard', compact('menus', 'orderCode'));
    }

    // 2. CREATE: Membuat pesanan baru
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

            foreach ($request->items as $item) {
                $menu = Menu::findOrFail($item['id']);
                $lineTotal = $menu->price * $item['qty'];
                $subtotal += $lineTotal;

                $orderItems[] = [
                    'menu_id'  => $menu->id,
                    'quantity' => $item['qty'],
                    'price'    => $menu->price,
                    'note'     => $item['note'] ?? null,
                ];
            }

            $serviceFee = $subtotal * 0.15; // Biaya service 15%
            $tax = $subtotal * 0.10;        // Pajak 10%
            $totalAmount = $subtotal + $serviceFee + $tax;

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
                'message' => 'Pesanan berhasil dibuat!',
                'order'   => $order
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pesanan: ' . $e->getMessage()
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

    // 3. UPDATE: Mengubah status pesanan (pending -> diproses -> selesai)
    public function updateOrderStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,diproses,selesai'
        ]);

        $order = Order::findOrFail($id);
        
        if ($order->status === 'dibatalkan') {
            return back()->with('error', 'Pesanan yang sudah dibatalkan tidak dapat diubah.');
        }

        $order->update(['status' => $request->status]);
        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    // 4. UPDATE (Soft Cancel): Membatalkan pesanan
    public function cancelOrder($id)
    {
        $order = Order::findOrFail($id);

        if ($order->status === 'selesai') {
            return back()->with('error', 'Pesanan yang sudah selesai tidak dapat dibatalkan.');
        }

        $order->update(['status' => 'dibatalkan']);
        return back()->with('success', 'Pesanan ' . $order->order_code . ' telah dibatalkan.');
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