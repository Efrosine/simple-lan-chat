# Data Model — Simple Chat LAN

## 1. users

Menggunakan tabel users Laravel dengan tambahan nomor telepon.

| Kolom | Tipe konseptual | Aturan |
|---|---|---|
| id | bigint | PK |
| name | varchar | required |
| email | varchar | unique |
| phone_number | varchar(16) | unique, tepat 16 digit |
| password | varchar | hashed |
| email_verified_at | nullable timestamp | tidak wajib untuk demo |
| remember_token | nullable | Laravel |
| created_at / updated_at | timestamps | Laravel |

Nomor disimpan sebagai string, bukan integer, agar panjang tetap 16 digit dan tidak mengalami perubahan representasi numerik.

## 2. conversations

| Kolom | Tipe konseptual | Aturan |
|---|---|---|
| id | bigint | PK |
| user_low_id | FK users.id | pasangan ID lebih kecil |
| user_high_id | FK users.id | pasangan ID lebih besar |
| created_at / updated_at | timestamps | |

Constraint:
- unique (`user_low_id`, `user_high_id`).
- `user_low_id < user_high_id`.
- Kedua foreign key mengarah ke users.
- Tidak boleh membuat conversation dengan user yang sama.

Dua kolom pasangan membuat direct conversation unik tanpa perlu mencari kombinasi pivot yang ambigu.

## 3. conversation_members

| Kolom | Tipe konseptual | Aturan |
|---|---|---|
| id | bigint | PK atau gunakan composite PK |
| conversation_id | FK conversations.id | cascade delete |
| user_id | FK users.id | cascade delete |
| created_at / updated_at | timestamps | |

Constraint:
- unique (`conversation_id`, `user_id`).
- Tepat dua member untuk setiap direct conversation, dijamin oleh business logic dan test.

## 4. messages

| Kolom | Tipe konseptual | Aturan |
|---|---|---|
| id | bigint | PK |
| conversation_id | FK conversations.id | required |
| sender_id | FK users.id | required |
| body | text | required, setelah trim tidak kosong |
| created_at / updated_at | timestamps | |

Index:
- (`conversation_id`, `created_at`, `id`) untuk mengambil riwayat terurut.
- (`sender_id`) bila dibutuhkan oleh relasi/analisis.

Validasi bahwa sender adalah member conversation dilakukan di aplikasi melalui authorization/business logic.

## 5. Relasi Eloquent

- User `belongsToMany` Conversation melalui conversation_members.
- Conversation `belongsToMany` User melalui conversation_members.
- Conversation `hasMany` Message.
- Message `belongsTo` Conversation.
- Message `belongsTo` User sebagai sender.

## 6. Catatan konsistensi

Pembuatan conversation, dua membership, dan pesan pertama harus berada dalam satu transaction. Jangan sampai room tercipta tanpa pesan pertama akibat proses gagal.

Untuk pengiriman pesan berikutnya, pastikan user merupakan member sebelum insert. Simpan pesan terlebih dahulu, lalu broadcast setelah commit.
