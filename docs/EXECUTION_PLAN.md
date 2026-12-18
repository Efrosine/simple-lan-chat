# Execution Plan — Simple Chat LAN

> Sprint cepat untuk menghasilkan demo chat dua arah melalui laptop dan HP pada jaringan Wi-Fi/LAN yang sama. Dokumen ini adalah rencana kerja, bukan bukti implementasi.

## 1. Target sprint

Menghasilkan alur end-to-end berikut:

1. Dua pengguna dapat registrasi dan login.
2. Pengguna A mencari pengguna B menggunakan nomor unik 16 digit.
3. Membuka calon chat tidak membuat conversation di database.
4. Pesan pertama membuat satu direct conversation, dua membership, dan satu message dalam satu transaction.
5. Pengguna B menerima conversation baru dan pesan secara realtime.
6. Kedua pengguna dapat saling mengirim pesan; riwayat tetap tersedia setelah refresh.
7. Semua akses conversation dan private channel dibatasi berdasarkan membership.
8. Aplikasi dapat diakses dari laptop dan HP melalui IP LAN laptop.

Scope tetap mengikuti `docs/PRD.md`. Tidak termasuk group chat, attachment, edit/hapus pesan, typing indicator, presence, read receipt kompleks, E2E encryption, atau push notification saat browser tertutup.

## 2. Kondisi awal codebase

Inspeksi dilakukan pada branch `main` repository `Efrosine/simple-lan-chat`.

| Area | Kondisi yang dapat dipastikan dari repository |
|---|---|
| Framework | `composer.json` mensyaratkan `laravel/framework ^13.17`. |
| PHP | `composer.json` mensyaratkan PHP `^8.3`. Versi PHP runtime lokal belum dapat diverifikasi. |
| Database | MySQL adalah target spesifikasi. Koneksi dan versi server database belum dapat diverifikasi dari repository. |
| Frontend | Laravel Vite tersedia; `resources/views`/Blade menjadi target UI. |
| Styling | Tailwind CSS v4 tercantum pada `package.json` dan diimpor oleh `resources/css/app.css`. |
| Alpine.js | Belum tercantum sebagai dependency langsung pada `package.json`. |
| Echo dan Reverb | Tidak tercantum pada dependency `composer.json` maupun `package.json`; belum ada konfigurasi broadcasting/Reverb yang ditemukan. |
| Routing | `routes/web.php` baru berisi route root yang menampilkan welcome. |
| JavaScript | `resources/js/app.js` masih kosong. |
| Bootstrap | `bootstrap/app.php` menggunakan konfigurasi bootstrap Laravel modern. |
| Authentication/domain | Belum ditemukan implementasi fitur auth, conversation, membership, atau message pada file yang diperiksa. |
| Testing | Pest 5 dan plugin Laravel tercantum pada `require-dev`. Konfigurasi dan hasil test runtime belum diverifikasi. |
| Project instructions | `PROJECT_INSTRUCTIONS.md` tidak ditemukan di root repository. Instruksi proyek yang diberikan dalam konteks pekerjaan tetap menjadi acuan. |
| Planning/state | `docs/PROJECT_STATE.md` tersedia dan menandai semua task belum dimulai. `docs/EXECUTION_PLAN.md` sebelumnya belum tersedia. |

File yang telah diperiksa: `docs/PRD.md`, `docs/ARCHITECTURE.md`, `docs/DATA_MODEL.md`, `docs/REALTIME_FLOW.md`, `docs/PROJECT_STATE.md`, `composer.json`, `package.json`, `vite.config.js`, `routes/web.php`, `bootstrap/app.php`, `resources/js/app.js`, dan `resources/css/app.css`.

**Batas inspeksi:** repository jarak jauh tidak membuktikan dependency sudah di-install, environment lokal tersedia, MySQL dapat diakses, maupun seluruh file runtime lokal. TASK-01 harus memverifikasi hal-hal tersebut sebelum fitur dibangun. Tidak ada implementasi fitur yang dilakukan saat planning.

## 3. Asumsi dan keputusan kerja

1. **Stack tetap:** Laravel 13, PHP sesuai Laravel 13, MySQL, Reverb, Echo, Blade, Alpine.js, Tailwind CSS, dan session authentication.
2. **Tidak mengganti stack:** tidak memakai SPA framework, API server terpisah, Redis, Docker, microservices, atau package tambahan di luar kebutuhan stack.
3. **Auth:** gunakan session authentication Laravel. Registrasi memvalidasi email unik dan nomor sebagai string tepat 16 digit serta unik; password wajib di-hash.
4. **Identitas pengirim:** selalu diambil dari authenticated user, tidak dari request client.
5. **Conversation direct:** pasangan user dinormalisasi menjadi `user_low_id` dan `user_high_id`, dengan unique constraint untuk mencegah pasangan ganda.
6. **Pembuatan room:** lookup nomor dan membuka calon chat tidak menyimpan conversation. Conversation, dua membership, dan pesan pertama dibuat atomik saat pesan pertama berhasil dikirim.
7. **Race condition:** unique constraint menjadi penjaga utama pasangan unik; proses start-chat harus menangani duplicate-key race dengan mengambil conversation yang sudah dibuat request bersamaan.
8. **Otorisasi:** semua query conversation/riwayat/pengiriman pesan dibatasi ke anggota. Private user channel hanya boleh diakses pemilik user ID; private conversation channel hanya boleh diakses anggota conversation.
9. **Realtime:** database/HTTP tetap sumber kebenaran. Simpan pesan dahulu, commit transaction, baru broadcast. Gunakan `ShouldBroadcastNow` jika sesuai agar demo tidak membutuhkan queue worker.
10. **Event minimum:** `ConversationCreated` melalui private user channel masing-masing anggota dan `MessageSent` melalui private conversation channel.
11. **Frontend:** initial fetch memakai HTTP; Echo menangani perubahan berikutnya. Client deduplicate berdasarkan ID conversation/message.
12. **UI:** satu halaman chat responsif untuk desktop dan HP. Indikator unread/conversation baru di dalam aplikasi wajib; Browser Notification API hanya best-effort dan bukan syarat demo.
13. **LAN:** server Laravel dan Reverb bind ke interface yang dapat diakses LAN; browser menggunakan IP LAN laptop sebagai host Reverb, bukan localhost. Port dibatasi ke jaringan lokal.
14. **Test:** gunakan Pest dan database testing yang terisolasi. Verifikasi MySQL juga dilakukan di environment demo; jangan menganggap SQLite test menggantikan verifikasi MySQL.

## 4. Urutan task

### TASK-01 — Verifikasi fondasi runtime dan database

**Objective**  
Pastikan skeleton Laravel yang sudah ada dapat dijalankan, diuji, dan terhubung ke MySQL sebelum perubahan fitur dimulai.

**Scope**
- Verifikasi versi PHP CLI, ekstensi yang dibutuhkan Laravel, Composer, Node.js, dan npm.
- Install dependency berdasarkan lockfile yang tersedia; jangan memperbarui versi tanpa kebutuhan.
- Verifikasi versi Laravel aktual melalui Artisan/Composer.
- Konfigurasikan environment lokal dan koneksi MySQL tanpa memasukkan secret ke repository.
- Jalankan baseline test dan build Vite.
- Periksa migration, model, dan struktur default yang sudah ada sebelum menentukan perubahan schema.

**Area/file kemungkinan disentuh**
- `.env` lokal (tidak di-commit), `.env.example` hanya bila konfigurasi non-secret perlu didokumentasikan.
- `composer.lock`, `package-lock.json` hanya jika instalasi mengharuskan perubahan dependency yang memang disetujui.
- `phpunit.xml` atau konfigurasi test hanya jika baseline membutuhkan penyesuaian.
- Tidak ada perubahan fitur.

**Acceptance criteria**
- PHP runtime memenuhi persyaratan Laravel 13 dan ekstensi wajib tersedia.
- Laravel dapat boot dan versi aktual tercatat.
- Aplikasi dapat terkoneksi ke MySQL dengan database development/test yang benar.
- Baseline Pest dan Vite build berjalan; kegagalan baseline dicatat dan diselesaikan atau dijadikan blocker eksplisit.
- Tidak ada secret dalam Git.

**Test/verifikasi**
- `php -v`, `composer --version`, `node --version`, `npm --version`.
- `composer install`.
- `php artisan --version`.
- `php artisan test`.
- `npm ci` dan `npm run build`.
- `php artisan migrate:status` serta uji koneksi MySQL.

**Dependency**  
Tidak ada.

### TASK-02 — Registrasi, login, logout, dan identitas user

**Objective**  
Menyediakan akun session-authenticated dengan nomor unik 16 digit.

**Scope**
- Implementasi halaman/form register, login, dan logout.
- Tambahkan `phone_number` sebagai string 16 karakter pada users dengan unique index.
- Validasi name, email unik, phone_number tepat 16 digit numerik dan unik, password serta konfirmasi.
- Hash password dan lindungi route chat dengan middleware auth.
- Gunakan CSRF/session protection Laravel.

**Area/file kemungkinan disentuh**
- `routes/web.php`
- `app/Http/Controllers/Auth/**` atau controller auth sesuai konvensi proyek
- `app/Http/Requests/**` bila validasi dipisah
- `app/Models/User.php`
- `database/migrations/**`
- `resources/views/auth/**`
- `tests/Feature/Auth/**`

**Acceptance criteria**
- Registrasi valid menghasilkan user dan password tersimpan sebagai hash.
- Email dan nomor duplikat ditolak.
- Nomor dengan panjang selain 16 atau karakter non-digit ditolak.
- Login valid berhasil; kredensial salah ditolak.
- Guest tidak dapat membuka halaman chat.
- Logout mengakhiri session.

**Test/verifikasi**
- Pest feature tests untuk register valid/invalid, uniqueness, password hash, login, logout, dan proteksi route.
- `php artisan migrate:fresh --env=testing` hanya pada database testing yang terisolasi.

**Dependency**  
TASK-01.

### TASK-03 — Schema conversation, membership, message, dan relasi

**Objective**  
Menyediakan struktur data direct conversation yang konsisten dan memiliki constraint database.

**Scope**
- Buat tabel `conversations` dengan `user_low_id`, `user_high_id`, foreign key, unique pair index, dan aturan low < high.
- Buat `conversation_members` dengan foreign key dan unique (`conversation_id`, `user_id`).
- Buat `messages` dengan conversation, sender, body, timestamps, serta index riwayat.
- Implementasikan relasi Eloquent User, Conversation, dan Message.
- Jangan membuat conversation saat migration/seeding atau lookup.

**Area/file kemungkinan disentuh**
- `database/migrations/**`
- `app/Models/User.php`
- `app/Models/Conversation.php`
- `app/Models/Message.php`
- `tests/Feature/Database/**` atau `tests/Unit/Models/**`

**Acceptance criteria**
- Migration berjalan di MySQL.
- Unique pair mencegah dua conversation untuk pasangan yang sama.
- Unique membership mencegah user masuk dua kali ke conversation yang sama.
- Foreign key dan constraint pasangan menolak data tidak valid.
- Relasi Eloquent mengembalikan anggota dan pesan yang benar.
- Body pesan disimpan sebagai teks; validasi non-empty dilakukan pada request/application layer.

**Test/verifikasi**
- Pest tests untuk migration/constraint, relasi, normalisasi pasangan, dan unique index.
- Jalankan migration pada MySQL development dan database testing.

**Dependency**  
TASK-02.

### TASK-04 — Lookup nomor dan pengiriman pesan pertama secara atomik

**Objective**  
Memungkinkan user memulai direct chat tanpa membuat room sebelum pesan pertama terkirim.

**Scope**
- Endpoint lookup nomor 16 digit dengan respons minimum yang dibutuhkan UI.
- Tolak nomor sendiri dan nomor yang tidak terdaftar dengan error jelas.
- Endpoint start conversation menerima nomor tujuan dan body pesan.
- Validasi body setelah trim tidak kosong.
- Dalam satu transaction: normalisasi pasangan, cari/buat conversation, buat dua membership bila baru, dan simpan pesan pertama.
- Tangani duplicate-key race dengan mengambil conversation pasangan yang sudah ada.
- Jangan menerima sender ID dari client.

**Area/file kemungkinan disentuh**
- `routes/web.php`
- `app/Http/Controllers/**`
- `app/Http/Requests/**`
- `app/Models/Conversation.php`, `Message.php`, `User.php`
- `database/migrations/**` bila constraint perlu disesuaikan berdasarkan TASK-03
- `tests/Feature/Conversations/**`

**Acceptance criteria**
- Lookup user terdaftar berhasil tanpa membocorkan email atau data yang tidak ditampilkan.
- Nomor sendiri dan nomor tak terdaftar ditolak.
- Lookup dan membuka calon chat tidak membuat row conversation/member/message.
- Pesan pertama sukses menghasilkan tepat satu conversation, dua membership, dan satu message.
- Kegagalan penyimpanan message me-rollback conversation dan membership.
- Pengirim berasal dari session user.
- Start-chat berulang untuk pasangan sama menggunakan conversation yang sama.

**Test/verifikasi**
- Pest feature tests untuk lookup, validasi, tidak ada side effect lookup, transaksi rollback, start-chat, dan sender spoofing.
- Test pasangan sama secara berulang; uji konkurensi/duplicate-key ditambahkan sejauh dapat direproduksi secara deterministik.

**Dependency**  
TASK-03.

### TASK-05 — Daftar conversation, riwayat, dan pesan berikutnya

**Objective**  
Melengkapi alur HTTP untuk membuka room yang sudah ada dan mengirim pesan berikutnya.

**Scope**
- Endpoint daftar conversation milik authenticated user.
- Tampilkan lawan bicara, nomor yang memang ditampilkan, pesan terakhir, dan timestamp; urutkan pesan terakhir terbaru di atas.
- Endpoint riwayat dengan urutan lama ke baru.
- Endpoint kirim pesan ke conversation yang sudah ada.
- Pastikan membership diperiksa sebelum query riwayat maupun insert message.
- Terapkan pagination hanya bila diperlukan untuk menjaga ukuran response; jangan menambah fitur pencarian riwayat.

**Area/file kemungkinan disentuh**
- `routes/web.php`
- `app/Http/Controllers/**`
- `app/Http/Requests/**`
- `app/Models/**`
- `tests/Feature/Conversations/**`
- `tests/Feature/Messages/**`

**Acceptance criteria**
- User hanya menerima daftar conversation tempat ia menjadi anggota.
- Preview dan urutan daftar mengikuti pesan terakhir.
- Riwayat ditampilkan dari pesan lama ke baru.
- Anggota dapat mengirim pesan; non-member ditolak untuk read dan write.
- Pesan kosong setelah trim ditolak.
- Sender selalu authenticated user.
- Refresh halaman tetap memuat data tersimpan.

**Test/verifikasi**
- Pest feature tests untuk scoping daftar, preview/order, history order, membership authorization, sender spoofing, dan validasi body.

**Dependency**  
TASK-04.

### TASK-06 — Instalasi Echo/Reverb dan otorisasi private channel

**Objective**  
Menyiapkan jalur WebSocket yang dapat digunakan browser dan memastikan subscription bersifat privat.

**Scope**
- Tambahkan Laravel Reverb dan Laravel Echo sesuai mekanisme resmi Laravel 13.
- Aktifkan konfigurasi broadcasting dan channel authorization.
- Definisikan private user channel dan private conversation channel.
- Private user channel hanya dapat diakses pemilik user ID.
- Private conversation channel memeriksa membership melalui database.
- Konfigurasikan Vite/client Echo dan environment variable tanpa menanam secret.
- Gunakan konfigurasi lokal untuk development; belum melakukan hardening deployment publik.

**Area/file kemungkinan disentuh**
- `composer.json`, `composer.lock`
- `package.json`, `package-lock.json`
- `bootstrap/app.php` bila perlu mengaktifkan broadcasting route
- `config/broadcasting.php`, `config/reverb.php` (dibuat oleh installer bila belum ada)
- `routes/channels.php`
- `resources/js/bootstrap.js` atau `resources/js/app.js`
- `.env.example`
- `tests/Feature/Broadcasting/**`

**Acceptance criteria**
- Reverb dapat dijalankan dan menerima koneksi lokal.
- Browser dapat membuat koneksi Echo.
- Authenticated owner dapat subscribe private user channel; user lain ditolak.
- Conversation member dapat subscribe private conversation channel; non-member ditolak.
- Tidak ada public channel untuk payload pesan.
- Build Vite berhasil dan tidak ada key/secret yang di-commit.

**Test/verifikasi**
- Pest tests untuk callback otorisasi channel.
- Jalankan Reverb dan dua browser/session untuk membuktikan subscription private.
- `npm run build` dan `php artisan test`.

**Dependency**  
TASK-02 dan TASK-05. TASK-05 menyediakan relasi/otorisasi membership yang digunakan channel.

### TASK-07 — Event ConversationCreated dan MessageSent

**Objective**  
Menyebarkan perubahan conversation dan pesan setelah database commit.

**Scope**
- Implementasikan event `ConversationCreated` dan `MessageSent`.
- Gunakan `ShouldBroadcastNow` untuk menghindari queue worker pada demo bila cocok dengan konfigurasi.
- Broadcast `ConversationCreated` ke private user channel kedua anggota.
- Broadcast `MessageSent` ke private conversation channel.
- Payload hanya berisi metadata yang dibutuhkan UI; tidak menyertakan data autentikasi/password.
- Dispatch setelah transaction berhasil commit.
- Jangan mengubah broadcast menjadi sumber penyimpanan data.

**Area/file kemungkinan disentuh**
- `app/Events/ConversationCreated.php`
- `app/Events/MessageSent.php`
- `app/Http/Controllers/**` atau lokasi dispatch yang sudah ada
- `tests/Feature/Broadcasting/**`
- `tests/Feature/Conversations/**`, `tests/Feature/Messages/**`

**Acceptance criteria**
- Pesan tersimpan sebelum event dikirim.
- Rollback transaction tidak menghasilkan event.
- Conversation baru memberi tahu kedua user yang berhak.
- Message baru dikirim hanya melalui private conversation channel.
- Payload memiliki ID dan metadata yang dibutuhkan client, tanpa password/token.
- Pengiriman pesan ke conversation existing hanya memicu MessageSent.
- Event tidak membuat duplikasi record database.

**Test/verifikasi**
- Pest tests dengan fake/assertion event untuk dispatch, payload, dan tidak dispatch saat rollback.
- Verifikasi manual dua browser menerima event hanya pada channel yang benar.

**Dependency**  
TASK-06 dan TASK-04. TASK-05 menjadi dasar alur pesan existing.

### TASK-08 — UI chat responsif dan integrasi realtime

**Objective**  
Menyediakan pengalaman chat yang dapat didemonstrasikan pada laptop dan HP.

**Scope**
- Buat halaman chat Blade: daftar conversation, header lawan bicara, panel riwayat, composer, dan tombol `+` untuk lookup nomor.
- Gunakan Alpine.js untuk interaksi ringan; jangan membangun SPA.
- Implementasikan calon chat tanpa persistensi sebelum pesan pertama.
- Initial fetch daftar dan riwayat melalui HTTP.
- Subscribe Echo ke private user channel dan private conversation channel sesuai konteks.
- Tangani `ConversationCreated` dan `MessageSent`; deduplicate berdasarkan ID.
- Update preview, urutan room, pesan, dan indikator unread/conversation baru.
- Tampilkan status koneksi dan pulihkan state melalui HTTP fetch saat reconnect.
- Escape konten pesan; jangan render body sebagai HTML mentah.
- Browser Notification API opsional dan tidak boleh menghalangi indikator dalam aplikasi.

**Area/file kemungkinan disentuh**
- `resources/views/chat/**`
- `resources/views/layouts/**`
- `resources/js/app.js` dan file JS pendukung bila diperlukan
- `resources/css/app.css`
- `routes/web.php`
- `tests/Feature/**` dan test frontend/manual checklist

**Acceptance criteria**
- Halaman chat hanya dapat dibuka setelah login.
- User dapat mencari nomor, membatalkan calon chat tanpa row tersimpan, dan mengirim pesan pertama.
- Daftar room dan riwayat muncul dari HTTP.
- Pesan yang diterima melalui HTTP response dan event tidak tampil ganda.
- Conversation baru muncul realtime pada kedua akun yang sedang terhubung.
- Pesan dua arah muncul tanpa reload.
- Pesan tetap muncul setelah refresh.
- UI dapat digunakan pada viewport laptop dan HP.
- Indikator dalam aplikasi berfungsi tanpa izin browser notification.
- Konten pesan ditampilkan sebagai teks aman.

**Test/verifikasi**
- `php artisan test`, `npm run build`.
- Manual test dua session/browser: register/login, lookup, start chat, reply, refresh, event duplicate, dan reconnect.
- Manual responsive check pada browser desktop dan browser HP.

**Dependency**  
TASK-05 dan TASK-07.

### TASK-09 — Konfigurasi LAN dan demo end-to-end

**Objective**  
Membuktikan aplikasi berjalan dari laptop server dan HP pada jaringan Wi-Fi/LAN yang sama.

**Scope**
- Konfigurasikan Laravel development server bind ke `0.0.0.0`.
- Konfigurasikan Reverb server bind ke interface LAN (`0.0.0.0`) dan browser host ke IP LAN laptop.
- Pastikan `APP_URL`, `REVERB_HOST`, port, scheme, key, dan Vite environment konsisten.
- Atur firewall hanya untuk port Laravel dan Reverb yang dibutuhkan pada jaringan lokal.
- Catat perintah menjalankan aplikasi dan Reverb untuk demo.
- Uji alur lengkap laptop ↔ HP; jangan membuka akses ke internet.

**Area/file kemungkinan disentuh**
- `.env.example` untuk nama variabel dan contoh non-secret.
- `config/reverb.php`, `config/broadcasting.php`, `vite.config.js` bila memang diperlukan.
- `README.md` atau dokumen instruksi demo.
- `docs/PROJECT_STATE.md` setelah task selesai.

**Acceptance criteria**
- Laptop dan HP pada Wi-Fi yang sama dapat membuka aplikasi melalui `http://IP-LAPTOP:PORT`.
- HP dapat membuat koneksi WebSocket ke Reverb pada IP LAN laptop.
- Dua akun dapat mengirim dan menerima pesan tanpa refresh.
- Conversation baru terlihat pada kedua client.
- Refresh memuat ulang riwayat dari database.
- Port hanya dibuka pada jaringan lokal yang diperlukan; tidak ada instruksi expose ke internet.
- Langkah menjalankan demo terdokumentasi dan dapat diulang.

**Test/verifikasi**
- Jalankan server Laravel dan Reverb dengan bind LAN.
- Uji dari browser laptop dan browser HP fisik.
- Uji login, start conversation, pesan dua arah, refresh, serta reconnect.
- Catat IP/port yang digunakan saat demo tanpa menyimpan secret.

**Dependency**  
TASK-08.

## 5. Dependency map

```text
TASK-01 Runtime + MySQL baseline
   |
TASK-02 Auth + user identity
   |
TASK-03 Conversation/message schema
   |
TASK-04 Lookup + atomic first message
   |
TASK-05 Conversation list + history + subsequent message
   |                                  \
   |                                   TASK-06 Echo/Reverb + private channel auth
   |                                                   |
   +----------------------------------------------- TASK-07 Events
                                                       |
                                                   TASK-08 UI + realtime
                                                       |
                                                   TASK-09 LAN demo
```

TASK-06 dapat mulai setelah TASK-02 selesai dan berjalan paralel dengan TASK-03 sampai TASK-05, tetapi TASK-07 menunggu TASK-04 dan TASK-06. TASK-08 menunggu kontrak HTTP TASK-05 dan event TASK-07 stabil.

## 6. Definition of Done

Sprint dinyatakan selesai jika seluruh kondisi berikut terpenuhi:

- [ ] Semua acceptance criteria TASK-01 sampai TASK-09 terpenuhi.
- [ ] Migration berjalan pada MySQL dan constraint unique/foreign key aktif.
- [ ] Registrasi, login, logout, serta proteksi session teruji.
- [ ] Tidak ada duplicate direct conversation untuk pasangan user yang sama.
- [ ] Conversation, dua membership, dan pesan pertama dibuat dalam satu transaction.
- [ ] Seluruh read/write conversation dan subscription private channel memeriksa membership.
- [ ] Sender selalu berasal dari authenticated user.
- [ ] Pesan tersimpan sebelum broadcast; event dikirim setelah commit.
- [ ] Initial fetch HTTP, event realtime, deduplication, dan reconnect recovery bekerja.
- [ ] Konten pesan di-escape dan CSRF tetap aktif.
- [ ] Build frontend dan automated tests berhasil.
- [ ] Demo dua arah berhasil dari laptop dan HP di jaringan lokal.
- [ ] Instruksi menjalankan demo dan `docs/PROJECT_STATE.md` diperbarui.
- [ ] Tidak ada fitur di luar PRD yang ditambahkan.
- [ ] Perubahan dikerjakan pada branch selain `main`; commit dibuat setelah test terkait lulus.

## 7. Risiko teknis yang relevan

| Risiko | Dampak | Mitigasi/verifikasi |
|---|---|---|
| Versi PHP/runtime atau ekstensi tidak memenuhi Laravel 13 | Aplikasi tidak dapat boot atau dependency gagal dipasang | Jadikan verifikasi runtime TASK-01 sebagai gate sebelum implementasi. |
| MySQL lokal belum siap atau konfigurasi tidak cocok | Migration/test gagal dan constraint tidak tervalidasi | Verifikasi koneksi dan jalankan migration pada MySQL sejak TASK-01/TASK-03. |
| Reverb/Echo belum terpasang dan belum dikonfigurasi | Browser tidak menerima event | Pisahkan instalasi, channel auth, dan event menjadi TASK-06/TASK-07. |
| Host Reverb masih localhost | Laptop berfungsi tetapi HP gagal WebSocket | Gunakan IP LAN laptop pada konfigurasi browser dan uji dari HP pada TASK-09. |
| Firewall memblokir port Reverb/Laravel | Client LAN tidak dapat terhubung | Batasi dan izinkan port yang diperlukan pada jaringan lokal. |
| Dua request start-chat terjadi bersamaan | Conversation duplikat atau membership tidak konsisten | Unique pair index, transaction, dan recovery duplicate-key race pada TASK-04. |
| Event tiba sebelum/bersamaan response HTTP atau diterima ulang | Pesan/room tampil ganda | Deduplicate berdasarkan ID dan jadikan HTTP/database sumber kebenaran. |
| WebSocket terputus | UI tertinggal dari database | Status koneksi dan HTTP refetch setelah reconnect pada TASK-08. |
| HTTP melalui IP LAN bukan secure context | Browser Notification API dapat tidak tersedia | Indikator unread di dalam aplikasi wajib; notification browser hanya best-effort. |

## 8. Open questions

Hasil TASK-01 telah menjawab pemeriksaan fondasi berikut:

| Pemeriksaan | Hasil terverifikasi |
|---|---|
| Runtime PHP | PHP 8.5.4; ekstensi pdo_mysql tersedia. |
| Tooling | Composer 2.10.3, Node.js 24.21.0, npm 11.19.0. |
| Framework | Laravel Framework 13.48.0 berhasil boot. |
| Dependency | composer install, composer check-platform-reqs, dan npm ci berhasil tanpa perubahan versi dependency. |
| Database development | MySQL 8.4.11, database simple-lan-chat, koneksi berhasil. |
| Database testing | Konfigurasi PHPUnit menggunakan SQLite in-memory. |
| Migration | Tiga migration bawaan Laravel berhasil dijalankan dan berstatus Ran. |
| Baseline tests | 2 tests passed, 2 assertions. |
| Frontend build | npm run build berhasil; terdapat peringatan opsional bahwa package fontaine tidak terpasang. |

Hal berikut masih perlu dipastikan saat task terkait dimulai. Jangan menebak nilainya:

1. **Kontrak pesan:** batas maksimum karakter body belum ditentukan PRD/data model; tetapkan sebelum validasi final TASK-04/TASK-05.
2. **Alamat demo:** IP LAN laptop dan port yang dapat dipakai, serta aturan firewall/akses Wi-Fi kampus atau rumah.
3. **Browser HP:** browser dan versi yang akan dipakai untuk demo, terutama kompatibilitas WebSocket melalui HTTP LAN.

Open question tidak boleh menunda pekerjaan yang tidak bergantung padanya. IP LAN dan browser HP baru diperlukan saat TASK-09.


## 9. Rekomendasi task berikutnya

**Lanjutkan dengan TASK-02 — Registrasi, login, logout, dan identitas user.**

TASK-01 telah memverifikasi runtime Laravel 13, dependency, koneksi MySQL, baseline test, build frontend, dan migration bawaan. Implementasi fitur dapat dimulai dengan menambahkan session authentication serta identitas nomor telepon unik 16 digit sesuai PRD.
