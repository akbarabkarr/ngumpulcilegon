# NGUMPULCILEGON
## PROJECT MASTER INSTRUCTION & TECHNICAL SPECIFICATION

**Domain:** ngumpulcilegon.my.id  
**Tagline:** Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!  
**Platform:** Web Application  
**Wilayah Operasional:** Kota Cilegon, Banten, Indonesia  
**Status Dokumen:** Master Specification  
**Versi:** 1.0

---

# 1. PROJECT OVERVIEW

## 1.1 Tentang NGUMPULCILEGON

NGUMPULCILEGON merupakan platform digital berbasis web yang berfungsi sebagai pusat informasi, penemuan, pembuatan, dan partisipasi kegiatan atau event di wilayah Kota Cilegon, Banten.

Platform ini bertujuan menghubungkan masyarakat, komunitas, mahasiswa, pelajar, organisasi, pelaku UMKM, dan penyelenggara kegiatan dalam satu ekosistem digital.

NGUMPULCILEGON memungkinkan pengguna menemukan kegiatan di sekitar mereka melalui peta interaktif, melihat detail kegiatan, mendaftar sebagai peserta, mendapatkan Event Pass berbentuk QR Code, dan melakukan check-in ketika menghadiri kegiatan.

Di sisi lain, penyelenggara dapat membuat dan mengelola event, sedangkan admin bertanggung jawab melakukan moderasi, verifikasi, pengawasan, dan pengelolaan platform.

## 1.2 Visi

Menjadi platform digital pusat kegiatan masyarakat Kota Cilegon yang memudahkan masyarakat menemukan aktivitas, membangun koneksi, dan berpartisipasi dalam berbagai kegiatan lokal.

## 1.3 Misi

1. Memusatkan informasi kegiatan di Kota Cilegon dalam satu platform.
2. Mempermudah masyarakat menemukan event berdasarkan lokasi dan kategori.
3. Membantu komunitas dan penyelenggara mempromosikan kegiatan.
4. Meningkatkan partisipasi masyarakat dalam kegiatan lokal.
5. Membangun ekosistem event yang aman, terpercaya, dan transparan.
6. Mendukung perkembangan komunitas dan UMKM lokal.

## 1.4 Target Pengguna

- Masyarakat umum Kota Cilegon.
- Mahasiswa dan pelajar.
- Komunitas lokal.
- Organisasi dan lembaga.
- Pelaku UMKM.
- Penyelenggara kegiatan.
- Pengunjung yang ingin mengetahui aktivitas di Cilegon.

## 1.5 Prinsip Utama Produk

NGUMPULCILEGON harus mengutamakan:

- Map-first experience.
- Kemudahan menemukan kegiatan.
- Antarmuka modern dan responsif.
- Keamanan akun dan data.
- Transparansi informasi event.
- Kepercayaan antara peserta dan penyelenggara.
- Kemudahan penggunaan bagi masyarakat umum.

Platform ini bukan sekadar dashboard pengelolaan event. Pengalaman utama pengguna adalah menjelajahi peta dan menemukan kegiatan di Kota Cilegon.

---

# 2. TECHNOLOGY STACK

## 2.1 Rekomendasi Teknologi

Arsitektur implementasi yang direkomendasikan:

| Komponen | Teknologi |
|---|---|
| Backend | PHP Native |
| Database | MySQL |
| Database Access | PDO |
| Frontend | HTML5 |
| CSS Framework | Tailwind CSS |
| JavaScript | Vanilla JavaScript |
| Interactivity | Alpine.js |
| Asynchronous Request | Fetch API |
| Mapping | Leaflet.js |
| Map Tiles | OpenStreetMap |
| Authentication | Google OAuth 2.0 |
| QR Generation | PHP QR Code Library |
| QR Scanning | JavaScript QR Scanner |
| Icons | Lucide Icons |
| Typography | Plus Jakarta Sans |
| Hosting | Shared Hosting |
| Version Control | Git |

**Catatan:** PHP Native merupakan rekomendasi arsitektur implementasi yang hemat sumber daya. Jika framework Laravel dipilih kemudian, seluruh aturan bisnis, database, keamanan, dan pengalaman pengguna dalam dokumen ini tetap harus dipertahankan.

## 2.2 Arsitektur Aplikasi

Gunakan pendekatan modular MVC agar kode mudah dikelola dan dikembangkan.

Struktur direktori yang direkomendasikan:

```text
ngumpulcilegon/
│
├── app/
│   ├── config/
│   │   ├── database.php
│   │   ├── app.php
│   │   └── oauth.php
│   │
│   ├── controllers/
│   ├── models/
│   ├── middleware/
│   ├── services/
│   ├── helpers/
│   └── validators/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── icons/
│   │
│   ├── uploads/
│   │   ├── events/
│   │   ├── avatars/
│   │   └── verification/
│   │
│   └── geojson/
│       ├── cilegon-city.geojson
│       └── cilegon-districts.geojson
│
├── routes/
│   ├── web.php
│   └── api.php
│
├── views/
│   ├── layouts/
│   ├── components/
│   ├── auth/
│   ├── user/
│   ├── organizer/
│   ├── admin/
│   └── errors/
│
├── storage/
│   ├── logs/
│   ├── cache/
│   └── private/
│
├── vendor/
├── .env
├── .htaccess
└── README.md
```

Jangan menyimpan file konfigurasi, kredensial, token, atau file pribadi di direktori publik.

---

# 3. DESIGN SYSTEM & BRAND IDENTITY

## 3.1 Konsep Visual

Gunakan gaya:

**Modern, Clean & Friendly Community Design.**

Karakter desain:
- Modern.
- Minimalis.
- Ramah.
- Profesional.
- Dinamis.
- Mudah dipahami.
- Cocok untuk masyarakat umum.

Hindari tampilan Neo-Brutalism yang terlalu dominan.

## 3.2 Color Palette

| Nama | Hex | Penggunaan |
|---|---|---|
| Primary Orange | #FF6B00 | Tombol utama, CTA, aksen |
| Off White | #FAFAF8 | Background utama |
| White | #FFFFFF | Card dan surface |
| Near Black | #171717 | Teks utama |
| Secondary Gray | #89949E | Teks sekunder |
| Light Gray | #F1F2F3 | Border dan background |
| Light Orange | #FFF0E5 | Highlight dan kategori |

Gunakan warna secara konsisten. Jangan menggunakan terlalu banyak warna aksen.

## 3.3 Typography

Gunakan Plus Jakarta Sans.

Hierarki:
- Heading: Bold atau Semibold.
- Body: Regular.
- Label: Medium.
- Button: Semibold.

## 3.4 UI Components

- Card radius: 14–16px.
- Tombol modern dengan rounded corners.
- Shadow lembut.
- Border tipis.
- Spacing konsisten.
- Icon outline.
- Animasi ringan.
- Transisi antarmuka yang halus.

Hindari:
- Sidebar permanen pada halaman pengguna.
- Tampilan seperti dashboard admin pada halaman publik.
- Terlalu banyak dekorasi.
- Penggunaan emoji sebagai ikon permanen.
- Animasi berlebihan.

## 3.5 Badi Mascot

Badi merupakan maskot resmi NGUMPULCILEGON.

Karakter:
- Badak kecil bergaya soft 3D clay.
- Warna tubuh blue-gray #89949E.
- Moncong dan perut #D5D9DC.
- Tanduk ivory #F3E6CE.
- Bagian dalam telinga pink #E9A6A0.
- Mata hitam #222222.
- Aksen oranye #FF6B00.

Badi berfungsi sebagai brand companion, bukan logo utama.

Penggunaan:
- Welcome page.
- Empty state.
- Loading state.
- Success state.
- Promosi atau informasi tertentu.

Jangan menempatkan Badi di seluruh halaman karena dapat mengganggu fokus informasi.

## 3.6 Icon System

Gunakan tiga lapisan ikon:

1. Lucide Icons untuk navigasi dan fungsi umum.
2. Custom rounded SVG icons untuk kategori event.
3. Ilustrasi Badi untuk empty state, loading, dan success state.

Ukuran:
- Navigasi: 20–24px.
- Kategori: 32–40px.
- Ilustrasi: 100–180px.

---

# 4. USER ROLES & AUTHENTICATION

## 4.1 Role Database

Database hanya boleh memiliki dua role:

- `user`
- `admin`

Jangan membuat role tambahan seperti organizer, moderator, atau superadmin.

Status penyelenggara harus dikelola melalui atribut atau tabel terpisah, bukan melalui role database.

## 4.2 Authentication

Seluruh pengguna dan admin menggunakan Google OAuth 2.0.

Tidak menggunakan sistem registrasi email dan password internal.

Alur login:

1. Pengguna membuka halaman Welcome.
2. Pengguna memilih Login dengan Google.
3. Google melakukan autentikasi.
4. Server memvalidasi respons OAuth.
5. Sistem mencocokkan Google ID dengan database.
6. Jika akun baru, sistem membuat akun dengan role `user`.
7. Jika akun memiliki role `admin`, sistem mengarahkan ke dashboard admin.
8. Jika role `user`, sistem mengarahkan ke `/peta`.

## 4.3 Admin Account

Akun Google milik pemilik platform ditetapkan sebagai admin melalui proses konfigurasi atau database yang aman.

Ketentuan:
- Tidak ada pendaftaran admin publik.
- Role admin tidak dapat diubah melalui frontend.
- Email tidak boleh menjadi satu-satunya dasar identifikasi admin.
- Gunakan Google ID yang telah diverifikasi.
- Google ID harus menjadi identitas akun yang stabil.
- Jangan memberikan hak admin otomatis berdasarkan email yang dikirim browser.

## 4.4 Security Authentication

Pengguna:
- Login melalui Google.
- Tidak membutuhkan PIN internal.
- Tidak membutuhkan OTP tambahan dari NGUMPULCILEGON.
- Keamanan tambahan mengikuti perlindungan akun Google.

Admin:
- Login melalui Google.
- Wajib mengaktifkan Google 2-Step Verification atau passkey.
- Autentikasi ulang dapat diminta untuk tindakan administratif sangat sensitif.
- Semua aktivitas administratif harus tercatat.

## 4.5 Session Management

- Regenerasi Session ID setelah login.
- Gunakan Secure Cookie.
- Gunakan HttpOnly Cookie.
- Gunakan SameSite Cookie.
- Terapkan session expiration.
- Logout otomatis saat sesi tidak aktif.
- Sediakan logout dari seluruh perangkat jika memungkinkan.
- Lindungi session dari fixation dan hijacking.

## 4.6 Authorization

Setiap endpoint harus memeriksa autentikasi dan role di server.

Jangan mengandalkan:
- Hidden button.
- Kondisi JavaScript.
- URL yang tidak ditampilkan.
- Validasi frontend saja.

Pengguna biasa tidak boleh mengakses endpoint admin meskipun mengetahui URL-nya.

---

# 5. GEOGRAPHIC SCOPE & INTERACTIVE MAP

## 5.1 Wilayah Operasional

NGUMPULCILEGON hanya beroperasi di wilayah administratif Kota Cilegon, Banten.

Delapan kecamatan:

1. Cilegon.
2. Ciwandan.
3. Citangkil.
4. Pulomerak.
5. Cibeber.
6. Jombang.
7. Grogol.
8. Purwakarta.

Event di luar wilayah Kota Cilegon tidak boleh dipublikasikan.

## 5.2 Map Technology

Gunakan:
- Leaflet.js.
- OpenStreetMap.
- GeoJSON untuk batas wilayah.
- Custom event markers.
- Marker clustering jika jumlah event meningkat.

File GeoJSON:
- `cilegon-city.geojson`
- `cilegon-districts.geojson`

Gunakan data batas administratif yang dapat dipertanggungjawabkan.

## 5.3 Map Behavior

Ketika pengguna membuka `/peta`:
- Peta menampilkan seluruh wilayah Kota Cilegon.
- Marker event yang memenuhi ketentuan ditampilkan.
- Pengguna dapat melakukan zoom dan pan.
- Pengguna dapat memilih marker untuk melihat ringkasan event.
- Pengguna dapat membuka detail event.

Gunakan seluruh wilayah kota sebagai tampilan awal, bukan langsung memusatkan peta pada lokasi rumah pengguna.

## 5.4 Geographic Validation

Lokasi event harus divalidasi menggunakan polygon GeoJSON di backend.

Jangan hanya mengandalkan Leaflet `maxBounds`.

Koordinat yang dikirim pengguna harus diperiksa agar benar-benar berada dalam wilayah Kota Cilegon.

Lokasi event dapat dipilih melalui:
1. GPS perangkat.
2. Memilih titik langsung pada peta.
3. Memilih tempat yang telah terdaftar.

Lokasi GPS pembuat event tidak harus sama dengan lokasi event.

GPS browser dapat dimanipulasi. Karena itu, koordinat tetap harus diperiksa server.

## 5.5 Privacy

- Lokasi GPS pribadi pengguna tidak ditampilkan kepada publik.
- Koordinat event merupakan informasi publik sesuai kebutuhan event.
- Jangan mengubah lokasi pribadi menjadi lokasi event secara otomatis.
- Batasi pengumpulan data lokasi hanya untuk kebutuhan fitur.

---

# 6. PUBLIC USER EXPERIENCE

## 6.1 Welcome Screen

Pengguna yang belum login hanya dapat melihat Welcome Screen.

Isi:
- Logo NGUMPULCILEGON.
- Tagline.
- Penjelasan singkat platform.
- Tombol Login dengan Google.
- Tombol Daftar atau CTA yang mengarahkan ke autentikasi Google.
- Ilustrasi Badi.

Pengguna yang belum login tidak boleh mengakses halaman peta dan fitur utama.

## 6.2 Main Navigation

Desktop:
- Logo.
- Peta.
- Jelajahi.
- Buat Event.
- Notifikasi.
- Profil.

Mobile:
- Beranda.
- Jelajahi.
- Buat Event.
- Aktivitas.
- Profil.

Mobile menggunakan bottom navigation.

Jangan menggunakan sidebar permanen untuk pengguna umum.

## 6.3 Main Map Page

Halaman utama setelah login adalah `/peta`.

Komponen:
- Top navigation.
- Interactive map.
- Floating search.
- Floating category filters.
- Filter kecamatan.
- Event markers.
- Event preview card atau bottom sheet.
- Tombol lokasi pengguna jika diizinkan.

Peta harus menjadi fokus utama.

## 6.4 Explore Page

Pengguna dapat menemukan event melalui daftar atau pencarian.

Fitur:
- Search event.
- Filter kategori.
- Filter kecamatan.
- Filter tanggal.
- Filter harga.
- Filter kuota.
- Sorting.

Sorting:
- Terdekat.
- Tercepat berlangsung.
- Terbaru.

Search berdasarkan:
- Judul.
- Deskripsi.
- Nama tempat.
- Kecamatan.
- Kategori.

## 6.5 Event Categories

Gunakan kategori:

1. Musik & Hiburan.
2. Olahraga.
3. Pendidikan.
4. Komunitas.
5. Kuliner.
6. Bisnis & UMKM.
7. Sosial.
8. Seni & Budaya.
9. Keagamaan.
10. Lainnya.

Kategori dikelola melalui database dan dapat diatur admin.

---

# 7. EVENT MANAGEMENT

## 7.1 Create Event

Semua pengguna dengan role `user` dapat membuat banyak event.

Formulir event:

Informasi utama:
- Judul event.
- Deskripsi.
- Kategori.
- Poster.
- Penyelenggara.

Waktu:
- Tanggal mulai.
- Jam mulai.
- Tanggal selesai.
- Jam selesai.

Lokasi:
- Nama tempat.
- Alamat.
- Kecamatan.
- Latitude.
- Longitude.

Pendaftaran:
- Gratis atau berbayar.
- Harga jika berbayar.
- Kuota peserta atau tanpa kuota.
- Batas waktu pendaftaran.

Informasi tambahan:
- Kontak penyelenggara.
- Ketentuan peserta.
- Informasi tambahan.

## 7.2 Event Location

Lokasi dapat ditentukan melalui:
- GPS.
- Pemilihan titik pada peta.
- Tempat yang telah terdaftar.

Koordinat harus berada di wilayah Kota Cilegon.

## 7.3 Event Status

Gunakan status:

| Status | Keterangan |
|---|---|
| `draft` | Event belum diajukan |
| `pending` | Menunggu persetujuan admin |
| `approved` | Disetujui dan dapat dipublikasikan |
| `rejected` | Ditolak admin |
| `cancelled` | Dibatalkan |
| `completed` | Event selesai |

## 7.4 Registration Status

Status pendaftaran dipisahkan dari status event.

| Status | Keterangan |
|---|---|
| `open` | Pendaftaran dibuka |
| `full` | Kuota habis |
| `closed` | Pendaftaran ditutup manual |

Ketentuan:
- Kuota event harus berupa integer minimal 1.
- Jika kuota tidak dibatasi, simpan `quota = NULL`.
- Pendaftaran event tanpa kuota tetap dapat ditutup manual.
- Jika kuota tercapai, pendaftaran otomatis menjadi `full`.
- Jika peserta membatalkan keikutsertaan, kuota tersedia kembali.
- Pendaftaran tidak boleh dilakukan pada event yang telah ditutup.

## 7.5 Admin Approval

Semua event harus disetujui admin sebelum dipublikasikan.

Alur:

`Create Event → Draft/Pending → Admin Review → Approved/Rejected`

Admin dapat:
- Melihat detail event.
- Memeriksa lokasi.
- Memeriksa poster.
- Memeriksa deskripsi.
- Meminta perbaikan.
- Menyetujui.
- Menolak dengan alasan.

Event yang ditolak tidak boleh muncul dalam pencarian publik.

---

# 8. PUBLIC EVENT VISIBILITY

Event hanya boleh tampil di peta dan pencarian publik jika memenuhi seluruh ketentuan:

1. Status event `approved`.
2. Tidak berstatus `cancelled`.
3. Belum berstatus `completed`.
4. Waktu event masih relevan.
5. Pendaftaran berstatus `open`.
6. Kuota masih tersedia jika event memiliki kuota.
7. Lokasi berada di wilayah Kota Cilegon.

Event dengan status `full` atau `closed` disembunyikan dari penemuan event publik.

Namun, detail event tetap dapat diakses oleh:
- Penyelenggara.
- Pengguna yang telah terdaftar sebagai peserta.

Pastikan aturan ini diterapkan di backend, bukan hanya menyembunyikan marker melalui frontend.

---

# 9. EVENT REGISTRATION — GUE IKUT

## 9.1 Join Event

CTA utama menggunakan teks:

**Gue Ikut**

Sebelum mendaftar, sistem harus memeriksa:

1. Pengguna sudah login.
2. Event telah disetujui.
3. Event belum dibatalkan.
4. Event belum selesai.
5. Pendaftaran masih dibuka.
6. Kuota masih tersedia jika dibatasi.
7. Pengguna belum terdaftar pada event tersebut.
8. Jadwal tidak bertabrakan dengan event lain yang diikuti.

## 9.2 Schedule Conflict

Gunakan formula:

```sql
new_start < existing_end
AND new_end > existing_start
```

Ketentuan:
- Jadwal yang saling bertabrakan ditolak.
- Jadwal yang berurutan tanpa tumpang tindih diperbolehkan.
- Registrasi yang dibatalkan tidak dihitung.
- Event yang dibatalkan atau selesai tidak dihitung sebagai konflik aktif.

## 9.3 Registration Transaction

Gunakan database transaction untuk:
- Memeriksa kuota.
- Membuat registrasi.
- Membuat Event Pass.
- Mencegah pendaftaran ganda.

Pastikan pemeriksaan kuota aman terhadap race condition.

## 9.4 Cancellation

Pengguna dapat membatalkan keikutsertaan.

Ketika dibatalkan:
- Status peserta menjadi `cancelled`.
- Kuota dilepaskan.
- Konflik jadwal dihapus.
- Event Pass menjadi tidak berlaku.

---

# 10. EVENT PASS & QR CHECK-IN

## 10.1 Event Pass

Setelah berhasil mendaftar, pengguna mendapatkan Event Pass.

Isi Event Pass:
- Nama event.
- Nama peserta.
- Tanggal.
- Waktu.
- Lokasi.
- Kode unik.
- QR Code.
- Status registrasi.

## 10.2 QR Security

QR harus menggunakan token acak dan sulit ditebak.

Jangan menggunakan ID database berurutan sebagai token QR.

Token harus:
- Unik.
- Tidak mudah ditebak.
- Divalidasi di server.
- Memiliki relasi dengan registrasi.
- Dibatalkan ketika registrasi dibatalkan.

## 10.3 Check-in

Penyelenggara dapat membuka QR Scanner.

Alur:

`Peserta Menunjukkan QR → Organizer Scan → Server Validation → Checked In`

Server harus memeriksa:
- Token valid.
- Event sesuai.
- Registrasi aktif.
- Belum pernah check-in.

Jika berhasil:
- Status peserta menjadi `checked_in`.
- Waktu check-in dicatat.

QR yang telah digunakan tidak boleh digunakan kembali.

## 10.4 Participant Status

Gunakan:

| Status | Keterangan |
|---|---|
| `registered` | Terdaftar |
| `checked_in` | Telah hadir dan check-in |
| `cancelled` | Membatalkan keikutsertaan |

Jangan membuat status peserta `completed`.

Status penyelesaian event berada pada tabel event, bukan status peserta.

---

# 11. USER ACTIVITY

Halaman Aktivitas memiliki tiga tab:

1. Akan Datang.
2. Berlangsung.
3. Riwayat.

## 11.1 Akan Datang

Menampilkan event yang sudah diikuti dan belum berlangsung.

## 11.2 Berlangsung

Menampilkan event yang sedang berlangsung.

## 11.3 Riwayat

Menampilkan event yang telah selesai beserta status kehadiran.

Event Pass dapat dibuka melalui halaman Aktivitas.

## 11.4 Organizer Management

Penyelenggara dapat mengelola event miliknya sendiri.

Fitur:
- Daftar event yang dibuat.
- Status event.
- Jumlah pendaftar.
- Jumlah check-in.
- Sisa kuota.
- Daftar peserta.
- QR Scanner.
- Menutup pendaftaran.
- Mengubah informasi yang diizinkan.
- Membatalkan event.
- Menandai event selesai sesuai ketentuan sistem.

Penyelenggara tidak boleh mengelola event milik pengguna lain.

---

# 12. EVENT LIKE SYSTEM

Setelah event selesai, peserta dapat memberikan Like.

Ketentuan final:

- Hanya peserta dengan status `checked_in` yang dapat memberikan Like.
- Event harus berstatus `completed`.
- Satu pengguna hanya dapat memberikan satu Like per event.
- Pengguna dapat membatalkan Like.
- Tidak ada Dislike.
- Tidak ada rating bintang.
- Tidak ada ulasan teks.
- Tidak ada komentar.
- Tidak ada sertifikat.

Teks tombol:

**Suka**

Contoh tampilan:

`85 orang menyukai event ini`

Database menggunakan tabel `event_feedbacks`.

Kolom:
- `id`
- `event_id`
- `user_id`
- `created_at`

Tambahkan unique constraint:

```sql
UNIQUE (event_id, user_id)
```

Ketika pengguna melakukan unlike, hapus record terkait.

---

# 13. ORGANIZER VERIFICATION & REPUTATION

## 13.1 Tujuan

Membangun kepercayaan antara peserta dan penyelenggara serta mengurangi risiko event palsu, penipuan, dan penyalahgunaan platform.

Semua pengguna dapat menjadi penyelenggara tanpa membuat role database baru.

## 13.2 Organizer Categories

Gunakan tiga kategori status:

1. Penyelenggara Baru.
2. Penyelenggara Terverifikasi.
3. Penyelenggara Bereputasi Baik.

Status verifikasi dan reputasi merupakan dua hal berbeda.

Penyelenggara yang sudah terverifikasi belum tentu otomatis memiliki reputasi baik.

## 13.3 Verification Process

Verifikasi bersifat opsional.

Alur:

`Pengguna → Lengkapi Profil → Ajukan Verifikasi → Admin Review → Approved/Rejected`

Informasi pengajuan:
- Nama penyelenggara atau komunitas.
- Jenis penyelenggara.
- Deskripsi.
- Kecamatan domisili.
- Kontak.
- Bukti pendukung jika tersedia.

Admin dapat:
- Menyetujui.
- Menolak.
- Meminta perbaikan.
- Memberikan alasan keputusan.

Pengguna baru tetap boleh membuat event tanpa verifikasi, tetapi event tetap harus melewati persetujuan admin.

## 13.4 Verified Badge

Penyelenggara terverifikasi mendapatkan tanda khusus pada:
- Profil penyelenggara.
- Detail event.
- Informasi organizer.

Jangan menggunakan badge terverifikasi jika pengajuan belum disetujui.

## 13.5 Reputation Information

Profil penyelenggara dapat menampilkan:

- Jumlah event terselenggara.
- Total peserta terdaftar.
- Total check-in.
- Jumlah pembatalan.
- Pelanggaran yang telah dikonfirmasi admin.

Jangan membuat skor reputasi otomatis pada MVP.

Jangan menganggap laporan pengguna sebagai bukti pelanggaran sebelum pemeriksaan selesai.

## 13.6 Organizer Violation

Admin dapat memberikan tindakan berdasarkan pelanggaran yang terbukti:

- Peringatan.
- Permintaan klarifikasi.
- Pembatasan pembuatan event.
- Penangguhan akun.
- Penonaktifan akun.

Setiap tindakan harus memiliki alasan dan tercatat dalam activity log.

---

# 14. REPORTING SYSTEM

## 14.1 User Reports

Pengguna dapat melaporkan event atau penyelenggara.

Kategori laporan:

- Event fiktif.
- Informasi tidak sesuai.
- Lokasi tidak ditemukan.
- Event dibatalkan tanpa pemberitahuan.
- Dugaan penipuan.
- Perilaku tidak pantas.
- Lainnya.

Pengguna dapat memberikan deskripsi dan bukti pendukung.

## 14.2 Report Workflow

`Report Submitted → Admin Review → Investigation → Action → Resolved`

Status laporan:
- `pending`
- `reviewing`
- `resolved`
- `dismissed`

Laporan tidak otomatis membuktikan pelanggaran.

Admin harus memeriksa sebelum memberikan sanksi.

## 14.3 Admin Actions

Admin dapat:
- Menyembunyikan event sementara.
- Meminta klarifikasi.
- Memberikan peringatan.
- Membatasi akun.
- Menonaktifkan akun jika pelanggaran berat terbukti.
- Menolak laporan yang tidak terbukti.

---

# 15. NOTIFICATION SYSTEM

## 15.1 User Notifications

Jenis notifikasi:

- Event berhasil diajukan.
- Event disetujui.
- Event ditolak.
- Registrasi berhasil.
- Event berubah.
- Event dibatalkan.
- Pengingat H-1.
- Pengingat 3 jam sebelum event.
- Informasi penting dari penyelenggara.

## 15.2 Organizer Notifications

- Event disetujui atau ditolak.
- Peserta baru mendaftar.
- Peserta membatalkan keikutsertaan.
- Pendaftaran mencapai kuota.
- Ada laporan atau permintaan klarifikasi.
- Ada perubahan status verifikasi.

## 15.3 Notification Channels

Prioritas MVP:
1. In-app notifications.
2. Email notifications.

WhatsApp dapat digunakan untuk berbagi informasi event, bukan sebagai sistem notifikasi utama.

Notifikasi terjadwal harus menggunakan cron job atau mekanisme scheduler yang sesuai dengan hosting.

---

# 16. BOOKMARK & EVENT SHARING

## 16.1 Bookmark

Pengguna dapat menyimpan event untuk dilihat kembali.

Fitur:
- Simpan event.
- Hapus dari simpanan.
- Halaman event tersimpan.

## 16.2 Sharing

Pengguna dapat:
- Membagikan event melalui WhatsApp.
- Menyalin tautan event.
- Membagikan informasi event ke aplikasi lain.

Pastikan tautan event dapat dibuka dengan benar dan menampilkan informasi publik yang sesuai.

---

# 17. USER PROFILE

Halaman profil berisi:

- Foto profil.
- Nama.
- Email.
- Kecamatan.
- Bio.
- Tanggal bergabung.
- Event yang dibuat.
- Event yang diikuti.
- Riwayat kehadiran.
- Event tersimpan.
- Status penyelenggara.
- Riwayat verifikasi jika tersedia.

Pengguna dapat mengubah informasi profil yang diizinkan.

Email dan Google ID tidak boleh dapat dimanipulasi melalui form profil.

---

# 18. ADMIN DASHBOARD

Admin menggunakan layout dashboard terpisah dari tampilan pengguna.

Admin dashboard boleh menggunakan sidebar.

## 18.1 Dashboard Overview

Tampilkan statistik:

- Total pengguna.
- Total event.
- Event menunggu persetujuan.
- Event aktif.
- Event selesai.
- Event dibatalkan.
- Total registrasi.
- Total check-in.
- Total laporan.
- Pengajuan verifikasi penyelenggara.

## 18.2 Admin Menu

Menu yang direkomendasikan:

1. Dashboard.
2. Manajemen Event.
3. Persetujuan Event.
4. Manajemen Pengguna.
5. Verifikasi Penyelenggara.
6. Reputasi Penyelenggara.
7. Laporan.
8. Kategori Event.
9. Manajemen Tempat.
10. Admin Activity Log.
11. Pengaturan Platform.

## 18.3 Admin Permissions

Admin dapat:
- Meninjau event.
- Menyetujui event.
- Menolak event.
- Menyembunyikan event bermasalah.
- Mengelola kategori.
- Mengelola tempat.
- Memeriksa pengguna.
- Meninjau verifikasi.
- Menindaklanjuti laporan.
- Membatasi akun.
- Melihat activity log.

Seluruh tindakan harus divalidasi oleh backend.

---

# 19. DATABASE DESIGN

Database menggunakan MySQL dengan relasi yang konsisten.

## 19.1 Core Tables

### users

Menyimpan data akun.

Kolom utama:
- id
- google_id
- name
- email
- avatar
- district_id
- bio
- role
- status
- created_at
- updated_at

Role hanya `user` dan `admin`.

`google_id` harus unik.

### districts

Menyimpan delapan kecamatan Kota Cilegon.

Kolom:
- id
- name
- slug

### categories

Menyimpan kategori event.

Kolom:
- id
- name
- slug
- icon
- status

### places

Menyimpan tempat yang dapat dipilih untuk event.

Kolom:
- id
- name
- address
- district_id
- latitude
- longitude
- status

### events

Menyimpan informasi event.

Kolom:
- id
- user_id
- category_id
- place_id
- title
- slug
- description
- poster
- location_name
- address
- district_id
- latitude
- longitude
- start_at
- end_at
- price_type
- price
- quota
- registration_status
- event_status
- registration_deadline
- rejection_reason
- approved_by
- approved_at
- created_at
- updated_at

`quota = NULL` berarti tanpa batas kuota.

### registrations

Menyimpan data peserta event.

Kolom:
- id
- event_id
- user_id
- status
- registered_at
- cancelled_at
- checked_in_at

Tambahkan unique constraint pada kombinasi event dan user untuk mencegah registrasi ganda.

### event_passes

Menyimpan token Event Pass.

Kolom:
- id
- registration_id
- token_hash
- issued_at
- revoked_at

Gunakan token acak yang tidak mudah ditebak. Simpan hash token jika memungkinkan.

### saved_events

Menyimpan event yang disimpan pengguna.

Kolom:
- id
- user_id
- event_id
- created_at

Tambahkan unique constraint pada kombinasi user dan event.

### event_feedbacks

Menyimpan Like event.

Kolom:
- id
- event_id
- user_id
- created_at

Tambahkan unique constraint pada kombinasi event dan user.

### notifications

Menyimpan notifikasi pengguna.

Kolom:
- id
- user_id
- type
- title
- message
- related_id
- is_read
- created_at

### organizer_profiles

Menyimpan informasi penyelenggara.

Kolom:
- id
- user_id
- organization_name
- organization_type
- description
- contact
- district_id
- verification_status
- reputation_status
- created_at
- updated_at

### organizer_verifications

Menyimpan pengajuan verifikasi.

Kolom:
- id
- organizer_profile_id
- submitted_data
- evidence_path
- status
- reviewed_by
- review_note
- submitted_at
- reviewed_at

### organizer_violations

Menyimpan pelanggaran yang telah dikonfirmasi.

Kolom:
- id
- organizer_profile_id
- event_id
- violation_type
- description
- evidence_path
- action_taken
- confirmed_by
- created_at

### event_reports

Menyimpan laporan pengguna.

Kolom:
- id
- reporter_id
- event_id
- reported_user_id
- report_type
- description
- evidence_path
- status
- reviewed_by
- admin_note
- created_at
- resolved_at

### admin_activity_logs

Mencatat seluruh tindakan admin.

Kolom:
- id
- admin_id
- action
- target_type
- target_id
- description
- ip_address
- user_agent
- created_at

## 19.2 Database Rules

- Gunakan foreign key.
- Gunakan index pada kolom pencarian.
- Gunakan unique constraint untuk data yang tidak boleh duplikat.
- Gunakan transaksi database untuk proses kritis.
- Gunakan soft delete jika riwayat data perlu dipertahankan.
- Jangan menghapus data penting tanpa kebijakan yang jelas.
- Gunakan timestamp secara konsisten.
- Simpan waktu dalam UTC dan tampilkan dalam zona waktu Asia/Jakarta.

---

# 20. SECURITY REQUIREMENTS

Keamanan merupakan bagian wajib, bukan fitur tambahan.

## 20.1 Backend Security

- PDO prepared statements.
- Password internal tidak diperlukan untuk autentikasi pengguna.
- Validasi Google OAuth di server.
- Validasi input server-side.
- Output escaping untuk mencegah XSS.
- CSRF protection.
- Rate limiting.
- Session regeneration.
- Authorization middleware.
- Secure cookie.
- Validasi upload.
- Proteksi akses file privat.
- Error handling yang tidak membocorkan detail sistem.

## 20.2 OAuth Security

Validasi:
- Signature atau token melalui mekanisme resmi Google.
- Issuer.
- Audience.
- Expiration.
- Google ID.
- Nonce dan state sesuai alur OAuth.

Jangan mempercayai identitas yang dikirim langsung oleh browser tanpa validasi server.

## 20.3 File Upload Security

Untuk poster, avatar, dan bukti verifikasi:
- Batasi format file.
- Validasi MIME type.
- Batasi ukuran file.
- Gunakan nama file acak.
- Cegah executable upload.
- Simpan dokumen sensitif di storage privat.
- Jangan mempercayai ekstensi file saja.

## 20.4 Admin Security

- Semua endpoint admin wajib memeriksa role.
- Gunakan Google 2-Step Verification atau passkey.
- Terapkan autentikasi ulang untuk tindakan sensitif.
- Catat seluruh tindakan administratif.
- Batasi percobaan login.
- Terapkan session timeout.
- Jangan menyediakan endpoint untuk menaikkan role sendiri.

## 20.5 Data Protection

- Backup database berkala.
- Gunakan HTTPS.
- Jangan menyimpan secret di repository.
- Lindungi file `.env`.
- Jangan menampilkan data pribadi peserta kepada publik.
- Batasi akses data peserta hanya kepada pihak yang memiliki kepentingan.

---

# 21. LEGAL & TRUST PAGES

Platform harus menyediakan:

1. Tentang NGUMPULCILEGON.
2. Kebijakan Privasi.
3. Syarat dan Ketentuan.
4. Panduan Pengguna.
5. Panduan Penyelenggara.
6. Kontak Bantuan.
7. Formulir Pelaporan.

Jelaskan penggunaan data, aturan publikasi event, kewajiban penyelenggara, dan prosedur pelaporan.

---

# 22. PERFORMANCE & SCALABILITY

Karena peta merupakan fitur utama, optimasi harus diterapkan sejak awal.

Ketentuan:
- Gunakan marker clustering.
- Lazy loading gambar.
- Kompresi poster.
- Thumbnail event.
- Pagination.
- Database indexing.
- Cache data yang sesuai.
- Hindari query berulang.
- Batasi jumlah event yang dimuat sekaligus.
- Gunakan GeoJSON secara efisien.
- Muat tile peta sesuai kebutuhan viewport.

Jangan memuat seluruh data event dan gambar berukuran besar sekaligus.

---

# 23. MVP PRIORITIES

Pengembangan harus mengutamakan fitur inti.

## PRIORITY A — WAJIB MVP

1. Welcome Screen.
2. Google OAuth.
3. Role `user` dan `admin`.
4. User Profile.
5. Interactive Map Kota Cilegon.
6. GeoJSON wilayah.
7. Event Search.
8. Event Filter.
9. Event Categories.
10. Create Event.
11. Admin Event Approval.
12. Event Detail.
13. Event Registration.
14. Quota Management.
15. Unlimited Registration.
16. Schedule Conflict Validation.
17. Event Pass.
18. QR Check-in.
19. User Activity.
20. Organizer Event Management.
21. Event Like.
22. Admin Dashboard.
23. Organizer Verification.
24. Event Reporting.
25. Admin Activity Log.

## PRIORITY B — PENGEMBANGAN LANJUTAN

1. Bookmark.
2. In-app Notifications.
3. Email Notifications.
4. WhatsApp Sharing.
5. Reputasi Penyelenggara.
6. Manajemen Tempat.
7. Laporan statistik tambahan.
8. Pengelolaan pengguna lebih lengkap.

## PRIORITY C — TIDAK TERMASUK MVP

Fitur berikut ditunda:
- AI recommendation.
- Recurring events.
- Native mobile application.
- Payment gateway.
- Sistem rating bintang.
- Ulasan teks.
- Komentar event.
- Sertifikat otomatis.
- Advanced analytics.
- Event di luar Kota Cilegon.

Jangan mengembangkan fitur prioritas rendah sebelum seluruh fitur inti berfungsi.

---

# 24. USER JOURNEY

## 24.1 General User

```text
Welcome Screen
      |
      v
Login with Google
      |
      v
Google Authentication
      |
      v
User Dashboard / Peta
      |
      v
Explore Events
      |
      v
Event Detail
      |
      v
Gue Ikut
      |
      v
Registration Success
      |
      v
Event Pass / QR
      |
      v
Attend Event
      |
      v
Organizer Scans QR
      |
      v
Checked In
      |
      v
Event Completed
      |
      v
User Gives Like
```

## 24.2 Event Organizer

```text
Login
  |
  v
Create Event
  |
  v
Submit Event
  |
  v
Admin Review
  |
  v
Approved
  |
  v
Event Published
  |
  v
Manage Participants
  |
  v
QR Check-in
  |
  v
Complete Event
```

## 24.3 Organizer Verification

```text
Open Organizer Profile
       |
       v
Complete Information
       |
       v
Submit Verification
       |
       v
Admin Review
       |
       v
Approved / Rejected
       |
       v
Verification Status Updated
```

## 24.4 Admin

```text
Login with Google
       |
       v
Validate Admin Role
       |
       v
Admin Dashboard
       |
       v
Manage Events
       |
       v
Review Submissions
       |
       v
Approve / Reject
       |
       v
Monitor Users
       |
       v
Review Organizer Verification
       |
       v
Review Reports
       |
       v
Record Administrative Activity
```

---

# 25. DEVELOPMENT PLAN

Target pengembangan awal adalah MVP fungsional.

Rencana pengerjaan tujuh hari:

| Hari | Pekerjaan |
|---|---|
| 1 | Setup project, database, Google OAuth, role |
| 2 | Design system, Welcome Screen, Map UI |
| 3 | Event CRUD, kategori, lokasi, GeoJSON |
| 4 | Admin approval, search, filter |
| 5 | Registrasi, kuota, konflik jadwal |
| 6 | Event Pass, QR Scanner, aktivitas |
| 7 | Testing, security review, deployment, demo |

Jadwal ini merupakan target agresif. Fitur verifikasi penyelenggara, reputasi, notifikasi, dan pelaporan dapat diselesaikan bertahap apabila waktu MVP terbatas.

---

# 26. TESTING REQUIREMENTS

Sebelum aplikasi dipublikasikan, lakukan pengujian.

## Authentication
- Login Google berhasil.
- Login Google gagal ditangani.
- Akun baru mendapatkan role user.
- Akun admin diarahkan ke dashboard.
- Pengguna tidak dapat mengakses dashboard admin.
- Manipulasi role melalui browser ditolak.

## Event
- Event dapat dibuat.
- Event masuk status pending.
- Event yang ditolak tidak tampil di publik.
- Event yang disetujui tampil di peta.
- Event di luar wilayah Cilegon ditolak.
- Event penuh otomatis menutup pendaftaran.
- Event tanpa kuota tetap dapat menerima peserta.

## Registration
- Registrasi berhasil.
- Registrasi ganda ditolak.
- Kuota tidak melebihi batas.
- Konflik jadwal ditolak.
- Pembatalan melepaskan kuota.
- Event yang ditutup tidak menerima pendaftaran.

## QR
- QR valid berhasil dipindai.
- QR tidak valid ditolak.
- QR yang sudah digunakan ditolak.
- QR registrasi yang dibatalkan tidak berlaku.

## Organizer
- Pengajuan verifikasi dapat dilakukan.
- Admin dapat menyetujui dan menolak.
- Badge hanya muncul jika verifikasi disetujui.
- Pelanggaran yang belum dikonfirmasi tidak memengaruhi reputasi.

## Like
- Hanya peserta check-in yang dapat Like.
- Event harus completed.
- Like ganda ditolak.
- Unlike berfungsi.

## Security
- CSRF protection berfungsi.
- XSS protection berfungsi.
- SQL Injection dicegah.
- File upload divalidasi.
- Endpoint admin terlindungi.
- Session aman.
- Admin Activity Log tercatat.

---

# 27. DEMO SCENARIO

Demo aplikasi untuk kompetisi dapat menggunakan alur berikut:

1. Buka NGUMPULCILEGON.
2. Tampilkan Welcome Screen.
3. Login menggunakan Google.
4. Masuk ke peta Kota Cilegon.
5. Cari event olahraga.
6. Buka detail event.
7. Klik Gue Ikut.
8. Tampilkan Event Pass dengan QR.
9. Login sebagai penyelenggara.
10. Scan QR peserta.
11. Tampilkan status checked-in.
12. Login sebagai admin.
13. Tinjau event yang menunggu persetujuan.
14. Setujui event.
15. Tampilkan event pada peta publik.
16. Simulasikan event selesai.
17. Tampilkan tombol Suka.

Demo harus memperlihatkan bahwa platform bukan sekadar desain visual, melainkan memiliki alur bisnis yang benar-benar berfungsi.

---

# 28. AI DEVELOPMENT INSTRUCTIONS

Ketika membangun NGUMPULCILEGON menggunakan AI Coding Assistant, ikuti ketentuan berikut:

1. Jadikan dokumen ini sebagai sumber spesifikasi utama.
2. Jangan mengubah keputusan bisnis yang telah ditetapkan tanpa persetujuan.
3. Jangan menambahkan fitur yang tidak diperlukan.
4. Jangan membuat role database selain `user` dan `admin`.
5. Jangan mengubah autentikasi Google menjadi email/password internal.
6. Jangan membuat sidebar permanen pada halaman pengguna.
7. Jadikan peta sebagai pengalaman utama setelah login.
8. Gunakan bahasa Indonesia untuk seluruh antarmuka.
9. Gunakan desain Modern, Clean & Friendly Community.
10. Gunakan warna dan typography sesuai design system.
11. Pastikan semua fitur memiliki backend yang benar-benar berfungsi.
12. Jangan membuat tombol yang hanya bersifat dekoratif.
13. Jangan menggunakan dummy data sebagai pengganti proses backend pada fitur yang sudah diimplementasikan.
14. Validasi seluruh input pada server.
15. Lindungi seluruh endpoint berdasarkan autentikasi dan role.
16. Jangan menganggap validasi frontend sebagai perlindungan keamanan.
17. Gunakan database transaction untuk proses registrasi dan kuota.
18. Jangan mengubah status peserta menjadi completed ketika event selesai.
19. Jangan menampilkan event full atau closed pada penemuan event publik.
20. Jangan menambahkan sistem rating, komentar, ulasan teks, atau sertifikat.
21. Pastikan tampilan responsif untuk desktop, tablet, dan mobile.
22. Gunakan struktur kode modular dan mudah dikembangkan.
23. Dokumentasikan setiap konfigurasi penting.
24. Jangan mengarang koordinat atau batas administratif Kota Cilegon.
25. Jangan menyimpan credential, token, atau secret dalam source code publik.

## Development Workflow

Bangun aplikasi secara bertahap:

**Tahap 1 — Foundation**
- Setup project.
- Database.
- Authentication.
- Authorization.
- Layout dan design system.

**Tahap 2 — Core User Experience**
- Welcome.
- Map.
- Explore.
- Event detail.
- Profile.

**Tahap 3 — Event Management**
- Create event.
- Edit event.
- Admin approval.
- Event status.
- Location validation.

**Tahap 4 — Participation**
- Registration.
- Quota.
- Schedule conflict.
- Event Pass.
- QR Check-in.

**Tahap 5 — Trust & Safety**
- Organizer verification.
- Organizer reputation.
- Reporting.
- Admin activity log.

**Tahap 6 — Completion**
- Event Like.
- Notifications.
- Bookmark.
- Sharing.
- Testing.
- Deployment.

Setiap tahap harus diuji sebelum melanjutkan ke tahap berikutnya.

---

# 29. FINAL PRODUCT PRINCIPLES

NGUMPULCILEGON harus selalu berpegang pada prinsip berikut:

**DISCOVER**
Masyarakat dapat menemukan kegiatan di Kota Cilegon melalui peta interaktif.

**CONNECT**
Masyarakat dapat terhubung dengan komunitas, penyelenggara, dan peserta lainnya melalui kegiatan.

**PARTICIPATE**
Pengguna dapat mendaftar dan menghadiri event dengan sistem Event Pass dan QR Check-in.

**TRUST**
Platform menyediakan moderasi, verifikasi penyelenggara, pelaporan, dan riwayat reputasi.

**GROW**
NGUMPULCILEGON mendukung pertumbuhan komunitas, kegiatan masyarakat, dan UMKM lokal.

---

# 30. PROJECT FINAL DEFINITION

NGUMPULCILEGON adalah platform penemuan dan partisipasi event berbasis peta yang berfokus pada wilayah Kota Cilegon.

Platform menggunakan Google OAuth 2.0 sebagai sistem autentikasi dengan dua role database, yaitu `user` dan `admin`.

Pengalaman utama pengguna berpusat pada peta interaktif. Pengguna dapat menemukan event, membuat kegiatan, mendaftar melalui tombol Gue Ikut, mendapatkan Event Pass berbentuk QR Code, dan melakukan check-in.

Penyelenggara dapat mengelola event serta mengajukan verifikasi. Admin bertugas memoderasi event, mengelola pengguna, memverifikasi penyelenggara, menangani laporan, dan menjaga keamanan platform.

Desain menggunakan konsep Modern, Clean & Friendly Community dengan warna utama oranye #FF6B00, typography Plus Jakarta Sans, Lucide Icons, serta maskot Badi.

**Tagline:**

# Ada Apa di Cilegon Hari Ini?
# Yuk Ngumpul!