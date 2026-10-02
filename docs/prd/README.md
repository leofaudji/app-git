# GitDeploy Product Requirement Document (PRD)
## Master Index & Living Document Hub

**Versi Dokumen:** 2.1.0  
**Status:** Living Document (Active & Maintained)  
**Tanggal Efektif:** 2026-10-02  
**Owner:** Core DevOps & Engineering Team  
**Klasifikasi:** Internal Technical & Product Documentation  

---

## 1. Protokol Pemeliharaan PRD (Living Document Protocol)

> [!IMPORTANT]
> **ATURAN WAJIB PENGEMBANGAN:** Dokumen PRD ini disusun modular per fungsi. Setiap kali ada perubahan fitur pada aplikasi, pengembang atau agen AI **WAJIB** memperbarui dokumen terkait:

1. **Penambahan Fitur Baru (Feature Addition)**:
   - Tambahkan riwayat versi di [README.md](file:///d:/laragon/www/app-git/docs/prd/README.md).
   - Perbarui file modul terkait di `docs/prd/` sesuai kategori fungsinya.
   - Perbarui skema pada [08-database-schema.md](file:///d:/laragon/www/app-git/docs/prd/08-database-schema.md) atau endpoint pada [09-api-specifications.md](file:///d:/laragon/www/app-git/docs/prd/09-api-specifications.md) jika ada penambahan API/Tabel.
2. **Pengubahan / Refactoring Fitur (Feature Modification)**:
   - Perbarui file spesifikasi modul yang bersangkutan dengan keterangan `[Updated vX.X.X]`.
   - Sinkronkan dengan [changelog.md](file:///d:/laragon/www/app-git/changelog.md).
3. **Pengurangan / Penghapusan Fitur (Feature Removal)**:
   - Beri label `[Deprecated vX.X.X]` atau pindahkan deskripsi ke bagian arsip pada modul terkait.
   - Dokumentasikan alasan dan migrasi/dampaknya.
4. **Sinkronisasi Versi**:
   - Pastikan versi di dokumen ini selaras dengan konstanta `APP_VERSION` pada [includes/config.php](file:///d:/laragon/www/app-git/includes/config.php) dan [changelog.md](file:///d:/laragon/www/app-git/changelog.md).

---

## 2. Struktur Dokumen Modular Berdasarkan Fungsi

Dokumentasi PRD ini dikelompokkan ke dalam berkas-berkas berikut agar terstruktur, mudah dibaca, dan mudah diperbarui secara spesifik:

| Berkas Dokumen | Kategori Fungsi | Cakupan Modul |
|---|---|---|
| **[01-overview.md](file:///d:/laragon/www/app-git/docs/prd/01-overview.md)** | Ringkasan Eksekutif & Sasaran | Latar belakang, problem statement, sasaran produk, dan value proposition. |
| **[02-architecture.md](file:///d:/laragon/www/app-git/docs/prd/02-architecture.md)** | Arsitektur & Teknologi | Topologi sistem, alur proses, tech stack (PHP 8.x, SPA Vanilla JS, Redis, R2). |
| **[03-roles-permissions.md](file:///d:/laragon/www/app-git/docs/prd/03-roles-permissions.md)** | Kontrol Akses (RBAC) | Persona pengguna, default roles (`admin`, `developer`, `viewer`), matriks izin granular. |
| **[04-core-modules.md](file:///d:/laragon/www/app-git/docs/prd/04-core-modules.md)** | Modul Inti Deployment | Autentikasi, Manajemen Workspace & Proyek, Mesin Webhook & Git Pull Automation. |
| **[05-observability-security.md](file:///d:/laragon/www/app-git/docs/prd/05-observability-security.md)** | Observabilitas & Keamanan | Deploy logs, Webhook logs, Audit trail, Drift detection (`git status`), Vulnerability probe (0-100 score). |
| **[06-backup-storage-redis.md](file:///d:/laragon/www/app-git/docs/prd/06-backup-storage-redis.md)** | Infrastruktur Data & Cache | Backup Gzip (`.sql.gz`), Pre-restore safety snapshot, Cloudflare R2 Explorer, Redis Pro Insight & Rate Limiter. |
| **[07-settings-changelog.md](file:///d:/laragon/www/app-git/docs/prd/07-settings-changelog.md)** | Konfigurasi & Rilis | Environment (.env) Manager, Automated Changelog Sync, Pengaturan Enterprise & SMTP Mailer. |
| **[08-database-schema.md](file:///d:/laragon/www/app-git/docs/prd/08-database-schema.md)** | Skema & Model Data | ERD relasi tabel, kamus data entitas database `app_git_deploy`. |
| **[09-api-specifications.md](file:///d:/laragon/www/app-git/docs/prd/09-api-specifications.md)** | Spesifikasi REST API | Dokumentasi method, query/body parameter, response JSON, dan permission guard seluruh API. |
| **[10-non-functional-requirements.md](file:///d:/laragon/www/app-git/docs/prd/10-non-functional-requirements.md)** | Kebutuhan Non-Fungsional | Standar performa, ketahanan data, keamanan, dan kompatibilitas server. |
| **[11-maintenance-sop.md](file:///d:/laragon/www/app-git/docs/prd/11-maintenance-sop.md)** | DevOps SOP Pemeliharaan | Alur kerja langkah demi langkah untuk mengupdate PRD saat development. |

---

## 3. Riwayat Revisi Rilis

| Versi | Tanggal | Author | Ringkasan Perubahan |
|---|---|---|---|
| **v2.1.0** | 2026-09-16 | Data Platform Team | Kompresi dump Gzip (.sql.gz) level 9, Pre-Restore Safety Snapshot, multi-select batch delete, local & cloud retention auto-cleanup. |
| **v2.0.1** | 2026-06-24 | UI/UX Team | Vertical scroll pada Cloud Backups & Webhook Logs table. |
| **v2.0.0** | 2026-05-10 | Core DevOps | Hierarchical collapsible sidebar, Live Deployment Terminal widget, Quick Project Switcher, Sentinel Health bar. |
| **v1.9.0** | 2026-05-03 | Infrastructure Team | Integrasi Cloudflare R2, Cloud Storage Explorer, enterprise tabbed settings, sticky save bar. |
| **v1.8.0** | 2026-05-01 | Performance Team | Redis Pro Insight (Memory pulse, key browser, in-browser CLI terminal), API caching & global rate limiter. |
| **v1.7.0** | 2026-04-16 | DevOps Team | Per-project database backup (auto-detect .env), SMTP notification, scheduled cron backup. |
| **v1.6.0** | 2026-04-01 | UI/UX Team | Animated splash screen loader login, dialog konfirmasi logout, prism light theme styling. |
| **v1.4.4** | 2026-03-28 | Security Team | Automated Drift Detection (`git status --porcelain`), Security Vulnerability Scanner (0-100 score). |
| **v1.4.1** | 2026-03-19 | DevOps Team | Database Backup Manager berbasis disk, HTML output minifier, smart action dropdown. |
| **v1.3.0** | 2026-03-17 | UI/UX & DevOps | Vibrant UI (glassmorphism), Server Health Realtime Monitor (CPU, RAM, Disk). |
| **v1.2.0** | 2026-03-17 | DevOps Team | Automated Changelog Sync dari repo target, global timeline, dynamic `APP_PATH`. |
| **v1.1.0** | 2026-03-14 | DevOps Team | Multi-project webhook support, project versioning manual, detailed deploy logs. |
| **v1.0.0** | 2026-03-01 | DevOps Team | Rilis inisial GitDeploy, dashboard deployment status, manual Git pull. |
