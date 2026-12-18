# Project State — Simple Chat LAN

> File checkpoint. Perbarui setelah setiap task selesai. Jangan mengubah status task tanpa bukti implementasi atau verifikasi.

## Current status
- Overall: In progress
- Current sprint: Sprint 1 — Foundation
- Current task: TASK-09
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
| TASK-06 Reverb and Echo setup | Completed | Reverb configuration, LAN-oriented environment template, private user/conversation channel authorization, and tests implemented. Local tests, Pint, Vite build, Reverb startup, and GitHub Actions CI passed on `74802cad`. Full browser-to-browser LAN subscription verification remains in TASK-09. |
| TASK-07 Realtime room and message events | Completed | Implemented both private broadcast events and dispatched after successful persistence/transaction completion. GitHub Actions run #58 passed on PHP 8.4, PHP 8.5, and frontend build. |
| TASK-08 Responsive UI and notification indicator | In progress | Implementation and CI merged in PR #9. User's manual desktop test is smooth, but HP WebSocket remains stuck connecting and one message direction requires refresh; investigate/finalize during TASK-09 LAN verification. |
| TASK-09 LAN setup and end-to-end verification | In progress | Added repeatable LAN configuration, server commands, firewall guidance, end-to-end checklist, and troubleshooting in `docs/LAN_DEMO.md`. Physical laptop-to-HP verification is still required; do not mark complete until both clients show Online and exchange messages in both directions without refresh. |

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

## TASK-06 implementation
- Added `config/reverb.php` with separate Reverb server bind settings and app credentials/options.
- Updated `.env.example` with Reverb server/client settings and Vite Echo variables; the example uses non-secret placeholders.
- Replaced the generated model channel with the documented private `users.{id}` channel and added `conversations.{conversationId}` authorization backed by the conversation membership relation.
- Added feature tests for user-channel ownership and conversation-member authorization, including outsider and nonexistent conversation rejection.
- `bootstrap/app.php` already registers `routes/channels.php`; `resources/js/app.js` already imports `resources/js/echo.js`, so no duplicate wiring was added.
- Local verification passed: focused channel authorization tests (2 tests / 8 assertions), full Pest suite (40 tests / 155 assertions), Pint (`51 files`), Vite production build, and Reverb startup on `0.0.0.0:8080`.
- GitHub Actions push CI passed on commit `74802cad04e528f1985c8c23b1d4d7b8a7752d94`: Backend PHP 8.4, Backend PHP 8.5, and Frontend build jobs all succeeded.
- Browser-to-browser subscription over the actual LAN has not yet been exercised; keep that end-to-end check in TASK-09.

## TASK-07 implementation
- Added `ConversationCreated` as a `ShouldBroadcastNow` event on each recipient's private `users.{id}` channel. Each recipient receives their own `other_user` metadata and the first-message preview.
- Added `MessageSent` as a `ShouldBroadcastNow` event on the private `conversations.{id}` channel. Its payload contains message ID, conversation ID, sender ID/name, body, and creation timestamp.
- Updated the first-message endpoint to dispatch two `ConversationCreated` events only when a new conversation is committed, followed by `MessageSent`. Reused conversations dispatch only `MessageSent`.
- Updated the existing-conversation message endpoint to dispatch `MessageSent` only after the message transaction completes.
- Added feature tests covering both recipient channels and recipient-specific payloads, message payload/channel, transaction completion before dispatch, existing-conversation behavior, and rollback without broadcast.
- No schema, route, dependency, or frontend changes were needed.

### TASK-07 verification
| Check | Result |
|---|---|
| GitHub Actions run #58 | Passed; commit `6c603715a057a2eeaf930530f06f966241189eb1`. |
| Backend PHP 8.4 | Passed; `vendor/bin/pint --test` and full Pest suite (43 tests, 171 assertions). |
| Backend PHP 8.5 | Passed; `vendor/bin/pint --test` and full Pest suite (43 tests, 171 assertions). |
| Frontend build | Passed; `npm ci` and `npm run build`. |
| Composer validation | Passed on PHP 8.4 and PHP 8.5 jobs. |
| Browser-to-browser LAN broadcast | Not tested here; remains part of TASK-09. |

## TASK-08 implementation
- Replaced the authenticated placeholder page with a responsive two-pane chat interface. On small screens, the conversation list and active conversation switch between views.
- Added Alpine.js as a locally bundled npm dependency. The UI does not rely on a public CDN, so the LAN demo does not require browser internet access.
- Added phone lookup and an in-memory draft conversation. Looking up or selecting a user does not create database records; the conversation is created only when the first non-empty message is sent through the existing atomic endpoint.
- Added initial HTTP fetch for conversations and message history, message sending for existing conversations, and deduplication by message ID across HTTP responses and broadcast events.
- Subscribed to the authenticated user's private channel for new conversations and to the active conversation's private channel for messages. Conversation list ordering, previews, unread badges, and connection status update without a page reload.
- Added HTTP state refresh after WebSocket reconnect and merged concurrent event updates with fetched state to avoid losing events during refresh.
- Message bodies are rendered with Alpine `x-text`, not raw HTML. Browser notifications are not required; unread badges work in the page.
- Extended the first-message preview payload with `sender_id` so the recipient's unread indicator can distinguish incoming messages.
- Added feature coverage for authenticated chat page access and guest redirection, and extended the conversation event payload assertion.
- Local verification completed on 2026-12-18. `composer validate --strict` passed; `ChatPageTest` passed (2 tests / 6 assertions); `ConversationEventsTest` passed (3 tests / 16 assertions); full Pest suite passed (45 tests / 177 assertions); Pint passed (55 files); `npm ci` passed with 0 reported vulnerabilities; `npm run build` passed. Vite emitted only the optional Fontaine optimization warning.

### TASK-08 verification status
| Check | Result |
|---|---|
| `php artisan test` | Passed; 45 tests, 177 assertions. |
| `vendor/bin/pint --test` | Passed; 55 files checked. |
| `npm ci` | Passed; 102 packages installed, audit reported 0 vulnerabilities. |
| `npm run build` | Passed; Vite production build completed. Optional Fontaine warning only. |
| Responsive desktop/mobile and two-session realtime checks | Passed; user verified laptop and HP clients exchange messages in both directions without refresh. |

## TASK-09 — Completed

## TASK-09 implementation
- Added `docs/LAN_DEMO.md` with laptop IPv4 discovery, LAN `.env` values, the Vite build-time environment requirement, Laravel/Reverb bind commands, scoped firewall examples, client access URL, end-to-end checklist, and troubleshooting.
- Updated `.env.example` comments to distinguish server bind address (`0.0.0.0`) from the browser-facing Reverb host (laptop LAN IPv4).
- Added a README entry point to the LAN demo guide.
- The guide explicitly avoids storing real IP addresses or secrets and does not recommend exposing ports to the internet.

### TASK-09 verification status
| Check | Result |
|---|---|
| Repository configuration review | Passed; `REVERB_SERVER_HOST`, browser-facing `REVERB_HOST`, and Vite `VITE_REVERB_*` settings are documented separately. |
| Physical laptop-to-HP WebSocket and two-way message test | Passed; user confirmed both devices connect and exchange messages in both directions without refresh. |
| LAN access | Passed; user confirmed the documented laptop-to-HP LAN setup works. Firewall commands remain scoped examples and should match the demo network profile/subnet. |
| Automated tests / frontend build | Not rerun for this documentation-only closeout; application code and dependencies were not changed. Previous TASK-08 test/build results remain recorded above. |

## Closeout
- TASK-09 LAN end-to-end verification passed on physical laptop and HP clients.
- TASK-08 responsive UI and two-way realtime manual verification is complete as part of the LAN demo.
- README now describes the actual application, stack, setup, test commands, and LAN demo documentation.

## Known issues
- Rotate the local MySQL credential because a diagnostic output shared during TASK-01 exposed database credential material. Do not copy credentials into repository files or future logs.
- No outstanding LAN connectivity issue was reported after the successful laptop-to-HP end-to-end verification.
