<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Dedoc\Scramble\Attributes\QueryParameter;

class TransactionController extends Controller
{
    use ApiResponse;

    #[QueryParameter('payment_method', description: 'Filter berdasarkan metode pembayaran.', type: 'string', example: 'cash')]
    #[QueryParameter('search', description: 'Cari berdasarkan nomor invoice.', type: 'string', example: 'INV-20260727')]
    #[QueryParameter('per_page', description: 'Jumlah data per halaman (maksimal 100).', type: 'int', default: 15, example: 20)]
    #[QueryParameter('page', description: 'Halaman yang ingin diambil.', type: 'int', default: 1, example: 2)]

    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $transactions = Transaction::query()
            ->with('user:id,name')
            ->when($request->filled('payment_method'), fn ($query) => $query->where('payment_method', $request->input('payment_method')))
            ->when($request->filled('search'), fn ($query) => $query->where('invoice_number', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('date_to')))
            ->latest()
            ->paginate($perPage);

        return $this->successPaginated(
            $transactions,
            TransactionResource::collection($transactions),
            'Daftar transaksi berhasil diambil.'
        );
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = DB::transaction(function () use ($request) {
            $items = $request->validated('items');
            $totalAmount = 0;
            $productsToUpdate = [];

            // 1. Kunci row produk (lock for update) supaya nggak ada race condition
            //    saat 2 kasir transaksi produk yang sama bersamaan
            $productIds = collect($items)->pluck('product_id');
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok produk '{$product->name}' tidak cukup. Sisa stok: {$product->stock}."],
                    ]);
                }

                $subtotal = $product->price * $item['quantity'];
                $totalAmount += $subtotal;

                $productsToUpdate[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                ];
            }

            $paidAmount = $request->validated('paid_amount');

            if ($paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => ['Jumlah bayar kurang dari total belanja.'],
                ]);
            }

            // 2. Buat header transaksi
            $transaction = Transaction::create([
                'invoice_number' => 'INV-'.now()->format('Ymd').'-'.str_pad((string) (Transaction::count() + 1), 5, '0', STR_PAD_LEFT),
                'user_id' => $request->user()->id,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $totalAmount,
                'payment_method' => $request->validated('payment_method'),
                'status' => 'completed',
            ]);

            // 3. Buat detail transaksi + kurangi stok
            foreach ($productsToUpdate as $data) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $data['product']->id,
                    'product_name' => $data['product']->name,
                    'price' => $data['product']->price,
                    'quantity' => $data['quantity'],
                    'subtotal' => $data['subtotal'],
                ]);

                $data['product']->decrement('stock', $data['quantity']);
            }

            return $transaction;
        });

        return $this->success(
            new TransactionResource($transaction->load('items', 'user')),
            'Transaksi berhasil dibuat.',
            201
        );
    }

    public function show(Transaction $transaction): JsonResponse
    {
        return $this->success(
            new TransactionResource($transaction->load('items', 'user')),
            'Detail transaksi berhasil diambil.'
        );
    }
}