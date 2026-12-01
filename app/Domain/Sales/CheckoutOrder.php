<?php

namespace App\Domain\Sales;

use App\Domain\Finance\PostJournal;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Enums\JournalType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Employee;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CheckoutOrder
{
    public function __construct(private readonly PostJournal $postJournal) {}

    /**
     * Buat nota penjualan lunas beserta baris harga snapshot dan jurnal pemasukan.
     * Semua langkah berjalan dalam satu transaksi database.
     *
     * @param  array<int, int>  $quantities  [product_id => quantity]
     */
    public function handle(
        Employee $admin,
        OrderType $type,
        PaymentMethod $paymentMethod,
        array $quantities,
        ?int $customerId = null,
        ?string $deliveryAddress = null,
        float $paidAmount = 0,
        ?string $notes = null,
        ?Carbon $orderDate = null,
    ): SalesOrder {
        $quantities = array_filter($quantities, fn ($qty) => (int) $qty > 0);

        if ($quantities === []) {
            throw new DomainException('Nota harus memiliki minimal satu produk dengan jumlah lebih dari nol.');
        }

        if ($type === OrderType::DELIVERY && blank($deliveryAddress)) {
            throw new DomainException('Pesanan antar wajib memiliki alamat pengiriman.');
        }

        // Pengantaran tanpa pelanggan terdaftar tidak bisa melacak saldo galon,
        // sehingga pesanan antar wajib memakai pelanggan terdaftar.
        if ($type === OrderType::DELIVERY && $customerId === null) {
            throw new DomainException('Pesanan antar wajib memilih pelanggan terdaftar.');
        }

        $products = Product::query()
            ->whereIn('product_id', array_keys($quantities))
            ->where('is_active', true)
            ->get()
            ->keyBy('product_id');

        if ($products->count() !== count($quantities)) {
            throw new DomainException('Ada produk yang tidak aktif atau tidak ditemukan.');
        }

        $total = 0.0;
        $lines = [];

        foreach ($quantities as $productId => $quantity) {
            $product = $products[$productId];
            $lineTotal = round((float) $product->unit_price * (int) $quantity, 2);
            $total += $lineTotal;

            $lines[] = [
                'product_id' => $product->product_id,
                'quantity' => (int) $quantity,
                'unit_price' => $product->unit_price,
                'line_total' => $lineTotal,
            ];
        }

        $total = round($total, 2);

        if ($paymentMethod === PaymentMethod::CASH && $paidAmount < $total) {
            throw new DomainException('Uang diterima kurang dari total tagihan.');
        }

        return DB::transaction(function () use (
            $admin, $type, $paymentMethod, $customerId, $deliveryAddress,
            $paidAmount, $notes, $orderDate, $total, $lines
        ) {
            $order = SalesOrder::create([
                'invoice_no' => SalesOrder::nextInvoiceNo(),
                'customer_id' => $type === OrderType::DELIVERY ? $customerId : null,
                'processed_by_employee_id' => $admin->employee_id,
                'order_date' => $orderDate ?? now(),
                'order_type' => $type,
                'order_status' => OrderStatus::PAID,
                'delivery_address' => $type === OrderType::DELIVERY ? $deliveryAddress : null,
                'payment_method' => $paymentMethod,
                'paid_at' => now(),
                'total_amount' => $total,
                'paid_amount' => $paymentMethod === PaymentMethod::CASH ? $paidAmount : $total,
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $order->lines()->create($line);
            }

            $this->postJournal->handle(
                type: JournalType::INCOME,
                amount: $total,
                description: 'Penjualan '.$order->invoice_no,
                date: $order->order_date,
                salesOrder: $order,
            );

            AuditLogger::logModel('CREATE', $order, null, 'Membuat nota penjualan '.$order->invoice_no);

            return $order->load('lines.product', 'customer', 'journal');
        });
    }
}
