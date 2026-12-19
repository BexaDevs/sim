# SimPing Android Sender Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the Android sender app (APK). It sits in the phone that holds the SIM, seals every incoming SMS to each of the line's receivers, and uploads it. GitHub Actions builds and signs it, and the server serves it from `s.bexaplus.com`.

**Architecture:**
- **Source and build.** A Kotlin and Jetpack Compose app lives in `android/` in the same repo. A GitHub Actions workflow tests it, signs it with a keystore kept in repository secrets, and uploads a `simping-apk` artifact.
- **Getting the APK onto the server.** The server already pulls `simping-build` with cron. A twin command, `simping:pull-apk`, fetches the newest `simping-apk` artifact, serves it at `/download/simping.apk`, and records its version so heartbeats can offer updates.
- **What happens to an SMS on the phone:**
  1. A manifest `SMS_RECEIVED` receiver joins the parts of the message.
  2. It stores the message encrypted with an Android Keystore key, in a Room queue.
  3. A WorkManager job drains the queue: it seals the message per receiver (libsodium `crypto_box_seal`) and posts it to `/api/sender/lines/{line}/events`.
- **Staying visible and alive.** A `specialUse` foreground service keeps the app alive and shows the permanent notification (spec anti-goal 4). A periodic worker sends heartbeats.

**Tech Stack:**
- Kotlin 2.x, Android Gradle Plugin 8.x, Gradle 8.14.3 wrapper, JDK 17 in CI (JDK 21 locally).
- Jetpack Compose (Material 3), Room, WorkManager.
- OkHttp and kotlinx.serialization.
- lazysodium-android with JNA; tests use lazysodium-java.
- zxing-android-embedded for QR scanning.
- JUnit 4 and OkHttp MockWebServer.
- Server side: Laravel 12, the same as Plan 1.

**Spec:** `docs/superpowers/specs/2026-12-06-sms-relay-design.md` (§4, §5.1, §6, §7, §8, §14). API contract: `docs/superpowers/plans/2026-12-17-simping-server.md`, "API contract", including the ciphertext format Plan 2 added.

## Global Constraints

- **Package and versions.**
  - Package: `com.bexaplus.simping`. App name: `SimPing`.
  - `minSdk 26`, `targetSdk 35`, `compileSdk 35`.
  - `versionCode` = the CI run number, `versionName` = `1.0.<run number>`. Local builds use `1` and `1.0.0-dev`.
- **Server.** `BuildConfig.SERVER_URL = "https://s.bexaplus.com"`. A pairing QR naming any other host is refused, so a QR code cannot send someone's SMS to another server.
- **Plaintext never leaves the phone unsealed, and is never stored unencrypted:**
  - Queue rows and the sender token are AES-GCM encrypted with a non-exportable Android Keystore key.
  - No SMS sender or body ever goes to Logcat, crash reports or analytics. There are no analytics.
- **Ciphertext** (binding, from Plan 2): `crypto_box_seal` of UTF-8 JSON `{"v":1,"from":string,"body":string}` to the receiver's X25519 public key, in standard base64 with padding. Test vectors: `tests/Fixtures/sealed_box.json`.
- **Permanent notification** (spec anti-goal 4). While paired it is always shown:
  - Arabic: «SimPing: رسائل هذا الجوال تُحوَّل إلى حساب :email».
  - English: "SimPing: this phone's SMS are forwarded to :email".
  - It cannot be dismissed while the service runs.
- **No Google Play Services and no Firebase.** zxing for QR, no ML Kit.
- **UI languages:** Arabic (default, RTL) and English, following the phone's language.
- **Heartbeat** every 15 minutes (WorkManager minimum), plus one at service start. This sits within the spec's 5–15 minute range and below the 30-minute offline alert.
- **The signing key:**
  - The owner generates it locally with `keytool` and keeps the file plus a backup.
  - CI receives it only as the secrets `ANDROID_KEYSTORE_B64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS` and `ANDROID_KEY_PASSWORD`.
  - It is never committed.

## Review Focus

1. **A multi-part SMS arrives as several PDUs.** The receiver gets one message with the parts joined in order, not several messages (Task 5).
2. **Dual-SIM phone.** An SMS on SIM 2 goes to SIM 2's line, matched by subscription id. An SMS on a SIM the server has no line for triggers a SIM sync and is then sent, not dropped (Task 5).
3. **The phone is offline, or reboots, when the SMS arrives.** The message waits in the encrypted queue and is sent when the network returns, oldest first, and still after a reboot (Tasks 5, 6).
4. **The receiver set changes between fetching keys and uploading (409).** The message is resealed for exactly the new receiver set, once. It is never sent sealed to a removed device (Task 5).
5. **The line is expired (402) or the token is revoked (401).** A 402 drops that message and shows the line as inactive, with no endless retry. A 401 clears pairing and shows the pair screen (Tasks 4, 5, 7).

---

### Task 1: Server: account in pairing, APK pull and download

**Files:**
- Modify: `modules/Lines/Http/Controllers/Sender/PairController.php` (response gains `account`)
- Create: `app/Console/Commands/PullApk.php`
- Create: `app/Http/Controllers/ApkDownloadController.php`, plus a route in `routes/web.php`
- Modify: `routes/console.php` (schedule `simping:pull-apk` every minute, `withoutOverlapping(10)`)
- Modify: `.github/workflows/deploy.yml` (exclude `/android` from `dist/`; skip runs when only `android/**` changed)
- Test: `tests/Feature/Lines/PairingTest.php`, `tests/Feature/PullApkTest.php`

**Interfaces:**
- Produces:
  - `POST /api/sender/pair` 201 is now `{token, account:{email}, lines}`.
  - `GET /download/simping.apk` streams `storage/app/apk/simping.apk` as `application/vnd.android.package-archive`, or returns 404 when there is none.
  - The `simping-apk` artifact holds `simping.apk` and `version.txt` (versionName).
  - After a pull: `Settings::get('latest_app_version')` is the new versionName, and `Settings::get('apk_url')` is `url('/download/simping.apk')`.
  - The installed artifact's sha is kept in `storage/app/apk/current`.

- [ ] **Step 1: Write the failing tests**
  - `test_pair_returns_account_email`: pairing returns `account.email` equal to the code owner's email.
  - `PullApkTest`, using `Http::fake` the same way `PullDeployTest` builds its zip fixtures:
    - `test_installs_newest_apk_and_sets_version_and_url`: the artifact zip holds `simping.apk` and `version.txt` = `1.0.7`. Afterwards the file exists, `latest_app_version` is `1.0.7`, `apk_url` ends with `/download/simping.apk`, `current` holds the sha, and the log line is `APK 1.0.7 <sha>` in `deploy.log`.
    - `test_same_sha_is_not_downloaded_again`: no archive request is made.
    - `test_zip_without_apk_is_refused_and_keeps_old_file`.
    - `test_no_token_does_nothing`.
  - `test_download_serves_apk_with_android_mime` and `test_download_404_without_apk`.
- [ ] **Step 2: Run them.** Run `OPENSSL_CONF=C:/xampp/apache/conf/openssl.cnf php artisan test --filter='Pair|PullApk|Download'`. Expected: the new tests FAIL.
- [ ] **Step 3: Implement.**
  - `PullApk` reuses `PullDeploy`'s artifact listing. Move `newestBuild`, `github()` and `log()` into a trait `App\Console\Commands\Concerns\PullsArtifacts` with the artifact name as a parameter.
  - Only the two named entries are read from the zip. Write the APK to a temp file, then `rename()` it over the old one, so a half-written APK is never served.
  - In `deploy.yml`:
    - add `/android` to the rsync excludes;
    - add `paths-ignore: ['android/**', '.github/workflows/android.yml']` to the push trigger.
- [ ] **Step 4: Run the whole PHP suite.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(server): APK pull, download route, account in pairing`.

### Task 2: Android project skeleton and CI

**Files:**
- Create: `android/settings.gradle.kts`, `android/build.gradle.kts`, `android/gradle.properties`, `android/gradle/libs.versions.toml`
- Create: `android/gradlew`, `android/gradlew.bat`, `android/gradle/wrapper/*`. Generate these with the cached Gradle 8.14.3 (`~/.gradle/wrapper/dists/gradle-8.14.3-all/*/gradle-8.14.3/bin/gradle wrapper --gradle-version 8.14.3`).
- Create: `android/app/build.gradle.kts`, `android/app/src/main/AndroidManifest.xml`, `android/app/src/main/java/com/bexaplus/simping/MainActivity.kt` (a Compose "SimPing" placeholder)
- Create: `android/app/src/main/res/values/strings.xml` (English), `values-ar/strings.xml`, and the launcher icon from `resources/icons/icon.svg` as a vector drawable
- Create: `.github/workflows/android.yml`
- Modify: `.gitignore` (`android/.gradle`, `android/build`, `android/app/build`, `android/local.properties`, `*.jks`, `*.keystore`)
- Test: `android/app/src/test/java/com/bexaplus/simping/SmokeTest.kt`

**Interfaces:**
- Produces:
  - Gradle tasks `testDebugUnitTest` and `assembleRelease`.
  - Signing reads the environment variables `SIMPING_KEYSTORE` (a file path), `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS` and `ANDROID_KEY_PASSWORD`. When they are missing, release falls back to debug signing so local builds work. CI refuses to upload an artifact signed that way.
  - `BuildConfig.SERVER_URL`. `BuildConfig.VERSION_NAME` comes from `-PversionCode` / `-PversionName`.
- [ ] **Step 1:** Write `SmokeTest` asserting `BuildConfig.SERVER_URL == "https://s.bexaplus.com"`. Run `cd android && ./gradlew testDebugUnitTest`. Expected: FAIL (compile error) until the skeleton exists.
- [ ] **Step 2:** Create the skeleton. Run `./gradlew testDebugUnitTest assembleDebug`. Expected: PASS, and `app-debug.apk` is built.
- [ ] **Step 3: Write `android.yml`.**
  - Triggers: `push` to `main` with `paths: ['android/**', '.github/workflows/android.yml']`, and `workflow_dispatch`.
  - Steps:
    1. `actions/setup-java` with temurin 17, then `gradle/actions/setup-gradle`.
    2. `./gradlew testDebugUnitTest`.
    3. Decode `ANDROID_KEYSTORE_B64` to `$RUNNER_TEMP/simping.jks`, and fail with a clear message if the secret is empty.
    4. `./gradlew assembleRelease -PversionCode=${{ github.run_number }} -PversionName=1.0.${{ github.run_number }}`.
    5. Verify the signature: `apksigner verify --print-certs`, and print the SHA-256.
    6. Copy the APK to `out/simping.apk` and write `out/version.txt`.
    7. `upload-artifact@v7` with name `simping-apk` and `retention-days: 30`.
- [ ] **Step 4: Commit** `feat(android): project skeleton and CI build`.

### Task 3: Sealing and the local vault

**Files:**
- Create: `android/app/src/main/java/com/bexaplus/simping/crypto/SealedBox.kt`, `MessageCodec.kt`, `Vault.kt`
- Test: `android/app/src/test/java/com/bexaplus/simping/crypto/SealedBoxTest.kt`, `VaultTest.kt`
- Copy: `tests/Fixtures/sealed_box.json` → `android/app/src/test/resources/sealed_box.json`. A test asserts the two files are byte-identical, so the fixture cannot drift.

**Interfaces:**
- Produces:
  - `class SealedBox(sodium: com.goterl.lazysodium.LazySodium) { fun seal(plain: ByteArray, publicKeyB64: String): String }`. It returns standard base64 with padding.
  - `object MessageCodec { fun encode(from: String, body: String): ByteArray }` produces exactly `{"v":1,"from":…,"body":…}` in UTF-8, with kotlinx.serialization escaping.
  - `class Vault(keyProvider: () -> javax.crypto.SecretKey) { fun encrypt(plain: ByteArray): ByteArray; fun decrypt(blob: ByteArray): ByteArray }`. It uses AES/GCM/NoPadding and a random 12-byte IV prepended to the blob. Production uses an `AndroidKeyStore` key with alias `simping-vault`; tests use a plain AES key.
- [ ] **Step 1: Write the failing tests.**
  - `seal_then_open_with_fixture_private_key_gives_codec_json`. Cases: Arabic «رمز التحقق 4829», Turkish "Şifre 482913", a body with quotes and a newline, and a 1,000-character body. The test opens with lazysodium-java's `cryptoBoxSealOpen`.
  - `ciphertext_is_standard_base64_with_padding`.
  - `different_seal_each_time`.
  - `vault_roundtrip`.
  - `vault_tampered_blob_throws`.
  - `fixture_copy_matches_server_fixture`.
- [ ] **Step 2: Run them.** Run `./gradlew testDebugUnitTest --tests '*crypto*'`. Expected: FAIL.
- [ ] **Step 3: Implement.** The app depends on lazysodium-android with `net.java.dev.jna:jna:<v>@aar`. Tests depend on lazysodium-java and desktop JNA. Check the current coordinates with Context7 or Maven Central at implementation time.
- [ ] **Step 4: Run them.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(android): sealed box, message codec, vault`.

### Task 4: API client

**Files:**
- Create: `android/app/src/main/java/com/bexaplus/simping/api/{Dto.kt, SimPingApi.kt}`
- Test: `android/app/src/test/java/com/bexaplus/simping/api/SimPingApiTest.kt` (MockWebServer)

**Interfaces:**
- Consumes: the API contract table in the Plan 1 doc, plus Task 1's `account`.
- Produces:
  - **DTOs:** `LineDto`, `KeySet(keySetVersion: String, receivers: List<ReceiverKey(id: Long, publicKey: String)>)`, `SimInfo(subscriptionId: Int, slotIndex: Int, carrier: String?)`, `PairResult(token, accountEmail, lines)`, `HeartbeatResult(lines, latestAppVersion: String?, apkUrl: String?)`.
  - **Upload results:** `sealed interface UploadResult { Stored; KeysChanged(KeySet); LineInactive; Unauthorized; Failed(retryable: Boolean) }`.
  - **The client:** `class SimPingApi(baseUrl: HttpUrl, client: OkHttpClient, token: () -> String?)` with the suspend functions `pair(code, deviceName, appVersion, sims): PairResult`, `syncSims(sims): List<LineDto>`, `keys(lineId): KeySet`, `upload(lineId, clientEventId, receivedAt, keySetVersion, envelopes: List<Pair<Long,String>>): UploadResult`, `heartbeat(body: HeartbeatBody): HeartbeatResult`.
  - **Errors:** a 401 on any call throws `UnauthorizedException`. A 422 on pair throws `PairRejected(code)`.
- [ ] **Step 1: Write the failing tests.**
  - `pair_posts_contract_body_and_parses_token_account_lines`.
  - `upload_201_and_200_are_Stored`.
  - `upload_409_returns_KeysChanged_with_new_receivers`.
  - `upload_402_is_LineInactive`.
  - `upload_401_is_Unauthorized`.
  - `upload_500_and_timeout_are_retryable_Failed`.
  - `upload_422_is_not_retryable`.
  - `every_sender_call_sends_bearer_token`.
  - `heartbeat_parses_latest_version_and_apk_url`.
- [ ] **Step 2: Run them.** Expected: FAIL. **Step 3: Implement.** **Step 4: Run them.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(android): API client`.

### Task 5: Relay core: assembling, queueing, uploading

**Files:**
- Create: `android/app/src/main/java/com/bexaplus/simping/relay/{Sms.kt, SmsAssembler.kt, PendingEvent.kt (Room entity), RelayDb.kt, Relay.kt, KeyCache.kt, LineMap.kt}`
- Test: `android/app/src/test/java/com/bexaplus/simping/relay/{SmsAssemblerTest.kt, RelayTest.kt}`

**Interfaces:**
- Consumes: `SealedBox`, `MessageCodec`, `Vault` (Task 3); `SimPingApi` and `UploadResult` (Task 4).
- Produces:
  - `data class SmsPart(subscriptionId: Int, from: String, body: String, timestampMillis: Long)`.
  - `object SmsAssembler { fun assemble(parts: List<SmsPart>): List<Sms> }`. It groups by (subscriptionId, from), keeps the parts' order, joins the bodies, and takes the earliest timestamp.
  - `data class Sms(subscriptionId: Int, from: String, body: String, receivedAtMillis: Long)`.
  - `class Relay(api, sealer: SealedBox, vault: Vault, db: RelayDb, keys: KeyCache, lines: LineMap, sims: () -> List<SimInfo>)` with:
    - `suspend fun enqueue(sms: Sms)`: stores the row with a new UUID `client_event_id` and the vault-encrypted `MessageCodec` bytes. Nothing is stored in plaintext.
    - `suspend fun drain(): DrainResult(sent: Int, keep: Int, dropped: Int)`: oldest first.
- **Rules for `drain`:**
  - **No line for the subscription:** call `syncSims` once per drain, then map again. If there is still no line, keep the message, and drop it after 24 hours.
  - **Before uploading:** refresh `keys` when it is absent from the cache. Seal for every receiver.
  - **`KeysChanged`:** store the new keys, reseal for exactly that set, and upload once more. If it changes again, keep the message for the next drain.
  - **`Stored`:** delete the row. **`LineInactive`:** delete the row and mark the line inactive in `LineMap`. **`Failed(retryable)`:** keep the message and increment its attempts. **`Failed(not retryable)`:** delete the row. **`Unauthorized`:** stop the drain and return the signal `unpaired`.
  - **A line with no receivers** (empty key set): keep the message, since a receiver may register soon. Drop it after 24 hours.
- [ ] **Step 1: Write the failing tests** (fake API, in-memory Room through Robolectric or a fake DAO interface; prefer the DAO interface):
  - `assembler_joins_multipart_in_order_and_splits_by_sender_and_sim`.
  - `drain_seals_one_envelope_per_receiver_and_deletes_on_Stored`. A fake sealer records the keys it was asked to seal to.
  - `drain_on_KeysChanged_reseals_for_new_set_only_never_for_removed_receiver`.
  - `drain_on_LineInactive_drops_and_marks_line`.
  - `drain_keeps_on_retryable_failure_and_sends_oldest_first_next_time`.
  - `unknown_sim_triggers_sim_sync_then_sends`.
  - `stored_row_contains_no_plaintext`: the bytes in the row do not contain the body's UTF-8 bytes.
  - `unauthorized_stops_drain_and_reports_unpaired`.
- [ ] **Step 2: Run them.** Expected: FAIL. **Step 3: Implement.** **Step 4: Run them.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(android): relay queue with resealing and SIM mapping`.

### Task 6: Android plumbing: receiver, service, workers, boot

**Files:**
- Create: `android/app/src/main/java/com/bexaplus/simping/system/{SmsReceiver.kt, BootReceiver.kt, RelayService.kt, UploadWorker.kt, HeartbeatWorker.kt, DeviceState.kt, Graph.kt}`
- Modify: `AndroidManifest.xml`
- Test: `android/app/src/test/java/com/bexaplus/simping/system/HeartbeatBodyTest.kt`

**Interfaces:**
- Consumes: `Relay`, `SimPingApi`, `SmsAssembler`.
- Produces:
  - **Manifest permissions:** `RECEIVE_SMS`, `READ_PHONE_STATE`, `INTERNET`, `ACCESS_NETWORK_STATE`, `POST_NOTIFICATIONS`, `FOREGROUND_SERVICE`, `FOREGROUND_SERVICE_SPECIAL_USE`, `RECEIVE_BOOT_COMPLETED`, `REQUEST_IGNORE_BATTERY_OPTIMIZATIONS`.
  - **`RelayService`:** a foreground service with `foregroundServiceType="specialUse"` and the property `android.app.PROPERTY_SPECIAL_USE_FGS_SUBTYPE` = "Forwards this phone's incoming SMS to the owner's other devices". It returns `START_STICKY` and shows the permanent notification from the Global Constraints.
  - **`SmsReceiver`:**
    - Reads the parts with `Telephony.Sms.Intents.getMessagesFromIntent`, and the subscription id from `SubscriptionManager.EXTRA_SUBSCRIPTION_INDEX`, falling back to `"subscription"`.
    - Calls `SmsAssembler`, then `Relay.enqueue` inside `goAsync()`.
    - Enqueues an expedited `UploadWorker` (unique `upload`, network required, exponential backoff).
  - **`HeartbeatWorker`:** periodic every 15 minutes, unique `heartbeat`, network required.
    - Sends `HeartbeatBody.from(DeviceState)`.
    - Stores the lines, `latestAppVersion` and `apkUrl`.
    - Re-syncs SIMs when the SIM list changed.
  - **`BootReceiver`:** starts `RelayService` when paired.
  - **`object HeartbeatBody { fun from(s: DeviceState): Map<String, Any> }`:** produces exactly the contract keys `app_version`, `battery`, `charging`, `network`, `sms_permission` and `sims_present`.
- [ ] **Step 1: Write the failing test** `heartbeat_body_matches_contract_keys_and_values`, covering wifi, cellular, none, and a missing permission. Run it. Expected: FAIL.
- [ ] **Step 2: Implement** the plumbing, then run `./gradlew testDebugUnitTest assembleDebug`. Expected: PASS.
- [ ] **Step 3: Commit** `feat(android): SMS receiver, foreground service, workers`.

### Task 7: Screens: pairing, setup checklist, status

**Files:**
- Create: `android/app/src/main/java/com/bexaplus/simping/ui/{PairUri.kt, PairScreen.kt, SetupScreen.kt, StatusScreen.kt, OemAutostart.kt, Session.kt}`
- Modify: `MainActivity.kt`, `strings.xml` (en/ar)
- Test: `android/app/src/test/java/com/bexaplus/simping/ui/PairUriTest.kt`

**Interfaces:**
- Consumes: Task 4's `PairResult`; Task 6's service and workers.
- Produces:
  - **`object PairUri { fun parse(raw: String, allowedHost: String): Result<String> }`:** returns the code from `simping:pair?code=X&server=https://<allowedHost>`, or from a bare 8-character code. It refuses any other host or scheme.
  - **`Session`:** the vault-encrypted token and account email in SharedPreferences. `clear()` stops the service and cancels the workers.
  - **Screens:**
    - **Pair:** scan or enter the code. It shows the account email it will forward to and asks for confirmation before saving.
    - **Setup checklist:** each row has a status and a button. The rows are: SMS permission, phone state permission, notifications, battery optimisation exemption, and OEM autostart. The autostart row has an explained intent for Xiaomi, Huawei, Oppo, Vivo and Samsung, falling back to app details.
    - **Status:** each line shows its label or carrier, active or inactive, and the last upload time. It shows an update banner when `latestAppVersion` is newer than `BuildConfig.VERSION_NAME`; the banner opens `apkUrl` in the browser. There is an "Unpair this phone" action with a confirmation.
- [ ] **Step 1: Write the failing tests:**
  - `parses_qr_from_server_page`, using the exact format `Pair.tsx` produces.
  - `accepts_bare_code_case_insensitive`.
  - `refuses_other_host`.
  - `refuses_http`.
  - `refuses_garbage`.

  Run them. Expected: FAIL.
- [ ] **Step 2: Implement** the screens. Run `./gradlew testDebugUnitTest assembleDebug`. Expected: PASS.
- [ ] **Step 3: Commit** `feat(android): pairing, setup checklist and status screens`.

### Task 8: Release and real-phone check

**Files:**
- Modify: `docs/DEPLOY.md`. Add an "تطبيق المرسِل" section covering:
  - making the keystore with `keytool`;
  - the four secrets;
  - where the APK appears;
  - how the customer installs it and allows "unknown apps";
  - the Play Protect warning.
- Modify: `lang/ar.json` and `lang/en.json` (`pair.step1` mentions allowing installs from the browser)

- [ ] **Step 1:** The owner makes the keystore locally:
  `keytool -genkeypair -v -keystore simping-release.jks -keyalg RSA -keysize 4096 -validity 10000 -alias simping`
  The owner keeps two backups, and adds the four secrets in GitHub → Settings → Secrets → Actions. The executor never sees the passwords.
- [ ] **Step 2:** Run the whole PHP suite, `npm test` and `cd android && ./gradlew testDebugUnitTest assembleRelease`. Expected: PASS.
- [ ] **Step 3:** Push to `main` with the owner's go-ahead.
  - Confirm the `android.yml` run printed the certificate SHA-256 and uploaded `simping-apk`.
  - Confirm the server's `deploy.log` shows `APK 1.0.<n> <sha>`.
  - Confirm `https://s.bexaplus.com/download/simping.apk` downloads.
- [ ] **Step 4:** With the owner, end to end:
  1. Install the app on the Android phone with the SIM and pair it from the receiver's "إضافة جوال" page.
  2. Grant everything on the checklist.
  3. Send an SMS to the SIM. Expected: the iPhone shows the notification within 5 seconds, and the code is in the title.
  4. Repeat with Wi-Fi off and then on, and after a reboot.
  5. Record the results in the ledger.
