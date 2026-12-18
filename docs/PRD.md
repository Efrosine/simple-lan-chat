# Product Requirements Document — Simple Chat LAN

## 1. Ringkasan

Simple Chat LAN adalah aplikasi web chat dua arah sederhana untuk mendemonstrasikan komunikasi realtime menggunakan Laravel Reverb. Aplikasi dijalankan dari laptop dan diakses oleh laptop serta HP pada jaringan Wi-Fi/LAN yang sama.

## 2. Tujuan

- Membuktikan dua client dapat bertukar pesan secara realtime.
- Menunjukkan penggunaan WebSocket melalui Laravel Reverb.
- Menunjukkan autentikasi, relasi user-conversation-message, dan otorisasi private channel.
- Menyediakan demo yang mudah dijalankan dan dijelaskan untuk tugas kuliah.

## 3. Pengguna dan skenario

Terdapat dua atau lebih akun pengguna. Setiap akun mempunyai nama, email, password, dan nomor unik 16 digit.

Contoh demo:
- Client 1 login di browser laptop dengan akun A.
- Client 2 login di browser HP dengan akun B.
- A memasukkan nomor B dan mengirim pesan pertama.
- Room otomatis muncul di daftar chat A dan B.
- B membalas dan pesan tampil pada kedua client tanpa refresh.

## 4. Fitur wajib

### 4.1 Registrasi dan login
- Pengguna dapat registrasi dengan nama, email, password, konfirmasi password, dan nomor 16 digit.
- Email wajib valid dan unik.
- Nomor harus tepat 16 karakter numerik dan unik.
- Password disimpan dalam bentuk hash.
- Pengguna dapat login dan logout.
- Halaman chat hanya dapat diakses setelah login.

### 4.2 Daftar percakapan
- Menampilkan semua conversation milik pengguna yang sedang login.
- Menampilkan nama dan nomor lawan bicara.
- Menampilkan pesan terakhir dan waktu pesan terakhir.
- Urutkan berdasarkan pesan terakhir, terbaru di atas.
- Daftar room diperbarui realtime saat conversation baru dibuat untuk pengguna tersebut.
- Pengguna tidak boleh melihat room yang bukan miliknya.

### 4.3 Memulai chat
- Terdapat tombol `+` untuk membuka form nomor tujuan.
- Pengguna memasukkan nomor 16 digit.
- Sistem mencari pengguna berdasarkan nomor.
- Nomor sendiri tidak boleh menjadi tujuan.
- Jika nomor tidak terdaftar, tampilkan pesan yang jelas.
- Jika conversation dengan pengguna tersebut sudah ada, buka conversation yang sama.
- Jika belum ada, tampilkan composer/halaman percakapan sementara tanpa menyimpan conversation.
- Conversation dan membership dibuat ketika pesan pertama berhasil disimpan.
- Jika pengguna membatalkan sebelum mengirim pesan, tidak ada conversation yang tersimpan.

### 4.4 Mengirim dan menerima pesan
- Pesan berupa teks biasa.
- Pesan tidak boleh kosong setelah trim.
- Pesan disimpan ke database.
- Identitas pengirim diambil dari session/authenticated user.
- Setelah tersimpan, event realtime dikirim.
- Pesan baru tampil pada pengirim dan penerima tanpa refresh selama keduanya terhubung.
- Riwayat pesan dimuat dari database saat conversation dibuka.
- Pesan ditampilkan berurutan dari lama ke baru.
- Pesan pengguna sendiri dan pesan lawan dibedakan secara visual.

### 4.5 Notifikasi sederhana
- Tampilkan badge jumlah pesan baru atau indikator conversation baru saat event diterima.
- Browser Notification API boleh digunakan ketika izin tersedia dan halaman tidak sedang aktif.
- Fitur inti tidak boleh bergantung pada izin notifikasi browser.
- Push notification saat browser tertutup tidak termasuk scope.

## 5. Aturan bisnis

1. Setiap user memiliki nomor unik tepat 16 digit.
2. Conversation direct hanya memiliki dua anggota.
3. Satu pasangan user hanya boleh mempunyai satu conversation direct.
4. Membuka form chat atau mencari nomor tidak membuat conversation.
5. Conversation dibuat saat pesan pertama berhasil dikirim.
6. Conversation dibuat bersama dua membership dan pesan pertama dalam satu database transaction.
7. Penerima otomatis menjadi anggota conversation dan room muncul di daftar chat miliknya.
8. Hanya anggota conversation yang dapat membaca pesan atau mengirim pesan.
9. Conversation baru harus muncul realtime bagi kedua anggota yang sedang online.
10. Pesan tersimpan tetap tersedia setelah user refresh atau login kembali.

## 6. Halaman minimum

- `/register`: registrasi.
- `/login`: login.
- `/chat`: daftar conversation dan area chat.
- Modal/slide-over `+`: input nomor tujuan.
- Panel conversation: riwayat pesan dan composer.
- `/logout`: logout melalui POST.

Tidak perlu halaman profil terpisah. Nama dan nomor dapat ditampilkan di header/menu sederhana.

## 7. Acceptance criteria

### AC-01 Registrasi
- [ ] User dapat mendaftar dengan data valid.
- [ ] Email duplikat ditolak.
- [ ] Nomor kurang/lebih dari 16 digit ditolak.
- [ ] Nomor duplikat ditolak.
- [ ] Password tersimpan sebagai hash.

### AC-02 Login
- [ ] User dapat login dengan kredensial valid.
- [ ] Kredensial salah ditolak.
- [ ] User yang belum login tidak dapat mengakses `/chat`.

### AC-03 Memulai conversation
- [ ] User dapat mencari nomor terdaftar.
- [ ] Nomor sendiri ditolak.
- [ ] Nomor tidak terdaftar menampilkan error.
- [ ] Membuka calon chat tidak membuat row conversation.
- [ ] Mengirim pesan pertama membuat satu conversation, dua membership, dan satu message.
- [ ] Penerima melihat conversation baru tanpa refresh.

### AC-04 Pesan realtime
- [ ] Pesan tersimpan di MySQL.
- [ ] Pesan muncul di pengirim tanpa refresh.
- [ ] Pesan muncul di penerima tanpa refresh.
- [ ] Refresh halaman tetap menampilkan riwayat.
- [ ] Pesan kosong ditolak.
- [ ] Pesan duplikat akibat event diterima ulang tidak ditampilkan dua kali.

### AC-05 Privasi dan otorisasi
- [ ] User tidak dapat membuka conversation yang bukan anggotanya.
- [ ] User tidak dapat mengirim pesan ke conversation yang bukan anggotanya.
- [ ] Private channel menolak user non-member.
- [ ] Event tidak menggunakan public channel.

### AC-06 Demo LAN
- [ ] Laravel dapat diakses melalui IP LAN laptop.
- [ ] Reverb dapat menerima koneksi WebSocket dari HP.
- [ ] Laptop dan HP berada di jaringan yang sama.
- [ ] Chat dua arah berjalan tanpa refresh.

## 8. Di luar scope

- Group chat.
- Upload gambar, video, dokumen, atau audio.
- Voice/video call.
- End-to-end encryption.
- Edit/hapus pesan.
- Typing indicator.
- Online/offline presence.
- Read receipt kompleks.
- Contact book.
- Search seluruh riwayat pesan.
- Push notification ketika browser tertutup.
- Deployment internet/public production.
- Multi-device synchronization tingkat lanjut.
