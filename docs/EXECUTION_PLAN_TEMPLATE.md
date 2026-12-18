# Execution Plan — Simple Chat LAN

## Objective

Menghasilkan aplikasi chat sederhana yang memenuhi PRD dan dapat didemonstrasikan dari laptop ke HP melalui jaringan lokal.

## Sprint 1 — Foundation

### TASK-01: Laravel project foundation
- Buat/siapkan Laravel 13.
- Konfigurasi MySQL.
- Konfigurasi `.env.example` dan migration baseline.
- Acceptance: aplikasi berjalan dan koneksi MySQL berhasil.

### TASK-02: Authentication and user identity
- Registrasi, login, logout.
- Tambahkan nomor unik 16 digit.
- Acceptance: validasi, hashing password, dan proteksi halaman berhasil.

## Sprint 2 — Conversation Core

### TASK-03: Conversation schema and relationships
- Buat conversations, conversation_members, messages.
- Tambahkan foreign key, unique constraint, dan Eloquent relationships.
- Acceptance: migration fresh berhasil dan relasi dapat diuji.

### TASK-04: Start direct conversation by phone
- Form tombol plus dan pencarian nomor.
- Tidak membuat room sebelum pesan pertama.
- Buat conversation, dua membership, dan pesan pertama secara atomik.
- Acceptance: room otomatis dimiliki kedua user setelah pesan pertama.

### TASK-05: Conversation list and message history
- Daftar room, preview pesan terakhir, urutan terbaru.
- Fetch riwayat pesan.
- Authorization membership.
- Acceptance: user hanya melihat room miliknya.

## Sprint 3 — Realtime and LAN Demo

### TASK-06: Reverb and Echo setup
- Konfigurasi Reverb, Echo, private channels.
- Uji koneksi dua browser.
- Acceptance: kedua client tersambung dan unauthorized subscription ditolak.

### TASK-07: Realtime room and message events
- Implementasikan ConversationCreated dan MessageSent.
- Integrasi update UI tanpa refresh.
- Acceptance: room dan pesan muncul otomatis pada client penerima.

### TASK-08: Responsive chat UI and notification indicator
- Layout nyaman di laptop dan HP.
- Badge pesan baru dan status koneksi.
- Browser notification best-effort bila tersedia.
- Acceptance: UI dapat dipakai untuk demo dua perangkat.

### TASK-09: LAN setup and end-to-end verification
- Binding Laravel dan Reverb ke interface LAN.
- Dokumentasi IP/port/firewall.
- Test laptop dan HP pada Wi-Fi yang sama.
- Acceptance: chat dua arah berhasil tanpa refresh.

## Definition of Done

- Acceptance criteria task terpenuhi.
- Test relevan berjalan.
- Tidak ada akses conversation lintas user.
- Tidak ada regression pada fitur sebelumnya.
- Dokumentasi state diperbarui.
- Instruksi menjalankan fitur dapat diikuti dari README.
