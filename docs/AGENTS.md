# Aturan Pengembangan & Pemeliharaan Workspace GitDeploy

## 1. Aturan Wajib Pembaruan PRD (Living PRD Policy)
Setiap kali ada permintaan yang berkaitan dengan:
- **Penambahan fitur baru**
- **Perubahan / refactoring fitur yang sudah ada**
- **Pengurangan / penghapusan fitur**
- **Perubahan skema database atau endpoint API**

**WAJIB** secara otomatis:
1. Memperbarui dokumen PRD modular di folder [docs/prd/](file:///d:/laragon/www/app-git/docs/prd/):
   - Perbarui nomor versi dan tanggal rilis pada [docs/prd/README.md](file:///d:/laragon/www/app-git/docs/prd/README.md).
   - Perbarui spesifikasi modul teknis terkait pada file `docs/prd/04-*.md` s/d `docs/prd/07-*.md`.
   - Sinkronkan model data pada [docs/prd/08-database-schema.md](file:///d:/laragon/www/app-git/docs/prd/08-database-schema.md) jika ada perubahan struktur tabel.
   - Sinkronkan endpoint API pada [docs/prd/09-api-specifications.md](file:///d:/laragon/www/app-git/docs/prd/09-api-specifications.md) jika ada penambahan atau pengubahan parameter API.
2. Memperbarui dokumen [changelog.md](file:///d:/laragon/www/app-git/changelog.md) di bawah kategori yang sesuai (`Added`, `Changed`, `Fixed`, atau `Deprecated`).
3. Memastikan konstanta `APP_VERSION` pada [includes/config.php](file:///d:/laragon/www/app-git/includes/config.php) selaras jika versi dirilis/dinaikkan.
