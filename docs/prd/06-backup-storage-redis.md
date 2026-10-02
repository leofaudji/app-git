# PRD Modul 06: Ketahanan Data & Infrastruktur Caching

Dokumen ini mendokumentasikan spesifikasi fungsional untuk modul: **Pencadangan Database Lokal & Proyek**, **Integrasi Cloudflare R2 Storage**, dan **Redis Pro Insight**.

---

## 1. Mesin Pencadangan & Pemulihan Database (`#backup`)

### 1.1 Cakupan Pencadangan (Dual Scope)
1. **Pencadangan Sistem (System Backup)**:
   - Mencadangkan database inti aplikasi (`app_git_deploy`).
   - Disimpan di direktori lokal `backups/`.
2. **Pencadangan Proyek (Project Backup)**:
   - Mengambil koneksi database proyek target dari parsing file `.env` proyek bersangkutan.
   - Menghasilkan dump SQL spesifik untuk database proyek tersebut.
   - Disimpan pada direktori terpisah (`backups_projects/<folder_proyek>/`).

### 1.2 Kompresi Gzip Bawaan (.sql.gz)
- SQL Dump di-generate oleh fungsi native PHP `generateSqlDump()`.
- Jika pengaturan `backup_gzip_enable` aktif (default), konten dump langsung dikompresi dengan `gzencode($dump, 9)` (kompresi maksimum).
- **Efisiensi**: Mengurangi ukuran file hingga ~80–85% di disk lokal dan mempercepat proses upload ke cloud storage.

### 1.3 Pre-Restore Safety Snapshot
- **Tujuan**: Mencegah kehilangan data aktif akibat proses restore cadangan lama yang dilakukan tanpa sengaja.
- **Mekanisme**: Setiap kali endpoint `api/backup.php?action=restore` dipanggil, sistem secara otomatis mengeksekusi `createPreRestoreSnapshot()` terlebih dahulu:
  - Format nama file: `gitdeploy_pre_restore_YYYYmmdd_HHmmss.sql.gz`.
  - Jika snapshot berhasil dibuat, barulah file cadangan yang dipilih pengguna dieksekusi.

### 1.4 Pemulihan Transparan (Transparent Restore)
- Fungsi `executeSqlDump()` dapat mendeteksi magic byte Gzip (`\x1f\x8b`) secara otomatis.
- File `.sql.gz` didekompresi secara on-the-fly via `gzdecode()` sebelum dijalankan melalui koneksi PDO.
- Penanganan query terisolasi dengan penonaktifan sementara foreign key checks (`SET FOREIGN_KEY_CHECKS=0`).

### 1.5 Kebijakan Retensi Otomatis (Auto-Retention Policy)
- **Disk Lokal**: Membersihkan file cadangan yang usianya melampaui `backup_retention_days` (default 30 hari).
- **Cloudflare R2**: Menghapus objek di bucket cloud yang melampaui `r2_retention_days`.
- Dilengkapi tombol manual *Auto-Cleanup* dan checkbox *Multi-Select Batch Delete*.

---

## 2. Integrasi Cloud Storage (Cloudflare R2) (`#cloud-storage`)

### 2.1 Klien Native R2 (`includes/R2Client.php`)
- Menggunakan protokol S3-Compatible API v4 dari Cloudflare R2 tanpa memerlukan dependensi AWS SDK eksternal.
- Mengimplementasikan kalkulasi tanda tangan HMAC SHA-256 untuk otentikasi REST request.

### 2.2 Cloud Explorer
- Menampilkan daftar file backup yang tersimpan di bucket Cloudflare R2 secara real-time.
- Menampilkan metrik kapasitas penyimpanan cloud yang terpakai dan tanggal sinkronisasi terakhir.
- Mendukung fitur unduh langsung dan hapus massal (*Batch Delete*).

---

## 3. Redis Pro Insight & Performance Optimization (`#redis`)

### 3.1 Telemetri & Dasbor Real-Time
- Menampilkan metrik operasional Redis:
  - Penggunaan Memori (Used Memory, Peak Memory, Frag Ratio).
  - Grafik *Memory Pulse* interaktif.
  - Jumlah total kunci (*Key count*).
  - Jumlah klien yang sedang terhubung (*Connected Clients*).
  - Throughput gauge (*Commands Processed / Instantaneous OPS*).

### 3.2 Visual Key Browser
- Panel CRUD untuk menelusuri data di Redis.
- Mendukung pencarian pola dengan wildcard (`project:*`, `cache:*`).
- Menampilkan tipe data (string, hash, list, set), TTL, dan tombol hapus kunci.

### 3.3 Interactive In-Browser Redis CLI
- Terminal konsol langsung di browser untuk mengeksekusi perintah Redis standar (`PING`, `INFO`, `GET`, `SET`, `KEYS`, `DBSIZE`, dll.).
- Dilindungi validasi CSRF dan sanitasi input ketat.

### 3.4 API Caching & Rate Limiting
- **Caching**: Pemanfaatan `RedisManager::remember()` pada endpoint daftar proyek selama 5–10 menit untuk mempercepat respon API (< 50ms). Cache otomatis di-invalidate saat ada penambahan atau pengubahan proyek.
- **Rate Limiting Global**: Membatasi frekuensi request ke API sebanyak maksimal 60 request per menit per alamat IP. Jika terlampaui, sistem mengembalikan status HTTP 429 Too Many Requests.
