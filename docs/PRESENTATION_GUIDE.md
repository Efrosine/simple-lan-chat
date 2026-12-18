# Bahan Presentasi — Simple Chat LAN

> Catatan pegangan saat presentasi. Bukan naskah yang harus dibaca kata per kata. Ambil poinnya, jelaskan dengan bahasa sendiri, lalu tunjukkan demonya.

## 1. Pembuka: apa yang dibuat?

**Simple Chat LAN** adalah aplikasi web chat 1-on-1. Server dijalankan dari laptop, lalu dua pengguna membuka aplikasi lewat browser laptop/HP yang berada di Wi-Fi/LAN yang sama.

Yang ingin dibuktikan:
- Dua client bisa bertukar pesan.
- Pesan baru bisa muncul tanpa refresh halaman.
- Data pesan tetap tersimpan walaupun browser di-refresh.
- Akses percakapan dibatasi hanya untuk anggotanya.

**Kalimat kunci:** "Ini bukan sekadar tampilan chat. Di belakangnya ada komunikasi jaringan, server aplikasi, database, dan koneksi realtime."

## 2. Hubungkan dengan materi Socket di kelas

Di materi Socket, socket dijelaskan sebagai **endpoint komunikasi di jaringan**. Komunikasi melibatkan client dan server, alamat IP, port, serta protokol seperti TCP/UDP.

Analogi yang bisa dipakai:
- **IP address** = alamat gedung/rumah, menunjukkan perangkat tujuan.
- **Port** = nomor pintu/ruangan layanan pada perangkat itu.
- **Protocol** = aturan komunikasi yang disepakati.
- **Socket endpoint** = titik komunikasi yang dikenali melalui alamat dan port.

Contoh pada aplikasi ini (port mengikuti konfigurasi demo):
- HTTP Laravel: laptop server pada port **8000**.
- WebSocket Reverb: laptop server pada port **8080**.
- MySQL: database pada port **3306**, umumnya hanya diakses proses server di laptop.

**Penting untuk menjelaskan dengan tepat:**
- Konsep socket dari materi kuliah menjadi dasar komunikasi jaringan aplikasi.
- Implementasi realtime project ini menggunakan **WebSocket**, bukan membuat raw TCP socket sendiri dengan fungsi `socket()`, `bind()`, `listen()`, dan `accept()`.
- WebSocket berjalan di atas TCP. TCP membantu menyediakan pengiriman data yang andal dan berurutan.
- Browser menggunakan Laravel Echo untuk berkomunikasi dengan server Reverb melalui WebSocket.
- HTTP tetap digunakan untuk request biasa seperti login, mengambil riwayat, dan mengirim pesan ke backend.

Materi socket yang relevan: definisi socket (halaman 2), client-server/IP/port (halaman 4), TCP dan UDP (halaman 5–7), analogi IP dan port (halaman 8), serta alur socket chat (halaman 9).

## 3. Gambaran arsitektur

**Yang perlu ditunjuk di diagram:**
1. Browser laptop dan HP adalah client.
2. Keduanya mengirim HTTP request ke Laravel.
3. Laravel memproses autentikasi dan aturan bisnis, lalu membaca/menulis MySQL.
4. Laravel mengirim event realtime melalui Reverb.
5. Echo di browser menerima event dari private WebSocket channel dan memperbarui tampilan.

```mermaid
flowchart LR
    A["Browser Laptop<br/>Client A"] -->|HTTP| L["Laravel 13<br/>Aplikasi Server"]
    B["Browser HP<br/>Client B"] -->|HTTP| L
    L <--> DB[("MySQL<br/>Users, Conversations,<br/>Members, Messages")]
    L -->|Broadcast event| R["Laravel Reverb<br/>WebSocket Server"]
    R -->|Private WebSocket| A
    R -->|Private WebSocket| B
    A -.->|Laravel Echo| R
    B -.->|Laravel Echo| R
```

**Kalimat penjelasan:** "Laravel menangani proses dan data. Reverb menangani penyebaran event realtime. Browser menerima event melalui Echo. Jadi database tetap menjadi tempat penyimpanan, sedangkan WebSocket membuat perubahan bisa diketahui client dengan cepat."

## 4. Peran teknologi

| Teknologi | Peran saat menjelaskan |
|---|---|
| Laravel 13 | Backend: route, validasi, session, otorisasi, dan proses bisnis |
| MySQL | Penyimpanan akun, percakapan, anggota, dan pesan |
| Laravel Reverb | Server WebSocket untuk broadcast event |
| Laravel Echo | Client-side listener untuk subscribe dan menerima event |
| Blade | Struktur halaman HTML dari Laravel |
| Alpine.js | Interaksi UI chat tanpa menambah framework SPA |
| Tailwind CSS | Styling dan layout responsif |

Tidak perlu membahas semua library secara mendalam. Fokus pada hubungan Laravel, MySQL, Reverb, dan Echo.

## 5. IP address, port, dan koneksi LAN

Saat demo:
- Laptop bertindak sebagai **server** sekaligus bisa menjadi salah satu client melalui browser.
- HP menjadi client lain.
- Keduanya harus terhubung ke jaringan Wi-Fi/LAN yang sama.
- HP membuka alamat IP LAN laptop, misalnya `http://192.168.1.20:8000` (alamat ini hanya contoh).

```mermaid
flowchart TB
    subgraph LAN["Satu jaringan Wi-Fi / LAN"]
        HP["HP<br/>Browser Client B"]
        LAP["Laptop Server"]
        PC["Browser Laptop<br/>Client A"]
        HP -->|"HTTP :8000<br/>WebSocket :8080"| LAP
        PC -->|"HTTP :8000<br/>WebSocket :8080"| LAP
        LAP --> MYSQL[("MySQL :3306")]
    end
```

**Hal yang perlu ditekankan:**
- `localhost` atau `127.0.0.1` di HP menunjuk ke HP itu sendiri, bukan laptop server.
- Server Laravel dan Reverb harus menerima koneksi dari interface jaringan LAN.
- `0.0.0.0` adalah alamat bind server, bukan alamat yang diketik pada browser.
- Firewall hanya dibuka untuk port demo pada jaringan lokal. Aplikasi tidak perlu diekspos ke internet.

## 6. Alur pengguna: registrasi dan login

**Poin bicara:**
- Pengguna membuat akun dengan nama, email, password, dan nomor telepon.
- Email harus unik.
- Nomor telepon disimpan sebagai string dan harus tepat 16 digit serta unik.
- Password disimpan dalam bentuk hash, bukan teks asli.
- Setelah login, Laravel menyimpan status autentikasi melalui session.
- Halaman chat hanya bisa dibuka oleh pengguna yang sudah login.

```mermaid
flowchart TD
    A["Buka aplikasi"] --> B{"Sudah punya akun?"}
    B -->|Belum| C["Registrasi"]
    C --> D["Validasi data<br/>email & nomor unik<br/>nomor tepat 16 digit"]
    D --> E["Hash password<br/>Simpan user ke MySQL"]
    B -->|Sudah| F["Login"]
    E --> F
    F --> G{"Kredensial valid?"}
    G -->|Tidak| F
    G -->|Ya| H["Session terautentikasi"]
    H --> I["Masuk halaman chat"]
```

**Kalimat kunci:** "Identitas pengguna berasal dari session login. Client tidak boleh menentukan sendiri siapa pengirim pesan."

## 7. Bagaimana conversation dibuat?

Ini salah satu aturan bisnis utama project.

- Pengguna A memasukkan nomor telepon B.
- Sistem melakukan lookup untuk memastikan nomor terdaftar.
- Lookup hanya mencari pengguna. **Belum membuat conversation di database.**
- Jika A membatalkan, tidak ada room baru yang tersimpan.
- Conversation dibuat ketika pesan pertama berhasil dikirim.
- Jika pasangan A-B sudah punya conversation, sistem memakai conversation yang sama.

**Kenapa dibuat seperti ini?** Supaya pencarian nomor atau membuka calon chat tidak meninggalkan room kosong.

```mermaid
flowchart TD
    A["A memasukkan nomor B"] --> B["Laravel lookup user"]
    B --> C{"Nomor valid,<br/>terdaftar, bukan nomor sendiri?"}
    C -->|Tidak| D["Tampilkan pesan error"]
    C -->|Ya| E["Tampilkan calon chat<br/>belum ada row conversation"]
    E --> F{"Pesan pertama dikirim?"}
    F -->|Tidak| G["Tidak ada conversation tersimpan"]
    F -->|Ya| H["Proses start conversation"]
    H --> I{"Conversation A-B<br/>sudah ada?"}
    I -->|Ya| J["Gunakan conversation yang ada"]
    I -->|Tidak| K["Buat conversation<br/>dan 2 membership"]
    J --> L["Simpan pesan"]
    K --> L
```

## 8. Struktur database

Empat bagian utama:

| Tabel | Isi / fungsi |
|---|---|
| `users` | Data akun dan identitas pengguna |
| `conversations` | Satu ruang percakapan direct antara dua pengguna |
| `conversation_members` | Menghubungkan user dengan conversation |
| `messages` | Isi pesan, conversation pemiliknya, dan pengirim |

Relasi sederhananya:

```mermaid
erDiagram
    USERS ||--o{ CONVERSATION_MEMBERS : joins
    CONVERSATIONS ||--o{ CONVERSATION_MEMBERS : has
    CONVERSATIONS ||--o{ MESSAGES : contains
    USERS ||--o{ MESSAGES : sends

    USERS {
        bigint id PK
        string name
        string email UK
        string phone_number UK
        string password
    }
    CONVERSATIONS {
        bigint id PK
        bigint user_low_id FK
        bigint user_high_id FK
    }
    CONVERSATION_MEMBERS {
        bigint id PK
        bigint conversation_id FK
        bigint user_id FK
    }
    MESSAGES {
        bigint id PK
        bigint conversation_id FK
        bigint sender_id FK
        text body
    }
```

**Yang perlu dijelaskan:**
- Satu conversation direct mempunyai dua anggota.
- Pasangan user dinormalisasi menjadi `user_low_id` dan `user_high_id`.
- Unique constraint pada pasangan tersebut mencegah conversation ganda untuk pasangan yang sama.
- Membership menentukan siapa anggota room.
- Pesan terhubung ke conversation dan user pengirim.
- Riwayat pesan diambil dari database saat chat dibuka atau halaman disegarkan.

## 9. Alur pengiriman pesan pertama

Ini alur inti yang bagus untuk dijelaskan perlahan.

1. A mengirim nomor tujuan dan isi pesan melalui HTTP.
2. Laravel memvalidasi nomor tujuan dan isi pesan.
3. Laravel memulai database transaction.
4. Sistem mencari atau membuat conversation.
5. Jika baru, sistem membuat dua membership.
6. Pesan pertama disimpan dengan pengirim dari authenticated user.
7. Transaction di-commit.
8. Setelah berhasil commit, Laravel mengirim event realtime.

```mermaid
sequenceDiagram
    participant A as Browser A
    participant L as Laravel
    participant DB as MySQL
    participant R as Reverb
    participant B as Browser B

    A->>L: POST pesan pertama
    L->>L: Validasi input & target
    L->>DB: BEGIN TRANSACTION
    L->>DB: Cari / buat conversation
    L->>DB: Buat 2 membership jika baru
    L->>DB: Simpan pesan pertama
    L->>DB: COMMIT
    L->>R: ConversationCreated
    R-->>B: Private user channel
    R-->>A: Private user channel
    L->>R: MessageSent
    R-->>A: Private conversation channel
    R-->>B: Private conversation channel
    L-->>A: HTTP response
```

**Poin penting:** conversation, dua membership, dan pesan pertama dibuat dalam satu transaction. Kalau proses penyimpanan gagal, perubahan tersebut dibatalkan bersama-sama. Event realtime dikirim setelah data berhasil commit.

## 10. Alur pesan berikutnya

Kalau conversation sudah ada, prosesnya lebih singkat:
1. Client mengirim pesan ke endpoint conversation.
2. Laravel memastikan user adalah anggota conversation.
3. Laravel menyimpan pesan ke MySQL.
4. Transaction berhasil commit.
5. Laravel broadcast event `MessageSent`.
6. Kedua browser menerima event dan memperbarui tampilan.

```mermaid
sequenceDiagram
    participant A as Browser A
    participant L as Laravel
    participant DB as MySQL
    participant R as Reverb
    participant B as Browser B

    A->>L: POST message
    L->>L: Cek membership
    L->>DB: Simpan message
    L->>DB: COMMIT
    L->>R: Broadcast MessageSent
    R-->>A: Event pesan baru
    R-->>B: Event pesan baru
    A->>A: Update UI
    B->>B: Update UI
```

## 11. Bagaimana realtime bekerja?

**Bedakan dua jalur komunikasi:**

| HTTP | WebSocket |
|---|---|
| Request lalu response | Koneksi tetap terbuka |
| Dipakai untuk login, lookup, initial fetch, dan menyimpan pesan | Dipakai untuk menerima event realtime |
| Browser meminta data ke Laravel | Server dapat mengirim event ke browser yang subscribe |

Komponen realtime:
- **Reverb** menjalankan server WebSocket.
- **Echo** di browser membuat koneksi dan subscribe ke channel.
- **Event** memberi tahu client bahwa ada perubahan.
- UI memperbarui daftar conversation atau daftar pesan ketika event diterima.

Dua event utama:
- `ConversationCreated`: dikirim ke private user channel agar conversation baru muncul pada daftar chat kedua anggota.
- `MessageSent`: dikirim ke private conversation channel agar pesan baru tampil pada anggota conversation.

**Kalimat kunci:** "HTTP tetap dipakai untuk mengambil dan menyimpan data. WebSocket dipakai agar client tidak perlu terus-menerus refresh atau meminta data baru untuk mengetahui ada pesan masuk."

## 12. Kenapa private channel?

Isi pesan tidak boleh disebarkan melalui public channel.

- `users.{id}`: hanya pemilik user ID tersebut yang boleh subscribe.
- `conversations.{conversationId}`: hanya anggota conversation yang boleh subscribe.
- Laravel memeriksa hak akses saat browser meminta otorisasi channel.
- Mengganti ID conversation di browser tidak otomatis memberi akses.
- Endpoint membaca riwayat dan mengirim pesan juga memeriksa membership.

```mermaid
flowchart TD
    A["Browser meminta akses channel"] --> B["Laravel memeriksa session user"]
    B --> C{"Channel user sendiri<br/>atau anggota conversation?"}
    C -->|Ya| D["Akses private channel diberikan"]
    C -->|Tidak| E["Akses ditolak"]
    D --> F["Echo menerima event yang diizinkan"]
```

**Tambahkan:** identitas pengirim diambil dari user yang sedang login, bukan dari `sender_id` yang dikirim browser. Isi pesan ditampilkan sebagai teks, bukan HTML mentah.

## 13. Kalau koneksi realtime putus?

Realtime bukan tempat penyimpanan utama.

- Pesan yang berhasil disimpan tetap ada di MySQL.
- Ketika halaman dibuka, browser mengambil daftar conversation dan riwayat melalui HTTP.
- Jika WebSocket reconnect, aplikasi melakukan refresh state melalui HTTP.
- Event yang diterima lebih dari sekali tidak boleh membuat pesan/room ganda; client melakukan deduplikasi berdasarkan ID.

**Kalimat kunci:** "Kalau WebSocket terputus, realtime terganggu, tetapi data yang sudah tersimpan tidak hilang. Database tetap menjadi sumber kebenaran."

## 14. Urutan demo yang disarankan

Siapkan dua akun berbeda sebelum presentasi.

1. Tunjukkan aplikasi di browser laptop dan HP.
2. Pastikan keduanya terhubung ke Wi-Fi/LAN yang sama.
3. Login akun A di laptop dan akun B di HP.
4. Tunjukkan indikator koneksi **Online** di kedua browser.
5. Dari A, cari nomor telepon B.
6. Jelaskan bahwa lookup belum membuat conversation.
7. Kirim pesan pertama dari A.
8. Tunjukkan conversation dan pesan muncul di kedua perangkat tanpa refresh.
9. Balas dari B, lalu kirim lagi dari A.
10. Refresh salah satu browser dan tunjukkan riwayat tetap ada.
11. Jika waktu cukup, tunjukkan layout mobile dan desktop.

**Saat demo, jangan hanya bilang "pesannya realtime".** Tunjukkan bahwa pesan dari laptop muncul di HP dan pesan dari HP muncul di laptop tanpa refresh.

## 15. Pertanyaan yang mungkin ditanyakan

**1. Apa hubungan project ini dengan materi socket?**  
Socket adalah konsep endpoint komunikasi jaringan. Project memakai WebSocket sebagai mekanisme komunikasi realtime antara browser dan server Reverb.

**2. Apakah project ini menggunakan TCP atau UDP?**  
Koneksi WebSocket pada project ini berjalan di atas TCP, bukan UDP.

**3. Kenapa masih memakai HTTP kalau sudah ada WebSocket?**  
HTTP cocok untuk request-response seperti login, mengambil riwayat, lookup user, dan menyimpan pesan. WebSocket dipakai untuk mengirim event realtime ke client.

**4. Apakah Reverb menyimpan pesan?**  
Tidak. Pesan disimpan di MySQL. Reverb menyampaikan event bahwa ada pesan baru.

**5. Kenapa memakai private channel?**  
Agar event hanya diterima pengguna yang berhak. Channel conversation memeriksa membership.

**6. Kapan conversation dibuat?**  
Saat pesan pertama berhasil disimpan. Lookup nomor atau membuka calon chat tidak membuat conversation.

**7. Bagaimana mencegah conversation ganda?**  
Pasangan user dinormalisasi dan dilindungi unique constraint pada database.

**8. Apa yang terjadi kalau koneksi WebSocket terputus?**  
Client tidak menerima event realtime sementara waktu. Data yang sudah tersimpan tetap aman dan dapat diambil melalui HTTP. Setelah reconnect, aplikasi menyelaraskan state kembali.

**9. Kenapa tidak menggunakan raw socket seperti contoh socket chat di materi?**  
Karena aplikasi ini berbasis browser dan Laravel. WebSocket + Reverb menyediakan komunikasi dua arah yang sesuai untuk browser tanpa harus membangun protokol socket sendiri.

**10. Apakah aplikasi ini bisa diakses dari internet?**  
Fokus implementasinya adalah jaringan lokal. Server dan Reverb dijalankan pada laptop dan port dibatasi untuk jaringan LAN demo.

## 16. Penutup

Poin yang ingin ditinggalkan ke audiens:
- Socket dan alamat IP/port adalah dasar komunikasi jaringan.
- Project menggunakan HTTP untuk proses aplikasi dan WebSocket untuk realtime.
- Laravel menjadi pusat validasi, aturan bisnis, dan otorisasi.
- MySQL menyimpan data secara permanen.
- Reverb dan Echo membuat pesan dapat diterima tanpa refresh.
- Private channel menjaga event hanya diterima anggota yang berhak.

**Kalimat penutup:** "Dengan menggabungkan komunikasi HTTP, WebSocket, dan penyimpanan database, aplikasi ini memungkinkan dua pengguna pada jaringan lokal melakukan chat dua arah secara realtime, sementara akses percakapan tetap dikontrol oleh server."
