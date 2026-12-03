# Rencana dan Status Implementasi

Dokumen ini mencatat apa yang **sudah berjalan** (diverifikasi lewat test dan uji peramban) serta
apa yang menjadi pekerjaan berikutnya.

## Status saat ini

### Fondasi — selesai

- [x] Scaffold Laravel 13 di root repository, PHP 8.5, MariaDB 12 (DBngin).
- [x] Blade + Livewire 4 + Tailwind 4, design system kecil (`card`, `btn-*`, `field`, `data-table`,
      `badge-*`) di `resources/css/app.css`.
- [x] Autentikasi Admin: login username, rate limit 5 percobaan/menit, tanpa registrasi publik.
- [x] Middleware `admin` menolak akun non-ADMIN; seluruh route internal wajib login.
- [x] Layout sidebar 8 menu, header, breadcrumb judul halaman, responsif hingga mobile.
- [x] Migration seluruh tabel inti + model/relasi + enum status.
- [x] Seeder data sintetis + perintah `php artisan admin:create`.
- [x] Format Rupiah dan tanggal Indonesia (`rupiah()`, `tanggal_id()`, `angka()`).
- [x] 43 test PHPUnit hijau (115 assertion), `npm run build` sukses.

### Modul bisnis — selesai untuk alur inti

- [x] **Smart POS** — keranjang, DIRECT/DELIVERY, pelanggan terkunci untuk walk-in dan wajib
      untuk antar, harga snapshot, uang
      diterima & kembalian, nota cetak, redirect ke detail nota.
- [x] **Jurnal pemasukan otomatis** dari nota lunas dalam transaksi database yang sama.
- [x] **Pengiriman** — jadwalkan rute & driver, laporan aktual (diserahkan/kembali), catatan,
      status terpisah dari status struk.
- [x] **Buku besar galon** — entri otomatis maksimal satu per pengantaran berhasil, saldo pelanggan
      dihitung dari ledger, riwayat + pencarian + filter.
- [x] **Kerusakan** — catat sumber/jenis/jumlah, kerusakan internal tidak dibebankan ke pelanggan,
      kompensasi + jurnal hanya setelah dibayar.
- [x] **Bukti struk** — unggah foto ke penyimpanan privat, penyajian via route ber-otorisasi,
      pemeriksaan baseline manual (MATCHED / NEEDS_REVIEW), setujui/tolak dengan catatan.
- [x] **Persediaan** — daftar stok, indikator di bawah reorder point.
- [x] **Rekomendasi restock** — baseline transparan berlabel, rumus kemasan sesuai aturan proyek.
- [x] **Purchase Order** — buat PO multi-baris, penerimaan barang, stok bertambah
      `qty_received × pack_size_snapshot`, jurnal pengeluaran saat diterima.
- [x] **Laporan keuangan** — filter periode & tipe, pemasukan/pengeluaran/selisih/saldo berjalan,
      ekspor CSV dan XLSX valid.
- [x] **Master data CRUD** — pelanggan, produk, pegawai & akun, supplier, barang operasional;
      penonaktifan otomatis bila sudah memiliki riwayat.
- [x] **Audit log** — pencatatan aksi penting + halaman penelusuran.

## Pekerjaan berikutnya

### Prioritas 1 — melengkapi alur yang sudah ada

- [ ] Pembatalan nota (`CANCELLED`) beserta jurnal pembalik yang tercatat.
- [ ] Halaman detail pelanggan: riwayat nota + riwayat buku besar dalam satu tampilan.
- [ ] Pengantaran ulang otomatis: nota `FAILED` menawarkan pembuatan pengantaran baru.
- [ ] Cetak/unduh dokumen PO untuk dikirim manual ke supplier.
- [ ] Ekspor PDF asli (bukan hanya dialog cetak) untuk laporan Owner.

### Prioritas 2 — integrasi model

- [ ] **EasyOCR** sebagai queue job: ekstraksi total struk otomatis, simpan `ocr_confidence`,
      status `PROCESSING` → `MATCHED`/`NEEDS_REVIEW`. Interface service sudah disiapkan secara
      konseptual; jangan mengklaim berjalan sebelum ada.
- [ ] **XGBoost demand forecasting**: butuh data historis penjualan minimal beberapa bulan.
      Sampai itu tersedia, rekomendasi tetap berlabel `baseline-usage-90d-v1`.
- [ ] Ganti proksi "penerimaan PO" dengan pemakaian barang sebenarnya bila pencatatan pemakaian
      tersedia.

### Prioritas 3 — pengerasan

- [ ] Backup otomatis database + penyimpanan foto struk.
- [ ] Rate limit tambahan pada endpoint unggah.
- [ ] Uji alur ujung-ke-ujung otomatis (browser test).
- [ ] Kebijakan retensi audit log (usulan 12 bulan).
- [ ] Audit aksesibilitas: kontras, navigasi keyboard, label pembaca layar.

## Urutan kerja yang disarankan

1. Pembatalan nota + jurnal pembalik (integritas keuangan).
2. Detail pelanggan (nilai operasional tertinggi untuk Admin).
3. Dokumen PO + ekspor PDF.
4. EasyOCR sebagai job asinkron.
5. XGBoost setelah data historis cukup.

## Cara memverifikasi

```bash
php artisan test       # seluruh test harus hijau
npm run build          # aset produksi
php artisan migrate    # hanya pada database yang belum dimigrasi
```

Uji manual minimum sebelum demo: login → buat nota walk-in → buat nota delivery → jadwalkan
pengiriman → isi laporan aktual → cek buku besar galon → unggah struk → periksa & setujui →
buat PO → terima barang → cek jurnal dan stok → ekspor laporan.
