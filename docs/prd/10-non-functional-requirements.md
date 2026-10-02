# PRD Modul 10: Kebutuhan Non-Fungsional (NFR)

Dokumen ini mendefinisikan standar kualitas, batasan teknis, dan sasaran non-fungsional aplikasi GitDeploy.

---

## 1. Performa & Efisiensi Sistem
1. **Response Time API**:
   - Seluruh request API data statis/dashboard ditargetkan merespons dalam waktu **< 50ms**.
   - Penggunaan Redis Caching pada daftar proyek untuk memangkas kueri berulang ke MySQL.
2. **Minifikasi Output Otomatis**:
   - Respon shell HTML awal dari `index.php` secara otomatis dikompresi menggunakan `ob_start("minify_html")` untuk mengeliminasi whitespace dan komentar yang tidak perlu.
3. **Kompresi File Cadangan**:
   - SQL Dump dikompresi pada level 9 (`gzencode`) menghasilkan pengurangan volume data hingga ~80–85%, menghemat disk server dan kuota bandwidth transfer cloud.

---

## 2. Standar Keamanan (Security Hardening)
1. **Mitigasi SQL Injection**:
   - 100% kueri database yang menerima input parameter wajib menggunakan PDO Prepared Statements dengan parameter binding (`?` atau named parameter).
2. **Perlindungan Terhadap Serangan CSRF**:
   - Seluruh aksi pengubahan data (POST, PUT, DELETE) wajib menyertakan token CSRF 32-byte kriptografis.
3. **Isolasi Folder Sensitif**:
   - Direktori internal `/backups`, `/includes`, dan `/scratch` dilindungi oleh file `.htaccess` yang menyangkal akses langsung peramban (`Deny from all`).
4. **Masking Kredensial**:
   - Password database, secret webhook, dan token API tidak pernah dikembalikan dalam format plain-text pada respon API umum.
5. **Mitigasi Serangan Brute Force & Abuse**:
   - Rate limiting global 60 request per menit per alamat IP dengan mekanisme penghitung Redis.

---

## 3. Ketahanan Data (Reliability & Disaster Recovery)
1. **Zero Data Loss Saat Restore**:
   - Sebelum menjalankan restore database apa pun, sistem wajib melakukan *Pre-Restore Safety Snapshot* secara otomatis.
2. **Redundansi Ganda (Multi-Tier Redundancy)**:
   - Data cadangan tidak hanya disimpan pada disk fisik lokal server, namun juga disinkronkan ke Cloudflare R2 Off-site Storage.
3. **Retensi Terkontrol**:
   - Sistem retensi otomatis memastikan disk lokal tidak kepenuhan oleh tumpukan file cadangan lama.

---

## 4. Portabilitas & Kompatibilitas Lingkungan
1. **Zero Build Tools**:
   - Frontend tidak memerlukan Node.js atau bundler seperti Webpack/Vite pada server produksi; berjalan langsung via modul ES6 modern.
2. **Pendeteksian Path Dinamis**:
   - Sistem secara otomatis menghitung `APP_PATH` dan `APP_URL` sehingga dapat dipasang di sub-folder (contoh: `http://localhost/app-git/`) maupun di domain utama (`https://deploy.domain.com/`).
3. **Kompatibilitas OS**:
   - Berjalan mulus di Windows (Laragon, XAMPP) dan Linux VPS (Ubuntu/Debian) dengan deteksi separator direktori fleksibel.
