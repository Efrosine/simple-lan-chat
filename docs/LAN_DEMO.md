# LAN Demo — Simple Chat LAN

Panduan ini menjalankan Laravel sebagai server di laptop dan mengakses aplikasi dari laptop/HP lain pada Wi-Fi/LAN yang sama. Ini konfigurasi development untuk demo lokal, bukan deployment internet.

## 1. Prasyarat jaringan

- Laptop server dan seluruh client terhubung ke Wi-Fi/LAN yang sama.
- Router/access point tidak mengaktifkan client/AP isolation.
- Catat alamat IPv4 laptop pada adapter yang terhubung ke Wi-Fi yang sama. Jangan gunakan alamat VPN, Docker, loopback, atau adapter virtual.

Cari IP laptop:

- Windows: jalankan `ipconfig`, cari IPv4 Address pada adapter Wi-Fi aktif.
- macOS: jalankan `ipconfig getifaddr en0` (gunakan interface Wi-Fi yang aktif jika bukan `en0`).
- Linux: jalankan `hostname -I` lalu pilih alamat pada jaringan Wi-Fi/LAN.

Contoh di bawah menggunakan `192.168.1.20`. Ganti nilai tersebut dengan IP laptop yang sebenarnya.

## 2. Konfigurasi environment

Pada laptop server, salin `.env.example` menjadi `.env` bila belum ada, lalu sesuaikan nilai berikut. Jangan commit `.env` dan jangan membagikan APP_KEY, REVERB_APP_SECRET, password database, atau credential lain.

```dotenv
APP_URL=http://192.168.1.20:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simple-lan-chat
DB_USERNAME=YOUR_DATABASE_USER
DB_PASSWORD=YOUR_DATABASE_PASSWORD

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=my-app-id
REVERB_APP_KEY=my-app-key
REVERB_APP_SECRET=REPLACE_WITH_A_LOCAL_SECRET

REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
REVERB_HOST=192.168.1.20
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Gunakan nilai `REVERB_APP_ID`, `REVERB_APP_KEY`, dan `REVERB_APP_SECRET` yang sama untuk konfigurasi server dan client. Secret hanya berada di environment server dan tidak boleh diberi prefix `VITE_`.

**Penting:** variabel `VITE_*` di-embed ke JavaScript saat build. Set IP terlebih dahulu, lalu jalankan:

```bash
php artisan config:clear
npm ci
npm run build
```

Jika IP laptop berubah, perbarui `APP_URL`, `REVERB_HOST`, dan `VITE_REVERB_HOST`, lalu ulangi `npm run build`. Tutup dan buka kembali browser client agar asset baru dimuat. Jangan jalankan `npm run dev` untuk demo multi-device; gunakan hasil production build.

## 3. Jalankan server

Pastikan MySQL aktif dan migration sudah diterapkan:

```bash
php artisan migrate --force
```

Jalankan dua proses pada dua terminal terpisah dari root repository.

Terminal 1, HTTP Laravel:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Terminal 2, WebSocket Reverb:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Biarkan kedua terminal tetap berjalan. `0.0.0.0` adalah alamat bind server, bukan alamat yang dimasukkan ke browser.

## 4. Firewall lokal

Izinkan koneksi TCP masuk hanya pada profil jaringan Private dan hanya untuk port yang diperlukan:

- TCP 8000 untuk HTTP Laravel.
- TCP 8080 untuk WebSocket Reverb.

Contoh Windows PowerShell (Run as Administrator):

```powershell
New-NetFirewallRule -DisplayName "Simple Chat Laravel LAN" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
New-NetFirewallRule -DisplayName "Simple Chat Reverb LAN" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow -Profile Private
```

Pada Linux dengan UFW, batasi sumber ke subnet LAN yang benar. Contoh berikut hanya ilustrasi; ganti `192.168.1.0/24` sesuai jaringan:

```bash
sudo ufw allow from 192.168.1.0/24 to any port 8000 proto tcp
sudo ufw allow from 192.168.1.0/24 to any port 8080 proto tcp
```

Jangan membuat port-forwarding router, jangan membuka port ke profil Public, dan jangan expose aplikasi atau Reverb ke internet. Hapus rule firewall demo setelah selesai bila tidak lagi diperlukan.

## 5. Akses dari client

Pada browser laptop lain dan HP yang berada di jaringan yang sama, buka:

```text
http://192.168.1.20:8000
```

Ganti IP contoh dengan IPv4 laptop server. Jangan gunakan `localhost` atau `127.0.0.1` pada HP: alamat tersebut menunjuk ke HP itu sendiri.

## 6. Checklist demo end-to-end

1. Siapkan dua akun berbeda, masing-masing dengan nomor 16 digit unik.
2. Login akun A pada browser laptop.
3. Login akun B pada browser HP.
4. Pastikan indikator koneksi realtime di kedua client berubah menjadi **Online**.
5. Dari A, mulai chat ke nomor B dan kirim pesan pertama.
6. Pastikan conversation dan pesan pertama muncul pada kedua client tanpa refresh.
7. Kirim balasan dari B, lalu kirim pesan berikutnya dari A. Keduanya harus muncul tanpa refresh.
8. Refresh kedua browser dan pastikan riwayat tetap tersedia dari database.
9. Putuskan lalu pulihkan koneksi Wi-Fi salah satu client. Setelah WebSocket tersambung kembali, pastikan status menjadi **Online** dan state diselaraskan melalui HTTP.
10. Ulangi pada viewport HP untuk memastikan daftar conversation dan panel chat dapat digunakan.

Catat IP, browser, dan hasil checklist untuk laporan demo. Jangan mencatat nilai secret.

## 7. Troubleshooting

### Status terus "Reconnecting" / "Connecting"

- Pastikan `REVERB_HOST` dan `VITE_REVERB_HOST` berisi IPv4 laptop, bukan `127.0.0.1`, `localhost`, atau `0.0.0.0`.
- Pastikan `REVERB_SERVER_HOST=0.0.0.0` dan proses `reverb:start` masih berjalan pada port yang benar.
- Pastikan firewall mengizinkan TCP 8080 dari subnet LAN.
- Jalankan ulang `npm run build` setelah mengubah nilai `VITE_REVERB_*`; Vite tidak membaca ulang nilai tersebut dari browser.
- Tutup tab lama dan buka kembali alamat IP laptop. Periksa console browser dan tab Network → WS untuk kegagalan koneksi.
- Pastikan router tidak mengisolasi perangkat Wi-Fi satu sama lain.

### Pesan dari HP masuk ke laptop, tetapi pesan dari laptop baru terlihat di HP setelah refresh

Pengiriman HTTP dapat tetap berhasil saat WebSocket HP gagal tersambung. Pola satu arah seperti ini biasanya berarti client yang tidak menerima pesan belum memiliki koneksi WebSocket aktif. Periksa status koneksi HP dan konfigurasi `VITE_REVERB_HOST` terlebih dahulu. Refresh hanya mengambil ulang pesan dari database, bukan memperbaiki koneksi WebSocket.

### Halaman bisa dibuka tetapi chat/API gagal

- Pastikan HP mengakses `http://IP-LAPTOP:8000` dan session login masih aktif.
- Pastikan `APP_URL` menggunakan IP dan port HTTP yang sama.
- Pastikan MySQL aktif dan proses Laravel tidak menampilkan error.
- Periksa apakah client dan server benar-benar berada pada jaringan yang sama.

HTTP LAN bukan secure context untuk sebagian Browser API. Browser notification bersifat opsional; indikator dalam aplikasi tetap menjadi mekanisme utama.
