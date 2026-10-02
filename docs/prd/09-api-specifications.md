# PRD Modul 09: Spesifikasi Antarmuka REST API

Semua endpoint API internal GitDeploy merespons dalam format JSON terstandarisasi:
```json
{
  "success": true,
  "message": "Operasi berhasil",
  "data": { ... }
}
```
Jika terjadi kegagalan:
```json
{
  "success": false,
  "error": "Pesan deskripsi kesalahan"
}
```

---

## 1. Daftar Endpoint API

### 1.1 Autentikasi & Sesi (`api/auth.php`)
- **`GET /api/auth.php?action=me`**:
  - *Guard*: Authenticated.
  - *Output*: Data profil user aktif dan array permissions.
- **`POST /api/auth.php?action=login`**:
  - *Guard*: Public.
  - *Body*: `username`, `password`.
  - *Output*: User data & inisialisasi session cookie.
- **`POST /api/auth.php?action=logout`**:
  - *Guard*: Authenticated.
  - *Output*: Penghancuran sesi.

### 1.2 Navigasi & Menu (`api/menu.php`)
- **`GET /api/menu.php`**:
  - *Guard*: Authenticated.
  - *Output*: Struktur hierarki sidebar menu yang sudah difilter sesuai izin role user aktif.

### 1.3 Manajemen Proyek (`api/projects.php`)
- **`GET /api/projects.php`**:
  - *Guard*: `projects:view`.
  - *Cache*: Redis cached (5-10 menit).
  - *Output*: Daftar seluruh proyek beserta versi, health status, dan drift status.
- **`POST /api/projects.php?action=create` / `update`**:
  - *Guard*: `projects:manage`, `requireCsrf()`.
  - *Body*: `name`, `repo_name`, `folder_name`, `branch`, `app_url`, `webhook_secret`.
  - *Efek*: Menyimpan data dan meng-invalidate cache Redis.
- **`POST /api/projects.php?action=delete`**:
  - *Guard*: `projects:manage`, `requireCsrf()`.
  - *Body*: `id`.

### 1.4 Operasi Git & Drift (`api/git.php`)
- **`GET /api/git.php?action=status&project_id={id}`**:
  - *Guard*: `git:view`.
  - *Output*: Informasi branch aktif, remote URL, status working directory, dan commit terakhir.
- **`GET /api/git.php?action=drift&project_id={id}`**:
  - *Guard*: `git:view`.
  - *Output*: `is_drift` (boolean), daftar file lokal yang mengalami deviasi.
- **`POST /api/git.php?action=pull`**:
  - *Guard*: `git:pull`, `requireCsrf()`.
  - *Body*: `project_id`.
  - *Output*: Status eksekusi `git pull`, commit hash baru, dan console log output.

### 1.5 Webhook Receiver (`api/webhook.php`)
- **`POST /api/webhook.php`**:
  - *Guard*: Public dengan validasi Signature HMAC-SHA256.
  - *Headers*: `X-Hub-Signature-256` (GitHub) atau `X-Gitlab-Token` (GitLab).
  - *Body*: JSON payload dari Git Provider.
  - *Output*: Status deployment, commit hash, dan ID log.

### 1.6 Database Backup & Restore (`api/backup.php`)
- **`GET /api/backup.php?action=list`**:
  - *Guard*: `settings:view`.
  - *Output*: Daftar file backup lokal (sistem dan per-proyek), ukuran file, dan tanggal pembuatan.
- **`POST /api/backup.php?action=save`**:
  - *Guard*: `settings:edit`, `requireCsrf()`.
  - *Body*: `type` ('system' atau 'project'), `project_id`.
  - *Output*: Metadata file `.sql.gz` baru yang terbentuk.
- **`POST /api/backup.php?action=restore`**:
  - *Guard*: `settings:edit`, `requireCsrf()`.
  - *Body*: `filename`.
  - *Proses*: Otomatis membuat `gitdeploy_pre_restore_*.sql.gz` sebelum memulihkan database.
- **`POST /api/backup.php?action=cleanup`**:
  - *Guard*: `settings:edit`, `requireCsrf()`.
  - *Output*: Jumlah file backup kadaluarsa yang dihapus sesuai aturan retensi.

### 1.7 Cloud Storage Explorer (`api/cloud.php`)
- **`GET /api/cloud.php?action=list`**:
  - *Guard*: `settings:view`.
  - *Output*: Daftar file backup di bucket Cloudflare R2, kapasitas total terpakai.
- **`POST /api/cloud.php?action=delete`**:
  - *Guard*: `settings:edit`, `requireCsrf()`.
  - *Body*: `keys` (array untuk batch delete).

### 1.8 Redis Pro Insight (`api/redis.php`)
- **`GET /api/redis.php?action=stats`**:
  - *Guard*: `settings:view`.
  - *Output*: Telemetri memory, keys, clients, ops/sec.
- **`POST /api/redis.php?action=execute`**:
  - *Guard*: `settings:edit`, `requireCsrf()`.
  - *Body*: `command` (perintah CLI Redis mentah).

### 1.9 Audit Keamanan Proyek (`api/security.php`)
- **`GET /api/security.php?action=check&project_id={id}`**:
  - *Guard*: `projects:view`.
  - *Output*: Skor keamanan (0-100), status kerentanan file sensitif (`.env`, `.git`), dan header server.

### 1.10 Otomasi Cron (`api/cron.php`, `api/cron_health.php`)
- **`GET /api/cron.php?secret={backup_cron_secret}`**:
  - *Guard*: Secret Token.
  - *Fungsi*: Memicu pencadangan otomatis sesuai jadwal hari/jam dan pembersihan retensi.
- **`GET /api/cron_health.php?secret={token}` / CLI**:
  - *Fungsi*: Memeriksa status HTTP 200 seluruh proyek dan mencatat latensi.
