# Project State — Simple Chat LAN

> File checkpoint. Perbarui setelah setiap task selesai. Jangan mengubah status task tanpa bukti implementasi atau verifikasi.

## Current status

- Overall: Not started
- Current sprint: Sprint 1 — Foundation
- Current task: TASK-01
- Last updated: 2026-12-18

## Stack

- Laravel: 13
- Database: MySQL
- Realtime: Laravel Reverb + Echo
- UI: Blade + Alpine.js + Tailwind CSS
- Target: laptop server + laptop/HP clients on same LAN

## Task tracker

| Task | Status | Notes |
|---|---|---|
| TASK-01 Laravel project foundation | Not started | |
| TASK-02 Authentication and user identity | Not started | |
| TASK-03 Conversation schema and relationships | Not started | |
| TASK-04 Start direct conversation by phone | Not started | |
| TASK-05 Conversation list and message history | Not started | |
| TASK-06 Reverb and Echo setup | Not started | |
| TASK-07 Realtime room and message events | Not started | |
| TASK-08 Responsive UI and notification indicator | Not started | |
| TASK-09 LAN setup and end-to-end verification | Not started | |

## Implemented decisions

- Direct conversation only, exactly two members.
- Phone number is a unique 16-digit string.
- Conversation is persisted only when the first message is sent.
- The first message, conversation, and both memberships are created atomically.
- Private channels are mandatory.
- HTTP/database remain the source of truth; Reverb synchronizes connected clients.

## Known issues

- None.

## Next action

Execute TASK-01 using the task execution prompt.
