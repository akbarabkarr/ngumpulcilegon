# NGUMPULCILEGON

**Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!**

Platform digital berbasis web untuk menemukan, membuat, dan mengikuti kegiatan di wilayah **Kota Cilegon, Banten**. Fondasi proyek menggunakan **PHP Native**, **MySQL**, **PDO**, **HTML5**, **Tailwind CSS**, **Vanilla JavaScript**, dan **Alpine.js**.

Dokumen ini menjelaskan pemasangan, arsitektur, autentikasi, serta design system dan antarmuka aplikasi. Fitur produk dibangun bertahap sesuai spesifikasi utama.

---

## 1. Kebutuhan Sistem

| Komponen | Versi minimum |
|---|---|
| PHP | 8.1 (disarankan 8.2+) |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `json`, `openssl` |
| MySQL / MariaDB | MySQL 5.7+ atau 8.0+ (MariaDB 10.4+) |
| Web server | Apache dengan `mod_rewrite` (shared hosting) atau Nginx |
| Browser | Modern (mendukung Fetch API dan Alpine.js) |

---

## 2. Struktur Direktori

```text
ngumpulcilegon/
â”‚
â”œâ”€â”€ app/
â”‚   â”œâ”€â”€ bootstrap.php          # Inisialisasi autoloader, env, helper, config, error handler
â”‚   â”œâ”€â”€ config/
â”‚   â”‚   â”œâ”€â”€ app.php            # Konfigurasi aplikasi, session, keamanan, logging
â”‚   â”‚   â”œâ”€â”€ database.php       # Konfigurasi MySQL/PDO
â”‚   â”‚   â””â”€â”€ oauth.php          # Konfigurasi Google OAuth 2.0
â”‚   â”œâ”€â”€ controllers/           # Controller web & API (termasuk UserController)
â”‚   â”œâ”€â”€ core/                  # Komponen inti (Router, Request, Response, Database, Session, dll.)
â”‚   â”œâ”€â”€ helpers/functions.php  # Helper global (e, url, asset, csrf_field, old, render_component, tanggal_indonesia, dll.)
â”‚   â”œâ”€â”€ middleware/            # Middleware (auth, admin, guest, CSRF, rate limit, security header)
â”‚   â”œâ”€â”€ models/                # Model (base Model, User, Category, Event, District, Notification)
â”‚   â”œâ”€â”€ services/              # GoogleOAuthService, AuthService, ProfileService, EventService, CilegonGeoService, EventLocationService, HttpClient
â”‚   â””â”€â”€ validators/            # Validator server-side
â”‚
â”œâ”€â”€ database/
â”‚   â”œâ”€â”€ migrations/            # Migration SQL
â”‚   â”œâ”€â”€ seeds/                 # Seeder data referensi
â”‚   â”œâ”€â”€ migrate.php            # Migration runner (CLI)
â”‚   â””â”€â”€ seed.php               # Seeder runner (CLI)
â”‚
â”œâ”€â”€ public/                    # Document root yang wajib diarahkan ke sini
â”‚   â”œâ”€â”€ index.php              # Front controller
â”‚   â”œâ”€â”€ .htaccess              # Rewrite ke index.php
â”‚   â”œâ”€â”€ assets/
â”‚   â”‚   â”œâ”€â”€ css/app.css        # Design system: token warna, tipografi, komponen UI, peta & Jelajahi
â”‚   â”‚   â”œâ”€â”€ js/app.js          # Perilaku: dropdown, modal, toast, loading state, ikon, auto-submit filter
â”‚   â”‚   â”œâ”€â”€ js/map.js          # Peta interaktif Leaflet: marker event, cluster, filter, pratinjau, lokasi privat
â”‚   â”‚   â”œâ”€â”€ images/            # Ilustrasi Badi (badi-welcome, badi-empty, badi-laptop, badi-shield, badi-announce)
â”‚   â”‚   â””â”€â”€ icons/favicon.png
â”‚   â”œâ”€â”€ uploads/{events,avatars,verification}/  # Dilindungi dari eksekusi skrip
â”‚   â””â”€â”€ geojson/cilegon-kecamatan.geojson       # Batas 8 kecamatan Kota Cilegon (GADM 4.1 level 3, lokal)
â”‚
â”œâ”€â”€ routes/
â”‚   â”œâ”€â”€ web.php                # Route web
â”‚   â””â”€â”€ api.php                # Route API (JSON)
â”‚
â”œâ”€â”€ storage/
â”‚   â”œâ”€â”€ logs/                  # Log aplikasi harian
â”‚   â”œâ”€â”€ cache/                 # Cache & rate limit
â”‚   â””â”€â”€ private/               # Dokumen sensitif (tidak boleh publik)
â”‚
â”œâ”€â”€ views/
â”‚   â”œâ”€â”€ layouts/
â”‚   â”‚   â”œâ”€â”€ _head.php          # <head> bersama (font, Tailwind, app.css, app.js, Lucide, Alpine, Leaflet kondisional)
â”‚   â”‚   â”œâ”€â”€ app.php            # Layout dasar halaman publik/tamu
â”‚   â”‚   â””â”€â”€ user.php           # Layout pengguna login: topbar desktop + bottom nav mobile
â”‚   â”œâ”€â”€ components/            # Komponen UI: button, avatar, badge, stat-card, empty-state, error-state, toast-region
â”‚   â”œâ”€â”€ errors/                # Halaman error 403, 404, 405, 419, 429, 500 (standalone)
â”‚   â”œâ”€â”€ user/                  # peta, jelajahi, buat-event, aktivitas, notifikasi, profil
â”‚   â”œâ”€â”€ admin/               # Dashboard, event, moderasi, verifikasi, laporan, kategori, tempat, pengguna, log aktivitas (layout admin + sidebar)
â”‚   â””â”€â”€ welcome.php            # Welcome Screen
â”‚
â”œâ”€â”€ vendor/                    # Dependensi opsional (kosong pada tahap fondasi)
â”œâ”€â”€ .env                       # Konfigurasi lokal (tidak di-commit)
â”œâ”€â”€ .env.example               # Contoh konfigurasi
â”œâ”€â”€ .htaccess                  # Redirect root ke public/ jika docroot di root proyek
â””â”€â”€ README.md
```

File konfigurasi, kredensial, log, dan data privat tidak berada di dalam `public/`.

---

## 3. Instalasi

### 3.1 Ambil kode

```bash
git clone <url-repository> ngumpulcilegon
cd ngumpulcilegon
```

### 3.2 Siapkan environment

```bash
cp .env.example .env
```

Sesuaikan nilai di `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ngumpulcilegon
DB_USERNAME=root
DB_PASSWORD=
```

- `.env` tidak boleh di-commit (sudah ada di `.gitignore`).
- Jangan menaruh client secret, password, atau token di source code.
- Pada production: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `APP_URL` memakai HTTPS.

### 3.3 Buat database

```sql
CREATE DATABASE ngumpulcilegon
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

### 3.4 Jalankan migration dan seeder

```bash
php database/migrate.php
php database/seed.php
```

- `migrate.php` menjalankan file di `database/migrations/` yang belum diterapkan dan mencatatnya di tabel `schema_migrations`.
- `seed.php` mengisi data referensi (8 kecamatan Kota Cilegon dan 10 kategori event) secara idempotent.

### 3.5 Arahkan document root ke `public/`

**Apache / shared hosting:**

Arahkan domain/subdomain ke folder `public/`. Jika hosting tidak mengizinkan perubahan document root, letakkan proyek di root lalu andalkan `.htaccess` root yang meneruskan request ke `public/`.

**Development lokal (PHP built-in server):**

Jalankan dari root proyek (folder yang berisi `app/`, `public/`, `routes/`):

```bash
php -S localhost:8000 -t public public/index.php
```

Buka `http://localhost:8000`. Jangan menjalankan `php -S localhost:8000` tanpa `-t public`; document root harus `public/`, bukan root proyek. Jika memakai host/port lain, samakan `APP_URL` di `.env`.

**Windows (jalankan server):**

```bat
serve
```

atau `.\serve` di PowerShell. File `serve.bat` di root proyek sudah menjalankan perintah lengkap di atas, jadi tidak perlu mengetik `-t public public/index.php` setiap saat.

### 3.6 Izin direktori

Pastikan direktori berikut dapat ditulis oleh user web server:

```text
storage/logs
storage/cache
public/uploads
```

---

## 4. Konfigurasi Environment

| Variabel | Keterangan | Default |
|---|---|---|
| `APP_NAME` | Nama aplikasi | `NGUMPULCILEGON` |
| `APP_ENV` | `local` / `production` | `production` |
| `APP_DEBUG` | Tampilkan detail error (`true` hanya untuk lokal) | `false` |
| `APP_URL` | URL dasar aplikasi | `http://localhost` |
| `APP_TIMEZONE` | Timezone PHP aplikasi | `Asia/Jakarta` |
| `DB_CONNECTION` | Driver PDO | `mysql` |
| `DB_HOST`, `DB_PORT` | Host dan port MySQL | `127.0.0.1`, `3306` |
| `DB_DATABASE` | Nama database | `ngumpulcilegon` |
| `DB_USERNAME`, `DB_PASSWORD` | Kredensial database | `root`, kosong |
| `DB_CHARSET`, `DB_COLLATION` | Charset koneksi | `utf8mb4`, `utf8mb4_unicode_ci` |
| `DB_TIMEZONE` | Timezone koneksi MySQL | `+00:00` (UTC) |
| `SESSION_NAME` | Nama cookie session | `ngumpulcilegon_session` |
| `SESSION_LIFETIME` | Umur maksimum session (menit) | `120` |
| `SESSION_IDLE_TIMEOUT` | Logout otomatis setelah tidak aktif (menit) | `30` |
| `SESSION_SECURE_COOKIE` | Cookie hanya untuk HTTPS | `false` |
| `SESSION_SAME_SITE` | Atribut SameSite cookie | `Lax` |
| `SESSION_PATH`, `SESSION_DOMAIN` | Scope cookie | `/`, kosong |
| `SECURITY_HEADERS` | Aktifkan header keamanan | `true` |
| `RATE_LIMIT_MAX`, `RATE_LIMIT_WINDOW` | Batas rate limit default | `60` per `60` detik |
| `UPLOAD_MAX_SIZE` | Ukuran maksimum upload (byte) | `2097152` |
| `OAUTH_GOOGLE_CLIENT_ID` | Client ID Google OAuth 2.0 | kosong |
| `OAUTH_GOOGLE_CLIENT_SECRET` | Client Secret Google OAuth 2.0 (rahasia, hanya di `.env`) | kosong |
| `OAUTH_GOOGLE_REDIRECT_URI` | Redirect URI, harus sama persis dengan Google Cloud Console | kosong |
| `OAUTH_ADMIN_GOOGLE_IDS` | Daftar Google ID (`sub`) admin, pisahkan koma | kosong |
| `OAUTH_GOOGLE_ALLOWED_DOMAINS` | Batasi login ke domain email tertentu (opsional, pisahkan koma) | kosong |
| `OAUTH_STATE_TTL` | Umur state/nonce login OAuth (detik) | `600` |
| `OAUTH_HTTP_TIMEOUT` | Timeout request ke Google (detik) | `10` |
| `OAUTH_JWKS_TTL` | Umur cache kunci publik Google (detik) | `3600` |
| `OAUTH_CLOCK_LEEWAY` | Toleransi selisih jam verifikasi token (detik) | `60` |
| `LOG_LEVEL` | `debug` / `info` / `warning` / `error` | `warning` |
| `LOG_CHANNEL` | Kanal log | `daily` |

---

## 5. Arsitektur Aplikasi

### 5.1 Alur Request

```text
Request â†’ public/index.php â†’ app/bootstrap.php â†’ Application::boot()
        â†’ Session::start() â†’ Router::dispatch() â†’ Middleware â†’ Controller
        â†’ Response (HTML / JSON) â†’ dikirim ke browser
```

### 5.2 Routing

Route web didefinisikan di `routes/web.php`, route API di `routes/api.php`.

```php
// Route web
$router->get('/', [HomeController::class, 'index'], [EnsureGuest::class]);

// Route dengan parameter
$router->get('/event/{slug}', [EventController::class, 'show'], [Authenticate::class]);

// Group dengan prefix dan middleware
$router->group([
    'prefix' => 'admin',
    'middleware' => [Authenticate::class, EnsureAdmin::class],
], function (Router $router): void {
    $router->get('/', [AdminDashboardController::class, 'index']);
    $router->get('/event/pending', [AdminEventController::class, 'pending']);
    $router->post('/event/{id}/setujui', [AdminEventController::class, 'approve']);
});

// Route API
$router->group(['prefix' => 'api'], function (Router $router): void {
    $router->get('/health', [HealthController::class, 'index']);
});
```

- Method yang didukung: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`.
- Form HTML dapat memakai `method_field('PUT')` atau `method_field('DELETE')`.
- Parameter route diteruskan ke handler sebagai named argument (`{slug}` â†’ `$slug`).
- Route yang tidak ditemukan menghasilkan `404`; method yang salah menghasilkan `405`.
- Request ke `/api/*` selalu dijawab dengan JSON, termasuk saat error.

### 5.3 Controller

Semua controller mewarisi `App\Controllers\Controller`:

```php
final class ContohController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('user.contoh', ['title' => 'Contoh']);
    }

    public function simpan(Request $request): Response
    {
        return $this->json(['status' => 'ok']);
    }
}
```

Halaman pengguna yang sudah login dapat mewarisi `App\Controllers\UserController`. Method `page($view, $activeNav, $data, $status)` otomatis mengirim data pengguna login dan memakai layout `views/layouts/user.php`.

### 5.4 View

```php
return $this->view('user.profil', ['title' => 'Profil']);
// Memakai layout views/layouts/app.php; kirim layout null untuk tanpa layout.
```

Selalu gunakan `e($nilai)` saat mencetak data pengguna ke HTML untuk mencegah XSS.

Komponen UI dirender melalui helper `render_component('nama-komponen', $data)`. Komponen tersedia di `views/components/`: `button`, `avatar`, `badge`, `stat-card`, `empty-state`, `error-state`, dan `toast-region`.

```php
<?= render_component('badge', ['label' => 'Terdaftar', 'variant' => 'primary', 'icon' => 'ticket']) ?>
<?= render_component('empty-state', [
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini.',
    'image' => 'images/badi-empty.png',
]) ?>
```

### 5.5 Model

`App\Models\Model` menyediakan `find`, `findBy`, `all`, `create`, `update`, `delete` berbasis PDO prepared statement. Contoh:

```php
final class Event extends Model
{
    protected static string $table = 'events';
}
```

Gunakan `App\Core\Database::transaction(callable $callback)` untuk proses kritis (registrasi, kuota, check-in).

### 5.6 Helper Global

| Helper | Kegunaan |
|---|---|
| `env($key, $default)` | Baca nilai environment |
| `config($key, $default)` | Baca konfigurasi dengan dot notation (`app.session.lifetime`) |
| `e($value)` | Escape output HTML |
| `url($path)` / `asset($path)` | Bentuk URL aplikasi / aset |
| `redirect($path, $status)` | Response redirect |
| `abort($status, $message)` | Lempar `HttpException` |
| `csrf_token()` / `csrf_field()` | Token dan field hidden CSRF |
| `method_field($method)` | Field hidden `_method` |
| `old($key, $default)` / `flash($key, $default)` | Nilai flash session |
| `auth_user()` / `is_admin()` | Data pengguna login / cek role admin |
| `render_component($name, $data)` | Render komponen UI dari `views/components/` |
| `now_utc()` / `to_jakarta($utc)` | Waktu UTC / konversi tampilan Asia/Jakarta |
| `tanggal_indonesia($utc, $withTime)` | Tanggal Indonesia, mis. `19 Desember 2026, 14.30 WIB` |
| `bulan_tahun_indonesia($utc)` | Bulan dan tahun Indonesia, mis. `Desember 2026` |

### 5.7 Middleware

Middleware mengimplementasikan `App\Core\Middleware`:

```php
interface Middleware
{
    public function handle(Request $request, Closure $next): Response;
}
```

Middleware bawaan:

| Middleware | Fungsi |
|---|---|
| `SecurityHeaders` | Terpasang global: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, HSTS saat HTTPS |
| `Authenticate` | Wajib login; API mendapat `401`, web diarahkan ke `/` |
| `EnsureAdmin` | Wajib role `admin`; API mendapat `403`, web halaman 403 |
| `EnsureGuest` | Hanya untuk pengguna belum login |
| `VerifyCsrfToken` | Validasi token CSRF untuk request non-GET (`_token` atau header `X-CSRF-TOKEN`); gagal â†’ `419` |
| `RateLimit` | Batas request per IP+route; lebih â†’ `429` + `Retry-After` |

Contoh pemakaian:

```php
$router->post('/event', [EventController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 10, 'window' => 60]],
]);
```

Semua form `POST/PUT/PATCH/DELETE` wajib menyertakan `<?= csrf_field() ?>`. Endpoint API yang memerlukan login memakai session + middleware `Authenticate`; request API non-GET juga diverifikasi `VerifyCsrfToken` (token dari field `_token` atau header `X-CSRF-TOKEN`).

### 5.8 Session Management

`App\Core\Session` menangani:

- Cookie `HttpOnly`, `SameSite`, dan `Secure` (melalui `SESSION_SECURE_COOKIE`).
- `session.use_strict_mode` dan `session.use_only_cookies`.
- Regenerasi session ID saat login (`Auth::login()`).
- Idle timeout (`SESSION_IDLE_TIMEOUT`) dan batas umur absolut (`SESSION_LIFETIME`).
- Validasi fingerprint user agent untuk mengurangi risiko session hijacking.
- Flash message satu request (`Session::flashSet`, `Session::flashGet`).

### 5.9 Error Handling

`App\Core\ErrorHandler`:

- Mengubah error PHP menjadi `ErrorException`.
- Menangani exception dan fatal error.
- Menulis detail ke `storage/logs/app-YYYY-MM-DD.log`.
- Menampilkan halaman error HTML (`views/errors/`) atau JSON (`/api/*`).
- Menyembunyikan detail teknis saat `APP_DEBUG=false`.

---

## 6. Autentikasi Google OAuth 2.0

Seluruh pengguna dan admin masuk melalui **Google OAuth 2.0**. Tidak ada registrasi atau login email/password internal.

### 6.1 Konfigurasi Google Cloud Console

1. Buka Google Cloud Console, buat atau pilih project.
2. Aktifkan **Google Identity Services / OAuth consent screen** (User Type: External atau Internal).
3. Tambahkan scope `openid`, `email`, `profile`.
4. Buat **OAuth 2.0 Client ID** dengan tipe **Web application**.
5. Isi **Authorized redirect URI**:
   - Lokal: `http://localhost:8000/auth/google/callback`
   - Produksi: `https://<domain-anda>/auth/google/callback`
6. Isi **Authorized JavaScript origins** sesuai origin aplikasi (mis. `http://localhost:8000`, `https://<domain-anda>`).
7. Salin **Client ID** dan **Client Secret** ke `.env` server. Jangan menaruhnya di source code atau repository.

```dotenv
OAUTH_GOOGLE_CLIENT_ID=...
OAUTH_GOOGLE_CLIENT_SECRET=...
OAUTH_GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

`OAUTH_GOOGLE_REDIRECT_URI` harus sama persis dengan yang didaftarkan di Google Cloud Console.

### 6.2 Alur Login

```text
GET /  (Welcome Screen)
  â†’ klik "Masuk dengan Google"
  â†’ GET /auth/google/redirect
       - buat state, nonce, PKCE code_verifier + code_challenge (S256)
       - simpan di session server-side beserta waktu kedaluwarsa
       - redirect ke accounts.google.com
  â†’ pengguna memilih akun Google
  â†’ Google redirect ke GET /auth/google/callback?code=...&state=...
       - validasi state (one-time, cocok, belum kedaluwarsa)
       - tukar code + code_verifier + client_secret ke token endpoint Google
       - verifikasi ID token (RS256) dengan JWKS resmi Google
       - validasi iss, aud, azp, exp, iat, nonce, sub, email_verified
       - cari/buat akun berdasarkan google_id (sub)
       - regenerasi session ID, rotasi token CSRF
       - redirect ke /admin (role admin) atau /peta (role user)
```

### 6.3 Validasi Identitas di Server

`App\Services\GoogleIdTokenVerifier` memeriksa ID token Google:

- Algoritma wajib `RS256` dan `kid` tersedia.
- Tanda tangan diverifikasi dengan kunci publik dari JWKS Google (`https://www.googleapis.com/oauth2/v3/certs`) yang di-cache di `storage/cache/google_jwks.json`. Bila `kid` tidak ditemukan, JWKS diambil ulang satu kali.
- `iss` harus `https://accounts.google.com` atau `accounts.google.com`.
- `aud` harus sama dengan `OAUTH_GOOGLE_CLIENT_ID`; `azp` (bila ada) juga harus sama.
- `exp` belum lewat, `iat` tidak di masa depan (dengan toleransi `OAUTH_CLOCK_LEEWAY`).
- `nonce` harus sama dengan nonce yang dibuat server untuk sesi login tersebut.
- `sub` (Google ID) wajib ada; `email` wajib ada dan `email_verified` harus `true`.
- Bila `OAUTH_GOOGLE_ALLOWED_DOMAINS` diisi, domain email harus termasuk daftar.

Identitas dari browser (email, role, Google ID kiriman klien) tidak pernah dipercaya. Data akun hanya diambil dari ID token yang sudah diverifikasi.

### 6.4 Akun dan Role

`App\Services\AuthService`:

- Akun dicari berdasarkan `users.google_id` (unik). Google ID adalah identitas stabil.
- Jika belum ada, akun baru dibuat otomatis dengan role **`user`** dan status `active`.
- Jika email sudah dipakai akun dengan Google ID lain, login ditolak (tidak ada penggabungan akun otomatis).
- Nama, avatar, email (bila tidak bentrok), dan `last_login_at` disinkronkan saat login.
- Akun berstatus `suspended`/`disabled` atau terhapus (soft delete) tidak dapat login.
- Database hanya memiliki role `user` dan `admin` (enum di tabel `users`).

### 6.5 Penetapan Admin

Admin ditetapkan hanya melalui salah satu jalur server-side berikut:

1. **Konfigurasi environment** â€” isi `OAUTH_ADMIN_GOOGLE_IDS` dengan Google ID (`sub`) terverifikasi, dipisahkan koma. Saat pengguna dengan Google ID tersebut login, role di database dinaikkan menjadi `admin`.
2. **Database** â€” operator mengubah langsung kolom `role`:

```sql
UPDATE users SET role = 'admin' WHERE google_id = '<google-id-terverifikasi>';
```

Cara mendapatkan Google ID: pengguna login sekali sebagai user biasa, lalu lihat kolom `google_id` di tabel `users` (atau halaman `/admin` setelah dipromosikan).

Ketentuan:

- Email tidak pernah dipakai sebagai dasar penentuan admin.
- Tidak ada endpoint atau formulir publik untuk mendaftar atau menaikkan role admin.
- Role admin tidak diturunkan otomatis bila Google ID dihapus dari `.env`; penurunan dilakukan langsung di database.
- Setiap request memeriksa role dari database melalui `Auth::user()` dan middleware `EnsureAdmin`.

### 6.6 Session, Logout, dan Proteksi Route

- `Auth::login()` meregenerasi session ID (`session_regenerate_id(true)`), merotasi token CSRF, dan menyimpan ID pengguna di session.
- Session yang tidak aktif melewati `SESSION_IDLE_TIMEOUT` atau melewati `SESSION_LIFETIME` akan dihapus.
- Jika status pengguna berubah menjadi non-aktif atau akun dihapus, session otomatis tidak berlaku pada request berikutnya.
- Logout hanya melalui `POST /logout` dengan token CSRF (`csrf_field()`), lalu session dan cookie session dihapus.
- `/auth/google/redirect` dan `/auth/google/callback` dibatasi rate limit.

| Route | Middleware | Akses |
|---|---|---|
| `GET /` | `EnsureGuest` | Hanya pengguna belum login (Welcome Screen) |
| `GET /auth/google/redirect` | `EnsureGuest`, `RateLimit` | Memulai login Google |
| `GET /auth/google/callback` | `RateLimit` | Callback OAuth Google |
| `POST /logout` | `Authenticate`, `VerifyCsrfToken` | Pengguna login |
| `GET /peta` | `Authenticate` | Pengguna login (user & admin) |
| `GET /admin` | `Authenticate`, `EnsureAdmin` | Hanya role `admin` (overview dashboard) |
| `GET /admin/event`, `GET /admin/event/{id}` | `Authenticate`, `EnsureAdmin` | Daftar event, detail event dan riwayat moderasi otomatis |
| `POST /admin/event/{id}/batalkan` | `Authenticate`, `EnsureAdmin`, `VerifyCsrfToken` | Pembatalan event terbit + audit log |
| `GET /admin/moderasi` | `Authenticate`, `EnsureAdmin` | Pengelolaan kata/frasa terlarang dan riwayat penolakan otomatis |
| `POST /admin/moderasi/kata`, `/admin/moderasi/kata/{id}`, `/admin/moderasi/kata/{id}/hapus` | `Authenticate`, `EnsureAdmin`, `VerifyCsrfToken` | Tambah/ubah/hapus kata terlarang + audit log |
| `GET/POST /admin/kategori*`, `/admin/tempat*`, `/admin/pengguna*` | `Authenticate`, `EnsureAdmin` (+ CSRF untuk POST) | Manajemen kategori, tempat, pengguna |
| `GET/POST /admin/verifikasi*`, `/admin/laporan*` | `Authenticate`, `EnsureAdmin` (+ CSRF untuk POST) | Verifikasi penyelenggara dan investigasi laporan pengguna |
| `GET /admin/log-aktivitas` | `Authenticate`, `EnsureAdmin` | Log aktivitas administratif |
| `GET /api/me` | `Authenticate` | Pengguna login (JSON) |
| `GET /api/admin/overview` | `Authenticate`, `EnsureAdmin` | Hanya role `admin` (JSON) |

Pengguna anonim yang membuka `/peta` atau `/admin` diarahkan ke `/`; setelah login berhasil ia dikembalikan ke tujuan awal (bila path internal valid). Pengguna biasa yang membuka `/admin` atau `/api/admin/*` mendapat `403`.

---

## 7. Design System dan Antarmuka Pengguna

Identitas visual: **Modern, Clean & Friendly Community** untuk platform kegiatan warga Kota Cilegon.

### 7.1 Token Visual

| Token | Nilai |
|---|---|
| Primary Orange | `#FF6B00` (hover `#E85F00`, active `#CC5300`) |
| Primary Soft / Light Orange | `#FFF0E5` |
| Off White (surface) | `#FAFAF8` |
| White | `#FFFFFF` |
| Near Black (ink) | `#171717` |
| Secondary Gray (muted) | `#89949E` |
| Light Gray | `#F1F2F3` |
| Font | Plus Jakarta Sans (400â€“800), fallback system sans |
| Ikon | Lucide (`data-lucide`) |
| Token CSS | Didefinisikan di `public/assets/css/app.css` (`--color-*`, `--radius-*`, `--shadow-*`) |

### 7.2 Komponen

- **CSS/JS** (`public/assets/css/app.css`, `public/assets/js/app.js`): tombol (`btn`, varian primary/secondary/soft/ghost/danger/google, ukuran sm/md/lg, loading state), kartu (`card`, `feature-card`, `stat-card`), badge, avatar, form control (input, select, textarea, error, hint, counter), alert, topbar, nav-link, bottom nav, dropdown, modal `<dialog>`, toast, empty state, error state, spinner, skeleton, loading block, peta interaktif, kartu event, filter Jelajahi, pagination, profile hero, notification item.
- **Komponen PHP** (`views/components/`): `button.php`, `avatar.php`, `badge.php`, `stat-card.php`, `empty-state.php`, `error-state.php`, `toast-region.php`.
- **Perilaku JS** (`public/assets/js/app.js`):
  - Inisialisasi ikon Lucide (`window.Ngumpul.refreshIcons()`).
  - Loading state tombol login Google (`[data-google-login]`, `[data-login-label]`).
  - Loading state form (`form[data-loading-form]`) dan reset saat tombol back browser (`pageshow`).
  - Dropdown (`[data-dropdown]`, `[data-dropdown-toggle]`, tutup dengan Escape/klik luar, `aria-expanded`).
  - Modal native `<dialog>` (`[data-modal-open="id"]`, `[data-modal-close]`, klik backdrop, auto-open `[data-modal-auto-open]`, scroll lock).
  - Toast server via flash `toast` (`views/components/toast-region.php`) dan `window.Ngumpul.toast({ type, title, message, duration })`.
  - Filter otomatis pada form GET Jelajahi (`select[data-auto-submit]`).
  - Penghitung karakter (`[data-char-counter]`).

### 7.3 Layout dan Navigasi

- **Halaman tamu** (`views/layouts/app.php`): Welcome Screen dengan hero, ilustrasi Badi, tombol Google, kartu nilai, dan alert error OAuth.
- **Halaman pengguna login** (`views/layouts/user.php`, tanpa sidebar permanen):
  - **Top navigation (desktop)**: logo, link Peta (`/peta`), Jelajahi (`/jelajahi`), Buat Event (`/event/buat`), tombol Notifikasi dengan badge jumlah belum dibaca (`/notifikasi`), dropdown profil (Profil Saya, Aktivitas, Dashboard Admin bila role admin, Keluar).
  - **Bottom navigation (mobile/tablet)**: Beranda (`/peta`), Jelajahi (`/jelajahi`), Buat Event (`/event/buat`, tombol tengah), Aktivitas (`/aktivitas`), Profil (`/profil`).
  - Modal konfirmasi logout mengirim `POST /logout` dengan CSRF.
- **Halaman admin** (`/admin`) tetap memakai layout terproteksi yang ada; tidak memakai layout pengguna.
- Semua tautan navigasi mengarah ke route nyata. Fitur yang belum dibangun ditampilkan sebagai halaman placeholder dengan empty state informatif, bukan tombol atau kontrol palsu.

### 7.4 Halaman Pengguna

| Route | Controller | Isi |
|---|---|---|
| `GET /peta` | `MapController` | Peta interaktif Leaflet + OpenStreetMap: batas 8 kecamatan (GeoJSON lokal GADM 4.1), marker event dari database (`/api/events`), clustering, pencarian, filter kategori/kecamatan, kartu pratinjau/bottom sheet, tombol lokasi privat |
| `GET /jelajahi` | `ExploreController` | Pencarian, filter kategori/kecamatan, sorting (`soonest`, `newest`, `title`), kartu event dari database, empty state, dan pagination server-side (12 per halaman) |
| `GET /event/buat` | `EventController` | Placeholder formulir pembuatan event |
| `GET /aktivitas` | `ActivityController` | Data nyata dari database: statistik event diikuti, event dibuat, kehadiran, event tersimpan; daftar event diikuti/dibuat/tersimpan dengan badge status |
| `GET /notifikasi` | `NotificationController` | Data nyata tabel `notifications` pengguna; badge belum dibaca; tombol **Tandai Semua Dibaca** |
| `POST /notifikasi/baca` | `NotificationController@markAllRead` | Menandai semua notifikasi pengguna sebagai dibaca (login + CSRF) |
| `GET /profil` | `ProfileController@show` | Profil nyata: avatar, nama, email, kecamatan, role, status akun, Google ID, waktu bergabung/terakhir masuk, bio, status penyelenggara |
| `PATCH /profil` | `ProfileController@update` | Update `name`, `district_id`, `bio` dengan validasi server; email, Google ID, role, dan status akun tidak dapat diubah |

Catatan data:

- Halaman Aktivitas dan Profil membaca data nyata dari tabel `users`, `districts`, `events`, `registrations`, `saved_events`, `organizer_profiles`, dan `notifications`.
- Halaman `/peta` dan `/jelajahi` membaca data event nyata dari tabel `events` yang digabung dengan `categories`, `districts`, dan `users`; hanya event dengan `event_status = 'approved'`, `deleted_at IS NULL`, dan `end_at >= UTC_TIMESTAMP()` yang ditampilkan.
- Fitur yang belum memiliki alur tulis data (buat event, registrasi, dan pembuatan notifikasi otomatis) tetap berupa placeholder/alur yang belum aktif; data event dapat diisi melalui database sampai formulir Create/Edit Event dibangun.
- Edit profil menggunakan modal `<dialog>`; jika validasi server gagal, modal terbuka kembali otomatis dengan pesan error per field dan nilai lama (`old()`).
- Role admin tetap ditentukan hanya di server (env `OAUTH_ADMIN_GOOGLE_IDS` atau database); UI hanya menampilkan tautan Dashboard Admin bila `Auth::isAdmin()` bernilai benar.

### 7.5 Peta Interaktif, Jelajahi Event, dan Sumber Data Geografis

**Peta interaktif (`GET /peta`, `public/assets/js/map.js`)**

- Library: Leaflet `1.9.4` + `leaflet.markercluster` `1.5.3` dimuat kondisional dari unpkg hanya pada halaman peta; tile peta dari OpenStreetMap dengan atribusi di kanan bawah peta.
- Tampilan awal: seluruh wilayah Kota Cilegon (`fitBounds` ke batas gabungan 8 kecamatan); tampilan mobile memenuhi ruang antara topbar dan bottom nav.
- Batas wilayah: delapan kecamatan (`Cibeber`, `Cilegon`, `Citangkil`, `Ciwandan`, `Grogol`, `Jombang`, `Pulomerak`, `Purwakarta`) dari `public/geojson/cilegon-kecamatan.geojson`; klik poligon memilih filter kecamatan dan memfokuskan peta ke kecamatan tersebut. Kecamatan terpilih disorot, kecamatan lain diredupkan.
- Batas kelurahan: 43 fitur dari `public/geojson/cilegon-kelurahan.geojson` (GADM 4.1 level 4); poligon kelurahan dirender dengan garis putus-putus dan lebih tipis daripada batas kecamatan, hanya tampil saat zoom >= 13, dan label kelurahan hanya tampil saat zoom >= 14 untuk menghindari label yang padat. Klik poligon kelurahan memilih filter kelurahan dan kecamatannya. Bila file kelurahan belum tersedia, peta tetap berfungsi (fallback kosong).
- Marker event berasal dari `GET /api/events` (login + session); marker memakai ikon kategori, clustering, tooltip judul, dan klik marker membuka kartu pratinjau (desktop: panel kanan; mobile/tablet: bottom sheet).
- Pencarian `q` (debounce 350 ms), filter kategori, filter kecamatan, filter kelurahan, dan tombol reset; filter tersinkron ke query string `/peta` dan divalidasi ulang di server. Filter kelurahan disaring sesuai kecamatan terpilih.
- Kontrol peta: perbesar, perkecil, tampilkan seluruh Kota Cilegon, dan tombol lokasi pengguna. Peta juga memiliki state loading, kosong, dan gagal memuat (dengan tombol coba lagi).
- **Privasi lokasi pengguna:** tombol lokasi memanggil `navigator.geolocation` hanya di browser. Koordinat GPS tidak dikirim ke server, tidak disimpan, dan tidak ditampilkan kepada pengguna lain; marker "Lokasi Anda" hanya ada di memori halaman selama halaman belum ditutup atau dimuat ulang.
- **Validasi lokasi di backend:** `POST /api/event/validasi-lokasi` (login + CSRF) memakai `CilegonGeoService` untuk uji point-in-polygon terhadap GeoJSON lokal dan memastikan `district_id` yang dipilih cocok dengan kecamatan hasil deteksi; `village_id` wajib cocok dengan kelurahan hasil deteksi bila data batas kelurahan tersedia, dan titik di luar Kota Cilegon ditolak. Layanan `EventLocationService` disiapkan sebagai pintu validasi sebelum koordinat event disimpan. Data lokasi pribadi pengguna tidak pernah masuk ke endpoint ini.

**Jelajahi Event (`GET /jelajahi`)**

- Pencarian server-side pada judul, deskripsi, nama lokasi, alamat, kategori, dan kecamatan.
- Filter `category` dan `district` memakai slug yang sudah divalidasi terhadap data aktif; sorting whitelist: `soonest` (default), `newest`, `title`.
- Pagination 12 event per halaman dengan mempertahankan query filter dan sort; kartu menampilkan poster atau placeholder kategori, badge kategori/status, jadwal WIB, lokasi/kecamatan, harga, ringkasan peserta, dan tautan Petunjuk Arah (Google Maps).
- Pencarian/eksplorasi bersifat membaca data (read-only); belum ada halaman detail event atau alur registrasi.

**Sumber data geografis**

| Item | Nilai |
|---|---|
| Dataset | GADM version 4.1, level 3 (ADM3/Kecamatan), Indonesia |
| Berkas sumber | `https://geodata.ucdavis.edu/gadm/gadm4.1/json/gadm41_IDN_3.json.zip` |
| Filter | `NAME_1 = Banten` dan `NAME_2 = Cilegon` |
| Hasil | 8 fitur `MultiPolygon`/`Polygon`: Cibeber, Cilegon, Citangkil, Ciwandan, Grogol, Jombang, Pulomerak, Purwakarta; properti `name`, `slug`, `gid` |
| Berkas publik | `public/geojson/cilegon-kecamatan.geojson` (juga memuat metadata `source`, `sourceData`, `license`, `retrievedAt`) |
| Tanggal pengambilan | 19 Desember 2026 |
| Dataset kelurahan | GADM version 4.1, level 4 (ADM4/Kelurahan/Desa), Indonesia |
| Berkas sumber kelurahan | `https://geodata.ucdavis.edu/gadm/gadm4.1/json/gadm41_IDN_4.json.zip` |
| Filter kelurahan | `NAME_2 = Cilegon` (8 kecamatan kelurangan) |
| Hasil kelurahan | 43 fitur `MultiPolygon`; kelurangan Cibeber (6), Cilegon (5), Citangkil (7), Ciwandan (6), Grogol (4), Jombang (5), Pulomerak (4), Purwakarta (6); nama tampilan mengikuti daftar resmi Kemendagri (Permendagri 72/2019) |
| Berkas publik kelurahan | `public/geojson/cilegon-kelurahan.geojson` (properti `name`, `slug`, `district`, `district_slug`, `gid`, `code`; metadata `source`, `sourceData`, `license`, `retrievedAt`) |
| Tanggal pengambilan kelurahan | 20 Desember 2026 |
| Lisensi GADM | Gratis untuk penggunaan akademik dan non-komersial; redistribusi atau penggunaan komersial memerlukan izin sebelumnya dari GADM (`https://gadm.org/license.html`). Untuk penggunaan komersial, ganti dataset dengan sumber yang lisensinya sesuai atau mintakan izin. |

Catatan: batas wilayah tidak dikarang dan tidak diambil dari OpenStreetMap; OpenStreetMap hanya dipakai sebagai tile latar/peta jalan. Untuk mengganti sumber batas, ganti isi `public/geojson/cilegon-kecamatan.geojson` dengan koleksi 8 fitur yang memiliki properti `name`, `slug`, `gid`, lalu sesuaikan catatan lisensi di README ini. Kelurangan tidak dikarang; nama dan koordinat berasal dari GADM 4.1 level 4. Bila `public/geojson/cilegon-kelurahan.geojson` belum tersedia, sistem memakai fallback kosong: peta tetap berfungsi dan validasi event jatuh ke tingkat kecamatan.

### 7.6 Error State

Halaman error standalone (`views/errors/_page.php` + `403.php`, `404.php`, `405.php`, `419.php`, `429.php`, `500.php`) memakai tema yang sama: kartu error, badge kode, ilustrasi Badi, dan tombol kembali ke beranda. Detail exception tetap hanya ditampilkan saat `APP_DEBUG=true`.

---

## 8. Keamanan Dasar

| Aspek | Implementasi |
|---|---|
| SQL Injection | PDO prepared statement, `ATTR_EMULATE_PREPARES=false` |
| XSS | Helper `e()` untuk output escaping |
| CSRF | Token per session, `VerifyCsrfToken`, `csrf_field()` |
| Session | Regenerasi ID, HttpOnly, SameSite, Secure, idle timeout, fingerprint |
| Rate limiting | `RateLimit` middleware (file-based) |
| Header keamanan | `SecurityHeaders` global |
| Error disclosure | Detail hanya tampil saat `APP_DEBUG=true` |
| Proteksi file | `.htaccess` menolak `.env`, direktori internal, dan eksekusi skrip di `uploads/`; `storage/` dan `app/` tertutup |
| Upload | Folder upload tanpa eksekusi PHP; batas MIME dan ukuran tersedia di `config/app.php` untuk dipakai tahap unggah file |
| Kredensial | Hanya di `.env`; tidak ada di source code |
| Waktu | Disimpan UTC, ditampilkan Asia/Jakarta |

Catatan: CSP belum diaktifkan karena aset saat ini masih memakai CDN. Autentikasi dan otorisasi menggunakan Google OAuth 2.0 dengan validasi ID token di server (lihat bagian 6).

---

## 9. Database

Semua tabel memakai InnoDB, `utf8mb4`, foreign key, dan timestamp.

| Tabel | Fungsi |
|---|---|
| `districts` | 8 kecamatan Kota Cilegon |
| `villages` | 43 kelurangan Kota Cilegon (terkait kecamatan; dari `database/seeds/002_villages.sql`) |
| `categories` | Kategori event (dapat diatur admin) |
| `users` | Akun Google OAuth; role hanya `user` dan `admin` |
| `places` | Tempat terdaftar untuk event |
| `events` | Data event, status event, status pendaftaran, kuota, lokasi |
| `registrations` | Peserta event; status `registered`, `checked_in`, `cancelled` |
| `event_passes` | Token QR Event Pass dalam bentuk hash SHA-256 |
| `saved_events` | Bookmark event |
| `event_feedbacks` | Like event (satu like per user per event) |
| `notifications` | Notifikasi in-app |
| `organizer_profiles` | Profil penyelenggara, status verifikasi & reputasi |
| `organizer_verifications` | Pengajuan verifikasi penyelenggara |
| `organizer_violations` | Pelanggaran yang dikonfirmasi admin |
| `event_reports` | Laporan pengguna terhadap event/pengguna |
| `moderation_forbidden_words` | Daftar kata/frasa terlarang untuk moderasi konten otomatis (dapat dikelola admin) |
| `event_moderation_logs` | Riwayat hasil pemeriksaan konten otomatis (lolos/ditolak, jenis alasan `forbidden`/`nonsense`/`minimum`, kata/pola dan bagian terdeteksi) |
| `admin_activity_logs` | Audit trail tindakan admin |
| `schema_migrations` | Dicatat otomatis oleh `migrate.php` |

Aturan penting:

- `events.quota = NULL` berarti tanpa batas kuota; kuota terbatas minimal `1`.
- `users.role` hanya `user` atau `admin`. Status penyelenggara tidak menjadi role.
- Status peserta tidak memiliki nilai `completed`.
- Status pendaftaran (`open`, `full`, `closed`) terpisah dari status event (`draft`, `pending`, `approved`, `rejected`, `cancelled`, `completed`).
- Soft delete tersedia pada `users` dan `events` melalui `deleted_at`.
- Kolom tambahan pada `events`: `contact`, `participant_terms`, `additional_info` (mengikuti field formulir event).
- `organizer_profiles.verification_status`: `unverified`, `pending`, `approved`, `rejected`; verifikasi opsional dan tidak mengubah `users.role`.
- `organizer_profiles.reputation_status`: `new` atau `good`; reputasi ditampilkan sebagai hitungan faktual tanpa skor otomatis.
- `event_reports.status`: `pending`, `reviewing`, `resolved`, `dismissed`; laporan tidak otomatis menjadi pelanggaran.
- Baris `organizer_violations` hanya dibuat saat admin mengonfirmasi pelanggaran; kolom `report_id` menautkan ke laporan asal.
- Bukti unggahan verifikasi disimpan di `public/uploads/verification/` dan bukti laporan di `public/uploads/reports/` dengan nama acak.

---

## 10. Endpoint

| Method | URI | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/` | Guest | Welcome Screen |
| `GET` | `/auth/google/redirect` | Guest | Memulai login Google |
| `GET` | `/auth/google/callback` | Publik (state + PKCE) | Callback OAuth Google |
| `POST` | `/logout` | Login + CSRF | Logout |
| `GET` | `/peta` | Login | Halaman utama: peta interaktif Leaflet + OSM, batas 8 kecamatan (GeoJSON lokal), marker event, filter |
| `GET` | `/jelajahi` | Login | Pencarian, filter, sorting, dan daftar event dari database |
| `GET` | `/event/buat` | Login | Formulir buat event (draf atau ajukan review admin) |
| `GET` | `/aktivitas` | Login | Aktivitas pengguna (data nyata) |
| `GET` | `/notifikasi` | Login | Notifikasi pengguna (data nyata) |
| `POST` | `/notifikasi/baca` | Login + CSRF | Tandai semua notifikasi sudah dibaca |
| `GET` | `/profil` | Login | Profil pengguna (data nyata) |
| `PATCH` | `/profil` | Login + CSRF | Update nama, kecamatan, bio profil |
| `GET` | `/admin` | Admin | Dashboard overview: statistik pengguna, event, registrasi, check-in, ringkasan moderasi konten, log terbaru |
| `GET` | `/admin/event`, `/admin/event/{id}` | Admin | Daftar event dan detail event beserta riwayat moderasi otomatis |
| `POST` | `/admin/event/{id}/batalkan` | Admin + CSRF | Pembatalan event yang sudah terbit (validasi backend + notifikasi + audit log) |
| `GET` | `/admin/moderasi` | Admin | Pengelolaan daftar kata/frasa terlarang dan riwayat event ditolak otomatis |
| `POST` | `/admin/moderasi/kata`, `/admin/moderasi/kata/{id}`, `/admin/moderasi/kata/{id}/hapus` | Admin + CSRF | Tambah, ubah, dan hapus kata/frasa terlarang (langsung berlaku + audit log) |
| `GET`/`POST` | `/admin/kategori`, `/admin/kategori/{id}`, `/admin/kategori/{id}/hapus` | Admin (+ CSRF untuk POST) | Manajemen kategori event |
| `GET`/`POST` | `/admin/tempat`, `/admin/tempat/buat`, `/admin/tempat/{id}/edit`, `/admin/tempat/{id}`, `/admin/tempat/{id}/hapus` | Admin (+ CSRF untuk POST) | Manajemen tempat terdaftar (validasi wilayah GeoJSON) |
| `GET`/`POST` | `/admin/pengguna`, `/admin/pengguna/{id}` | Admin (+ CSRF untuk POST) | Manajemen pengguna: ubah role/status dengan proteksi admin terakhir |
| `GET` | `/admin/log-aktivitas` | Admin | Log aktivitas administratif dengan filter aksi/admin/kata kunci |
| `GET` | `/event/tersimpan` | Login | Halaman event tersimpan pengguna (event approved mendatang) |
| `POST` | `/event/{slug}/simpan` | Login + CSRF | Toggle simpan/hapus event (JSON atau redirect dengan toast) |
| `GET` | `/event/{slug}/peserta` | Login (penyelenggara pemilik event atau admin) | Halaman pengelolaan peserta: statistik terdaftar/hadir/belum hadir/dibatalkan, pencarian nama/email/ID pendaftaran, filter status, dan riwayat check-in |
| `POST` | `/event/{slug}/checkin/qr` | Login (pemilik/admin) + CSRF | Validasi token Event Pass di server lalu check-in QR sekali pakai (JSON; sukses `200`, token/status gagal `409`/`422`) |
| `POST` | `/event/{slug}/checkin/manual` | Login (pemilik/admin) + CSRF | Check-in manual event tanpa QR berdasarkan `registration_id`; menolak check-in ganda (JSON atau redirect dengan toast) |
| `GET` | `/aktivitas` | Login | Aktivitas peserta: Akan Datang, Berlangsung, Riwayat, Riwayat Kehadiran, akses Event Pass, dan tautan Laporan Saya |
| `GET` | `/admin/verifikasi`, `/admin/verifikasi/{id}` | Admin | Daftar dan detail pengajuan verifikasi penyelenggara beserta bukti pendukung, reputasi faktual, dan riwayat |
| `POST` | `/admin/verifikasi/{id}/setujui`, `/tolak` | Admin + CSRF | Menyetujui atau menolak pengajuan verifikasi dengan catatan; memperbarui badge dan mengirim notifikasi |
| `GET` | `/admin/laporan`, `/admin/laporan/{id}` | Admin | Daftar laporan pengguna dan halaman investigasi laporan event/penyelenggara |
| `POST` | `/admin/laporan/{id}/mulai`, `/tindakan`, `/selesaikan`, `/abaikan` | Admin + CSRF | Memulai investigasi, mencatat tindakan, mengonfirmasi pelanggaran (opsional), menyelesaikan, atau menutup laporan tanpa tindakan |
| `GET`/`POST` | `/penyelenggara`, `/penyelenggara/profil`, `/penyelenggara/verifikasi` | Login (+ CSRF untuk POST) | Profil penyelenggara milik pengguna, simpan profil, dan ajukan verifikasi dengan unggah bukti pendukung |
| `GET` | `/penyelenggara/{id}` | Login | Halaman publik penyelenggara: badge verifikasi, reputasi faktual, event publik, dan pelanggaran terkonfirmasi |
| `GET`/`POST` | `/lapor/event/{slug}`, `/lapor/penyelenggara/{id}` | Login (+ CSRF untuk POST) | Formulir laporan event atau penyelenggara dengan kategori, deskripsi, dan bukti pendukung opsional |
| `GET` | `/laporan` | Login | Daftar laporan milik pengguna beserta status dan catatan admin |
| `GET` | `/api/health` | Publik | Health check JSON |
| `GET` | `/api/me` | Login | Profil pengguna login (JSON) |
| `GET` | `/api/events` | Login | Data marker/pencarian event approved mendatang (JSON, filter `q`, `category`, `district`, `Cache-Control: no-store`) |
| `POST` | `/api/event/validasi-lokasi` | Login + CSRF | Validasi `latitude`, `longitude`, `district_id` terhadap GeoJSON Kota Cilegon; sukses `200`, tidak valid `422` |
| `GET` | `/api/admin/overview` | Admin | Ringkasan statistik dashboard admin (JSON) |

---

## 11. Status Pengembangan

**Sudah tersedia:**

- Tahap 1 â€” Fondasi: struktur modular MVC, autoloader, konfigurasi, environment, PDO, routing web & API, middleware, helper, session, CSRF, rate limit, error handling, security header, skema database, seeder, `.htaccess`, halaman error.
- Tahap 2 â€” Autentikasi & Otorisasi: Welcome Screen, login Google OAuth 2.0 (Authorization Code + PKCE + Nonce), callback, verifikasi ID token di server, pembuatan akun otomatis, pengelolaan akun berdasarkan Google ID, role `user`/`admin`, penetapan admin via konfigurasi/database, session management, logout, middleware autentikasi & otorisasi, proteksi halaman dan endpoint admin.
- Tahap 3 â€” Design System & Antarmuka: token visual dan komponen CSS/JS, komponen PHP (`button`, `avatar`, `badge`, `stat-card`, `empty-state`, `error-state`, `toast-region`), layout pengguna tanpa sidebar (topbar desktop + bottom nav mobile), Welcome Screen baru, dropdown profil, modal logout, toast, loading state, halaman `/peta` (placeholder), `/jelajahi` (placeholder), `/event/buat` (placeholder), `/aktivitas` (data nyata), `/notifikasi` (data nyata + tandai semua dibaca), `/profil` (data nyata + edit nama/kecamatan/bio dengan validasi server), dan halaman error bergaya baru.
- Tahap 4 â€” Penemuan Event Berbasis Peta: GeoJSON lokal 8 kecamatan Kota Cilegon (GADM 4.1 level 3), `Category`/`Event` model dan `EventService`, `GET /api/events` (event approved mendatang, filter `q`/`category`/`district`, `no-store`), halaman `/peta` dengan Leaflet 1.9.4 + OpenStreetMap + marker clustering + kartu pratinjau/bottom sheet + kontrol peta + pencarian/filter + lokasi pengguna privat, validasi lokasi backend (`CilegonGeoService`, `EventLocationService`, `POST /api/event/validasi-lokasi`), dan halaman `/jelajahi` dengan pencarian, filter kategori/kecamatan, sorting whitelist, kartu event, empty state, serta pagination server-side.
- Tahap 5 - Pengelolaan Event & Moderasi Admin: CRUD event penyelenggara (draf/pengajuan, poster, validasi lokasi GeoJSON), persetujuan/penolakan beralasan/permintaan perbaikan/pembatalan event oleh admin, notifikasi status event, dashboard admin dengan layout sidebar terpisah, statistik pengguna/event/registrasi/check-in (GET /api/admin/overview), manajemen kategori/tempat/pengguna, verifikasi penyelenggara, laporan pengguna, dan audit trail admin_activity_logs untuk seluruh tindakan administratif.

- Tahap 7 - Pendaftaran Event & Event Pass: tombol "Gue Ikut" di halaman detail event, validasi server status publikasi/pendaftaran, kuota, pendaftaran ganda, dan benturan jadwal, pendaftaran dalam transaksi database, pembatalan pendaftaran sebelum event dimulai yang memperbarui kuota dan menonaktifkan Event Pass, halaman detail pendaftaran dengan status `registered`/`checked_in`/`cancelled`, pilihan metode check-in per event (QR Code atau verifikasi manual tanpa QR), serta Event Pass QR bertoken acak 256-bit yang disimpan sebagai hash SHA-256 dan disalin terenkripsi untuk pemiliknya.

- Tahap 8 - Check-in Peserta & Pengelolaan Acara: (jalankan `php database/migrate.php` untuk menerapkan migrasi tahap 7 dan 8) halaman pengelolaan peserta `/event/{slug}/peserta` (statistik terdaftar/hadir/belum hadir/dibatalkan, pencarian nama/email/ID pendaftaran, filter status, pagination, riwayat check-in), pemindai QR Event Pass untuk event ber-QR (kamera dengan jsQR lokal atau `BarcodeDetector`, fallback input Kode Pass, validasi token di server, QR sekali pakai, hasil berhasil/gagal), check-in manual dengan konfirmasi untuk event tanpa QR (menolak check-in ganda, peserta dibatalkan, dan metode yang tidak sesuai), transaksi database dengan lock baris, serta audit setiap percobaan check-in di tabel `event_checkin_logs`. Akses hanya untuk penyelenggara pemilik event dan admin.

- Tahap 9 - Aktivitas Pengguna, Verifikasi Penyelenggara, Reputasi, dan Pelaporan: (jalankan `php database/migrate.php` untuk menerapkan migrasi tahap 7, 8, dan 9) halaman `/aktivitas` dengan tab Akan Datang, Berlangsung, Riwayat, Riwayat Kehadiran, dan akses Event Pass; profil penyelenggara `/penyelenggara` dengan pengajuan verifikasi dan unggah bukti pendukung (JPG/PNG/WEBP/PDF, maks 2 MB); halaman publik `/penyelenggara/{id}` dengan badge terverifikasi dan reputasi faktual (event terselenggara, peserta, check-in, pembatalan, pelanggaran terkonfirmasi); formulir laporan event/penyelenggara dan halaman `/laporan`; panel admin verifikasi (`/admin/verifikasi`) dan investigasi laporan (`/admin/laporan`) dengan tindakan, konfirmasi pelanggaran manual, notifikasi, dan audit log. Verifikasi bersifat opsional sehingga pengguna tetap dapat membuat event tanpa verifikasi.

- Tahap 11 - Automatic Content Moderation & Nonsense Content Detection: (jalankan `php database/migrate.php` untuk menerapkan migrasi moderasi konten) pemeriksaan konten otomatis di backend untuk seluruh kolom teks event (judul, deskripsi, nama penyelenggara/komunitas, lokasi, alamat, kontak, syarat peserta, informasi tambahan) dengan normalisasi teks dan pencocokan kata/frasa; deteksi teks acak/tidak bermakna pada judul dan deskripsi (pola keyboard, huruf acak, pengulangan karakter/kata, simbol berulang, placeholder seperti `test`/`lorem ipsum`/`contoh saja`, serta kelayakan informasi minimum) memakai `NonsenseContentDetector`; event bersih langsung terbit (`approved`), event yang gagal ditolak (`rejected`) dengan alasan yang dibedakan (`forbidden`, `nonsense`, `minimum`), dicatat di `event_moderation_logs`, dan pemilik mendapat notifikasi; halaman admin `/admin/moderasi` untuk mengelola daftar kata/frasa terlarang dan melihat riwayat penolakan otomatis dengan audit log; antrean persetujuan manual dihapus.

**Belum dikerjakan (tahap berikutnya):**

- Halaman pencarian/pemilihan lokasi, Event Like, sharing.
- Pembuatan notifikasi otomatis dari aksi event/registrasi (tabel dan tampilan notifikasi sudah tersedia).
- Halaman legal, testing, deployment.

### Kredensial Eksternal yang Dibutuhkan

| Kredensial | Sumber | Status |
|---|---|---|
| `OAUTH_GOOGLE_CLIENT_ID` | Google Cloud Console â†’ OAuth 2.0 Client ID (Web) | Belum diisi |
| `OAUTH_GOOGLE_CLIENT_SECRET` | Google Cloud Console â†’ OAuth 2.0 Client ID (Web) | Belum diisi |
| `OAUTH_GOOGLE_REDIRECT_URI` | Didaftarkan di Authorized redirect URI | Default lokal sudah diisi; sesuaikan domain produksi |
| `OAUTH_ADMIN_GOOGLE_IDS` | Google ID (`sub`) akun admin | Belum diisi |
| Kredensial database | Server MySQL | Diisi sesuai lingkungan |
