# PRD Modul 04: Modul Inti Deployment & Workspace

Dokumen ini mendokumentasikan spesifikasi fungsional untuk tiga komponen inti sistem: **Otentikasi & Sesi**, **Manajemen Workspace Proyek**, dan **Mesin Deployment Git & Webhook**.

---

## 1. Modul Otentikasi & Keamanan Sesi

### 1.1 Fungsionalitas Utama
- **Login Berbasis Kriptografi Aman**: Menggunakan `password_verify()` terhadap password hash Bcrypt (`PASSWORD_DEFAULT`).
- **Splash Screen Loader**: Efek transisi masuk dengan visual progress bar real-time sebelum halaman utama dirender.
- **CSRF Protection Engine**: Setiap sesi aktif menghasilkan token acak 32-byte kriptografis. Validasi dilakukan oleh `requireCsrf()` pada setiap mutasi POST/DELETE/PUT.
- **Profil Pengguna (`#profile`)**: Pengguna dapat memperbarui nama lengkap, email, URL avatar, serta mengganti password lama dengan password baru.
- **Session Hardening**: Cookie sesi dikonfigurasi dengan atribut `HttpOnly=true` dan `SameSite=Lax`.

---

## 2. Modul Manajemen Workspace & Proyek (`#projects`)

### 2.1 Pendaftaran & Konfigurasi Proyek
- Menyimpan data proyek:
  - `name`: Nama tampilan proyek.
  - `repo_name`: Identifier repositori Git untuk pencocokan webhook (`owner/repo`).
  - `folder_name`: Path absolut atau relatif dari direktori proyek di server.
  - `branch`: Branch target deployment (default `main`).
  - `app_url`: URL live aplikasi untuk audit keamanan dan pengecekan uptime.
  - `webhook_secret`: Secret token unik untuk verifikasi signature webhook per-proyek.
- **Auto-Detect Database (.env Parsing)**:
  - Saat proyek didaftarkan, sistem otomatis mencari file `.env` di dalam folder proyek untuk mengekstrak kredensial database (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
  - Kredensial ini digunakan untuk fitur pencadangan database per-proyek secara otomatis.
- **Quick Project Switcher**:
  - Komponen dropdown pencarian di header aplikasi yang memungkinkan perpindahan konteks proyek secara instan tanpa harus kembali ke tabel proyek.
- **Smart Context Dropdown**:
  - Aksi tabel yang secara otomatis menyesuaikan arah popup (ke atas bila posisi tombol terlalu dekat dengan batas bawah layar browser).

---

## 3. Mesin Deployment Git & Webhook (`api/webhook.php`, `api/git.php`)

### 3.1 Webhook Multi-Provider
Sistem mendukung integrasi otomatis dari berbagai Git Provider:
- **GitHub**: Membaca event dari header `X-GitHub-Event` dan memvalidasi signature HMAC-SHA256 dari header `X-Hub-Signature-256`.
- **GitLab**: Membaca event dari `X-GitLab-Event` dan memvalidasi token rahasia dari `X-Gitlab-Token`.
- **Bitbucket**: Mendukung parsing payload standar Bitbucket Cloud / Server.

### 3.2 Alur Eksekusi Deployment Otomatis (Webhook Flow)
```
[Git Push oleh Developer]
             │
             ▼
[HTTP POST ke /api/webhook.php]
             │
             ├─► Validasi: Apakah auto_deploy diaktifkan secara global?
             ├─► Ekstraksi repository full_name dari JSON payload.
             ├─► Pencocokan ke database proyek aktif (`is_active = 1`).
             ├─► Verifikasi Kriptografi Signature (HMAC SHA-256).
             ├─► Pengecekan Branch (Hanya deploy jika branch sesuai konfigurasi).
             │
             ▼
[Pencatatan Log Awal di `deploy_logs` (status: running)]
             │
             ▼
[Isolasi Perintah Shell via escapeshellarg()]
`cd <folder_proyek> && git pull origin <branch> 2>&1`
             │
             ▼
[Ekstraksi Commit Hash Terkini (`git rev-parse --short HEAD`)]
             │
             ▼
[Pembaruan Status di `deploy_logs` (success / failed)]
             │
             ▼ (Jika Deploy Sukses)
[Automated Changelog Sync: Baca `changelog.md` pada repositori target]
             │
             ▼
[Respon JSON ke Git Provider & Catat ke `webhook_logs`]`
```

### 3.3 Git Operations Manual (`#git`)
- Pengguna dengan izin `git:pull` dapat memicu deployment manual sewaktu-waktu.
- Dilengkapi **Live Deployment Terminal** yang menampilkan visual konsol interaktif dengan *syntax highlighting* dan status eksekusi real-time.
