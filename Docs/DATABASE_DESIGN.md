# Rancangan Database — Toko Galon Sari Alam

Dokumen ini menjelaskan skema yang **benar-benar ada di migration saat ini**, beserta aturan
integritas yang ditegakkan aplikasi. Nama tabel memakai konvensi Laravel (snake_case plural).

- Database: MariaDB (driver Laravel `mysql`), charset default.
- Semua tabel transaksional memiliki `created_at` dan `updated_at` (tidak diulang di daftar kolom).
- Uang dan nilai pecahan: `DECIMAL(14,2)`. Jumlah galon/barang: integer unsigned.

## Ringkasan relasi

```mermaid
erDiagram
    EMPLOYEES ||--o| USERS : punya_akun
    CUSTOMERS o|--o{ SALES_ORDERS : memesan
    EMPLOYEES ||--o{ SALES_ORDERS : memproses
    SALES_ORDERS ||--o{ ORDER_LINES : berisi
    PRODUCTS ||--o{ ORDER_LINES : muncul_pada
    EMPLOYEES ||--o{ DELIVERY_ROUTES : mengemudi
    DELIVERY_ROUTES ||--o{ DELIVERIES : memuat
    SALES_ORDERS ||--o{ DELIVERIES : dipenuhi
    DELIVERIES ||--o{ DELIVERY_RECEIPTS : punya_bukti
    CUSTOMERS ||--o{ GALLON_LEDGER_ENTRIES : memiliki_histori
    DELIVERIES o|--o| GALLON_LEDGER_ENTRIES : menghasilkan
    SUPPLIERS o|--o{ SUPPLY_ITEMS : memasok
    SUPPLIERS ||--o{ PURCHASE_ORDERS : menerima
    PURCHASE_ORDERS ||--o{ PO_LINES : berisi
    SUPPLY_ITEMS ||--o{ PO_LINES : dipesan
    SUPPLY_ITEMS ||--o{ DEFECT_REPORTS : mengalami_kerusakan
    SUPPLY_ITEMS ||--o{ RESTOCK_RECOMMENDATIONS : direkomendasikan
    SALES_ORDERS o|--o| FINANCIAL_JOURNALS : sumber_pemasukan
    PURCHASE_ORDERS o|--o| FINANCIAL_JOURNALS : sumber_pengeluaran
    DEFECT_REPORTS o|--o| FINANCIAL_JOURNALS : sumber_kompensasi
    EMPLOYEES o|--o{ AUDIT_LOGS : melakukan
```

## Tabel dan kolom penting

### Master data & akses

| Tabel | PK | Kolom utama |
|---|---|---|
| `employees` | `employee_id` | `employee_name`, `role` (`ADMIN`/`DRIVER`), `phone`, `is_active` |
| `users` | `id` | `employee_id` (unique, nullable, FK), `name`, `username` (unique), `password` (hash), `remember_token` |
| `customers` | `customer_id` | `customer_name`, `phone`, `address`, `customer_type`, `registered_date`, `is_active` |
| `products` | `product_id` | `product_name`, `unit`, `unit_price`, `is_active` |
| `suppliers` | `supplier_id` | `supplier_name`, `contact_person`, `phone`, `address`, `lead_time_days`, `is_active` |
| `supply_items` | `item_id` | `supplier_id` (FK nullable), `item_name`, `item_category`, `pack_size` (satuan dasar per kemasan), `stock_qty` (stok dalam satuan dasar), `reorder_point` (ambang dalam satuan dasar), `service_life_days`, `unit_cost` (biaya perkiraan per satuan dasar), `is_active` |

### Penjualan

| Tabel | PK | Kolom utama |
|---|---|---|
| `sales_orders` | `order_id` | `invoice_no` (unique), `customer_id` (FK nullable), `processed_by_employee_id` (FK), `order_date`, `order_type`, `order_status`, `delivery_address`, `payment_method`, `paid_at`, `total_amount`, `paid_amount`, `notes` |
| `order_lines` | `id` | `order_id` (FK cascade), `product_id` (FK restrict), `quantity`, `unit_price` (snapshot), `line_total` |

### Pengiriman, galon, kerusakan

| Tabel | PK | Kolom utama |
|---|---|---|
| `delivery_routes` | `route_id` | `driver_employee_id` (FK), `route_date`, `route_name`, `route_status` |
| `deliveries` | `delivery_id` | `route_id` (FK cascade), `order_id` (FK), `sequence_no`, `delivery_status`, `assigned_at`, `delivered_at`, `actual_qty_delivered`, `actual_qty_returned`, `report_received_via`, `reported_at`, `notes` |
| `delivery_receipts` | `receipt_id` | `delivery_id` (FK cascade), `photo_path`, `captured_at`, `upload_status`, `uploaded_at`, `uploaded_by_employee_id` (FK), `notes`; kolom `validation_status`, `extracted_text`, `extracted_total`, `ocr_confidence`, `validated_at`, `validation_note`, `validated_by_employee_id` disimpan untuk pengembangan OCR mendatang dan tidak digunakan alur MVP |
| `gallon_ledger_entries` | `ledger_id` | `customer_id` (FK), `delivery_id` (FK **unique**, nullable), `order_id` (FK nullable), `entry_date`, `qty_delivered`, `qty_returned`, `recorded_by_employee_id` (FK), `notes` |
| `defect_reports` | `defect_id` | `item_id` (FK), `customer_id` (FK nullable), `recorded_by_employee_id` (FK), `report_date`, `defect_source`, `defect_type`, `quantity`, `action_taken`, `compensation_status`, `compensation_amount`, `compensation_paid_at`, `description` |

### Pengadaan

| Tabel | PK | Kolom utama |
|---|---|---|
| `purchase_orders` | `po_id` | `po_no` (unique), `supplier_id` (FK), `created_by_employee_id` (FK), `po_date`, `expected_date`, `po_status`, `received_date`, `total_amount`, `notes` |
| `po_lines` | `id` | `po_id` (FK cascade), `item_id` (FK restrict), `qty_ordered` (kemasan), `pack_size_snapshot` (satuan dasar/kemasan), `pack_price` (harga per kemasan), `qty_received` (kemasan) |
| `restock_recommendations` | `recommendation_id` | `item_id` (FK), `purchase_order_id` (FK nullable), `generated_at`, `predicted_demand_30d`, `predicted_filter_life`, `recommended_packs`, `model_version`, `recommendation_status` |

**Cara membaca jumlah persediaan:** `pack_size` adalah isi satu kemasan pembelian dalam satuan
dasar. `stock_qty`, `reorder_point`, dan prediksi kebutuhan memakai satuan dasar yang sama;
`unit_cost` adalah biaya perkiraan per satuan dasar. Sebaliknya, `qty_ordered`, `qty_received`,
dan `recommended_packs` memakai kemasan. Contoh: isi kemasan 500 tutup dan rekomendasi 1 kemasan
berarti 500 tutup. Jika hasil perhitungan 0, tidak ada rekomendasi yang ditampilkan. Menghitung
ulang memperbarui rekomendasi pending untuk barang yang sama dan membersihkan duplikat lama.

### Keuangan & audit

| Tabel | PK | Kolom utama |
|---|---|---|
| `financial_journals` | `journal_id` | `journal_date`, `journal_type`, `amount`, `description`, `sales_order_id` (unique nullable), `purchase_order_id` (unique nullable), `defect_report_id` (unique nullable) |
| `audit_logs` | `id` | `employee_id` (FK nullable), `action`, `entity_type`, `entity_id`, `old_values` (JSON), `new_values` (JSON), `description`, `created_at` |

Tabel teknis Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

## Unique key dan index penting

| Constraint | Tujuan |
|---|---|
| `users.employee_id` unique | Satu pegawai maksimal satu akun login |
| `users.username` unique | Login memakai username |
| `order_lines (order_id, product_id)` unique | Satu produk satu baris per nota |
| `deliveries (route_id, sequence_no)` unique | Urutan pengantaran konsisten dalam satu rute |
| `gallon_ledger_entries.delivery_id` unique | **Maksimal satu entri buku besar per pengantaran** |
| `po_lines (po_id, item_id)` unique | Satu barang satu baris per PO |
| `financial_journals.sales_order_id` / `purchase_order_id` / `defect_report_id` unique | **Mencegah jurnal ganda** dari peristiwa yang sama |
| `sales_orders.invoice_no` unique | Nomor nota unik |
| `purchase_orders.po_no` unique | Nomor PO unik |

## Aturan yang tidak bisa dijaga hanya oleh FK

Aturan berikut ditegakkan di service layer (`app/Domain/*`) di dalam transaksi database:

1. **Tepat satu sumber jurnal.** Dari `sales_order_id`, `purchase_order_id`, atau
   `defect_report_id` harus terisi tepat satu. Unique FK saja tidak menegakkan ini.
2. **Role pegawai.** Pemroses nota, pencatat buku besar, pengunggah foto, dan pembuat PO harus
   `ADMIN`; `driver_employee_id` harus `DRIVER`.
3. **Syarat nota.** Minimal satu baris, quantity > 0, DELIVERY wajib alamat, dan pembayaran tunai
   tidak boleh kurang dari total.
4. **Pengantaran berhasil** wajib memiliki jumlah aktual; pengantaran gagal tidak membuat entri
   buku besar; nota tanpa pelanggan tidak membuat entri buku besar.
5. **Kerusakan internal** tidak boleh memiliki `customer_id`.
6. **Penerimaan PO** tidak boleh melebihi sisa pesanan; status berubah menjadi
   `PARTIALLY_RECEIVED` atau `RECEIVED`.
7. **Minimal satu baris** order/PO.

## Alur jumlah galon

1. Driver melaporkan jumlah galon yang benar-benar diserahkan dan galon kosong yang diterima.
2. Admin memasukkan laporan ke `deliveries.actual_qty_delivered`, `actual_qty_returned`,
   `report_received_via`, `reported_at`.
3. Setelah status `DELIVERED`, satu baris `gallon_ledger_entries` dibuat dalam transaksi yang sama
   dengan nilai yang disalin dari jumlah aktual.
4. Saldo pelanggan dihitung `SUM(qty_delivered) − SUM(qty_returned)`. Jumlah kembali boleh
   berbeda dari jumlah yang diserahkan karena pelanggan dapat mengembalikan galon pinjaman lama.
5. Duplikasi angka di `deliveries` dan `gallon_ledger_entries` disengaja: yang pertama bukti
   operasional per pengantaran, yang kedua histori saldo pelanggan. Keduanya harus atomik.

## Status yang dipakai

| Entitas | Nilai |
|---|---|
| Order type | `DIRECT`, `DELIVERY` |
| Order status | `PAID`, `CANCELLED` |
| Payment method | `CASH`, `TRANSFER` |
| Delivery status | `ASSIGNED`, `DELIVERED`, `FAILED`, `RESCHEDULED` |
| Upload status | `PENDING_UPLOAD`, `UPLOADED` |
| Validation status | `PENDING`, `PROCESSING`, `MATCHED`, `NEEDS_REVIEW`, `APPROVED`, `REJECTED` |
| Journal type | `INCOME`, `EXPENSE` |
| PO status | `DRAFT`, `ISSUED`, `PARTIALLY_RECEIVED`, `RECEIVED`, `CANCELLED` |
| Restock status | `PENDING`, `APPROVED`, `REJECTED`, `ORDERED` |
| Defect source | `INTERNAL`, `CUSTOMER_REPORT`, `RETURN_FINDING` |
| Compensation status | `NOT_APPLICABLE`, `PENDING`, `PAID` |

Status disimpan sebagai string dan divalidasi melalui enum PHP (`app/Enums`), bukan enum database,
agar perubahan status tidak memerlukan migrasi skema.

## Catatan operasional

- Jangan menjalankan `migrate:fresh` atau `db:wipe` pada database yang menyimpan data operasional.
- Transaksi keuangan dan buku besar tidak dihapus fisik; koreksi dilakukan melalui mekanisme
  pembatalan/penyesuaian yang tercatat di audit log.
- Master data memakai penonaktifan (`is_active = false`) alih-alih penghapusan bila sudah memiliki
  riwayat transaksi.
