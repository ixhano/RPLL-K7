<?php

namespace Database\Seeders;

use App\Domain\Delivery\ConfirmDeliveryReport;
use App\Domain\Sales\CheckoutOrder;
use App\Enums\DeliveryStatus;
use App\Enums\EmployeeRole;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryRoute;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Employee::query()->create([
            'employee_name' => 'Admin Toko',
            'role' => EmployeeRole::ADMIN,
            'phone' => '081200000001',
            'is_active' => true,
        ]);

        User::query()->create([
            'employee_id' => $admin->employee_id,
            'name' => $admin->employee_name,
            'username' => 'admin',
            'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
        ]);

        $drivers = collect(['Dedi', 'Agus', 'Budi'])->map(fn (string $name) => Employee::query()->create([
            'employee_name' => $name,
            'role' => EmployeeRole::DRIVER,
            'phone' => '0812000000'.fake()->numberBetween(10, 99),
            'is_active' => true,
        ]));

        $customers = collect([
            ['Bu Sari', '081234567890', 'Jl. Melati No. 14', 'RETAIL'],
            ['Pak Joko', '081398765432', 'Komp. Griya Asri B2', 'RETAIL'],
            ['Warung Maju', '085211223344', 'Pasar Baru Blok B', 'GROSIR'],
            ['Kantor Desa', '082144556677', 'Jl. Raya Pusat No. 1', 'KANTOR'],
            ['Depot Berkah', '081377889900', 'Jl. Kenanga No. 8', 'GROSIR'],
        ])->map(fn (array $row) => Customer::query()->create([
            'customer_name' => $row[0],
            'phone' => $row[1],
            'address' => $row[2],
            'customer_type' => $row[3],
            'registered_date' => now()->subMonths(6)->toDateString(),
            'is_active' => true,
        ]));

        $galonIsi = Product::query()->create([
            'product_name' => 'Galon Isi Ulang 19L',
            'unit' => 'galon',
            'unit_price' => 20000,
            'is_active' => true,
        ]);

        $galonBaru = Product::query()->create([
            'product_name' => 'Galon Baru + Isi 19L',
            'unit' => 'unit',
            'unit_price' => 55000,
            'is_active' => true,
        ]);

        Product::query()->create([
            'product_name' => 'Tutup Galon Higienis',
            'unit' => 'pcs',
            'unit_price' => 3000,
            'is_active' => true,
        ]);

        $tirta = Supplier::query()->create([
            'supplier_name' => 'PT Kemasan Tirta',
            'contact_person' => 'Bpk. Hendra',
            'phone' => '081234567001',
            'address' => 'Kawasan Industri Cikarang',
            'lead_time_days' => 3,
            'is_active' => true,
        ]);

        $plastikJaya = Supplier::query()->create([
            'supplier_name' => 'CV Plastik Jaya',
            'contact_person' => 'Ibu Rina',
            'phone' => '081234567002',
            'address' => 'Jl. Industri Raya No. 22',
            'lead_time_days' => 5,
            'is_active' => true,
        ]);

        SupplyItem::query()->create([
            'supplier_id' => $tirta->supplier_id,
            'item_name' => 'Tutup Galon Higienis',
            'item_category' => 'TUTUP',
            'pack_size' => 500,
            'stock_qty' => 120,
            'reorder_point' => 200,
            'service_life_days' => 90,
            'unit_cost' => 250,
            'is_active' => true,
        ]);

        SupplyItem::query()->create([
            'supplier_id' => $tirta->supplier_id,
            'item_name' => 'Tisu Galon',
            'item_category' => 'LAINNYA',
            'pack_size' => 100,
            'stock_qty' => 45,
            'reorder_point' => 60,
            'service_life_days' => 180,
            'unit_cost' => 1200,
            'is_active' => true,
        ]);

        SupplyItem::query()->create([
            'supplier_id' => $plastikJaya->supplier_id,
            'item_name' => 'Segel Plastik Galon',
            'item_category' => 'SEGEL',
            'pack_size' => 1000,
            'stock_qty' => 80,
            'reorder_point' => 150,
            'service_life_days' => 120,
            'unit_cost' => 180,
            'is_active' => true,
        ]);

        SupplyItem::query()->create([
            'supplier_id' => $plastikJaya->supplier_id,
            'item_name' => 'Galon Kosong 19L Baru',
            'item_category' => 'GALON',
            'pack_size' => 1,
            'stock_qty' => 15,
            'reorder_point' => 25,
            'service_life_days' => 730,
            'unit_cost' => 42000,
            'is_active' => true,
        ]);

        $this->seedOrders($admin, $customers, $galonIsi, $galonBaru, $drivers->first());
    }

    private function seedOrders(Employee $admin, $customers, Product $galonIsi, Product $galonBaru, Employee $driver): void
    {
        $checkout = app(CheckoutOrder::class);
        $confirm = app(ConfirmDeliveryReport::class);

        // Nota walk-in hari ini.
        $checkout->handle(
            admin: $admin,
            type: OrderType::DIRECT,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$galonIsi->product_id => 3, $galonBaru->product_id => 1],
            paidAmount: 120000,
        );

        // Nota antar yang sudah selesai dikirim.
        $deliveryOrder = $checkout->handle(
            admin: $admin,
            type: OrderType::DELIVERY,
            paymentMethod: PaymentMethod::TRANSFER,
            quantities: [$galonIsi->product_id => 5],
            customerId: $customers[0]->customer_id,
            deliveryAddress: $customers[0]->address,
        );

        $route = DeliveryRoute::query()->create([
            'driver_employee_id' => $driver->employee_id,
            'route_date' => now()->toDateString(),
            'route_name' => 'Rute Timur',
            'route_status' => 'PLANNED',
        ]);

        $delivery = Delivery::query()->create([
            'route_id' => $route->route_id,
            'order_id' => $deliveryOrder->order_id,
            'sequence_no' => 1,
            'delivery_status' => DeliveryStatus::ASSIGNED,
            'assigned_at' => now(),
        ]);

        $confirm->handle(
            delivery: $delivery,
            status: DeliveryStatus::DELIVERED,
            admin: $admin,
            qtyDelivered: 5,
            qtyReturned: 2,
            reportVia: 'WHATSAPP',
            notes: 'Pelanggan mengembalikan 2 galon kosong.',
        );

        // Nota antar yang masih menunggu laporan driver.
        $pendingOrder = $checkout->handle(
            admin: $admin,
            type: OrderType::DELIVERY,
            paymentMethod: PaymentMethod::CASH,
            quantities: [$galonIsi->product_id => 2],
            customerId: $customers[1]->customer_id,
            deliveryAddress: $customers[1]->address,
            paidAmount: 50000,
        );

        Delivery::query()->create([
            'route_id' => $route->route_id,
            'order_id' => $pendingOrder->order_id,
            'sequence_no' => 2,
            'delivery_status' => DeliveryStatus::ASSIGNED,
            'assigned_at' => now(),
        ]);
    }
}
