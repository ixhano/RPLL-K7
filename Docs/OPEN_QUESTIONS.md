# Keputusan yang Masih Terbuka

Hal-hal berikut belum diputuskan dan **tidak menghambat** alur yang sudah berjalan. Catat di sini
alih-alih mengarang jawaban di dalam kode.

## Bisnis

1. **Penerimaan PO parsial.** Skema sudah mendukung `qty_received` per baris dan status
   `PARTIALLY_RECEIVED`, tetapi apakah jurnal pengeluaran dibuat per penerimaan atau menunggu
   pelunasan seluruh PO? Saat ini jurnal dibuat/diperbarui mengikuti nilai kumulatif yang diterima.
2. **Foto struk final.** Bila satu pengantaran memiliki beberapa foto, apakah salah satunya
   ditandai sebagai bukti final, atau semua setara? Saat ini semua foto disimpan sebagai bukti
   dan tidak ada pemeriksaan atau antrean review.
3. **Laporan Owner tambahan.** Cakupan saat ini adalah ekspor jurnal ke PDF, Excel, dan CSV
   dengan periode dan jenis transaksi yang dipilih. Laporan selain jurnal belum ditetapkan.
4. **Kanal penyerahan laporan.** Bagaimana Admin menyerahkan laporan ke Owner (WhatsApp, email,
   USB, cetak) masih di luar lingkup aplikasi.
5. **Penyesuaian saldo galon manual.** Bila pelanggan mengembalikan galon di luar pengantaran,
   apakah dicatat sebagai entri buku besar bertipe penyesuaian? Skema saat ini mengizinkan
   `delivery_id` null, tetapi belum ada UI-nya.
6. **Kebijakan pembatalan nota.** Apakah nota `PAID` boleh dibatalkan setelah ada pengantaran
   berhasil? Belum ada alur pembatalan.

## Teknis

7. **Lingkungan deployment.** Hosting, domain, dan kredensial layanan produksi belum ditetapkan.
8. **Model lanjutan.** OCR dan XGBoost bukan bagian MVP. Keduanya dapat dipertimbangkan setelah
   kebutuhan, data historis, dan metrik keberhasilan disepakati.
9. **Retensi foto bukti.** Berapa lama foto disimpan sebelum diarsipkan atau dihapus?
10. **Retensi audit log.** Usulan 12 bulan, belum disetujui.

## Sudah diputuskan (jangan dibuka lagi)

- Buku besar dibuat per pengantaran yang berhasil; satu pengantaran maksimal satu entri.
- Driver tidak memiliki akun dan tidak memakai aplikasi.
- Admin satu-satunya pengguna yang login; fungsi kasir dijalankan Admin.
- Stack: Laravel 13 + Blade/Livewire 4 + Tailwind 4 + MariaDB via DBngin.
- Menu aplikasi berjumlah 8; "Delivery & Fleet" digabung ke "Pengiriman".
- Nama pada data contoh tidak diberi label DEMO, tetapi datanya fiktif.
