<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewAdminActivityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckoutService
{
    public const DEFAULT_SHIPPING_COST = 15000.00;

    /**
     * Create an order and atomically decrement product stocks.
     *
     * @param  array<int, int>  $cartItems  Map of product ID => quantity
     *
     * @throws ValidationException
     */
    public function checkout(
        User $user,
        array $cartItems,
        string $shippingAddress,
        string $paymentMethod,
        ?string $paymentChannel = null,
        ?string $notes = null,
    ): Order {
        $normalizedItems = [];

        foreach ($cartItems as $productId => $quantity) {
            $qty = (int) $quantity;
            if ($qty > 0) {
                $normalizedItems[(int) $productId] = $qty;
            }
        }

        if ($normalizedItems === []) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang belanja Anda masih kosong.',
            ]);
        }

        ksort($normalizedItems);

        $order = DB::transaction(function () use (
            $user,
            $normalizedItems,
            $shippingAddress,
            $paymentMethod,
            $paymentChannel,
            $notes
        ): Order {
            $products = Product::query()
                ->whereIn('id', array_keys($normalizedItems))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $lineItems = [];

            foreach ($normalizedItems as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu produk di keranjang tidak lagi tersedia.',
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).",
                    ]);
                }

                $product->decrement('stock', $quantity);

                $unitPrice = (float) $product->price;
                $lineSubtotal = $unitPrice * $quantity;
                $subtotal += $lineSubtotal;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingCost = self::DEFAULT_SHIPPING_COST;
            $totalAmount = $subtotal + $shippingCost;

            $order = Order::query()->create([
                'order_code' => $this->generateUniqueOrderCode(),
                'user_id' => $user->id,
                'shipping_address' => $shippingAddress,
                'shipping_cost' => $shippingCost,
                'subtotal' => $subtotal,
                'total_amount' => $totalAmount,
                'status' => OrderStatus::PendingPayment,
                'notes' => $notes,
            ]);

            $order->items()->createMany($lineItems);

            $resolvedChannel = PaymentService::resolveChannel($paymentMethod, $paymentChannel);

            Payment::query()->create([
                'payable_type' => Order::class,
                'payable_id' => $order->id,
                'user_id' => $user->id,
                'payment_code' => 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'payment_method' => $paymentMethod,
                'payment_channel' => $resolvedChannel,
                'amount' => $totalAmount,
                'status' => PaymentStatus::Pending,
            ]);

            return $order->load(['items', 'payment']);
        });

        NewAdminActivityNotification::notifyAdmins(
            title: 'Pesanan Produk Baru',
            message: "{$user->name} membuat pesanan {$order->order_code}",
            code: $order->order_code,
            activityType: 'order',
            url: route('admin.orders.show', $order),
            amount: (float) $order->total_amount,
        );

        return $order;
    }

    /**
     * Cancel an order and restore its product stocks atomically.
     *
     * @throws ValidationException
     */
    public function cancelAndRestock(Order $order): Order
    {
        if (in_array($order->status, [OrderStatus::Shipped, OrderStatus::Received, OrderStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan yang sudah dikirim, diterima, atau dibatalkan tidak dapat dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($order): Order {
            $order->loadMissing('items');

            foreach ($order->items as $item) {
                $product = Product::withTrashed()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product !== null) {
                    $product->increment('stock', $item->quantity);
                }
            }

            $order->update([
                'status' => OrderStatus::Cancelled,
            ]);

            return $order->fresh(['items', 'payment']);
        });
    }

    /**
     * Generate a unique order code.
     */
    protected function generateUniqueOrderCode(): string
    {
        do {
            $code = 'NP-ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }
}
