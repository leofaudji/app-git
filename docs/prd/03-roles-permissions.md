# PRD Modul 03: Hak Akses & Role-Based Access Control (RBAC)

## 1. Definisi Peran Sistem (Default Roles)

Sistem mengadopsi kontrol akses granular berbasis relasi `users -> user_roles -> roles -> role_permissions -> permissions`.

1. **Administrator (`admin`)**:
   - Memiliki kendali penuh atas sistem tanpa batasan.
   - Mengelola user, role, izin, pengaturan sensitif, kredensial SMTP, Cloudflare R2, restore database, dan manipulasi cache Redis.
2. **Developer (`developer`)**:
   - Berfokus pada aktivitas operasional rilis dan deployment harian.
   - Dapat melihat status proyek, memicu Git Pull manual, melihat log deployment, dan memeriksa integritas file (drift detection).
   - Tidak memiliki akses ke manajemen pengguna atau pengaturan infrastruktur global.
3. **Viewer (`viewer`)**:
   - Akun *read-only* untuk kebutuhan pemantauan atau audit.
   - Dapat melihat dashboard, daftar proyek, dan membaca log tanpa kapabilitas eksekusi mutasi atau pull.

---

## 2. Matriks Hak Akses Granular (Permission Matrix)

Setiap request ke endpoint internal diverifikasi menggunakan fungsi helper `requirePermission($module, $action)` pada [includes/auth.php](file:///d:/laragon/www/app-git/includes/auth.php).

| Modul | Aksi (*action*) | Deskripsi Fungsional | Admin | Developer | Viewer |
|---|---|---|:---:|:---:|:---:|
| **dashboard** | `view` | Mengakses dashboard utama, grafik deployment, dan sentinel metrik server |  |  |  |
| **projects** | `view` | Melihat daftar proyek yang terdaftar di sistem |  |  | ❌ |
| **projects** | `manage` | Menambah, mengedit informasi, dan menghapus proyek |  | ❌ | ❌ |
| **git** | `view` | Memeriksa status branch, commit terakhir, dan drift file |  |  | ❌ |
| **git** | `pull` | Mengeksekusi perintah Git pull manual ke server |  |  | ❌ |
| **logs** | `view` | Membaca riwayat dan detail log deployment |  |  |  |
| **logs** | `delete` | Menghapus atau membersihkan riwayat log deployment |  | ❌ | ❌ |
| **webhook** | `receive` | Menerima payload webhook publik dari GitHub/GitLab/Bitbucket |  |  |  |
| **webhook_logs**| `view` | Memeriksa riwayat request webhook yang masuk |  | ❌ | ❌ |
| **audit** | `view` | Memeriksa audit trail seluruh aktivitas pengguna |  | ❌ | ❌ |
| **settings** | `view` | Membaca pengaturan umum dan metrik statistik Redis |  | ❌ | ❌ |
| **settings** | `edit` | Mengubah setting, .env manager, backup, dan restore DB |  | ❌ | ❌ |
| **users** | `view` | Melihat daftar akun pengguna |  | ❌ | ❌ |
| **users** | `create` | Menambahkan pengguna baru |  | ❌ | ❌ |
| **users** | `update` | Mengubah data akun pengguna lain |  | ❌ | ❌ |
| **users** | `delete` | Menghapus akun pengguna |  | ❌ | ❌ |
| **roles** | `view` | Melihat daftar role dan permissions |  | ❌ | ❌ |
| **roles** | `manage` | Menambah role, mengubah izin granular |  | ❌ | ❌ |

---

## 3. Alur Otentikasi & Otorisasi

```
[Request Masuk]
       │
       ▼
[requireLogin()] ──► Apakah ada sesi aktif?
       │                 ├─► TIDAK: HTTP 401 Unauthorized / Arahkan ke Login
       │                 └─► YA: Ambil data user & permissions dari DB/Session
       ▼
[requirePermission($module, $action)] ──► Apakah user memiliki permission?
       │                                       ├─► TIDAK: HTTP 403 Forbidden
       │                                       └─► YA: Lanjutkan ke Controller
       ▼
[requireCsrf()] (Khusus Method POST/PUT/DELETE)
       │
       ├─► Token Mismatch / Hilang: HTTP 400 Bad Request
       └─► Token Valid: Eksekusi Perintah
```
