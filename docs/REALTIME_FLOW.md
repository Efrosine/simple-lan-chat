# Realtime Flow — Laravel Reverb

## 1. Channel yang digunakan

### Private user channel
Nama konseptual: `users.{userId}`.

Fungsi: memberi tahu pengguna bahwa conversation baru tersedia. Hanya user pemilik ID tersebut yang boleh subscribe.

### Private conversation channel
Nama konseptual: `conversations.{conversationId}`.

Fungsi: mengirim pesan baru pada conversation. Otorisasi wajib memeriksa apakah authenticated user merupakan anggota conversation.

## 2. Event

### ConversationCreated
Dikirim ke private user channel masing-masing anggota setelah conversation, membership, dan pesan pertama berhasil commit.

Payload minimal:
- `conversation_id`
- `other_user`: `id`, `name`, `phone_number` (hanya informasi yang memang ditampilkan)
- `last_message`: `id`, `body`, `created_at`

Client:
- Tambahkan conversation ke daftar jika belum ada.
- Jika sudah ada, update metadata.
- Jangan membuat duplikat jika event diterima lebih dari sekali.

### MessageSent
Dikirim ke private conversation channel setelah pesan tersimpan.

Payload minimal:
- `id`
- `conversation_id`
- `sender_id`
- `sender_name`
- `body`
- `created_at`

Client:
- Tambahkan pesan jika ID belum ada.
- Update preview dan timestamp conversation.
- Update badge/unread indicator bila conversation bukan yang sedang dibuka.
- Scroll ke bawah hanya jika pengguna memang berada dekat bagian bawah atau sedang membuka chat tersebut.

## 3. Alur pesan pertama

```text
Client A                  Laravel + MySQL                 Client B
   |                            |                            |
   | POST start-chat            |                            |
   |--------------------------->|                            |
   |                            | validate target            |
   |                            | transaction                |
   |                            | create conversation        |
   |                            | create 2 memberships       |
   |                            | create first message       |
   |                            | commit                     |
   |                            |                            |
   |                            |-- ConversationCreated ---->|
   |<-- HTTP response -----------|                            |
   |                            |-- MessageSent ------------>|
   |                            |                            |
   | room appears               |                    room appears
   | message appears            |                    message appears
```

Pengirim sebaiknya mendapatkan message dari response HTTP dan/atau event. Karena keduanya mungkin tiba, client harus deduplicate berdasarkan message ID.

## 4. Alur pesan berikutnya

```text
Client A                  Laravel + MySQL                 Client B
   | POST message                |                            |
   |---------------------------->|                            |
   |                             | authorize membership       |
   |                             | save message               |
   |                             | commit                     |
   |                             |-- MessageSent ------------>|
   |<-- response ----------------|                            |
   |                             |                            |
   | update UI                   |                   update UI
```

## 5. Urutan implementasi

1. Pastikan konfigurasi Reverb berjalan.
2. Pastikan dua browser dapat subscribe private channel.
3. Pastikan authorization callback menolak user yang tidak berhak.
4. Buat event sederhana dan verifikasi broadcast.
5. Implementasikan `ConversationCreated`.
6. Implementasikan `MessageSent`.
7. Integrasikan event ke daftar room dan panel pesan.
8. Test koneksi ulang dan sinkronisasi initial HTTP fetch.

## 6. Failure handling

- Jika WebSocket terputus, tampilkan status koneksi.
- Data yang tersimpan tetap dapat diakses melalui HTTP.
- Setelah reconnect, fetch ulang daftar conversation dan riwayat conversation aktif.
- Jika event datang dua kali, jangan duplikasi pesan/room.
- Jika broadcast gagal setelah commit, pesan tetap tersimpan; UI dapat memulihkan melalui fetch HTTP.
