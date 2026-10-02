# PRD Modul 02: Arsitektur Sistem & Spesifikasi Teknologi

## 1. Topologi Arsitektur Sistem

```
+------------------------------------------------------------------------------------+
|                                CLIENT BROWSER (SPA)                                |
|  - HTML5 Minified Shell [index.php]                                                |
|  - Vanilla JS ES Modules [assets/js/main.js, app.js, router.js, pages/*.js]         |
|  - Modern Styling: Tailwind CSS CDN + Glassmorphism Custom CSS [assets/css/app.css]  |
|  - Visuals & Icons: Chart.js + Lucide Icons + SweetAlert2                          |
|  - PWA: Service Worker [sw.js] + Web App Manifest [manifest.json]                  |
+-----------------------------------------+------------------------------------------+
                                          | JSON REST API Requests + CSRF Token
                                          v
+------------------------------------------------------------------------------------+
|                               BACKEND ENGINE (PHP 8.x)                             |
|  - Core Config & Environment Loader: [includes/config.php]                         |
|  - Session & Access Control: [includes/auth.php, csrf.php]                         |
|  - Database Access Layer (PDO): [includes/db.php]                                  |
|  - Git Deployment Controller: [api/git.php, api/webhook.php]                      |
|  - Redis Manager (Socket/TCP): [includes/Redis.php, api/redis.php]                 |
|  - Backup & Storage Engine: [includes/backup_helper.php, R2Client.php]             |
|  - Mailer RFC 2046/5321: [includes/mailer.php]                                     |
|  - Health & Security Auditor: [includes/HealthCheck.php, api/security.php]         |
+-------------------+--------------------+--------------------+----------------------+
                    |                    |                    |
                    v                    v                    v
         +--------------------+  +---------------+  +------------------+
         | MySQL / MariaDB    |  | Redis Server  |  | Cloudflare R2    |
         | (app_git_deploy)   |  | (Cache/Queue) |  | (S3-Compatible)  |
         +--------------------+  +---------------+  +------------------+
                    |
                    v Local Disk / Git Engine
         +---------------------------------------+
         | - Target Git Workspaces (git pull)    |
         | - Local Backup Storage (backups/*.gz) |
         | - Log Files (deploy.log, audit_logs)  |
         +---------------------------------------+
```

---

## 2. Rincian Tumpukan Teknologi (Technology Stack)

### 2.1 Backend Layer
- **Bahasa & Runtime**: PHP 8.1+ Native (tanpa framework berat agar efisien dan portabel).
- **Ekstensi PHP Wajib**:
  - `pdo_mysql`: Operasi database relasional berkinerja tinggi.
  - `curl`: Komunikasi HTTP (Health check, probing, webhook dispatch).
  - `zlib`: Kompresi dan dekompresi file dump database Gzip level 9 (`gzencode`, `gzdecode`).
  - `hash`: Otentikasi webhook HMAC SHA-256.
  - `session`: Manajemen sesi login dan token CSRF.
  - `redis`: Dukungan koneksi php-redis (dengan fallback otomatis ke raw socket).
- **Web Server Support**: Apache HTTP Server (dengan `mod_rewrite` & `.htaccess`) atau Nginx dengan PHP-FPM.

### 2.2 Frontend Layer (Single Page Application)
- **Struktur**: Vanilla JavaScript (ES6 Modules) dengan Router berbasis Hash (`#dashboard`, `#projects`, `#backup`, dll.).
- **Desain & Styling**:
  - Tailwind CSS (via CDN) dipadukan dengan Custom CSS Design System (`assets/css/app.css`).
  - Palet visual modern: Glassmorphism, translucent panels, mesh gradients, dan typography `Inter`.
- **Grafik & Ikonografi**: Chart.js untuk data visualisasi telemetri server dan Lucide Icons untuk interface DevOps yang rapi.
- **Progressive Web App (PWA)**: Dilengkapi `sw.js` (Service Worker cache busting) dan `manifest.json` agar dapat diinstal di desktop atau perangkat mobile.

### 2.3 Penyimpanan Data & Caching
- **Database Utama**: MySQL 5.7+ atau MariaDB 10.3+ dengan skema `app_git_deploy`.
- **Cache & Rate Limiting**: In-memory Redis Store via `RedisManager` (mendukung Redis standalone, Laragon Redis, maupun Docker Redis).
- **Cloud Object Storage**: Cloudflare R2 Object Storage menggunakan `R2Client` kustom yang ringan dan bebas dependensi AWS SDK eksternal.
