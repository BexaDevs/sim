# SimPing Server Implementation Plan (Plan 1 of 3)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the SimPing server: the API the Android sender and the receiver web page talk to, end-to-end-encrypted SMS relay with Web Push, per-line monthly subscriptions (manual, vouchers, USDT TRC20), and an admin panel. All of it runs on cPanel shared hosting with Cron only.

**Architecture:** A Laravel 12 app built the same way as `tasharuky/tasharok.org`: a `modules/` folder auto-discovered by `ModuleServiceProvider` (migrations, `routes/admin.php`, `routes/public.php`, `ui/pages/*.tsx`), with an Inertia + React + TypeScript admin. The server only ever stores opaque ciphertext. Push is sent synchronously inside the upload request, and anything that can wait runs from `schedule:run` every minute.

**Tech Stack:** PHP 8.2+, Laravel 12, Inertia 2 + React 19 + TypeScript + Tailwind 4 + Vite, spatie/laravel-permission, `minishlink/web-push`, MySQL in production, SQLite (in-memory) for tests, PHPUnit 11, GitHub Actions + FTP for deploy.

**Spec:** `docs/superpowers/specs/2026-12-06-sms-relay-design.md`

**Plans 2 and 3 (separate, later):** Plan 2 covers the receiver web page (PWA): service worker, libsodium.js decryption, pages for lines, messages, pairing and payment. Plan 3 covers the Android sender app (Kotlin). Both consume the API this plan defines in the "API contract" section.

## Global Constraints

- Service name: **SimPing**. Production URL: `https://s.bexaplus.com`.
- PHP floor 8.2: `composer.json` `config.platform.php` = `"8.2.12"`, same as tasharok.org. The local machine runs PHP 8.5, so the platform pin is required.
- No Filament. Admin UI = Inertia React pages under `modules/*/ui/pages`, using the tasharok.org layout and components.
- No long-running processes: no Redis, no queue workers, no WebSockets. Set `QUEUE_CONNECTION=sync`. Pushes are sent inside the request, and everything else runs on `schedule:run` (cron every minute).
- The server never sees SMS plaintext. Ciphertext columns are opaque base64 strings, and the server never decrypts or parses them.
- The USDT wallet private key never exists on the server. Only the public TRC20 address lives in settings.
- USDT TRC20 contract (pinned): `TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t`, 6 decimals. All USDT amounts are stored as integer micro-units (`amount_micro`).
- Defaults, all editable in admin Settings:
  - offline alert after **30** minutes
  - low-battery alert below **15**%
  - expiry reminder **3** days before
  - undelivered ciphertext kept at most **7** days
  - event metadata kept **30** days
  - invoice valid **60** minutes
  - default max receivers per line **3**
- UI languages: Arabic (default, RTL) and English, the same `lang/ar.json` and `lang/en.json` mechanism as tasharok.org.
- No Terminal on the host. Every server-side command must be reachable through Cron, either `schedule:run` or the post-deploy marker (Task 11).

## Review Focus

1. **Sender retries an upload after a timeout.** The same SMS must not appear twice. Uploads carry `client_event_id`, and a repeat returns the existing event with 200 (Task 4).
2. **A receiver's push subscription is dead (404/410).** The other receivers still get the push, the dead device is marked `push_endpoint = null`, and the upload still returns 201 (Task 5).
3. **USDT edge cases.** The same `txid` must never credit twice. A wrong amount, or a payment after the invoice expired, goes to "needs review" and never auto-credits (Task 8).
4. **Expired or suspended line.** Uploads get 402 and nothing is stored, and the heartbeat tells the sender the line's status (Tasks 4, 6).
5. **Receiver set changed between the sender fetching keys and uploading.** The server replies 409 with the current keys, and the sender never silently encrypts for a removed device (Tasks 3, 4).

---

## API contract (consumed by Plans 2 and 3)

All JSON. Sender routes authenticate with `Authorization: Bearer <sender token>` (Task 2). Receiver routes use the web session (same origin as the page) plus CSRF.

| Method & path | Who | Body | Success | Errors |
|---|---|---|---|---|
| `POST /api/sender/pair` | sender (no auth) | `{code, device_name, app_version, sims:[{subscription_id:int, slot_index:int, carrier:string\|null}]}` | 201 `{token, account:{email}, lines:[LineDTO]}` | 422 bad/expired/used code |
| `PUT /api/sender/sims` | sender | `{sims:[…same…]}` | 200 `{lines:[LineDTO]}` | |
| `GET /api/sender/lines/{line}/keys` | sender | — | 200 `{key_set_version, receivers:[{id, public_key}]}` | 404 not this sender's line |
| `POST /api/sender/lines/{line}/events` | sender | `{client_event_id:uuid, type:"sms", received_at:ISO8601, key_set_version, envelopes:[{receiver_id, ciphertext}]}` | 201 `{event_id}` (200 if duplicate) | 402 line inactive; 409 `{key_set_version, receivers}`; 422 |
| `POST /api/sender/heartbeat` | sender | `{app_version, battery:int, charging:bool, network:"wifi"\|"cellular"\|"none", sms_permission:bool, sims_present:[subscription_id]}` | 200 `{lines:[LineDTO], latest_app_version, apk_url}` | |
| `POST /app/api/devices` | receiver | `{name, public_key, push:{endpoint, keys:{p256dh, auth}}}` | 201 `{device_id, attached_line_ids, full_line_ids}` | 422 |
| `PUT /app/api/devices/{device}/push` | receiver | `{push:{…}}` | 204 | 403 |
| `DELETE /app/api/devices/{device}` | receiver | — | 204 | 403 |
| `POST /app/api/devices/{device}/test-push` | receiver | — | 202 | 403 |
| `GET /app/api/lines` | receiver | — | 200 `{lines:[LineDTO]}` | |
| `GET /app/api/devices/{device}/envelopes?line=&before=` | receiver | — | 200 `{envelopes:[EnvelopeDTO]}` newest first, 50 max | 403 |
| `POST /app/api/devices/{device}/ack` | receiver | `{envelope_ids:[int]}` | 204 | 403 |
| `POST /app/api/pairing-codes` | receiver | — | 201 `{code, expires_at}` | |
| `POST /app/api/vouchers/redeem` | receiver | `{code, line_id}` | 200 `{line:LineDTO}` | 422 |
| `POST /app/api/lines/{line}/invoices` | receiver | `{months:int 1..12}` | 201 InvoiceDTO | 422 no wallet configured |
| `GET /app/api/invoices/{invoice}` | receiver | — | 200 InvoiceDTO | 403 |

- `LineDTO` = `{id, label, subscription_id, slot_index, carrier, status:"active"|"expired"|"suspended", expires_at, online:bool, last_seen_at, key_set_version}`
- `EnvelopeDTO` = `{id, event_id, line_id, type, received_at, ciphertext}`
- Envelope `ciphertext` (added by Plan 2, binding on Plan 3): libsodium `crypto_box_seal` of the UTF-8 JSON `{"v":1,"from":string,"body":string}` to the receiver's X25519 public key, standard base64 with padding. Test vectors: `tests/Fixtures/sealed_box.json`.
- `InvoiceDTO` = `{id, line_id, months, address, amount:"10.003700", status:"pending"|"paid"|"expired", expires_at, paid_at}`
- Web Push payload (JSON, built in Task 5): `{v:1, kind:"sms", envelope_id, line_id, c:ciphertext}`, or `{v:1, kind:"sms", envelope_id, line_id, fetch:true}` when it would exceed 3,000 bytes, or `{v:1, kind:"alert", line_id, code:"offline"|"battery"|"permission"|"sim"|"expiry"|"test", text:{ar,en}}`.

---

### Task 1: Project skeleton from tasharok.org core

**Files:**
- Create: the new Laravel 12 project at the repo root. Its location is chosen when execution starts. The suggested path is `C:\xampp\htdocs\simping`, in a new private GitHub repo `tasharuky/simping`.
- Copy from `tasharuky/tasharok.org`, trimming anything project-specific (projects, contributions, payments, tracking, Turnstile, GeoIp, images):
  - `app/Support/Modules/{Module,ModuleRegistry}.php`
  - `app/Providers/ModuleServiceProvider.php`
  - `app/Support/{Settings,Localization,LoginGuard,Totp,TwoFactor,Translator,helpers}.php`
  - `resources/js/{app.tsx,layouts/AdminLayout.tsx,layouts/PublicLayout.tsx,components/*,lib/*}`
  - `resources/js/pages/Auth/*`
  - `modules/Settings` (keep only the general and security sections)
  - `modules/Users`
  - `lang/{ar,en}.json`
  - `vite.config.ts`, `tsconfig.json`, `phpunit.xml`, `.editorconfig`
- Modify: in `resources/js/app.tsx`, set `adminModules` = `['Dashboard','Settings','Users','Lines','Billing']`.
- Create: `app/Http/Middleware/EnsureAdmin.php` (the `admin` alias used by `ModuleServiceProvider`). Copy tasharok's version if it exists, otherwise: the user has role `admin` or `super-admin`.
- Create: `app/Console/Commands/CreateAdmin.php`, signature `simping:create-admin {email} {password}`.
- Test: `tests/Feature/SkeletonTest.php`

**Interfaces:**
- Produces:
  - `App\Support\Modules\Module` and `ModuleRegistry`, same API as tasharok.
  - `App\Support\Settings::get(string $key, mixed $default = null): mixed` and `Settings::set(string $key, mixed $value): void`, same as tasharok.
  - Roles: `super-admin` and `admin` for staff. Customers have no role.
  - The `admin` middleware alias.
  - Inertia page naming `"Module::Page"`.

- [ ] **Step 1:** Create the project: `composer create-project laravel/laravel:^12.0 simping`. Then `composer require inertiajs/inertia-laravel:^2.0 spatie/laravel-permission:^6.0 minishlink/web-push`, and set `"platform": {"php": "8.2.12"}` in `composer.json`. Install the npm packages tasharok uses for the admin (react, react-dom, @inertiajs/react, tailwind, vite, typescript). Leave out tiptap, flag-icons and orbitron unless a copied component needs them.
- [ ] **Step 2:** Copy and trim the files listed above. Register `ModuleServiceProvider` in `bootstrap/providers.php`, and add `"Modules\\": "modules/"` to `composer.json` autoload.
- [ ] **Step 3: Write the failing tests** in `tests/Feature/SkeletonTest.php`:

```php
public function test_guest_is_redirected_from_admin(): void
{
    $this->get('/admin')->assertRedirect('/login');
}

public function test_customer_without_role_gets_403_on_admin(): void
{
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
}

public function test_admin_sees_dashboard(): void
{
    $u = User::factory()->create();
    $u->assignRole('admin');
    $this->actingAs($u)->get('/admin')->assertOk();
}

public function test_customer_can_register_and_is_logged_in_without_admin_access(): void
{
    $this->post('/register', ['name' => 'Ali', 'email' => 'ali@x.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'])
        ->assertRedirect('/app');
    $this->assertAuthenticated();
    $this->get('/admin')->assertForbidden();
}

public function test_create_admin_command_creates_super_admin(): void
{
    $this->artisan('simping:create-admin', ['email' => 'a@b.c', 'password' => 'secret-123'])->assertExitCode(0);
    $this->assertTrue(User::where('email', 'a@b.c')->first()->hasRole('super-admin'));
}
```

- [ ] **Step 4:** Run `php artisan test --filter=SkeletonTest`. Expected: FAIL.
- [ ] **Step 5:** Add a `modules/Dashboard` module that renders `Dashboard::Index`, an empty page for now (Task 9 fills it). Add `EnsureAdmin`, `CreateAdmin` and a roles seeder (`super-admin`, `admin`). Run the roles seeder in `TestCase::setUp`.
  - Customer auth: add `GET|POST /register` (name, email, password ≥ 8 chars and confirmed; `throttle:5,1`). On success it logs the customer in and redirects to `/app`. Reuse tasharok's `Auth/Login` page style for `Auth/Register`.
  - After login, staff go to `/admin` and customers go to `/app`.
  - `/app` is a placeholder Inertia page `Receiver::Home` that Plan 2 replaces.
- [ ] **Step 6:** Run `php artisan test` and `npm run build`. Expected: PASS, and the build succeeds.
- [ ] **Step 7:** `git init` and commit: `chore: skeleton from tasharok core`.

---

### Task 2: Lines: sender pairing, sender tokens, SIM sync

**Files:**
- Create: `modules/Lines/LinesModule.php` (id `lines`, nav `admin.lines.index`, permissions `lines.view` and `lines.manage`)
- Create: `modules/Lines/database/migrations/2026_12_17_000001_create_lines_tables.php`
- Create: `modules/Lines/Models/{SenderDevice,Line,PairingCode}.php`
- Create: `modules/Lines/Http/Middleware/AuthenticateSender.php`
- Create: `modules/Lines/Http/Controllers/Sender/{PairController,SimsController}.php`
- Create: `modules/Lines/Http/Controllers/App/PairingCodeController.php`
- Create: `modules/Lines/Services/SimSync.php`
- Create: `modules/Lines/routes/api.php`. Extend `ModuleServiceProvider` to mount `routes/api.php` with `Route::middleware('api')->prefix('api')`.
- Create: `modules/Lines/routes/public.php` (the `/app/api/*` session routes, middleware `web`, `auth`)
- Test: `tests/Feature/Lines/PairingTest.php`

**Schema:**
- `sender_devices`: `id`, `user_id` FK, `name`, `token_hash` (char 64, unique, sha256 of the plain token), `app_version`, `last_seen_at` nullable, `last_status` json nullable, `revoked_at` nullable, timestamps.
- `lines`:
  - Identity: `id`, `user_id` FK, `sender_device_id` FK, `subscription_id` int, `slot_index` int, `carrier` nullable, `label` (default `"SIM {slot_index+1}"`), unique (`sender_device_id`, `subscription_id`).
  - Subscription: `expires_at` nullable, `suspended_at` nullable, `max_receivers` nullable.
  - Alert state: `offline_alerted_at`, `battery_alerted_at`, `permission_alerted_at`, `sim_alerted_at`, `expiry_reminded_at`, all nullable.
  - `detached_at` nullable (set when the SIM is gone), timestamps.
- `pairing_codes`: `id`, `user_id` FK, `code` char 8 unique (uppercase, no 0/O/1/I), `expires_at` (+10 minutes), `used_at` nullable, timestamps.

**Interfaces:**
- Produces:
  - `Line::status(): string`: `'suspended'` if `suspended_at`, else `'active'` if `expires_at` is in the future, else `'expired'`.
  - `Line::isActive(): bool`
  - `Line::isOnline(): bool`: the sender's `last_seen_at` is within `Settings::get('offline_minutes', 30)` minutes.
  - `Line::toDTO(): array` (LineDTO; `key_set_version` is filled once Task 3 exists).
  - `SenderDevice::issueToken(): string` returns the plain token once and stores only its hash.
  - `SimSync::sync(SenderDevice $d, array $sims): Collection<Line>` creates new lines, re-attaches existing ones (clearing `detached_at`), and sets `detached_at = now()` on lines whose SIM is missing from the list.
  - Middleware alias `sender`: resolves `$request->attributes->get('sender')` as a `SenderDevice`, rejects revoked tokens with 401, and touches `last_seen_at`.
- New lines start expired (`expires_at = null`). If `Settings::get('trial_days', 0) > 0`, a new line gets `expires_at = now()->addDays(trial_days)`, logged as a `trial` extension once Task 7 exists. Until then, just set `expires_at`.

- [ ] **Step 1: Write the failing tests** in `PairingTest`:
  - `test_customer_gets_pairing_code`: POST `/app/api/pairing-codes` returns 201, `code` matches `/^[A-HJ-NP-Z2-9]{8}$/`, and `expires_at` ≈ now+10m.
  - `test_pair_with_valid_code_returns_token_and_one_line_per_sim`: two sims produce 2 lines with slot_index 0 and 1, and the code is marked used.
  - `test_pair_rejects_used_or_expired_code`: 422 in both cases.
  - `test_sender_token_authenticates_and_revoked_token_is_401`
  - `test_sims_sync_detaches_missing_sim_and_reattaches_on_return`
  - `test_customer_cannot_see_other_customers_lines`: `GET /app/api/lines` returns only the user's own lines.
- [ ] **Step 2:** Run `php artisan test --filter=PairingTest`. Expected: FAIL.
- [ ] **Step 3:** Implement the schema, models, middleware, controllers and `SimSync` with the signatures above. Pairing is wrapped in a DB transaction with `lockForUpdate` on the code row. Rate limits: `throttle:10,1` on `/api/sender/pair` and `throttle:5,1` on pairing-code creation.
- [ ] **Step 4:** Run the tests. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(lines): sender pairing, tokens and SIM sync`.

---

### Task 3: Receivers: devices, per-line limits, public keys

**Files:**
- Create: `modules/Relay/RelayModule.php` (id `relay`, no nav)
- Create: `modules/Relay/database/migrations/2026_12_17_000002_create_receivers_tables.php`
- Create: `modules/Relay/Models/ReceiverDevice.php`
- Create: `modules/Relay/Services/ReceiverAttachment.php`
- Create: `modules/Relay/Http/Controllers/App/DeviceController.php`
- Create: `modules/Relay/Http/Controllers/Sender/KeysController.php`
- Create: `modules/Relay/routes/{api.php,public.php}`
- Modify: `modules/Lines/Models/Line.php` adds `receivers()` and `keySetVersion()`.
- Test: `tests/Feature/Relay/ReceiversTest.php`

**Schema:**
- `receiver_devices`: `id`, `user_id` FK, `name`, `public_key` (base64, must decode to exactly 32 bytes), `push_endpoint` text nullable, `push_p256dh`, `push_auth`, `push_failed_at` nullable, `user_agent` nullable, `last_seen_at` nullable, `revoked_at` nullable, timestamps.
- `line_receiver`: `line_id`, `receiver_device_id`, primary key on the pair, `created_at`.

**Interfaces:**
- Produces:
  - `Line::maxReceivers(): int`: `max_receivers ?? Settings::get('default_max_receivers', 3)`.
  - `Line::activeReceivers(): Collection<ReceiverDevice>`: attached and not revoked, ordered by id.
  - `Line::keySetVersion(): string`: the first 16 hex chars of sha256 of the sorted active receiver ids joined with commas, or `"empty"` when there are none.
  - `ReceiverAttachment::attachToAllLines(ReceiverDevice $d): array{attached:int[], full:int[]}`: attaches to every line of `$d->user_id` that has fewer than `maxReceivers()` active receivers. Called on device registration and whenever a new line is created (hook into `SimSync`).
  - `ReceiverDevice::pushSubscription(): ?array` returns `{endpoint, keys:{p256dh, auth}}`, or null if `push_endpoint` is null.
  - Revoking a device sets `revoked_at` and detaches it from all lines.
- When an admin raises `max_receivers` (Task 9), call `ReceiverAttachment::attachToAllLines` for the user's unattached devices.

- [ ] **Step 1: Write the failing tests:**
  - `test_register_device_attaches_to_lines_with_capacity_and_reports_full_ones`: with a limit of 1 and an existing receiver, a second device's response has the line id in `full_line_ids`.
  - `test_public_key_must_be_32_bytes_base64`: 422 on a 31-byte key.
  - `test_keys_endpoint_returns_active_receivers_and_version`: the version changes after a device is revoked.
  - `test_device_routes_reject_other_users_device`: 403.
  - `test_new_line_auto_attaches_existing_devices`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement with the signatures above.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(relay): receiver devices, limits and key sets`.

---

### Task 4: Relay: event upload, envelopes, fetch and ack

**Files:**
- Create: `modules/Relay/database/migrations/2026_12_17_000003_create_events_tables.php`
- Create: `modules/Relay/Models/{LineEvent,EventEnvelope}.php`
- Create: `modules/Relay/Contracts/PushGateway.php`
- Create: `modules/Relay/Services/{EventIngest,FakePushGateway}.php` (the fake lives in `tests/Support` if preferred)
- Create: `modules/Relay/Http/Controllers/Sender/EventController.php`
- Create: `modules/Relay/Http/Controllers/App/EnvelopeController.php`
- Test: `tests/Feature/Relay/EventsTest.php`

**Schema:**
- `line_events`: `id`, `line_id` FK, `client_event_id` uuid, `type` string (`sms` now, `call` in phase 2), `received_at` (sender clock), `created_at` (server clock), unique (`line_id`, `client_event_id`).
- `event_envelopes`: `id`, `line_event_id` FK cascade, `receiver_device_id` FK, `ciphertext` mediumText, `push_status` enum `pending|sent|failed|skipped`, `push_attempts` tinyint, `push_error` nullable, `pushed_at` nullable (set by the gateway on `sent`; Task 9 uses it for latency), `delivered_at` nullable, `created_at`.

**Interfaces:**
- Consumes: `Line::isActive()`, `Line::keySetVersion()` and `Line::activeReceivers()` (Tasks 2–3).
- Produces:
  - `interface PushGateway { public function sendEnvelopes(Collection $envelopes): void; public function sendAlert(Line $line, string $code, array $text): void; }`. It updates each envelope's `push_status`, `push_attempts` and `push_error`. Bound in `RelayModule::boot` to the WebPush implementation (Task 5) and swapped for `FakePushGateway` in tests.
  - `EventIngest::ingest(Line $line, array $validated): array{event: LineEvent, created: bool}` with these rules, in order:
    1. Line inactive: throw `LineInactive`, which maps to 402.
    2. Existing `client_event_id`: return it with `created=false`, which maps to 200, and send no push again.
    3. `key_set_version` ≠ current, or the envelope receiver ids ≠ active receiver ids: throw `KeySetMismatch`, which maps to 409 with `{key_set_version, receivers}`.
    4. Otherwise store the event and envelopes in one transaction, then call `PushGateway::sendEnvelopes` **after the commit**, in the same request.
  - Limits: `ciphertext` max 16 KB each, at most 20 envelopes, `received_at` must be a valid ISO 8601 date.
  - Envelope fetch: only the device owner's, newest first, `before` cursor on id, limit 50.
  - Ack: sets `delivered_at`, and only for envelopes of that device.

- [ ] **Step 1: Write the failing tests:**
  - `test_upload_stores_event_and_one_envelope_per_receiver_and_pushes`: FakePushGateway recorded 2 envelopes.
  - `test_duplicate_client_event_id_returns_200_same_event_no_second_push`
  - `test_inactive_line_returns_402_and_stores_nothing`
  - `test_stale_key_set_returns_409_with_current_receivers`
  - `test_envelope_for_unattached_device_returns_409`
  - `test_receiver_fetches_only_own_envelopes_newest_first_and_acks`
  - `test_ciphertext_is_stored_byte_for_byte`: the server must not alter the ciphertext.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(relay): encrypted event ingest, fetch and ack`.

---

### Task 5: Web Push gateway, VAPID and retries

**Files:**
- Create: `modules/Relay/Services/WebPushGateway.php` (implements `PushGateway`)
- Create: `modules/Relay/Services/PushPayload.php`
- Create: `modules/Relay/Console/{GenerateVapidKeys,RetryPushes}.php`
- Modify: `modules/Relay/RelayModule.php` (binding and schedule)
- Test: `tests/Unit/Relay/PushPayloadTest.php`, `tests/Feature/Relay/WebPushGatewayTest.php`

**Interfaces:**
- Produces:
  - `PushPayload::forEnvelope(EventEnvelope $e): string` returns JSON per the contract, and switches to the `fetch:true` form when the full JSON exceeds **3,000 bytes**.
  - `PushPayload::forAlert(Line $l, string $code, array $text): string`.
  - `WebPushGateway` is built with VAPID `{subject: 'mailto:'.Settings::get('vapid_contact'), publicKey, privateKey}`, taken from settings `vapid_public` and `vapid_private`. `RelayModule` exposes the public key to the receiver page through Inertia shared props (`vapidPublicKey`).
  - `WebPushGateway` sends with options `TTL = 86400` and `urgency = 'high'`. It queues every envelope and calls `flush()` once, so receivers are sent in parallel.
  - Push results:
    - Success: `sent`.
    - `isSubscriptionExpired()`: the device gets `push_endpoint = null` and `push_failed_at = now()`, and the envelope is `failed` with no retry.
    - Any other failure: `failed` and `push_attempts++`.
  - Envelopes whose device has no `push_endpoint` are marked `skipped`. The page fetches them on open.
  - Command `simping:vapid {--force}` generates keys into settings once. Without `--force` it refuses to overwrite.
  - Command `simping:retry-pushes` runs every minute. It re-sends `failed` envelopes with `push_attempts < 5`, created in the last 10 minutes, and not delivered.
  - `POST /app/api/devices/{device}/test-push` sends an alert with code `test`.

- [ ] **Step 1: Write the failing tests:**
  - `PushPayloadTest::test_small_ciphertext_is_inlined`
  - `PushPayloadTest::test_payload_over_3000_bytes_switches_to_fetch`
  - `WebPushGatewayTest::test_expired_subscription_nulls_endpoint_and_others_still_sent`: inject a fake `Minishlink\WebPush\WebPush` (a subclass whose `flush()` yields `MessageSentReport`s built with PSR-7 responses 201 and 410).
  - `WebPushGatewayTest::test_retry_command_resends_failed_under_5_attempts_only`
  - `test_vapid_command_refuses_to_overwrite_without_force`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Construct `WebPush` through a small factory bound in the container, so tests can swap it.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(relay): web push gateway with retries`.

---

### Task 6: Heartbeat, sender health alerts, expiry reminders

**Files:**
- Create: `modules/Lines/Http/Controllers/Sender/HeartbeatController.php`
- Create: `modules/Lines/Services/HealthAlerts.php`
- Create: `modules/Lines/Console/{CheckSenders,RemindExpiring}.php`
- Modify: `modules/Lines/LinesModule.php` (schedules)
- Test: `tests/Feature/Lines/HealthTest.php`

**Interfaces:**
- Consumes: `PushGateway::sendAlert` (Task 4).
- Produces:
  - The heartbeat stores `last_status`, touches `last_seen_at`, calls `SimSync`-style detach checks using `sims_present`, and returns LineDTOs plus `latest_app_version` and `apk_url` from settings.
  - `HealthAlerts::evaluate(SenderDevice $d): void`, called on each heartbeat. Each alert fires **once per episode**: it sets the matching `*_alerted_at` column on the line and clears it when the condition recovers.
    - `battery` when `battery < Settings::get('battery_alert_percent', 15)` and not `charging`.
    - `permission` when `sms_permission = false`.
    - `sim` when the line's `subscription_id` is not in `sims_present`.
  - `simping:check-senders` (every minute): lines whose sender `last_seen_at < now - offline_minutes` and whose `offline_alerted_at` is null get an `offline` alert, and the column is set. Any heartbeat clears `offline_alerted_at`.
  - `simping:remind-expiring` (hourly): active lines expiring within `Settings::get('reminder_days', 3)` days with `expiry_reminded_at` null get an `expiry` alert. The column is cleared whenever the line is extended (Task 7).
  - Alert texts live in `lang/{ar,en}.json` with keys `alert.offline`, `alert.battery`, `alert.permission`, `alert.sim`, `alert.expiry` and `alert.test`. Each text includes the line label.

- [ ] **Step 1: Write the failing tests:**
  - `test_heartbeat_updates_last_seen_and_returns_lines`
  - `test_offline_alert_sent_once_until_sender_returns`: run the command twice and expect 1 alert, then a heartbeat, then go offline again and expect a 2nd alert.
  - `test_low_battery_alert_once_and_not_when_charging`
  - `test_sms_permission_lost_alert`
  - `test_missing_sim_alert`
  - `test_expiry_reminder_once`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(lines): heartbeat and health alerts`.

---

### Task 7: Billing: extensions, manual activation, vouchers

**Files:**
- Create: `modules/Billing/BillingModule.php` (id `billing`, nav `admin.billing.vouchers.index`, permissions `billing.view` and `billing.manage`)
- Create: `modules/Billing/database/migrations/2026_12_17_000004_create_billing_tables.php`
- Create: `modules/Billing/Models/{LineExtension,Voucher}.php`
- Create: `modules/Billing/Services/{Extender,VoucherService}.php`
- Create: `modules/Billing/Http/Controllers/App/VoucherRedeemController.php`
- Test: `tests/Feature/Billing/ExtensionTest.php`, `tests/Feature/Billing/VoucherTest.php`

**Schema:**
- `line_extensions`: `id`, `line_id` FK, `months` tinyint nullable, `days` smallint nullable, `source` enum `manual|voucher|usdt|trial`, `reference` nullable (voucher code or txid), `note` nullable, `admin_id` nullable, `expires_before` nullable, `expires_after`, `created_at`.
- `vouchers`: `id`, `code` char 12 unique (formatted `XXXX-XXXX-XXXX` on display, stored without dashes), `months` tinyint, `batch` string, `created_by` FK, `redeemed_by` nullable FK, `line_id` nullable FK, `redeemed_at` nullable, timestamps.

**Interfaces:**
- Produces:
  - `Extender::extend(Line $line, int $months, string $source, ?string $reference = null, ?string $note = null, ?User $admin = null): LineExtension`. The new `expires_at` is `max(now, current expires_at)->addMonthsNoOverflow($months)`. It clears `expiry_reminded_at` and writes the log row, all in one transaction.
  - `Extender::extendDays(...)`: the same, for trials.
  - `VoucherService::generate(int $count, int $months, string $batch, User $admin): Collection<Voucher>`, with codes from `random_int` over the alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`.
  - `VoucherService::redeem(string $code, Line $line, User $user): Line`:
    - Normalises the code (uppercase, strips dashes and spaces).
    - Locks the row with `lockForUpdate`.
    - Fails with 422 if the voucher was already redeemed or the line isn't the user's.
  - `VoucherService::exportCsv(string $batch): StreamedResponse`.
  - Redeeming is rate limited with `throttle:10,1` per user.

- [ ] **Step 1: Write the failing tests:**
  - `test_extend_from_now_when_expired_and_from_expiry_when_active`
  - `test_extension_logged_with_source_and_admin`
  - `test_voucher_redeem_extends_line_and_cannot_be_reused`
  - `test_voucher_code_normalisation_accepts_dashes_and_lowercase`
  - `test_cannot_redeem_onto_another_users_line`
  - `test_generate_creates_unique_codes`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Wire the trial in `SimSync` through `Extender::extendDays`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(billing): extensions and vouchers`.

---

### Task 8: USDT TRC20 invoices and payment watcher

**Files:**
- Create: `modules/Billing/database/migrations/2026_12_17_000005_create_usdt_tables.php`
- Create: `modules/Billing/Models/{UsdtInvoice,UsdtTransfer}.php`
- Create: `modules/Billing/Services/{InvoiceService,TronGridClient,UsdtMatcher}.php`
- Create: `modules/Billing/Console/WatchUsdt.php`
- Create: `modules/Billing/Http/Controllers/App/InvoiceController.php`
- Test: `tests/Feature/Billing/UsdtTest.php`, plus the fixture `tests/Fixtures/trongrid_trc20.json`

**Schema:**
- `usdt_invoices`: `id`, `user_id` FK, `line_id` FK, `months`, `amount_micro` bigint, `status` enum `pending|paid|expired`, `expires_at`, `paid_at` nullable, `txid` nullable, timestamps. Index (`status`, `amount_micro`).
- `usdt_transfers`: `txid` string primary, `from_address`, `amount_micro` bigint, `block_timestamp` datetime, `invoice_id` nullable FK, `status` enum `matched|review|resolved`, `review_reason` nullable, `resolved_by` nullable, timestamps.

**Interfaces:**
- Consumes: `Extender::extend(..., 'usdt', $txid)` (Task 7).
- Produces:
  - `InvoiceService::create(Line $line, int $months, User $user): UsdtInvoice`:
    - `amount_micro = Settings::get('price_micro_per_month') * months + n * 100`, where `n` is a random integer from 1 to 9999, unique among `pending` invoices (retry on collision).
    - Expires after `Settings::get('invoice_minutes', 60)` minutes.
    - Fails with 422 if `usdt_address` or `price_micro_per_month` is unset.
  - `TronGridClient::incoming(string $address, int $sinceMs): array<array{txid, from, amount_micro:int, block_timestamp_ms:int}>`:
    - Calls `GET https://api.trongrid.io/v1/accounts/{address}/transactions/trc20` with `only_to=true`, `only_confirmed=true`, `contract_address=TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t`, `min_timestamp={sinceMs}`, `limit=200`.
    - Sends the header `TRON-PRO-API-KEY` from setting `trongrid_api_key`.
    - Maps `transaction_id`, `from`, `value` (6-decimal integer string) and `block_timestamp`.
    - Drops any item whose `token_info.address` is not the pinned contract.
    - **Before writing the fixture, verify the response shape against the current TronGrid docs.**
  - `UsdtMatcher::process(array $transfer): void`:
    1. An existing `txid` is a no-op.
    2. Otherwise, look for a pending invoice with equal `amount_micro`, whose `created_at ≤ block time ≤ expires_at`. If found: `matched`, the invoice is `paid`, and `Extender::extend` runs.
    3. An equal amount on an invoice that is already expired becomes `review` with reason `late`.
    4. No match becomes `review` with reason `no_invoice`.
  - All of it runs inside a DB transaction.
  - `simping:watch-usdt` runs every minute `withoutOverlapping()`:
    - It reads cursor setting `usdt_cursor_ms`, starting at now−1h on first run.
    - It stores the max block timestamp it has seen.
    - It also marks pending invoices past `expires_at` as `expired`.
  - Admin "resolve" (Task 9) lets staff attach a `review` transfer to a line manually, which calls `Extender::extend` with `source='usdt'`.

- [ ] **Step 1: Write the failing tests:**
  - `test_invoice_amount_is_unique_among_pending`
  - `test_exact_payment_marks_invoice_paid_and_extends_line`: uses `Http::fake` with the fixture.
  - `test_same_txid_twice_credits_once`
  - `test_wrong_amount_goes_to_review_no_credit`
  - `test_late_payment_goes_to_review_reason_late`
  - `test_foreign_token_contract_is_ignored`
  - `test_watch_advances_cursor_and_expires_old_invoices`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(billing): USDT TRC20 invoices and watcher`.

---

### Task 9: Admin panel pages (Inertia React, tasharok style)

**Files:**
- Create: `modules/Lines/routes/admin.php`, `modules/Lines/Http/Controllers/Admin/{CustomerController,LineController}.php`, `modules/Lines/ui/pages/{Customers,CustomerShow,Index,Show}.tsx`
- Create: `modules/Billing/routes/admin.php`, `modules/Billing/Http/Controllers/Admin/{VoucherController,PaymentController}.php`, `modules/Billing/ui/pages/{Vouchers,Payments}.tsx`
- Create: `modules/Dashboard/Http/Controllers/DashboardController.php`, `modules/Dashboard/ui/pages/Index.tsx`
- Modify: `modules/Settings` adds a "SimPing" section with these keys:
  - `price_micro_per_month` (edited as a decimal USDT value), `usdt_address`, `trongrid_api_key`
  - `default_max_receivers`, `offline_minutes`, `battery_alert_percent`, `reminder_days`, `invoice_minutes`, `trial_days`
  - `latest_app_version`, `apk_url`, `vapid_contact`
  - The VAPID public key is shown read-only.
- Test: `tests/Feature/Admin/AdminPagesTest.php`

**Interfaces:**
- Consumes: `Extender`, `VoucherService`, `UsdtMatcher` resolve, `ReceiverAttachment` (Tasks 3, 7, 8).
- Produces the following admin actions, each permission-gated:
  - **Customers:** search by email or name; suspend or unsuspend a customer (suspending sets `suspended_at` on all of their lines); delete a customer with confirmation.
  - **Lines:** list with filters (status, online); line detail shows status, `last_status` (battery, network, permission, app version), receivers count over the limit, and the extension history.
  - **Line actions:** extend N months with a note; suspend; set `max_receivers`; revoke a sender or receiver device.
  - **Vouchers:** generate a batch, list by batch, export CSV.
  - **Payments:** list invoices and transfers; the review queue has a "resolve onto line" action.
  - **Dashboard:**
    - Counts of customers, active lines, expired lines and offline senders.
    - Events in the last 24 hours.
    - Median push latency over the last 24 hours: envelope `pushed_at − created_at`.
- **No admin page or JSON response may include `ciphertext`.** A test asserts this.

- [ ] **Step 1: Write the failing tests:**
  - `test_admin_can_extend_line_manually_and_it_is_logged`
  - `test_admin_without_billing_manage_cannot_generate_vouchers`: 403.
  - `test_resolve_review_transfer_extends_line`
  - `test_raising_max_receivers_attaches_waiting_devices`
  - `test_no_admin_response_contains_ciphertext`: seed an envelope with a marker ciphertext, crawl every admin GET route, and assert the marker string is absent.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the controllers and the React pages, reusing tasharok's `AdminLayout`, table, form and confirm components. Admin text goes through `lang/{ar,en}.json`.
- [ ] **Step 4:** Run `php artisan test`, `npm run typecheck` and `npm run build`. Expected: all pass.
- [ ] **Step 5:** Commit: `feat(admin): customers, lines, vouchers, payments, dashboard`.

---

### Task 10: Data retention

**Files:**
- Create: `modules/Relay/Console/PurgeData.php` (scheduled hourly in `RelayModule`)
- Test: `tests/Feature/Relay/RetentionTest.php`

**Interfaces:**
- Produces `simping:purge`, which runs in batches of 1,000 to stay inside shared-hosting limits:
  - Delete envelopes with `delivered_at` set.
  - Delete undelivered envelopes older than `Settings::get('undelivered_days', 7)` days.
  - Delete `line_events` older than `Settings::get('event_meta_days', 30)` days.
  - Delete `pairing_codes` older than 1 day.
  - Delete expired `pending` invoices older than 30 days.

- [ ] **Step 1: Write the failing tests:**
  - `test_delivered_envelopes_are_deleted`
  - `test_undelivered_envelopes_deleted_after_7_days_not_before`
  - `test_event_metadata_deleted_after_30_days`
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat(relay): retention purge`.

---

### Task 11: Deployment to cPanel without Terminal

**Files:**
- Create: `.github/workflows/deploy.yml`
- Create: `app/Console/Commands/PostDeploy.php`
- Create: `docs/DEPLOY.md` (Arabic, same style as tasharok's)
- Create: root `.htaccess` that forwards to `public/`, copied from tasharok.
- Test: `tests/Feature/PostDeployTest.php`

**Interfaces:**
- Produces:
  - The workflow is the same as tasharok's up to "Build frontend". After that, instead of SSH and rsync, it uploads over **FTP** with `SamKirkland/FTP-Deploy-Action` (pin the current v4 tag) to `/home/<user>/simping/`.
    - It excludes `.git*`, `node_modules`, `tests`, `.env`, `storage/**` and `bootstrap/cache/*.php`.
    - It uploads one extra file last: `deploy/pending`, containing the commit SHA.
    - Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`.
  - `simping:post-deploy`, scheduled `everyMinute()->withoutOverlapping()` in `routes/console.php`, does nothing unless `base_path('deploy/pending')` exists. When it does:
    1. Creates the `storage/*` and `bootstrap/cache` directories.
    2. Runs `optimize:clear`, then `migrate --force`, then the roles seeder.
    3. If no `super-admin` exists and `.env` has `SIMPING_ADMIN_EMAIL` and `SIMPING_ADMIN_PASSWORD`, creates that admin.
    4. If `vapid_public` is unset, runs `simping:vapid`.
    5. Runs `optimize`.
    6. Deletes the marker and logs the SHA to `storage/logs/deploy.log`.
    - On exception, it keeps the marker, logs the error and exits 1, so the next minute retries.
  - `DEPLOY.md` covers the one-time steps:
    - Create the MySQL database and its user.
    - Upload `.env`. The `APP_KEY` is generated on the developer's machine with `php artisan key:generate --show` and pasted in.
    - Set the subdomain's document root to `simping/public`.
    - Turn on AutoSSL.
    - Add the cron job: `* * * * * /usr/local/bin/php /home/<user>/simping/artisan schedule:run >> /dev/null 2>&1`. The PHP binary path is taken from cPanel's "MultiPHP" page.
    - Remove `SIMPING_ADMIN_PASSWORD` from `.env` after the first login.

- [ ] **Step 1: Write the failing tests:**
  - `test_post_deploy_does_nothing_without_marker`
  - `test_post_deploy_migrates_creates_admin_and_removes_marker`
  - `test_post_deploy_keeps_marker_on_failure`: force a failing migration through a mocked `Artisan` call.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the command, the workflow and the docs.
- [ ] **Step 4:** Run `php artisan test`. Expected: PASS. Then validate the workflow YAML with `actionlint` if it's available, otherwise by review.
- [ ] **Step 5:** Commit: `chore(deploy): FTP deploy with cron post-deploy`.
