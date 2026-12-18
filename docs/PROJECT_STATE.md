# Project State — Simple Chat LAN

> File checkpoint. Perbarui setelah setiap task selesai. Jangan mengubah status task tanpa bukti implementasi atau verifikasi.

## Current status
- Overall: In progress
- Current sprint: Sprint 1 — Foundation
- Current task: TASK-06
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
| TASK-02 Authentication and user identity | Completed | Session authentication, unique 16-digit phone identity, protected chat route, feature tests, Pint, Vite build, and MySQL migration verified locally. |
| TASK-03 Conversation schema and relationships | Completed | Ordered unique conversation pair, membership/message schema, Eloquent relationships, and database constraints implemented. Local migration, focused tests, full suite, Pint, and GitHub Actions passed. |
| TASK-04 Start direct conversation by phone | Completed | Phone lookup and atomic first-message endpoints implemented; local Composer validation, Pint, focused tests, and full suite passed. |
| TASK-05 Conversation list and message history | Completed | Conversation list, protected message history, message creation, feature coverage, and CI verified. Local: Composer validation, Pint (47 files), focused tests (9 tests / 37 assertions), full suite (38 tests / 147 assertions), and Vite production build passed. GitHub Actions push CI passed on commit `3f4bc38`. |
| TASK-06 Reverb and Echo setup | In progress | Reverb config, LAN-oriented environment template, private user/conversation channel authorization, and authorization feature tests added on `task/06-complete-private-channel-auth`; local runtime/test verification still pending. |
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

## TASK-02 implementation and verification
- Added a unique 16-character string phone_number column.
- Added session-based registration, login, logout, and authenticated /chat route.
- Registration validates unique email, exactly 16 numeric phone digits, and confirmed password.
- Passwords use Laravel's hashed cast; login regenerates the session and is throttled.
- Logout invalidates the session and regenerates the CSRF token.
- Added minimal Blade forms and an authenticated identity page.
- Added feature tests for registration, uniqueness, phone validation, password confirmation/hash, login, logout, and route protection.

### TASK-02 local verification evidence
| Check | Result |
|---|---|
| Laravel Pint formatting | `vendor/bin/pint` completed; 10 style issues fixed across 32 files. |
| Pint check | `vendor/bin/pint --test` passed; 32 files checked. |
| Pest suite | `php artisan test` passed; 13 tests, 38 assertions. |
| MySQL migration | `php artisan migrate` passed; phone_number migration applied. |
| Migration status | `php artisan migrate:status` reports all 4 migrations as Ran. |
| Frontend build | `npm run build` passed; only optional Fontaine warning. |

## TASK-03 implementation
- Added `conversations` with ordered user foreign keys, a unique pair index, and database enforcement requiring `user_low_id < user_high_id`. MySQL uses a CHECK constraint; SQLite test runs use insert/update triggers because Laravel's Blueprint has no `check()` method.
- Added `conversation_members` with cascading foreign keys, a unique conversation/user pair, and a user lookup index.
- Added `messages` with conversation/sender foreign keys, text body, and an index for ordered conversation history.
- Added `Conversation` and `Message` models and `User` conversation/sent-message relationships.
- Added feature tests for pair ordering/uniqueness, foreign-key enforcement, duplicate membership prevention, and Eloquent relationship traversal.

### TASK-03 verification
| Check | Result |
|---|---|
| `composer validate --strict` | Passed |
| `vendor/bin/pint --test` | Passed; 38 files checked |
| `php artisan migrate:fresh` | Passed; all 7 migrations ran successfully against the configured local database |
| `php artisan migrate:status` | Passed; all 7 migrations reported as Ran |
| `php artisan test --filter=ConversationSchemaTest` | Passed; 4 tests, 14 assertions |
| `php artisan test` | Passed; 17 tests, 52 assertions |
| `npm ci` | Passed; audit reported 0 vulnerabilities |
| `npm run build` | Passed; optional Fontaine warning only |
| GitHub Actions push CI | Passed |
| GitHub Actions pull request CI | Passed |

## TASK-04 implementation
- Added authenticated `GET /users/lookup?phone_number=...`; response contains only the recipient name and phone number. Self lookup and unknown numbers return validation errors.
- Added authenticated `POST /conversations/start`; validates a 16-digit destination and trims/rejects an empty message body.
- Normalizes the user pair by numeric ID and relies on the database unique pair constraint. A duplicate-key race rolls back the losing transaction, then fetches the winning conversation outside that transaction before saving the message.
- Creates the conversation, two memberships, and first message inside one database transaction. A message persistence failure rolls the entire operation back.
- Sender identity comes only from the authenticated session. Any client-supplied `sender_id` is ignored.
- Repeated starts, including starting from the opposite user direction, reuse the same conversation.
- Added feature coverage for lookup privacy/side effects, self and unknown recipient rejection, phone validation, empty body, atomic creation, sender spoofing, rollback, repeat starts, and guest protection. Updated `UserFactory` to generate valid 16-digit phone numbers and configured the rollback test to let persistence exceptions reach the test.

### TASK-04 verification status
| Check | Result |
|---|---|
| `php artisan test --filter=StartConversationTest` | Passed; 12 tests, 58 assertions |
| `php artisan test` | Passed; 29 tests, 110 assertions |
| `vendor/bin/pint --test` | Passed; 42 files checked |
| `composer validate --strict` | Passed |

## TASK-05 implementation
- Added authenticated conversation listing with the other member's public identity, latest message preview, and latest-activity ordering. Results are scoped to conversations where the authenticated user is a member.
- Added authenticated, membership-protected message history with stable chronological ordering and pagination of 50 records.
- Added authenticated message creation for existing conversations. The sender is always derived from the session, body text is trimmed and validated, and persistence occurs inside a database transaction.
- Added feature tests for list privacy/order/preview, guest access, chronological history, pagination, membership authorization, sender spoofing, empty-body validation, and message persistence.
- Updated CI triggers to run on pushes to `main` and all `task*` branches, and on all pull requests.

### TASK-05 verification status
| Check | Result |
|---|---|
| `composer validate --strict` | Passed |
| `vendor/bin/pint --test` | Passed; 47 files checked |
| `php artisan test --filter=ConversationMessagesTest` | Passed; 9 tests, 37 assertions |
| `php artisan test` | Passed; 38 tests, 147 assertions |
| `npm run build` | Passed; optional Fontaine warning only |
| GitHub Actions push CI | Passed; run #28 on commit `3f4bc383d448a5d5fb56ee1e5723d3dcbf76d760` |

## TASK-06 implementation in progress
- Added `config/reverb.php` with separate Reverb server bind settings and app credentials/options.
- Updated `.env.example` with Reverb server/client settings and Vite Echo variables; the example uses non-secret placeholders.
- Replaced the generated model channel with the documented private `users.{id}` channel and added `conversations.{conversationId}` authorization backed by the conversation membership relation.
- Added feature tests for user-channel ownership and conversation-member authorization, including outsider and nonexistent conversation rejection.
- `bootstrap/app.php` already registers `routes/channels.php`; `resources/js/app.js` already imports `resources/js/echo.js`, so no duplicate wiring was added.
- Automated test execution, Pint, Vite build, and a live Reverb/browser subscription check remain pending in the local environment. Do not mark TASK-06 complete until those checks pass.

## Next action
Run the focused channel authorization test, full Pest suite, Pint, and Vite build on this branch. Then verify Reverb starts with the local `.env` and that authenticated member/non-member subscriptions behave as expected. Realtime events and UI integration remain in their planned later tasks.

## Known issues
- Rotate the local MySQL credential because a diagnostic output shared during TASK-01 exposed database credential material. Do not copy credentials into repository files or future logs.
- Realtime events and UI integration remain deferred to TASK-06 through TASK-08.
