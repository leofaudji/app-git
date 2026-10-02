# PRD Modul 05: Observabilitas & Keamanan Sistem

Dokumen ini menjelaskan spesifikasi fungsional untuk modul: **Logging & Audit Trail**, **Deteksi Perubahan File (Drift Detection)**, serta **Pemindaian Kerentanan & Skor Keamanan**.

---

## 1. Sistem Observabilitas & Logging

GitDeploy menyediakan transparansi operasional melalui 3 lapisan logging:

### 1.1 Deployment Logs (`#logs`)
- Menyimpan setiap peristiwa deployment yang terjadi (baik melalui pemicu Webhook maupun manual Git Pull).
- Atribut yang dicatat:
  - ID Proyek & Branch target.
  - Pemicu (`webhook` atau `manual`).
  - ID User pelaksana (NULL jika dipicu oleh webhook eksternal).
  - Short Commit Hash (`git rev-parse --short HEAD`).
  - Output teks lengkap dari konsol Git (`stdout` & `stderr`).
  - Status akhir (`running`, `success`, `failed`).
  - Alamat IP pengirim.
- Fitur UI: Pemfilteran berdasarkan proyek, pencarian teks log, dialog modal detail output terminal, dan hapus log (khusus admin).

### 1.2 Webhook Logs (`#webhook-logs`)
- Memonitor seluruh lalu lintas permintaan webhook yang masuk ke endpoint `api/webhook.php`.
- Mencatat header HTTP (`User-Agent`, `Signature`, `Event`), ringkasan payload, status validasi (`success` / `failed`), dan pesan kesalahan jika signature tidak cocok.
- Menggunakan antarmuka tabel dengan *vertical scrollbar* terisolasi agar nyaman dinavigasi.

### 1.3 Audit Trail (`#audit-logs`)
- Merekam setiap aksi mutasi sistem yang dilakukan oleh pengguna terotentikasi:
  - Penambahan/pembaruan/penghapusan proyek.
  - Perubahan pengaturan aplikasi atau variabel `.env`.
  - Eksekusi backup dan restore database.
  - Manajemen user dan hak akses.
- Atribut: `user_id`, `action`, `module`, `target_id`, `description`, `ip_address`, `user_agent`, `created_at`.

---

## 2. Deteksi Integritas File (Drift Detection)

### 2.1 Latar Belakang & Masalah
Sering kali terjadi perubahan kode langsung pada direktori server produksi (misalnya file PHP diedit langsung lewat FTP/cPanel) tanpa melalui siklus commit Git. Kondisi ini disebut **Code Drift**, yang dapat menyebabkan konflik saat Git Pull berikutnya atau menyembunyikan backdoor.

### 2.2 Mekanisme Kerja (`api/git.php?action=drift`)
1. Sistem mengeksekusi perintah shell pada repositori target:
   `git status --porcelain`
2. Hasil keluaran diurai per baris:
   - Kode awalan `M ` (Modified): File telah diubah.
   - Kode awalan `??` (Untracked): File baru ditambahkan tanpa git tracking.
   - Kode awalan ` D` (Deleted): File dihapus secara manual di server.
3. Hasil disimpan ke database proyek:
   - Kolom `is_drift`: Nilai boolean (1 jika ada file berubah, 0 jika bersih).
   - Kolom `last_drift_check`: Timestamp waktu pemeriksaan.
4. Indikator UI: Muncul badge peringatan warna oranye/merah pada daftar proyek jika terdeteksi drift, disertai modal detail daftar file yang berubah.

---

## 3. Pemindaian Kerentanan & Skor Keamanan (`api/security.php`)

### 3.1 Probing File Sensitif Publik
Sistem melakukan simulasi audit eksternal ke `app_url` proyek untuk mendeteksi apakah file-file sensitif dapat diakses langsung oleh publik:
- `/.env` (File konfigurasi kredensial dan secret key).
- `/.git/config` (File konfigurasi repositori Git).
- `/config.php.bak` (Cadangan file konfigurasi).
- `/composer.lock` (Eksposur dependensi dan versi paket).
- `/phpinfo.php` (Eksposur informasi detail lingkungan PHP).

### 3.2 Analisis Header Keamanan & Versi PHP
- Membaca header respons HTTP (`Server`, `X-Powered-By`).
- Memeriksa apakah versi PHP yang terdeteksi tergolong usang (< 8.1) atau membuka informasi versi secara terang-terangan.

### 3.3 Algoritma Skor Keamanan (0–100)
- Skor dasar: 100 poin.
- Penalti:
  - Setiap file sensitif yang bocor (status 200 OK dengan konten valid): **-20 poin**.
  - Versi PHP usang atau terekspos tanpa proteksi: **-10 poin**.
  - Ketiadaan HTTPS pada `app_url`: **-10 poin**.
- Hasil audit disimpan di kolom `security_score` dan `security_details` (JSON) pada tabel `projects`.
