# PRD Modul 01: Gambaran Umum & Sasaran Produk

## 1. Visi Produk
GitDeploy adalah platform mandiri (*self-hosted, zero-heavy-dependencies*) DevOps & Deployment Automation berbasis PHP Native dan modern Vanilla JS SPA. Platform ini dirancang untuk menjembatani kesenjangan antara kemudahan penggunaan Git Webhook modern dengan kestabilan server lokal (Laragon/XAMPP) maupun Linux VPS produksi.

---

## 2. Problem Statement
Manajemen deployment aplikasi web pada lingkungan multi-server sering kali menghadapi kendala berikut:
1. **Deployment Manual yang Berisiko**: Menjalankan perintah SSH atau Git pull secara manual rentan terhadap human error, tidak tercatat dengan baik, dan memakan waktu.
2. **Code Drift Tanpa Jejak**: Terjadinya modifikasi file langsung di server (hotfix sembarangan) tanpa melalui commit Git, yang menyebabkan ketidaksinkronan kode di repository dan di server.
3. **Ketidakteraturan Cadangan Database**: Banyak proyek tidak memiliki rutinitas pencadangan database terjadwal, boros penyimpanan lokal, dan tidak memiliki cadangan off-site ke cloud.
4. **Risiko Fatal Saat Proses Restore**: Merestore database dari cadangan lama berpotensi menimpa data transaksi aktif jika tidak ada snapshot pengaman sesaat sebelum restore dijalankan.
5. **Observabilitas Rendah**: Sulit memantau riwayat deployment, status webhook yang gagal, metrik performa Redis, dan kesehatan proyek secara bersamaan.

---

## 3. Sasaran & Proposisi Nilai

### 3.1 Sasaran Produk (Goals)
- **Zero Configuration Burden**: Dapat berjalan langsung di server PHP umum tanpa perlu instalasi runtime Node.js di server produksi.
- **Instant Deployment**: Integrasi webhook yang mengeksekusi pull dalam hitungan detik setelah developer melakukan push ke GitHub, GitLab, atau Bitbucket.
- **Enterprise-Grade Data Resilience**: Menjamin keamanan data dengan dump terkompresi Gzip level 9, *pre-restore safety snapshot*, dan sinkronisasi off-site ke Cloudflare R2.
- **Full Observability**: Setiap aksi tercatat dalam Deploy Logs, Webhook Logs, dan Audit Trail.

### 3.2 Target Pengguna (User Persona)
1. **Lead DevOps & System Administrator**:
   - Membutuhkan kontrol penuh atas konfigurasi server, backup berkala, pemantauan Redis, dan retensi penyimpanan.
2. **Software Engineer & Web Developer**:
   - Membutuhkan kemampuan deployment otomatis saat push ke branch tertentu, fitur git pull manual cepat, dan pengecekan file drift.
3. **Project Manager / QA Tester**:
   - Memerlukan informasi versi proyek aktif, changelog timeline terupdate, dan status uptime sistem.
