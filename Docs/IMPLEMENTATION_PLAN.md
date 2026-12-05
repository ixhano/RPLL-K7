# Rencana dan Status Implementasi

Dokumen ini mencatat cakupan MVP yang sudah diimplementasikan dan pekerjaan yang dapat dilanjutkan.
Test suite penuh belum dijalankan ulang setelah revisi terbaru.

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
- [x] Riwayat verifikasi sebelumnya mencatat 43 test PHPUnit hijau (115 assertion) dan `npm run build` sukses; hasil tersebut perlu dijalankan ulang setelah revisi terbaru.

### Modul bisnis — selesai untuk alur inti

- [x] **Smart POS** — keranjang, DIRECT/DELIVERY, pelanggan terkunci untuk walk-in dan wajib
      untuk antar, harga snapshot, uang
      diterima & kembalian, tombol pecahan Rp5.000–Rp100.000, nota cetak, redirect ke detail nota.
- [x] **Jurnal pemasukan otomatis** dari nota lunas dalam transaksi database yang sama.
- [x] **Pengiriman** — antrean nota DELIVERY dari POS, jadwalkan rute & driver, laporan aktual
      (diserahkan/kembali) dari lembar tugas/WhatsApp, dan unggah foto bukti sekarang atau nanti.
- [x] **Buku besar galon** — entri otomatis maksimal satu per pengantaran berhasil, saldo pelanggan
      dihitung dari ledger, riwayat + pencarian + filter.
- [x] **Kerusakan** — galon kosong 19 liter saja, jenis kerusakan dan tindakan terpilih atau
      diisi manual, pelanggan terkait ditampilkan, kompensasi + jurnal hanya setelah dibayar.
- [x] **Bukti struk** — foto di penyimpanan privat dan hanya dapat dilihat setelah Admin login;
      unggah bukti tidak menghambat penyelesaian pengantaran.
- [x] **Persediaan** — daftar stok, indikator di bawah reorder point.
- [x] **Rekomendasi restock** — baseline transparan berlabel, rumus kemasan sesuai aturan proyek.
- [x] **Purchase Order** — buat PO multi-baris, penerimaan barang, stok bertambah
      `qty_received × pack_size_snapshot`, jurnal pengeluaran saat diterima.
- [x] **Laporan keuangan** — filter periode & tipe, pemasukan/pengeluaran/selisih/saldo berjalan,
      ekspor CSV, XLSX, dan PDF.
- [x] **Master data CRUD** — pelanggan, produk, pegawai & akun admin, supplier, barang operasional;
      Driver tidak memerlukan akun. Penonaktifan otomatis bila sudah memiliki riwayat.
- [x] **Audit log** — pencatatan aksi penting + halaman penelusuran.

## Pekerjaan berikutnya

### Prioritas 1 — melengkapi alur yang sudah ada

- [ ] Pembatalan nota (`CANCELLED`) beserta jurnal pembalik yang tercatat.
- [ ] Halaman detail pelanggan: riwayat nota + riwayat buku besar dalam satu tampilan.
- [ ] Pengantaran ulang otomatis: nota `FAILED` menawarkan pembuatan pengantaran baru.
- [ ] Cetak/unduh dokumen PO untuk dikirim manual ke supplier.

### Prioritas 2 — pengembangan lanjutan (bukan syarat MVP)

- [ ] Pertimbangkan **OCR foto struk** bila proses manual sudah membutuhkan otomasi; antrean review
      dan pemrosesan OCR tidak aktif pada MVP.
- [ ] Pertimbangkan **XGBoost demand forecasting** setelah tersedia data historis dan kriteria
      evaluasi; rekomendasi saat ini tetap baseline `baseline-usage-90d-v1`.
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
3. Dokumen PO.
4. OCR atau XGBoost hanya setelah data dan kebutuhan operasional tersedia.

## Cara memverifikasi

```bash
php artisan test       # seluruh test harus hijau
npm run build          # aset produksi
php artisan migrate    # hanya pada database yang belum dimigrasi
```

Uji manual minimum sebelum demo: login sebagai Admin → buat nota walk-in dan delivery → pastikan
nota delivery muncul pada antrean Pengiriman → tugaskan Driver → catat jumlah aktual dari lembar
tugas/WhatsApp → cek buku besar galon → unggah foto sekarang atau setelah tersedia → buat PO dari
rekomendasi → pastikan barang PO sesuai supplier → terima barang → cek jurnal dan stok → ekspor
laporan CSV, Excel, dan PDF.
