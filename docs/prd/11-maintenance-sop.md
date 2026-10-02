# PRD Modul 11: Panduan Pembaruan PRD (DevOps SOP)

Dokumen ini adalah prosedur standar operasional (SOP) bagi tim pengembang dan agen AI saat melakukan penambahan, perubahan, atau penghapusan fitur di masa mendatang.

---

## 1. Alur Kerja Standar (Workflow)

```
[Mulai Pekerjaan Baru / Modifikasi Fitur]
                 │
                 ▼
 1. Buka docs/prd/README.md & changelog.md untuk memahami state terakhir
                 │
                 ▼
 2. Implementasikan Kode (Backend API / Frontend / Database Migration)
                 │
                 ▼
 3. Apakah ada modul/fitur yang ditambah, diubah, atau dihapus?
      ├─► YA:
      │    a. Buka file modul terkait di `docs/prd/`
      │    b. Update deskripsi teknis dan beri catatan versi [vX.X.X]
      │    c. Jika ada tabel baru, update docs/prd/08-database-schema.md
      │    d. Jika ada endpoint baru, update docs/prd/09-api-specifications.md
      │    e. Update tabel riwayat revisi pada docs/prd/README.md
      │    f. Update changelog.md di bawah Added / Changed / Deprecated
      │
      └─► TIDAK (Hanya perbaikan bug minor):
           - Catat di changelog.md di bawah kategori Fixed.
                 │
                 ▼
 4. Verifikasi & Pengujian Fungsional
                 │
                 ▼
[Selesai - Dokumentasi Selaras & Mutakhir]
```

---

## 2. Checklist Verifikasi Saat Rilis Versi Baru

Sebelum merilis versi baru ke produksi atau menyelesaikan task besar:
- [ ] Versi pada `includes/config.php` (`APP_VERSION`) sudah dinaikkan.
- [ ] Entri rilis baru telah dicatat di `changelog.md`.
- [ ] Tabel Riwayat Revisi pada `docs/prd/README.md` telah diperbarui.
- [ ] Modul fungsional di `docs/prd/` yang relevan telah diperbarui.
- [ ] Jika ada perubahan skema database, skrip migrasi `api/migrate_*.php` dan `docs/prd/08-database-schema.md` telah disinkronkan.
- [ ] Jika ada endpoint baru, `docs/prd/09-api-specifications.md` telah dilengkapi.
