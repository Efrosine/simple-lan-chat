# Project State — Simple Chat LAN

> File checkpoint. Perbarui setelah setiap task selesai. Jangan mengubah status task tanpa bukti implementasi atau verifikasi.

## Current status

- Overall: In progress
- Current sprint: Sprint 1 — Foundation
- Current task: TASK-02
- Last updated: 2026-12-18

## Stack

- Laravel: 13.48.0 (verified)
- PHP: 8.5.4 (verified)
- Database: MySQL 8.4.11 (verified)
- Realtime: Laravel Reverb + Echo
- UI: Blade + Alpine.js + Tailwind CSS
- Target: laptop server + laptop/HP clients on same LAN

## Task tracker

| Task | Status | Notes |
|---|---|---|
| TASK-01 Laravel project foundation | Completed | PHP/Composer/Node/npm, Laravel runtime, dependency installation, MySQL connection, baseline tests, Vite build, and three default migrations verified locally. |
| TASK-02 Authentication and user identity | Not started | Next task. |
| TASK-03 Conversation schema and relationships | Not started | |
| TASK-04 Start direct conversation by phone | Not started | |
| TASK-05 Conversation list and message history | Not started | |
| TASK-06 Reverb and Echo setup | Not started | |
| TASK-07 Realtime room and message events | Not started | |
| TASK-08 Responsive UI and notification indicator | Not started | |
| TASK-09 LAN setup and end-to-end verification | Not started | |

## TASK-01 verification evidence

| Check | Result |
|---|---|
| PHP CLI | PHP 8.5.4 |
| Composer | 2.10.3 |
| Node.js / npm | 24.21.0 / 11.19.0 |
| Composer validation | Passed |
| Composer dependency installation | Passed; lockfile dependencies already satisfied |
| Composer platform requirements | Passed |
| Laravel runtime | 13.48.0 |
| MySQL connection | Passed; MySQL 8.4.11, database simple-lan-chat |
| PHP MySQL extension | pdo_mysql available |
| Baseline Pest suite | 2 tests passed, 2 assertions |
| Frontend install | npm ci passed; audit reported 0 vulnerabilities |
| Vite production build | Passed |
| Database migrations | All 3 default Laravel migrations ran successfully; migrate:status reports all as Ran |
| Testing database | PHPUnit configured for SQLite in-memory |

The Vite build reports an optional fontaine package warning. It does not fail the build and no dependency was added because it is not required for this task.

## Implemented decisions

- Direct conversation only, exactly two members.
- Phone number is a unique 16-digit string.
- Conversation is persisted only when the first message is sent.
- The first message, conversation, and both memberships are created atomically.
- Private channels are mandatory.
- HTTP/database remain the source of truth; Reverb synchronizes connected clients.
- TASK-01 verified the existing runtime and default Laravel schema only; no chat feature or domain schema was added.

## Known issues

- Rotate the local MySQL credential because a diagnostic output shared during TASK-01 exposed database credential material. Do not copy credentials into repository files or future logs.
- The current automated suite is only the two Laravel skeleton example tests. Feature-specific coverage will be added with subsequent tasks.

## Next action

Execute TASK-02 — Authentication, registration, login/logout, and user identity with a unique 16-digit phone number.
