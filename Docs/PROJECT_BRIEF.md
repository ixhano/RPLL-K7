# Project Brief — Sistem Informasi Cerdas Toko Galon Sari Alam

Dokumen ini adalah satu-satunya sumber kebenaran keputusan bisnis proyek. Versi ini menggantikan
`Prompt_Codex.md` yang sebelumnya menjadi acuan (berkas tersebut dihapus agar tidak ada dua
sumber yang saling bertentangan).

## Tujuan

Aplikasi web internal untuk membantu operasional Toko Galon Sari Alam: menggantikan pencatatan
nota dan administrasi manual dengan satu sistem terpadu, serta membuat pergerakan galon dan
keuangan dapat ditelusuri.

## Arsitektur dan stack final

**Modular monolith**: satu aplikasi Laravel, satu database relasional, modul bisnis dipisah
secara logis di dalam kode.

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.5 (Herd), Laravel 13 |
| Frontend | Blade + Livewire 4 + Tailwind CSS 4 (tanpa SPA terpisah) |
| Database | MariaDB 12 via DBngin, driver Laravel `mysql` |
| Build | Vite 7, npm |
| Test | PHPUnit 12 |

Alternatif yang **tidak** dipakai: React, FastAPI, PostgreSQL, Inertia.js, Svelte. Dokumen
`Docs/referensi/Ringkasan-Arsitektur-Referensi-RPLL.md` hanya menjelaskan pola proyek pembanding.

## Aktor final

| Aktor | Login | Peran |
|---|---|---|
| **Admin** | Ya — satu-satunya akun aplikasi | Seluruh administrasi, termasuk fungsi kasir |
| **Driver** | Tidak | Pegawai lapangan; menerima tugas, mengantar, mencatat jumlah aktual, memotret struk, melapor via WhatsApp |
| **Owner** | Tidak | Menerima laporan hasil ekspor Admin |
| **Supplier** | Tidak | Pihak eksternal; PO dikirim manual, tanpa integrasi API |

Tidak ada role Kasir terpisah, aplikasi Driver, sinkronisasi offline, atau dashboard Owner.

## Menu aplikasi (8 menu)

1. **Dashboard** — ringkasan penjualan, galon beredar, laporan pengiriman tertunda, arus kas.
2. **Smart POS** — transaksi DIRECT/DELIVERY, harga snapshot, lunas saat checkout. Walk-in selalu
   tanpa pelanggan (pilihan pelanggan dikunci); pesanan antar wajib memakai pelanggan terdaftar.
3. **Pengiriman** — antrean nota antar, jadwal rute, pencatatan jumlah aktual dari Driver, dan foto bukti.
4. **Buku Besar Galon** — saldo pelanggan, riwayat keluar/kembali, laporan kerusakan & kompensasi.
5. **Persediaan & Restock** — stok barang operasional, rekomendasi restock, purchase order & penerimaan.
6. **Laporan Keuangan** — jurnal pemasukan/pengeluaran, filter periode, ekspor CSV, Excel (XLSX), dan PDF untuk Owner.
7. **Master Data** — pelanggan, produk, pegawai & akun, supplier, barang operasional.
8. **Audit Log** — jejak aktivitas penting, append-only.

Menu "Delivery & Fleet" yang ada pada mockup **digabung** ke "Pengiriman",
sehingga jumlah menu 8, bukan 9 atau 14.

## Aturan bisnis wajib

**Penjualan**
- Produk penjualan adalah air galon isi ulang. Filter, tutup galon, segel, dan galon kosong adalah
  barang operasional, bukan produk penjualan.
- Setiap nota **lunas saat checkout**; metode CASH atau TRANSFER. Tidak ada cicilan, piutang, atau
  pembayaran tertunda.
- Pelanggan **selalu kosong** untuk walk-in DIRECT (pilihan pelanggan dikunci). DELIVERY wajib
  memakai pelanggan terdaftar **dan** memiliki alamat pengiriman.
- Harga satuan disalin ke baris nota sebagai **snapshot**; perubahan harga master tidak mengubah
  nota lama. Total nota = Σ(quantity × unit_price snapshot).
- Jurnal pemasukan dibuat otomatis dalam transaksi database yang sama dengan nota.

**Galon**
- Saldo galon pelanggan = Σ qty_delivered − Σ qty_returned pada buku besar, bukan kolom tersimpan.
- Entri buku besar dibuat dari **jumlah aktual** setelah pengantaran dikonfirmasi berhasil.
- Pengantaran gagal tidak menghasilkan entri. **Satu pengantaran maksimal satu entri** (dijaga
  unique index + guard di service).
- Nota tanpa pelanggan terdaftar (walk-in) tidak menghasilkan entri buku besar.

**Pengiriman**
- Satu rute ditugaskan ke satu Driver dan memuat minimal satu pengantaran.
- Satu nota dapat memiliki beberapa pengantaran (kirim ulang).
- **Status pengiriman terpisah dari status bukti/struk.** Pengantaran bisa `DELIVERED` walau foto
  belum diunggah.
- Satu pengantaran boleh memiliki banyak foto struk (misalnya foto ulang). Foto disimpan pada
  penyimpanan privat, tanpa URL publik terbuka.
- Driver menerima lembar tugas dan melaporkan jumlah diserahkan/kembali lewat WhatsApp. Driver
  tidak perlu login atau menggunakan aplikasi di lapangan.
- Admin boleh mengunggah foto bukti saat itu juga atau setelah Driver kembali. Pengiriman tidak
  menunggu unggahan foto.
- Pemeriksaan OCR dan antrean review struk tidak termasuk MVP; data terkait yang masih ada di
  skema disimpan sebagai ruang pengembangan lanjutan.

**Kerusakan**
- Sumber kerusakan: internal, laporan pelanggan, atau temuan saat pengembalian.
- Laporan kerusakan hanya mencatat galon kosong 19 liter; contoh jenisnya bocor, retak, pecah,
  atau jenis lain yang ditulis Admin. Pelanggan yang terkait dapat dicatat bila diketahui.
- Kerusakan internal **tidak** dibebankan ke pelanggan (customer_id dipaksa null).
- Jurnal pemasukan kompensasi hanya dibuat setelah kompensasi benar-benar dibayar.

**Pengadaan**
- Satu PO ditujukan ke satu supplier.
- Pengeluaran dan penambahan stok terjadi saat **barang diterima**, bukan saat PO dibuat.
- Stok disimpan dalam satuan dasar; kuantitas PO dicatat dalam jumlah kemasan.
- `pack_size` menyimpan jumlah satuan dasar per kemasan; `stock_qty` dan `reorder_point` sama-sama
  memakai satuan dasar; `unit_cost` adalah biaya per satuan dasar; harga PO disimpan per kemasan.
- Penambahan stok = `qty_received × pack_size_snapshot` (snapshot, bukan pack size terkini).

**Restock**
- Rumus kemasan: `max(0, ceil((predicted_demand_30d − stock_qty) / pack_size))`.
- Prediksi dan stok memakai satuan dasar; hasil rekomendasi memakai kemasan pembelian. Hasil 0
  berarti tidak perlu dipesan dan tidak dibuat sebagai rekomendasi. Hitung ulang memperbarui
  rekomendasi pending yang sama per barang, bukan menambah duplikat.
- Baseline saat ini memakai rata-rata penerimaan PO 90 hari terakhir sebagai proksi pemakaian;
  bila tidak ada riwayat, dipakai `max(reorder_point × 2, pack_size)`.
- **Jangan mengklaim XGBoost.** Hasil selalu berlabel `baseline-usage-90d-v1`.

**Keamanan dan integritas**
- Uang memakai `DECIMAL(14,2)`, bukan float.
- Proses multi-tabel dijalankan dalam transaksi database.
- Unique/FK mencegah jurnal dan buku besar ganda.
- Audit log append-only dari sisi aplikasi.
- Kredensial hanya di `.env`; `.env` tidak masuk Git.
- Akun login hanya untuk employee ber-role ADMIN; tidak ada registrasi publik.

## Alur utama

1. Admin login.
2. Admin mengelola master data (pelanggan, produk, pegawai, supplier, barang).
3. Admin mencatat order DIRECT/DELIVERY di Smart POS → nota lunas + jurnal pemasukan.
4. Nota DELIVERY yang sudah lunas muncul di antrean Pengiriman; Admin menjadwalkan rute dan menetapkan Driver.
5. Driver menjalankan lembar tugas, mencatat jumlah aktual diserahkan dan dikembalikan, lalu melapor via WhatsApp.
6. Admin memasukkan laporan aktual → status pengantaran berubah; bila berhasil, satu entri buku
   besar galon terbentuk.
7. Admin mengunggah foto bukti saat tersedia; langkah ini dapat dilakukan kemudian dan tidak
   menghambat pengantaran.
8. Admin mencatat kerusakan/kompensasi, membuat PO, menerima barang (stok + jurnal pengeluaran),
   lalu mengekspor laporan PDF, Excel, atau CSV untuk Owner.

## Kesalahan yang harus dihindari

- Menambah role Kasir, akun Driver, atau dashboard Owner.
- Membuat entri buku besar dari jumlah rencana POS, bukan jumlah aktual.
- Membuat jurnal pengeluaran saat PO dibuat (harus saat diterima).
- Membuat jurnal kompensasi sebelum dibayar.
- Membuat export yang hanya mengganti ekstensi berkas.
- Mengklaim model OCR/XGBoost berjalan padahal belum ada.
