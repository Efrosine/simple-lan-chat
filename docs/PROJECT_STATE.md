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
| TASK-01 Laravel project foundation | Completed | PHP/Composer/Node/npm, Laravel runtime, dependency installation, MySQL connection, baseline tests, Vite build, and three default migrations verified. |
| TASK-02 Authentication and user identity | In progress | Session authentication, phone_number migration, protected chat landing page, and Pest feature coverage implemented on task-02-authentication. Local test and MySQL migration verification pending. |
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

## TASK-02 implementation
- Added a unique 16-character string phone_number column.
- Added session-based registration, login, logout, and authenticated /chat route.
- Registration validates unique email, exactly 16 numeric phone digits, and confirmed password.
- Passwords use Laravel's hashed cast; login regenerates the session and is throttled.
- Logout invalidates the session and regenerates the CSRF token.
- Added minimal Blade forms and an authenticated identity page.
- Added feature tests for registration, uniqueness, phone validation, password confirmation/hash, login, logout, and route protection.
- Verification is pending local execution; TASK-02 remains In progress until Pest, Pint, and MySQL migration pass.

## Known issues
- Rotate the local MySQL credential because a diagnostic output shared during TASK-01 exposed database credential material. Do not copy credentials into repository files or future logs.
- Conversation and message functionality is intentionally deferred to later tasks.

## Next action
Run the TASK-02 local verification commands. Mark TASK-02 Completed only after automated tests, Pint, Vite build, and MySQL migration verification pass.
