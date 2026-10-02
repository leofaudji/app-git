# PRD Modul 08: Model Data & Skema Database

Dokumen ini mendokumentasikan diagram relasi entitas (ERD), struktur tabel, dan kamus data untuk database `app_git_deploy`.

---

## 1. Diagram Relasi Entitas (ERD)

```
  +-------------+       +------------------+       +---------------+
  |    users    | <---> |    user_roles    | <---> |     roles     |
  +-------------+       +------------------+       +---------------+
         |                                                 |
         |                                                 v
         |                                      +--------------------+
         |                                      |  role_permissions  |
         |                                      +--------------------+
         |                                                 |
         v                                                 v
  +-------------+                               +--------------------+
  | audit_logs  |                               |    permissions     |
  +-------------+                               +--------------------+

  +-------------+       +------------------+       +-------------------+
  |  projects   | ----> |   deploy_logs    |       |   webhook_logs    |
  +-------------+       +------------------+       +-------------------+
         |
         +------------> +--------------------+
         |              | project_changelogs |
         |              +--------------------+
         |
         +------------> +--------------------+
                        |   project_health   |
                        +--------------------+

  +-------------+
  |  settings   |  (Key-Value Global System Configuration)
  +-------------+
```

---

## 2. Kamus Data & Definisi Struktur Tabel

### 2.1 Tabel `users`
Menyimpan akun pengguna sistem.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | NO (PK) | Identifier unik user |
| `username` | VARCHAR(50) | NO (UNIQUE) | Username login |
| `email` | VARCHAR(100) | NO (UNIQUE) | Alamat email user |
| `password` | VARCHAR(255) | NO | Password hash Bcrypt |
| `full_name` | VARCHAR(100) | NO | Nama lengkap pengguna |
| `avatar` | VARCHAR(255) | YES | URL atau path avatar profil |
| `is_active` | TINYINT(1) | YES | Status akun aktif (1) / nonaktif (0) |
| `last_login`| TIMESTAMP | YES | Waktu terakhir user login |
| `created_at`| TIMESTAMP | NO | Waktu pendaftaran akun |
| `updated_at`| TIMESTAMP | NO | Waktu terakhir pembaruan akun |

### 2.2 Tabel `projects`
Menyimpan konfigurasi proyek yang dikelola.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | NO (PK) | Identifier unik proyek |
| `name` | VARCHAR(100) | NO | Nama tampilan proyek |
| `repo_name` | VARCHAR(100) | NO | Identitas repo untuk webhook (`owner/repo`) |
| `folder_name`| VARCHAR(100) | NO | Path direktori fisik di server |
| `branch` | VARCHAR(100) | YES | Branch target deployment (default `main`) |
| `app_url` | VARCHAR(255) | YES | URL live untuk pengecekan status |
| `is_drift` | TINYINT(1) | YES | Flag deteksi code drift (0=bersih, 1=drift) |
| `last_drift_check` | DATETIME | YES | Waktu terakhir pengecekan drift |
| `security_score` | INT | YES | Skor hasil audit keamanan (0–100) |
| `security_details` | TEXT | YES | Rincian temuan audit dalam format JSON |
| `current_version` | VARCHAR(50) | YES | Versi terkini proyek |
| `webhook_secret` | VARCHAR(255) | YES | Secret key verifikasi webhook per-proyek |
| `description` | TEXT | YES | Deskripsi atau catatan proyek |
| `is_active` | TINYINT(1) | YES | Status aktif proyek (1/0) |
| `created_at`| TIMESTAMP | NO | Waktu pendaftaran proyek |

### 2.3 Tabel `deploy_logs`
Menyimpan riwayat setiap proses deploy.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | NO (PK) | Identifier log |
| `project_id`| INT UNSIGNED | YES (FK) | Relasi ke `projects.id` |
| `triggered_by`| ENUM('webhook', 'manual') | NO | Asal pemicu deployment |
| `user_id` | INT UNSIGNED | YES (FK) | User eksekutor (NULL jika webhook) |
| `branch` | VARCHAR(100) | YES | Branch yang di-deploy |
| `commit_hash`| VARCHAR(64) | YES | Commit hash git terakhir |
| `status` | ENUM('success', 'failed', 'running') | NO | Status akhir eksekusi |
| `output` | TEXT | YES | Output konsol teks dari perintah Git |
| `ip_address`| VARCHAR(45) | YES | Alamat IP pemicu |
| `created_at`| TIMESTAMP | NO | Waktu eksekusi deployment |

### 2.4 Tabel `webhook_logs`
Mencatat incoming request ke endpoint webhook.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | NO (PK) | Identifier log webhook |
| `project_id`| INT UNSIGNED | YES | Relasi ke proyek yang cocok |
| `event_type`| VARCHAR(50) | YES | Tipe event (misal `push`) |
| `payload_summary`| VARCHAR(255)| YES | Ringkasan isi payload |
| `status` | VARCHAR(20) | YES | `success` atau `failed` |
| `error_message` | TEXT | YES | Pesan error jika verifikasi gagal |
| `ip_address`| VARCHAR(45) | YES | IP pengirim request |
| `headers` | TEXT | YES | Salinan header HTTP request (JSON) |
| `created_at`| TIMESTAMP | NO | Waktu request diterima |

### 2.5 Tabel `audit_logs`
Rekaman kepatuhan aktivitas sistem pengguna.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | NO (PK) | Identifier audit log |
| `user_id` | INT UNSIGNED | YES (FK) | Relasi ke `users.id` |
| `action` | VARCHAR(100) | NO | Nama aksi yang dilakukan |
| `module` | VARCHAR(50) | NO | Modul terkait |
| `target_id`| INT UNSIGNED | YES | ID record yang dimutasi |
| `description`| TEXT | YES | Penjelasan detail aksi |
| `ip_address`| VARCHAR(45) | YES | IP pengguna |
| `user_agent`| TEXT | YES | User Agent browser |
| `created_at`| TIMESTAMP | NO | Waktu aksi terjadi |

### 2.6 Tabel `settings`
Konfigurasi global sistem berbasis key-value.
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `key` | VARCHAR(100) | NO (PK) | Kunci pengaturan |
| `value` | TEXT | YES | Nilai pengaturan |
| `label` | VARCHAR(100) | NO | Label untuk form input di antarmuka |
| `type` | ENUM('text', 'password', 'boolean', 'textarea', 'number') | YES | Tipe input formulir |
| `updated_at`| TIMESTAMP | NO | Waktu pembaruan terakhir |
