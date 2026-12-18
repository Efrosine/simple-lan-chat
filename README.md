# Simple Chat LAN

Aplikasi web chat **1-on-1** untuk demonstrasi komunikasi realtime melalui jaringan Wi-Fi/LAN lokal. Server dijalankan dari laptop, sementara pengguna dapat mengakses aplikasi melalui browser laptop atau HP yang berada pada jaringan yang sama.

## Fitur

- Registrasi, login, dan logout menggunakan Laravel session authentication.
- Identitas pengguna dengan email unik dan nomor telepon unik tepat 16 digit.
- Daftar percakapan direct beserta preview pesan terakhir.
- Pencarian pengguna berdasarkan nomor telepon.
- Percakapan baru dibuat saat pesan pertama berhasil dikirim, bukan saat nomor dicari.
- Pengiriman dan penerimaan pesan teks secara realtime tanpa refresh.
- Riwayat pesan tersimpan di database dan tetap tersedia setelah halaman dimuat ulang.
- UI responsif untuk desktop dan perangkat mobile.
- Private broadcasting channel dengan otorisasi berdasarkan kepemilikan conversation.

## Tech stack

| Area | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL |
| Realtime | Laravel Reverb, Laravel Echo |
| Frontend | Blade, Alpine.js |
| Styling / build | Tailwind CSS 4, Vite |
| Authentication | Laravel session |

## Persyaratan

- PHP 8.3 atau lebih baru beserta ekstensi yang dibutuhkan Laravel.
- Composer.
- Node.js dan npm.
- MySQL.
- Browser modern pada laptop dan HP.
- Untuk demo multi-device: laptop dan HP terhubung ke Wi-Fi/LAN yang sama.

## Instalasi lokal

1. Clone repository dan masuk ke direktori proyek:

   ```bash
   git clone https://github.com/Efrosine/simple-lan-chat.git
   cd simple-lan-chat
   ```

2. Install dependency:

   ```bash
   composer install
   npm ci
   ```

3. Buat file environment dan application key:

   **macOS/Linux**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   **Windows PowerShell**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Buat database MySQL, lalu sesuaikan konfigurasi database pada `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=simple_lan_chat
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_database_password
   ```

5. Pastikan konfigurasi broadcasting Reverb pada `.env` terisi. Gunakan nilai lokal untuk `REVERB_APP_ID`, `REVERB_APP_KEY`, dan `REVERB_APP_SECRET`. Jangan gunakan secret contoh untuk deployment atau membagikan file `.env`.

   Kemudian jalankan migration dan build frontend:

   ```bash
   php artisan config:clear
   php artisan migrate
   npm run build
   ```

## Menjalankan aplikasi

Jalankan setiap proses pada terminal terpisah dari root proyek.

**Terminal 1: Laravel HTTP server**

```bash
php artisan serve
```

**Terminal 2: Laravel Reverb**

```bash
php artisan reverb:start
```

Buka alamat yang ditampilkan Laravel, biasanya `http://127.0.0.1:8000`. Untuk demonstrasi laptop-ke-HP, ikuti konfigurasi LAN di bagian berikut.

## Demo melalui Wi-Fi/LAN

Konfigurasi LAN membutuhkan IP IPv4 laptop yang menjalankan Laravel dan Reverb. Atur `APP_URL`, `REVERB_HOST`, serta variabel `VITE_REVERB_*` menggunakan IP tersebut. Server perlu bind ke `0.0.0.0`, sedangkan browser harus terhubung ke IP LAN laptop.

Setelah mengubah variabel `VITE_*`, jalankan ulang `npm run build` karena nilainya ditanam ke asset saat proses build.

Panduan lengkap mencakup pencarian IP, contoh environment, perintah server, firewall, checklist dua arah, dan troubleshooting:

**[Panduan konfigurasi dan demo LAN](docs/LAN_DEMO.md)**

Jangan membuka port aplikasi ke internet atau membuat port-forwarding router. Batasi akses firewall pada jaringan lokal yang digunakan.

## Pengujian

Jalankan seluruh feature dan unit test:

```bash
php artisan test
```

Periksa format kode PHP dan build frontend:

```bash
vendor/bin/pint --test
npm run build
```

## Dokumentasi proyek

- [Product Requirements Document](docs/PRD.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Data Model](docs/DATA_MODEL.md)
- [Realtime Flow](docs/REALTIME_FLOW.md)
- [Execution Plan](docs/EXECUTION_PLAN.md)
- [Project State](docs/PROJECT_STATE.md)
- [LAN Demo Guide](docs/LAN_DEMO.md)

## Batasan scope

Proyek ini berfokus pada direct text chat untuk demo jaringan lokal. Group chat, upload file, edit/hapus pesan, typing indicator, online presence, read receipt kompleks, end-to-end encryption, dan push notification ketika browser tertutup tidak termasuk scope.
