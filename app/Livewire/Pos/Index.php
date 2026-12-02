<?php

namespace App\Livewire\Pos;

use App\Domain\Sales\CheckoutOrder;
use App\Domain\Support\DomainException;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Smart POS')]
class Index extends Component
{
    public ?int $customerId = null;

    public string $orderType = 'DIRECT';

    public string $deliveryAddress = '';

    public string $paymentMethod = 'CASH';

    /** @var array<int, int> */
    public array $quantities = [];

    public string $paidAmount = '';

    public string $notes = '';

    public bool $showCheckoutModal = false;

    public function mount(): void
    {
        foreach (Product::query()->active()->pluck('product_id') as $productId) {
            $this->quantities[$productId] = 0;
        }
    }

    public function setOrderType(string $type): void
    {
        if (! in_array($type, array_keys(OrderType::options()), true)) {
            return;
        }

        $this->orderType = $type;

        if ($type === 'DIRECT') {
            // Walk-in selalu tanpa pelanggan: pelanggan dikunci.
            $this->customerId = null;
            $this->deliveryAddress = '';
        } else {
            // Antar wajib memakai pelanggan terdaftar; alamat mengikuti pelanggan.
            $this->deliveryAddress = $this->customerId
                ? (Customer::find($this->customerId)?->address ?? '')
                : '';
        }

        $this->resetValidation(['customerId', 'deliveryAddress']);
    }

    public function updatedCustomerId(?int $value): void
    {
        if ($this->orderType === 'DIRECT') {
            $this->customerId = null;

            return;
        }

        $this->deliveryAddress = $value
            ? (Customer::find($value)?->address ?? '')
            : '';
    }

    public function increment(int $productId): void
    {
        $this->quantities[$productId] = (int) ($this->quantities[$productId] ?? 0) + 1;
    }

    public function decrement(int $productId): void
    {
        $this->quantities[$productId] = max(0, (int) ($this->quantities[$productId] ?? 0) - 1);
    }

    public function resetCart(): void
    {
        $this->quantities = array_map(fn () => 0, $this->quantities);
        $this->paidAmount = '';
        $this->notes = '';
    }

    public function setPaidAmount(float $amount): void
    {
        $this->paidAmount = (string) (int) $amount;
    }

    public function useExactAmount(): void
    {
        $this->paidAmount = (string) (int) ceil($this->total());
    }

    /**
     * Aturan validasi checkout.
     *
     * Walk-in (DIRECT) selalu tanpa pelanggan; pesanan antar (DELIVERY) wajib
     * memilih pelanggan terdaftar agar saldo galon dapat dilacak.
     *
     * @return array<string, array<int, string>>
     */
    private function checkoutRules(): array
    {
        return [
            'orderType' => ['required', 'in:DIRECT,DELIVERY'],
            'customerId' => $this->orderType === 'DELIVERY'
                ? ['required', 'integer', 'exists:customers,customer_id']
                : ['nullable'],
            'deliveryAddress' => ['required_if:orderType,DELIVERY', 'nullable', 'string', 'max:255'],
            'paymentMethod' => ['required', 'in:CASH,TRANSFER'],
            'paidAmount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function checkoutMessages(): array
    {
        return [
            'customerId.required' => 'Pesanan antar wajib memilih pelanggan terdaftar.',
            'deliveryAddress.required_if' => 'Pesanan antar wajib memiliki alamat pengiriman.',
        ];
    }

    public function openCheckout(): void
    {
        $this->validate($this->checkoutRules(), $this->checkoutMessages());

        $total = $this->total();

        if ($total <= 0) {
            $this->addError('quantities', 'Pilih minimal satu produk dengan jumlah lebih dari nol.');

            return;
        }

        if ($this->paymentMethod === 'CASH' && $this->paidAmount !== '' && (float) $this->paidAmount < $total) {
            $this->addError('paidAmount', 'Uang diterima kurang dari total tagihan.');

            return;
        }

        $this->showCheckoutModal = true;
    }

    public function checkout(CheckoutOrder $checkout)
    {
        $this->validate($this->checkoutRules(), $this->checkoutMessages());

        $employee = auth()->user()?->employee;

        if (! $employee) {
            $this->showCheckoutModal = false;
            $this->addError('checkout', 'Akun ini belum terhubung ke data pegawai.');

            return;
        }

        try {
            $order = $checkout->handle(
                admin: $employee,
                type: OrderType::from($this->orderType),
                paymentMethod: PaymentMethod::from($this->paymentMethod),
                quantities: $this->quantities,
                customerId: $this->customerId,
                deliveryAddress: $this->orderType === 'DELIVERY' ? $this->deliveryAddress : null,
                paidAmount: (float) ($this->paidAmount !== '' ? $this->paidAmount : $this->total()),
                notes: $this->notes !== '' ? $this->notes : null,
            );
        } catch (DomainException $e) {
            $this->showCheckoutModal = false;
            $this->addError('checkout', $e->getMessage());

            return;
        }

        session()->flash('status', 'Nota '.$order->invoice_no.' berhasil disimpan dan jurnal pemasukan sudah dibuat.');

        return $this->redirectRoute('pos.show', ['order' => $order->order_id], navigate: true);
    }

    public function total(): float
    {
        $total = 0.0;

        foreach (Product::query()->active()->get() as $product) {
            $qty = (int) ($this->quantities[$product->product_id] ?? 0);
            $total += (float) $product->unit_price * $qty;
        }

        return round($total, 2);
    }

    public function change(): float
    {
        if ($this->paymentMethod === 'TRANSFER') {
            return 0.0;
        }

        return max(0, (float) ($this->paidAmount !== '' ? $this->paidAmount : 0) - $this->total());
    }

    public function render()
    {
        $products = Product::query()->active()->orderBy('product_id')->get();

        return view('livewire.pos.index', [
            'products' => $products,
            'customers' => Customer::query()->active()->orderBy('customer_name')->get(),
            'total' => $this->total(),
            'recentOrders' => SalesOrder::query()
                ->paid()
                ->with('customer')
                ->orderByDesc('order_id')
                ->limit(5)
                ->get(),
        ]);
    }
}
