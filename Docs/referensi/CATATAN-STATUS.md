# Status Dokumen Referensi

Folder ini menyimpan bahan mentah dari luar proyek: laporan lama, template praktikum, dan template
presentasi. **Bahan di sini bukan acuan kebenaran.** Acuan resmi proyek ada di folder `Docs/` satu
tingkat di atas (`PROJECT_BRIEF.md` untuk aturan bisnis, `IMPLEMENTATION_PLAN.md` untuk status
implementasi).

## Ringkasan status

| Berkas | Status | Keterangan |
|---|---|---|
| `Laporan_P12_Kelompok7.docx` | **Digantikan** | Versi lama. Masih mengklaim EasyOCR/XGBoost berjalan, aplikasi Driver, RBAC empat peran, dan stack Python/FastAPI/PostgreSQL. Versi baru: `Docs/Laporan_P12_Kelompok7.docx`. |
| `Revisi_User_Persona_Toko_Galon_Sari_Alam.docx` | **Digantikan** | Versi lama dengan persona Kasir terpisah dan antrean OCR. Versi baru: `Docs/Revisi_User_Persona_Toko_Galon_Sari_Alam.docx`. |
| `LKP_Praktikum_12_RPLL_template.pdf` | Template | Kerangka tugas praktikum 12. Struktur tabel dan urutan bagiannya diikuti versi baru. |
| `Template PPT IPB.pptx` | Template | Template presentasi kampus. Tidak dipakai pada dokumen ini. |
| `Ringkasan-Arsitektur-Referensi-RPLL.md` | Referensi | Ringkasan pola arsitektur dari proyek pembanding. Hanya bahan bacaan, bukan keputusan proyek. |

## Perbedaan pokok versi baru

1. Satu pengguna aplikasi (Admin). Driver dan Owner bekerja di luar aplikasi.
2. Validasi struk manual dengan status `MATCHED` / `NEEDS_REVIEW`; OCR belum terpasang.
3. Rekomendasi restock memakai baseline `baseline-usage-90d-v1`, bukan XGBoost.
4. Delapan menu, bukan sembilan atau empat belas.
5. Stack final: Laravel 13, Livewire 4, Tailwind 4, MariaDB 12.

Bila ada pertentangan antara berkas di folder ini dengan `Docs/PROJECT_BRIEF.md`, yang berlaku adalah
`PROJECT_BRIEF.md`.
