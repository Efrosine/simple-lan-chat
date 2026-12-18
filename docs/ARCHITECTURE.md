# Architecture — Simple Chat LAN

## 1. Gambaran

Monolith Laravel. HTTP menangani autentikasi, initial page load, pencarian nomor, pengambilan riwayat, dan penyimpanan pesan. Reverb mengirim event realtime ke browser melalui WebSocket.

```text
Browser (Laptop) ── HTTP ──┐
                           ├── Laravel 13 ─── MySQL
Browser (HP) ───── HTTP ───┘       │
                                  └── Reverb
                                       │
                               Private WebSocket
                                  /         \
                             Laptop         HP
```

## 2. Komponen

- Laravel 13: routing, session auth, validation, database, authorization, broadcasting.
- MySQL: users, conversations, conversation_members, messages.
- Laravel Reverb: WebSocket server.
- Laravel Echo: subscribe private channel dan menerima event.
- Blade + Alpine.js: UI ringan dan interaksi.
- Tailwind CSS: styling.

## 3. Struktur domain

### User
Identitas akun dan nomor 16 digit.

### Conversation
Satu percakapan direct antara dua user. Tidak dibuat sampai pesan pertama berhasil dikirim.

### ConversationMember
Pivot yang menyatakan user merupakan anggota conversation. Dua row untuk satu direct conversation.

### Message
Pesan teks yang dimiliki conversation dan dibuat oleh salah satu anggota.

## 4. Alur HTTP

- `POST /register`: validasi dan buat akun.
- `POST /login`: autentikasi session.
- `GET /chat`: halaman utama.
- `GET /users/lookup/{phone}`: cari user berdasarkan nomor; jangan membocorkan data sensitif.
- `GET /conversations`: daftar conversation user.
- `GET /conversations/{conversation}/messages`: riwayat, wajib authorization.
- `POST /conversations/start`: kirim pesan pertama ke nomor tujuan; cari/buat conversation lalu simpan pesan.
- `POST /conversations/{conversation}/messages`: kirim pesan ke conversation yang sudah ada.
- `POST /logout`: logout.

Endpoint boleh disesuaikan dengan implementasi Laravel, tetapi kontrak perilakunya harus tetap sama.

## 5. Pembuatan direct conversation

Gunakan pasangan ID yang konsisten (misalnya `user_low_id` dan `user_high_id`) atau strategi ekuivalen untuk memastikan satu pasangan hanya punya satu conversation.

Langkah pengiriman pesan pertama:
1. Validasi nomor tujuan dan isi pesan.
2. Pastikan target ada dan bukan authenticated user.
3. Mulai database transaction.
4. Cari conversation pasangan user dengan mekanisme yang aman terhadap request bersamaan.
5. Jika belum ada, buat conversation.
6. Buat dua conversation_members.
7. Buat message dengan sender dari authenticated user.
8. Commit transaction.
9. Broadcast `ConversationCreated` bila conversation baru dibuat.
10. Broadcast `MessageSent`.

Tambahkan unique constraint yang mendukung pasangan user unik. Tangani duplicate-key race dengan mengambil conversation yang sudah dibuat request lain. Jangan mengandalkan pemeriksaan frontend.

## 6. Broadcasting

- `ConversationCreated`: private user channel atau private conversation channel setelah membership tersedia. Payload minimal: conversation ID dan metadata yang aman untuk daftar chat.
- `MessageSent`: private conversation channel. Payload minimal: message ID, conversation ID, sender ID, sender display name, body, created timestamp.
- Gunakan `ShouldBroadcastNow` untuk menghindari kebutuhan queue worker pada demo kecil.
- Event dikirim setelah database transaction commit.
- Otorisasi channel conversation memeriksa membership user.
- Otorisasi channel user memeriksa bahwa channel hanya dapat di-subscribe oleh pemilik user ID tersebut.

## 7. Initial load dan realtime

Realtime bukan sumber data utama. Saat halaman dibuka:
1. Fetch daftar conversation melalui HTTP.
2. Subscribe ke private user channel untuk menerima conversation baru.
3. Saat conversation aktif dipilih, fetch riwayat pesan.
4. Subscribe ke private conversation channel.
5. Saat event datang, update state UI.
6. Deduplicate berdasarkan ID.
7. Saat koneksi pulih, lakukan refresh data HTTP untuk menyelaraskan state.

## 8. LAN configuration

Server development harus bind ke semua interface LAN, bukan hanya loopback.

- Jalankan Laravel dengan host `0.0.0.0`.
- Jalankan Reverb dengan host bind `0.0.0.0`.
- `APP_URL` menggunakan IP LAN laptop dan port Laravel.
- `REVERB_HOST` yang dipakai browser harus IP LAN laptop, bukan `127.0.0.1` atau `localhost`.
- `REVERB_SERVER_HOST` adalah alamat bind server, umumnya `0.0.0.0`.
- Pastikan `VITE_REVERB_HOST`, port, scheme, dan key sesuai.
- Izinkan port Laravel dan Reverb di firewall hanya untuk jaringan lokal yang diperlukan.
- HP membuka `http://IP-LAPTOP:PORT`, bukan `http://127.0.0.1`.
- Jangan expose port ke internet.

HTTP pada IP LAN bukan secure context untuk beberapa browser API, termasuk browser notification. Karena itu notifikasi browser hanya best-effort; indikator dalam aplikasi tetap wajib.

## 9. Batas keamanan

- Private channel wajib.
- Seluruh endpoint conversation/messages harus memeriksa membership.
- Jangan percaya ID pengirim dari request.
- Jangan expose email/nomor lengkap pengguna lain jika tidak diperlukan.
- Escape teks pesan.
- Rate limit login dan endpoint pengiriman pesan secara wajar.
- Gunakan CSRF dan session protection bawaan Laravel.
