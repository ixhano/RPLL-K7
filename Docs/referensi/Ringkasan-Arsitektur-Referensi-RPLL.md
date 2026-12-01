# Ringkasan Arsitektur Referensi untuk Proyek RPLL

> Dokumen ini merangkum pola aplikasi pada proyek SmartAqua sebagai bahan adaptasi. Gunakan arsitektur dan pola implementasinya; ganti domain kolam, ikan, sensor, dan simulasi dengan kebutuhan tugas RPLL.

## 1. Gambaran aplikasi yang diamati

SmartAqua adalah aplikasi web pemantauan dan pengelolaan kolam. Pengguna masuk ke dashboard, melihat daftar kolam, membuka detail kolam, memantau data sensor dan grafik, mengelola sampling, melihat peringatan/rekomendasi, serta menjalankan simulasi waktu.

```mermaid
flowchart LR
    U[Pengguna] --> UI[Browser: Svelte 5]
    UI -->|halaman dan props| IW[Inertia.js]
    IW --> L[Laravel: routes, controllers, models]
    UI -->|fetch JSON| API[REST API Laravel]
    API --> L
    L --> DB[(MariaDB / MySQL)]
    L --> FS[Storage foto]
```

Ini aplikasi **monolit modular**: backend dan frontend berada dalam satu repository dan satu aplikasi Laravel. Inertia mengirim halaman Svelte tanpa frontend terpisah yang harus membangun API untuk semua navigasi. Endpoint JSON dipakai untuk data interaktif seperti sensor, grafik, dan simulasi.

## 2. Teknologi yang dipakai

| Lapisan | Teknologi pada referensi | Peran |
|---|---|---|
| Backend | PHP 8.3+, Laravel 13 | Routing, validasi, logika domain, ORM, autentikasi |
| Jembatan frontend-backend | Inertia.js 3 | Render halaman Svelte dari aplikasi Laravel |
| Frontend | Svelte 5, TypeScript | Halaman dan interaksi UI |
| Styling/UI | Tailwind CSS 4, CSS khusus, Bits UI, Lucide | Layout, komponen, ikon, visualisasi antarmuka |
| Build frontend | Vite Plus/Vite, Laravel Vite plugin | Development server dan build aset |
| Database | MariaDB 10.6+ / MySQL 8+; konfigurasi lokal juga mendukung SQLite | Data pengguna, kolam, sensor, sampling, dan domain lainnya |
| Login | Laravel Fortify | Login, pendaftaran, reset kata sandi, pengaturan keamanan |
| Upload | Laravel Filesystem | Penyimpanan foto kolam |
| Kualitas kode | Pest, PHPStan/Larastan, Pint, Svelte Check | Test dan pemeriksaan statis/format |

Versi di atas mengikuti berkas proyek yang diperiksa. Untuk proyek RPLL, tetapkan versi yang kompatibel saat membuat proyek dan simpan lockfile dependency.

## 3. Pola arsitektur dan alur data

1. `routes/web.php` mendefinisikan halaman Inertia, misalnya dashboard dan halaman daftar/detail.
2. Halaman aplikasi dibatasi middleware autentikasi (`auth`, dan pada beberapa halaman `verified`). Fortify menangani alur akun.
3. `routes/api.php` mendefinisikan endpoint JSON yang dikelompokkan berdasarkan resource/domain, seperti `/api/kolam/{id}/sensor/...`.
4. Controller API memvalidasi input, mengambil/mengubah model Eloquent, menjalankan aturan domain, lalu mengembalikan JSON.
5. Svelte memuat data dengan `fetch`, menampilkan loading/error/empty state, dan memperbarui tampilan setelah aksi pengguna.
6. Operasi simulasi yang terdiri atas beberapa langkah memakai transaksi database. Proses panjang dibatasi per eksekusi dan dapat dilanjutkan per batch.

Untuk RPLL, pertahankan pembagian ini: **route → controller → model/relasi → database**, lalu UI memanggil route halaman melalui Inertia dan endpoint interaktif melalui JSON. Jika logika bisnis makin besar, pindahkan aturan dari controller ke service/action agar lebih mudah diuji dan dipelihara.

## 4. Fitur referensi yang dapat dijadikan pola

- **Autentikasi dan pengaturan akun:** login/registrasi, reset password, profil, keamanan, preferensi tampilan.
- **Dashboard ringkasan:** KPI, status, aktivitas terbaru, rekomendasi/peringatan, tautan ke detail.
- **CRUD resource utama:** daftar, tambah, ubah, hapus, detail; pencarian/filter bisa ditambahkan sesuai kebutuhan.
- **Halaman detail operasional:** status terkini, visualisasi/grafik historis, kontrol aksi, dan riwayat.
- **Input observasi/sampling:** formulir pencatatan berkala, riwayat, ubah/hapus data.
- **Peringatan dan rekomendasi:** aturan ambang, kondisi pemicu, status, dan tindakan yang disarankan.
- **Simulasi/sandbox:** data awal sintetis, waktu virtual, tick/batch, reset siklus, serta ringkasan hasil.
- **Upload gambar:** file terkait resource dan URL yang disajikan ke UI.
- **Dokumentasi API dan model:** kontrak endpoint, contoh request/response, asumsi, batasan, serta data sintetis.

**Detail implementasi SmartAqua:** pembacaan sensor dilakukan melalui aksi/batch simulasi dan tombol refresh; UI menggunakan interval untuk sebagian status/tampilan. Tidak tampak integrasi WebSocket sebagai prasyarat arsitektur. Simulasi menjalankan urutan pembaruan lingkungan, jadwal pakan, pembacaan sensor/alert, gerak ikan, dan proses harian dalam transaksi.

## 5. Struktur domain dan data

Model yang ada mencakup `User`, `Kolam`, `ZonaKolam`, `Perangkat`, `JenisPerangkat`, `PembacaanSensor`, `KeadaanZona`, `ProfilLingkungan`, `Ikan`, `IkanLogHarian`, `SamplingPertumbuhan`, `JenisPakan`, `JadwalPakan`, `LogPakan`, `AturanAmbang`, `Alert`, `RekomendasiPanen`, dan `SkenarioSimulasi`.

Relasi intinya: kolam memiliki banyak zona, perangkat, ikan, pembacaan sensor, sampling, log pakan, alert, serta rekomendasi. Zona menampung kondisi lingkungan dan dapat terkait ke perangkat/ikan. Pembacaan sensor mencatat perangkat, waktu ukur, parameter, nilai, satuan, dan kualitas data.

Untuk RPLL, mulai dari kebutuhan lalu buat model domain ekuivalen:

- Identifikasi aktor dan resource inti.
- Gambar ERD, tentukan relasi, aturan unik, nullable, indeks, dan jejak waktu.
- Buat migration, model/relasi, factory/seeder untuk demo, lalu API dan UI.
- Simpan histori terpisah dari status terkini jika aplikasi perlu grafik atau audit.
- Jangan menyalin tabel SmartAqua mentah-mentah jika tidak relevan dengan domain RPLL.

## 6. Struktur repository yang relevan

```text
app/Models/                 Model dan relasi Eloquent
app/Http/Controllers/Api/   Controller endpoint JSON
app/Http/Controllers/       Controller halaman/pengaturan
database/migrations/        Skema database
database/seeders/           Data awal/demo
routes/web.php              Route halaman Inertia
routes/api.php              Route JSON
resources/js/pages/         Halaman Svelte
resources/js/layouts/       Layout aplikasi, auth, dan domain
resources/js/components/    Komponen UI bersama
resources/css/              CSS global dan styling domain
Docs/API/                   Dokumentasi endpoint
tests/Feature/              Uji alur/fitur dan API
```

## 7. Kebutuhan minimum agar pendekatan ini bisa dibangun

- PHP 8.3+, Composer 2, Node.js 22 LTS, npm.
- MariaDB/MySQL (atau SQLite saat prototipe), ekstensi PHP database dan ekstensi Laravel yang dibutuhkan.
- Repository Laravel dengan Inertia + Svelte + TypeScript, konfigurasi Vite, dan environment lokal.
- Definisi kebutuhan: aktor, use case, alur utama, aturan bisnis, data, dan kriteria selesai.
- Skema data dan seed demo yang konsisten agar dashboard dapat langsung dicoba.
- Route halaman dan kontrak API yang jelas; validasi server dan format error yang konsisten.
- UI dasar: layout navigasi, dashboard, daftar resource, detail, formulir CRUD, loading/error/empty state.
- Keamanan dasar: autentikasi, otorisasi kepemilikan data, validasi, rate limit, dan penyimpanan rahasia di `.env`.
- Dokumentasi cara instalasi/jalankan, ERD, pembagian modul, endpoint, dan keterbatasan sistem.
- Pengujian fitur inti dan pemeriksaan tipe/lint sesuai waktu serta rubrik tugas.

## 8. Yang perlu disesuaikan untuk tugas RPLL

Sebelum implementasi, ganti placeholder domain berikut sesuai proyekmu: nama aplikasi, aktor, objek utama, fitur wajib rubrik, aturan bisnis, status/workflow, atribut data, indikator dashboard, dan skenario demo. Putuskan juga apakah butuh role berbeda, unggahan berkas, grafik, notifikasi, atau simulasi; jangan menambahkan fitur hanya karena ada pada referensi.

Untuk lingkup tugas kuliah, utamakan satu alur end-to-end yang dapat didemokan: **login → melihat ringkasan → membuat/mengelola data inti → melihat detail/riwayat → menerima hasil/alert bila sesuai domain**. Jaga batasan fitur agar selesai dan dapat dijelaskan.

## 9. Prompt siap dipindahkan ke chat proyek RPLL

Salin bagian berikut, lalu lengkapi yang masih bertanda kurung siku:

> Saya sedang mengerjakan tugas Rekayasa Perangkat Lunak Lanjut tentang **[judul/topik]**. Saya ingin memakai pola arsitektur yang mirip aplikasi referensi: monolit modular Laravel sebagai backend, Inertia.js sebagai jembatan halaman, Svelte 5 + TypeScript untuk frontend, dan MariaDB/MySQL untuk database. Halaman utama dirender lewat Inertia; interaksi data dan operasi domain memakai endpoint JSON Laravel yang dikelompokkan berdasarkan resource. Gunakan migration, model Eloquent dan relasi, validasi server, controller yang terpisah per domain, factory/seeder untuk data demo, serta autentikasi/otorisasi sesuai aktor.
>
> Domain aplikasiku: **[jelaskan singkat]**. Aktor: **[daftar aktor]**. Fitur wajib: **[fitur/rubrik]**. Data utama: **[entitas dan atribut penting]**. Alur demo yang diharapkan: **[alur]**. Batasan waktu/teknologi: **[batasan]**.
>
> Sebelum coding, bantu susun kebutuhan fungsional/nonfungsional, use case, ERD/relasi, pembagian modul, route halaman dan kontrak API, serta rencana implementasi bertahap. Setelah itu implementasikan fitur inti secara end-to-end dengan UI dashboard, CRUD resource inti, detail/riwayat bila relevan, seed demo, dokumentasi setup/API, dan pengujian yang cocok dengan rubrik. Adaptasikan semua istilah dan model ke domain tugasku; jangan menyalin entitas atau fitur SmartAqua yang tidak relevan. Jelaskan asumsi dan minta klarifikasi hanya bila keputusan yang hilang menghambat implementasi.

## 10. Catatan batasan saat membaca referensi

- Nama produk, skema sensor, rumus pertumbuhan, aturan pakan, dan konfigurasi simulasi adalah domain khusus SmartAqua, bukan komponen wajib untuk RPLL.
- Dokumentasi model menyebut dataset sintetis dan bahwa hasil prediksi belum layak dianggap akurasi lapangan; jika RPLL memakai analitik/ML, jelaskan sumber data dan batas validasinya.
- Route API pada referensi dikelompokkan dengan rate limit, sementara route group yang terlihat tidak memasang middleware `auth`. Untuk aplikasi RPLL, pastikan API yang mengubah/membaca data pengguna diberi autentikasi dan otorisasi yang sesuai.
- Dokumen ini mendeskripsikan struktur yang ditemukan di repository, bukan audit kualitas atau verifikasi seluruh perilaku runtime.

