# PRD Modul 07: Konfigurasi Sistem & Sinkronisasi Rilis

Dokumen ini mendokumentasikan spesifikasi fungsional untuk modul: **Environment Variable (.env) Manager**, **Automated Changelog Sync**, serta **Pengaturan Enterprise & SMTP Notifikasi**.

---

## 1. Environment Variable (.env) Manager (`#env-manager`)

### 1.1 Strukturisasi Bagian (Sectioning)
- Membaca file `.env` sistem dan mengelompokkan variabel berdasarkan komentar header:
  - `# General Configuration`
  - `# Database Configuration`
  - `# Redis Configuration`
  - `# Mailer Configuration`

### 1.2 Masking Nilai Sensitif
- Otomatis mengenali kunci yang mengandung nama sensitif (`pass`, `secret`, `key`, `token`).
- Nilai kunci sensitif secara default disamarkan dengan tanda bintang pada antarmuka pengguna.
- Dilengkapi tombol *Toggle Visibility* (ikon mata) untuk melihat atau menyunting nilai sebenarnya.

### 1.3 Penyimpanan Atomik & Auto-Backup
- Setiap kali pengguna menyimpan perubahan pada editor `.env`:
  - Sistem membuat salinan cadangan fisik bertimestamp: `.env.backup_YYYYMMDD_HHMMSS`.
  - Sistem menuliskan kembali seluruh baris dengan format yang rapi secara atomik untuk mencegah korupsi konfigurasi.

---

## 2. Automated Changelog Sync (`#changelog`)

### 2.1 Alur Kerja Sinkronisasi Otomatis
1. Setiap kali terjadi proses deployment yang berstatus sukses (`success`):
   - Sistem memeriksa keberadaan file `changelog.md` pada direktori root repositori target.
2. File dibaca oleh `ChangelogParser` yang mengadopsi standar **Keep-a-Changelog**:
   - Mengekstrak nomor versi (misal `[2.1.0]`).
   - Mengekstrak tanggal rilis (`2026-09-16`).
   - Mengelompokkan item perubahan berdasarkan tag: `Added`, `Changed`, `Fixed`, `Deprecated`, `Security`.
3. Hasil parsing disimpan ke dalam tabel `project_changelogs`.
4. Halaman timeline `#changelog` merender pembaruan proyek secara dinamis dengan Markdown formatting (teks tebal, kode blok, dan list).

---

## 3. Pengaturan Sistem Global Enterprise (`#settings`)

### 3.1 Antarmuka Berbasis Tab (Enterprise Tabbed Interface)
Pengaturan sistem dikelompokkan ke dalam beberapa tab navigasi:
1. **General System**:
   - `app_name`: Nama aplikasi kustom di header/login.
   - `git_base_dir`: Direktori dasar tempat repositori diletakkan di server.
   - `auto_deploy`: Switch master untuk mengaktifkan/menonaktifkan auto-deploy seluruh sistem.
2. **Backups & Cloud Storage (R2)**:
   - Direktori backup lokal (`backup_base_dir`).
   - Retensi hari lokal (`backup_retention_days`).
   - Toggle kompresi Gzip (`backup_gzip_enable`).
   - Kredensial Cloudflare R2 (`r2_account_id`, `r2_access_key`, `r2_secret_key`, `r2_bucket_name`, `r2_retention_days`).
3. **SMTP / Email Notification**:
   - Konfigurasi server SMTP: Host, Port, Username, Password, Enkripsi (TLS/SSL).
   - Email tujuan notifikasi (`notify_email`).
   - Tombol pengujian instan (*Test Email*).
4. **Redis Cache**:
   - Konfigurasi koneksi host, port, password, dan index database.
5. **Security & Cron**:
   - Default Webhook Secret Key.
   - Token rahasia eksekusi Cron (`backup_cron_secret`).
   - Jadwal jam dan hari auto-backup.

### 3.2 Sticky Save Bar
- Batang tombol simpan yang melayang (*floating*) di bagian bawah halaman pengaturan, memastikan tombol simpan selalu dapat diakses tanpa perlu menggulir ke atas atau bawah halaman.
