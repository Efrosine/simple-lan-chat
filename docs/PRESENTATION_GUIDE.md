# Bahan Presentasi — Jaringan dan Realtime pada Simple Chat LAN

> Pegangan untuk menjelaskan dan menggambar ulang diagram. Fokus utama: konsep jaringan, TCP/UDP, WebSocket, dan bagaimana semuanya dipakai dalam aplikasi. Bagian fitur aplikasi dibuat singkat sebagai konteks.

## Alur besar presentasi

1. Dasar komunikasi jaringan: IP, port, socket, client-server.
2. Transport layer: TCP dan UDP.
3. WebSocket: hubungannya dengan TCP dan bedanya dengan raw TCP.
4. Penerapan pada Simple Chat LAN: topologi, IP, port, dan aliran data.
5. Alur realtime: HTTP, Reverb, Echo, dan private channel.
6. Sedikit konteks aplikasi: database, conversation, dan demo.

---

# BAGIAN A — MATERI DASAR JARINGAN

## 1. Apa itu komunikasi jaringan?

Komunikasi jaringan adalah proses dua perangkat atau lebih bertukar data melalui media jaringan dengan aturan/protokol tertentu.

Contoh sederhana di project:
- Laptop menjalankan server aplikasi.
- HP membuka aplikasi dari browser.
- Keduanya terhubung ke Wi-Fi/LAN yang sama.
- Browser HP mengirim request ke laptop dan menerima respons.

**Istilah yang perlu disebut:**
- **Client:** pihak yang meminta layanan. Dalam demo, browser laptop dan browser HP.
- **Server:** pihak yang menyediakan layanan. Dalam demo, laptop yang menjalankan Laravel dan Reverb.
- **IP address:** alamat perangkat di jaringan.
- **Port:** identitas layanan/proses pada sebuah perangkat.
- **Protocol:** aturan format dan pertukaran data.

Analogi:
- IP address seperti alamat gedung.
- Port seperti nomor ruangan atau loket layanan.
- Protokol seperti aturan komunikasi yang harus dipahami kedua pihak.

## 2. Apa itu socket?

Socket adalah endpoint komunikasi yang digunakan aplikasi untuk mengirim atau menerima data melalui jaringan. Dalam komunikasi berbasis IP, endpoint umumnya dikenali melalui kombinasi alamat IP, port, dan protokol transport.

Contoh konseptual:
- Laptop server: `192.168.1.20:8000` untuk HTTP.
- Laptop server: `192.168.1.20:8080` untuk WebSocket pada demo ini.

**Poin penjelasan:**
- IP menunjukkan perangkat tujuan.
- Port menunjukkan layanan yang dituju pada perangkat tersebut.
- Socket bukan sekadar port. Port adalah salah satu bagian dari identitas endpoint komunikasi.
- Aplikasi menggunakan socket melalui API/library atau protokol tingkat lebih tinggi. Programmer tidak selalu perlu mengelola socket mentah secara manual.

## 3. TCP dan UDP

TCP dan UDP adalah protokol transport. Keduanya membantu data dari aplikasi dikirim antar perangkat, tetapi memiliki cara kerja dan karakteristik berbeda.

| Aspek | TCP | UDP |
|---|---|---|
| Jenis komunikasi | Connection-oriented | Connectionless |
| Pembentukan koneksi | Ada proses koneksi (handshake) | Tidak membentuk koneksi seperti TCP |
| Keandalan | Mengatur retransmission untuk data yang hilang | Tidak menjamin pengiriman |
| Urutan data | Menyediakan aliran byte berurutan | Datagram dapat tiba tidak berurutan |
| Kontrol aliran/kongesti | Ada | Tidak disediakan oleh UDP itu sendiri |
| Overhead | Relatif lebih besar | Relatif lebih kecil |
| Contoh penggunaan | HTTP/HTTPS, WebSocket, transfer file | DNS (umumnya), voice/video real-time tertentu, game tertentu |

### TCP secara sederhana

TCP membangun koneksi terlebih dahulu. Setelah koneksi terbentuk, data dikirim sebagai aliran byte yang andal dan berurutan. Jika segmen data hilang, TCP dapat mengirim ulang.

**Kapan cocok?**
- Ketika data harus diterima dengan benar dan berurutan.
- Contoh: halaman web, transaksi, pesan chat, dan transfer file.

### UDP secara sederhana

UDP mengirim datagram tanpa membangun koneksi seperti TCP. UDP tidak menjamin datagram sampai, tidak menjamin urutannya, dan tidak melakukan retransmission secara otomatis.

**Kapan cocok?**
- Ketika latensi rendah lebih diprioritaskan dan aplikasi dapat menangani kehilangan data.
- Contoh: sebagian komunikasi suara/video real-time, game online, dan DNS.

**Jangan menyederhanakan secara keliru:** UDP bukan selalu lebih cepat dalam semua kondisi, dan TCP bukan selalu lambat. Pemilihan protokol tergantung kebutuhan aplikasi.

### Diagram ringkas TCP vs UDP

```mermaid
flowchart TB
    A["Aplikasi mengirim data"] --> B{"Pilih protokol transport"}
    B -->|TCP| C["Bangun koneksi"]
    C --> D["Kirim aliran byte"]
    D --> E["Urutan dan retransmission<br/>ditangani TCP"]
    B -->|UDP| F["Kirim datagram"]
    F --> G["Tidak ada jaminan delivery<br/>atau urutan dari UDP"]
```

**Kalimat kunci:** "TCP cocok ketika pesan harus sampai secara andal dan berurutan. UDP lebih sederhana dan tidak menjamin pengiriman, sehingga cocok untuk kebutuhan yang toleran terhadap kehilangan data."

## 4. Hubungan HTTP, TCP, dan WebSocket

Ini bagian penting agar tidak tertukar antar-layer.

- **TCP** adalah protokol transport yang menyediakan aliran data andal.
- **HTTP** adalah protokol aplikasi dengan pola request-response.
- **WebSocket** adalah protokol aplikasi untuk komunikasi dua arah melalui koneksi TCP yang tetap terbuka.
- Jadi TCP dan WebSocket bukan dua pilihan yang saling menggantikan. Keduanya berada pada lapisan yang berbeda.

Untuk koneksi WebSocket biasa:
1. Browser membuka koneksi TCP ke server.
2. Browser mengirim HTTP request untuk meminta upgrade koneksi.
3. Server menyetujui upgrade ke WebSocket.
4. Koneksi yang sama digunakan untuk bertukar frame WebSocket dua arah.
5. Koneksi tetap terbuka sampai ditutup atau terputus.

```mermaid
sequenceDiagram
    participant B as Browser
    participant S as Server WebSocket

    B->>S: Bangun koneksi TCP
    B->>S: HTTP Upgrade request
    S-->>B: HTTP 101 Switching Protocols
    Note over B,S: Koneksi berubah menjadi WebSocket
    B->>S: WebSocket frame
    S-->>B: WebSocket frame
    B->>S: WebSocket frame
    Note over B,S: Koneksi tetap terbuka untuk komunikasi dua arah
```

### Kenapa project ini memakai TCP, tetapi bukan raw TCP?

Jawaban yang tepat:

**Project ini menggunakan WebSocket yang berjalan di atas TCP, tetapi tidak mengimplementasikan raw TCP socket secara langsung.**

Bedanya:
- **Raw TCP:** programmer bekerja lebih dekat dengan koneksi TCP, misalnya membuat socket, bind ke alamat/port, listen, accept koneksi, lalu mengatur sendiri framing dan format pesan aplikasi.
- **WebSocket:** tetap memakai TCP sebagai transport, tetapi menyediakan protokol komunikasi tingkat aplikasi yang sudah memiliki mekanisme handshake, frame, dan komunikasi dua arah.
- **Laravel Reverb:** menangani server WebSocket.
- **Laravel Echo:** menangani koneksi dan subscription dari sisi browser.

Jadi, TCP tetap digunakan di bawahnya. Yang tidak dilakukan project adalah membuat server chat dengan raw TCP socket API sendiri.

**Kenapa memilih WebSocket?**
- Aplikasi berjalan di browser, dan WebSocket didukung langsung oleh browser modern.
- Koneksi dua arah dapat dipertahankan tanpa browser harus terus-menerus polling.
- Reverb dan Echo mengelola detail protokol, sehingga aplikasi bisa fokus pada autentikasi, pesan, dan aturan conversation.

**Kalimat untuk presentasi:** "Kami tetap menggunakan TCP sebagai transport karena WebSocket berjalan di atas TCP. Namun implementasinya bukan raw TCP, karena komunikasi realtime dikelola melalui protokol WebSocket menggunakan Laravel Reverb dan Laravel Echo."

---

# BAGIAN B — PENERAPAN JARINGAN PADA PROJECT

## 5. Topologi jaringan Simple Chat LAN

Pada demo, laptop menjadi server dan juga dapat membuka browser sebagai salah satu client. HP menjadi client kedua. Semua perangkat berada di jaringan Wi-Fi/LAN yang sama.

```mermaid
flowchart TB
    subgraph LAN["Wi-Fi / LAN yang sama"]
        HP["HP<br/>Browser Client B"]
        LAP["Laptop<br/>Laravel + Reverb"]
        PC["Browser Laptop<br/>Client A"]
        HP <-->|"HTTP :8000<br/>WebSocket :8080"| LAP
        PC <-->|"HTTP :8000<br/>WebSocket :8080"| LAP
        LAP <--> DB[("MySQL<br/>:3306")]
    end
```

**Yang dijelaskan:**
- Browser laptop dan browser HP adalah dua client yang berbeda.
- Laptop menjalankan Laravel sebagai web application server.
- Laptop juga menjalankan Reverb sebagai WebSocket server.
- MySQL menyimpan data aplikasi. Pada konfigurasi demo, MySQL biasanya diakses secara lokal oleh Laravel, bukan langsung dari HP.

## 6. IP address dan port yang dipakai

Contoh alamat di bawah hanya ilustrasi. Saat demo, gunakan IPv4 laptop yang sebenarnya.

| Komponen | Contoh | Fungsi |
|---|---|---|
| Laptop server | `192.168.1.20` | Alamat perangkat server pada LAN |
| Laravel HTTP | `192.168.1.20:8000` | Login, halaman, lookup, fetch, dan pengiriman pesan |
| Reverb WebSocket | `192.168.1.20:8080` | Koneksi realtime untuk broadcast event |
| MySQL | `127.0.0.1:3306` | Database yang diakses Laravel di laptop |

**Jelaskan perbedaan dua alamat host berikut:**
- `0.0.0.0` pada konfigurasi server berarti proses server bind/listen pada semua interface jaringan yang tersedia.
- `192.168.1.20` adalah contoh IP LAN laptop yang dipakai browser client untuk menghubungi server.
- `localhost` atau `127.0.0.1` dari HP menunjuk ke HP itu sendiri, bukan laptop.

### Aliran koneksi dari HP

```mermaid
flowchart LR
    A["HP Browser"] -->|"1. HTTP request<br/>192.168.1.20:8000"| B["Laravel"]
    A <-->|"2. WebSocket<br/>192.168.1.20:8080"| C["Reverb"]
    B <--> D[("MySQL")]
    B -->|"Broadcast event"| C
```

**Poin demo jaringan:**
- Laptop dan HP harus berada di jaringan yang sama.
- Router tidak boleh mengaktifkan client/AP isolation.
- Firewall laptop mengizinkan port HTTP 8000 dan WebSocket 8080 dari jaringan lokal.
- Tidak perlu port forwarding router atau membuka aplikasi ke internet.

## 7. Kenapa ada HTTP dan WebSocket sekaligus?

Keduanya punya tugas berbeda dan saling melengkapi.

| HTTP ke Laravel | WebSocket ke Reverb |
|---|---|
| Login dan logout | Menerima event realtime |
| Mengambil daftar conversation | Notifikasi conversation baru |
| Mengambil riwayat pesan | Menerima pesan baru |
| Lookup nomor pengguna | Memperbarui tampilan tanpa refresh |
| Mengirim pesan untuk disimpan | Menyebarkan informasi bahwa pesan sudah tersimpan |

**Urutan yang perlu dipahami:**
1. Browser meminta data awal melalui HTTP.
2. Browser membuka koneksi WebSocket dan subscribe channel yang diizinkan.
3. Saat user mengirim pesan, browser mengirim HTTP request ke Laravel.
4. Laravel memvalidasi dan menyimpan pesan ke MySQL.
5. Setelah transaksi database berhasil, Laravel broadcast event melalui Reverb.
6. Client yang subscribe menerima event melalui WebSocket dan memperbarui UI.

**Penting:** browser tidak mengirim isi pesan langsung ke browser penerima. Pesan masuk ke Laravel terlebih dahulu, disimpan ke database, baru event disebarkan.

## 8. Alur realtime pada Simple Chat LAN

```mermaid
sequenceDiagram
    participant A as Browser A
    participant L as Laravel
    participant DB as MySQL
    participant R as Reverb
    participant B as Browser B

    Note over A,B: Keduanya sudah login dan subscribe channel
    A->>L: HTTP POST pesan
    L->>L: Validasi dan cek membership
    L->>DB: Simpan pesan
    L->>DB: COMMIT
    L->>R: Broadcast MessageSent
    R-->>A: WebSocket event
    R-->>B: WebSocket event
    A->>A: Perbarui tampilan
    B->>B: Perbarui tampilan
```

**Jelaskan dengan urutan ini:**
- HTTP POST membawa pesan dari pengirim ke Laravel.
- Laravel memastikan pengirim berhak mengirim ke conversation tersebut.
- Database menyimpan pesan secara permanen.
- Setelah commit, event `MessageSent` dikirim.
- Reverb meneruskan event kepada client yang berhak.
- Echo menerima event dan UI menampilkan pesan tanpa refresh.

## 9. Reverb, Echo, dan private channel

| Komponen | Tugas |
|---|---|
| Laravel Reverb | Server WebSocket yang menerima koneksi dan menyebarkan event |
| Laravel Echo | Library browser untuk koneksi dan subscription channel |
| `ConversationCreated` | Memberi tahu user bahwa conversation baru tersedia |
| `MessageSent` | Memberi tahu anggota bahwa ada pesan baru |

Project menggunakan private channel:
- `users.{id}`: untuk event conversation baru, hanya pemilik akun yang boleh subscribe.
- `conversations.{conversationId}`: untuk event pesan, hanya anggota conversation yang boleh subscribe.

```mermaid
flowchart TD
    A["Browser meminta subscribe"] --> B["Laravel memeriksa session"]
    B --> C{"User pemilik channel<br/>atau anggota conversation?"}
    C -->|Ya| D["Otorisasi berhasil"]
    C -->|Tidak| E["Akses ditolak"]
    D --> F["Echo menerima event dari Reverb"]
```

**Kalimat kunci:** "Koneksi WebSocket saja tidak otomatis membuat pengguna boleh membaca semua pesan. Laravel tetap memeriksa identitas dan membership sebelum memberikan akses ke private channel."

## 10. Jika WebSocket terputus

- Pesan yang sudah tersimpan tetap ada di MySQL.
- Client dapat mengambil ulang data melalui HTTP.
- Ketika WebSocket tersambung kembali, aplikasi melakukan refresh state melalui HTTP.
- Event yang diterima dua kali dideduplikasi menggunakan ID pesan/conversation.

**Kalimat kunci:** "WebSocket adalah jalur pemberitahuan realtime, bukan tempat penyimpanan pesan. Database tetap menjadi sumber data utama."

---

# BAGIAN C — KONTEKS APLIKASI (SINGKAT)

## 11. Struktur data yang mendukung chat

Empat tabel utama:

| Tabel | Fungsi |
|---|---|
| `users` | Akun pengguna |
| `conversations` | Ruang chat antara dua pengguna |
| `conversation_members` | Daftar anggota conversation |
| `messages` | Pesan yang dikirim |

```mermaid
erDiagram
    USERS ||--o{ CONVERSATION_MEMBERS : joins
    CONVERSATIONS ||--o{ CONVERSATION_MEMBERS : has
    CONVERSATIONS ||--o{ MESSAGES : contains
    USERS ||--o{ MESSAGES : sends
```

Detail yang cukup disebut:
- Satu direct conversation mempunyai dua anggota.
- Satu pasangan pengguna hanya memiliki satu conversation.
- Pesan menyimpan ID conversation dan ID pengirim.
- Riwayat diambil dari MySQL melalui HTTP.

## 12. Kapan conversation dibuat?

- User mencari nomor tujuan melalui HTTP.
- Lookup hanya mencari user, belum menyimpan conversation.
- Conversation dibuat ketika pesan pertama berhasil dikirim.
- Conversation, dua membership, dan pesan pertama disimpan dalam satu database transaction.

Ini aturan bisnis untuk menghindari room kosong hanya karena user mencari nomor atau membuka calon chat.

## 13. Demo yang perlu ditunjukkan

1. Laptop dan HP terhubung ke Wi-Fi/LAN yang sama.
2. Login akun A pada browser laptop dan akun B pada browser HP.
3. Pastikan indikator koneksi realtime menunjukkan **Online**.
4. A mencari nomor B dan mengirim pesan pertama.
5. Tunjukkan conversation muncul di kedua perangkat.
6. Kirim balasan dari HP, lalu pesan berikutnya dari laptop.
7. Tunjukkan pesan muncul tanpa refresh.
8. Refresh browser dan tunjukkan riwayat tetap ada.

**Saat demo, fokuskan perhatian audiens pada dua hal:** kedua perangkat berkomunikasi melalui jaringan lokal, dan pesan dari satu perangkat muncul di perangkat lain tanpa refresh.

## 14. Pertanyaan yang mungkin ditanyakan

**1. Apa itu socket?**  
Endpoint komunikasi yang digunakan aplikasi untuk bertukar data melalui jaringan. Endpoint jaringan umumnya melibatkan IP address, port, dan protokol transport.

**2. Apa perbedaan TCP dan UDP?**  
TCP membangun koneksi dan menyediakan pengiriman data yang andal serta berurutan. UDP mengirim datagram tanpa jaminan delivery maupun urutan dari protokol UDP itu sendiri.

**3. Project ini menggunakan TCP atau UDP?**  
Koneksi WebSocket pada project ini berjalan di atas TCP.

**4. Kalau menggunakan TCP, kenapa bukan raw TCP?**  
Karena aplikasi menggunakan protokol WebSocket di atas TCP. Reverb dan Echo mengelola handshake, frame, dan komunikasi realtime. Project tidak membuat server TCP mentah dengan socket API sendiri.

**5. Apakah WebSocket menggantikan TCP?**  
Tidak. WebSocket adalah protokol aplikasi yang menggunakan TCP sebagai transport.

**6. Kenapa tidak menggunakan HTTP saja?**  
HTTP biasa memakai pola request-response. Untuk menerima pesan baru, browser harus meminta data lagi secara berkala. WebSocket memungkinkan server mengirim event melalui koneksi yang tetap terbuka.

**7. Kenapa tidak menggunakan UDP untuk chat?**  
Pesan chat perlu diterima dengan andal dan berurutan. TCP menyediakan karakteristik tersebut, sedangkan UDP tidak menjamin pengiriman atau urutan datagram.

**8. Apakah Reverb menyimpan pesan?**  
Tidak. Pesan disimpan di MySQL. Reverb menyebarkan event realtime setelah penyimpanan berhasil.

**9. Kenapa memakai private channel?**  
Agar event hanya diterima user yang memiliki hak akses. Laravel memeriksa session dan membership conversation.

**10. Apa yang terjadi jika WebSocket terputus?**  
Event realtime tidak diterima sementara waktu. Data tetap tersimpan di database dan dapat diambil ulang melalui HTTP setelah koneksi pulih.

## 15. Penutup

**Kalimat penutup:**

"Project ini menerapkan komunikasi jaringan client-server pada LAN. HTTP digunakan untuk request dan pengelolaan data, sedangkan WebSocket yang berjalan di atas TCP digunakan untuk komunikasi realtime dua arah. Laravel Reverb dan Echo mengelola koneksi realtime, sementara MySQL menyimpan pesan agar data tetap tersedia meskipun koneksi WebSocket terputus."
