<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    public function index()
    {
        $products = Product::all();
        return view('sales.index', compact('products'));
    }

    public function checkout(Request $request)
    {
        // Validasi input
        $request->validate([
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'pay_amount' => 'required|numeric|min:0',
        ]);

        // Mulai transaksi database
        DB::beginTransaction();

        try {
            $totalPrice = 0;
            $saleDetailsData = [];

            // Looping produk yang dibeli
            foreach ($request->products as $item) {
                // Ambil data produk dengan lockForUpdate untuk mencegah race condition (stok berkurang oleh transaksi lain saat ini berjalan)
                $product = Product::lockForUpdate()->find($item['product_id']);

                // Cek ketersediaan stok
                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stok tidak mencukupi untuk produk: {$product->name}");
                }

                $subtotal = $product->price * $item['quantity'];
                $totalPrice += $subtotal;

                // Simpan data detail untuk di-insert nanti
                $saleDetailsData[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price_at_sale' => $product->price,
                    'subtotal' => $subtotal,
                ];

                // Kurangi stok produk
                $product->stock -= $item['quantity'];
                $product->save();
            }

            // Validasi jumlah uang bayar
            if ($request->pay_amount < $totalPrice) {
                throw new \Exception("Jumlah uang bayar kurang dari total harga.");
            }

            // Hitung kembalian
            $changeAmount = $request->pay_amount - $totalPrice;

            // Insert data utama ke tabel sales
            $sale = Sale::create([
                'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
                'total_price' => $totalPrice,
                'pay_amount' => $request->pay_amount,
                'change_amount' => $changeAmount,
            ]);

            // Looping insert ke tabel sale_details
            foreach ($saleDetailsData as $detail) {
                $detail['sale_id'] = $sale->id;
                SaleDetail::create($detail);
            }

            // Commit transaksi jika semua proses berhasil
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil',
                'data' => $sale->load('saleDetails')
            ], 200);

        } catch (\Exception $e) {
            // Rollback transaksi jika ada kegagalan (misal stok kurang)
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Transaksi gagal: ' . $e->getMessage()
            ], 400);
        }
    }
}
