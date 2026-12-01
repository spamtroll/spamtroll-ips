# Changelog

All notable changes to the IPS Community Plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.6] - 2026-12-01

- Refer to the [Spamtroll limits and quotas FAQ](https://spamtroll.io/faq#limits) for current scan allowances and reset times.

## [1.0.5] - 2026-11-17

- Ship the native frontend statistics widget template and installable theme/language/JavaScript resources.
- Apply repaired legacy settings and log-column migrations to existing 1.0.4 installations without replacing administrator values.
- Include strict bypass-group matching, UTC statistics and widget error handling from T-101.
- Treat malformed successful API replies as failed scans while allowing content through.
- Use the native IPS uninstall lifecycle from CLI, including CSS, metadata and hook cleanup.
- Generate manifest snapshots in the native IPS format and verify the exported widget resource.
- Remove the unavailable update-check URL instead of making ACP request a nonexistent endpoint.


## [Unreleased]

## [1.0.4] - 2026-10-10

### Added

- Ordered-upgrade regression coverage from 1.0.0–1.0.3 verifies administrator
  settings survive migrations and repeated imports.
- Developer bundles include upgrade/rollback instructions, the production smoke
  report and isolated native-lifecycle test requirements. The README now reflects
  live 4.7.24 verification and the intended private-message scanning exclusion.

### Fixed

- The retention task uses the globally unique `spamtrollCleanup` key and matching
  class/file. The generic `cleanup` key collided with the core task: CLI installs
  failed, while native task replacement could overwrite the core task.
- Scanner classes support the IPS-generated subclasses: remove `final` from
  prefixed base classes and let decision factories instantiate the runtime
  subclass. Tests now use the Suite's subclass model instead of class aliases,
  which previously hid fatal errors when loading the 1.0.3 scanner on IPS.
- Upgrade routines now use the native IPS `setup/upg_<version>/upgrade.php`
  layout and accept the dispatcher's zero-argument `step1()` call. The previous
  path and required argument prevented native upgrades from running.
- Repair the missing `log_email_hash` lookup index on upgraded installations.
- CLI installation now creates log tables and missing columns from
  `data/schema.json`, including column comments. The previous handwritten
  definition omitted those comments, causing the IPS database checker to report
  every column and propose redundant NULL cleanup and index changes.
- The 1.0.4 upgrade fills column comments from the manifest while preserving live
  types, nullability, defaults and collation. It does not update log rows or drop
  indexes; failures reach the IPS upgrader so the step can be retried.

## [1.0.3] - 2026-10-04

### Fixed

- **Registration no longer breaks when the package ships without `vendor/`.**
  `hooks/Member.php` caught `SpamtrollException` inside and `\RuntimeException`
  outside, so the `\Error` a missing SDK produces escaped `spamService()`
  entirely and nobody could register. `hooks/Comment.php` caught `\Throwable`
  and was unaffected — one defect, two hooks, opposite outcomes. Both hooks are
  now adapters over `\IPS\spamtroll\Scanner\Gateway`, whose every public
  method catches `\Throwable` and answers with the permissive result.
- **A post is no longer created twice.** Both hooks wrapped the framework's
  passthrough boilerplate — `catch (\RuntimeException)` then call the parent
  again — around bodies that did more than forward, so any `\RuntimeException`
  from inside produced a duplicate post row (and, on the registration path, a
  duplicated spam-service query and post counter). `parent::` is now called
  once, outside any `try`, and the boilerplate is gone.
- **The extensions load at all.** `data/extensions.json` shipped as
  `{"core":{"MemberSync":{},"Uninstall":{}}}` — the right keys around nothing —
  so `MemberSync::onDelete()` never ran (deleting a member removed none of
  their scan logs) and `Uninstall::postUninstall()` never ran (uninstalling
  left `spamtroll_logs` and its `core_tasks` rows behind).
- **`moderate` and `warn` verdicts on registration do something.** The hook
  returned IPS spam-service codes 2 and 3 and assumed something downstream
  would act on them. The Suite performs those side effects *inside*
  `spamService()`, in a branch a hook that returns a code never reaches, and
  its caller tests `== 4` and nothing else — so only `block` worked, while
  `moderate` and `warn` let the registration through untouched.
  `Scanner\RegistrationAction` now performs the effect (`mod_posts = -1`,
  `reg_auth_type = 'admin'`) and returns a code that does not undo it.
- **Hiding a spam first post now hides its topic.** `Content::hide()` sets the
  column on the comment and never touches the item, so the topic — with its
  title, which is usually where the spam is — stayed visible to guests and to
  search engines.
- **A failed `hide()` is logged instead of swallowed.** `hide()` throws when the
  content class maps neither a `hidden` nor an `approved` column; so does a
  class with no `hide()` at all. Both used to end in silence.
- **A hide is credited to nobody rather than to the spammer.** `hide(NULL)`
  attributes the action to the currently logged-in member, which during a post
  is the person being hidden. Now `hide(FALSE)`.
- **`spamtroll_sensitivity` and `spamtroll_scan_scope` are saved.** Both have
  been rendered by the AdminCP form since 1.0.2 without ever being installed as
  settings, and `Settings::changeValues()` discards an unknown `conf_key`
  without a word. Choosing "Strict" and pressing Save did nothing; the page came
  back showing "Balanced".
- **`spamtroll_api_url` is read.** Written by the installer since 1.0.0 and used
  by nothing, so a forum pointed at a staging backend talked to production. The
  field is back on the settings form.
- **A rate-limited scan logs something readable.** The SDK's error extractor
  checks `isset($decoded['error'])` before `['message']`, so the limiter's
  `{"error":true,"message":"…"}` stringified to `"1"` — `Spamtroll API error: 1`
  is what the log showed for every 429 and every routing mistake.
  `Scanner\ApiError` reads all four body shapes itself.
- **A third-party class with "Messenger" in its namespace is scanned.** The
  private-message skip matched on the class name with `strpos`, so an
  application could disable spam checking for its own content by accident.
- Deleting an account now removes its registration scan. Those rows are written
  before the account exists, so they carry no member id and the delete-by-member
  never matched them; the account went and the scan — with the IP address it was
  made from — stayed.
- Cross-site scripting in the AdminCP: the connection-test result concatenated
  the API's message into `innerHTML`.
- The connection-test button fired two requests per click — the whole handler
  was duplicated inline in `settings.phtml` on top of the `.js` file.
- `data/build.xml` regenerated. `dev/build-xml.sh` iterated `.[]` over
  `tasks.json` and `widgets.json`, which are maps, so `<task>` was missing
  entirely and `<widget>` read `key="null"` — and `2>/dev/null … || true`
  swallowed the jq failure that would have said so.
- Version drift: `setup/cli-install.php` hardcoded 1.0.0/10000, so a fresh CLI
  install reported a version two releases behind the upgrade steps it had just
  skipped. It now reads `data/versions.json`.

### Added

- `\IPS\spamtroll\Scanner\Gateway` — the only entry point for hooks, and the
  only place fail-open is implemented. Everything behind it (`Scanner`,
  `Policy`, `ApiError`, `Breaker`, `Decision`, `ClientFactory`,
  `RegistrationAction`, `Log\Recorder`, `Log\QuotaLog`) is testable without
  the Suite.
- **Circuit breaker.** Three consecutive transport failures buy 60 seconds of
  silence; a 429 is honoured for its `Retry-After` (clamped to 300s); an
  `X-RateLimit-Remaining` at or below 5 takes a 10 second pause before the
  server has to say no. Fails open in every direction — a datastore that is
  down cannot stop a post.
- **Latency budget.** The interactive path makes one attempt with no backoff;
  the AdminCP and cron keep three. Everything used to inherit the SDK defaults
  — 5s × 3 with 500ms between — so an unreachable API meant roughly 16 seconds
  of a member watching a spinner, and three units of their daily quota spent on
  a scan that produced no verdict.
- Response headers reach the plugin. The SDK drops them, so the HTTP adapter
  keeps the last set behind `Scanner\ResponseHeaderSource`.
- The AdminCP dashboard says when registration scanning cannot run: the Suite
  calls `spamService()` only when its own `spam_service_enabled` is set, so with
  IPS spam defence off the hook is installed, enabled and never reached.
- `spamtroll_anonymize_ip` — masks the last octet of an IPv4 and everything past
  the first 64 bits of an IPv6 before the scan row is written. Off by default.
- `spamtroll_override_thresholds` — see **Changed**.
- `log_email_hash` column (SHA-256 of the lower-cased address, indexed) with
  migration `setup/upg_10003/`.
- `tasks/spamtrollCleanup.php` prunes `core_log` rows in the `spamtroll` category on the
  same retention as the scan log. `core_log` has no retention of its own.
- `docs/SUITE-FACTS.md` — every behaviour of IPS Community Suite 4.7.22 this
  application depends on, with the file and line it was read from, and an
  explicit list of what still needs a running Suite to answer.
- Tests: the fail-open matrix (18 rows through the real SDK over a fake
  network), a hook harness that compiles `hooks/*.php` exactly as the Suite
  does, signature assertions against the recorded 4.7.22 signatures, and
  `dev/prove-regression.sh`, which points the hook suite at the pre-fix files
  and fails if they pass.
- CI: `dev/check-manifests.sh` cross-checks `data/*.json` against the code it
  names, and a job regenerates `data/build.xml` and diffs it.
- `hooks/` is analysed by PHPStan at level 9 for the first time —
  `dev/preprocess-hooks.php` applies the Suite's own transformation.

### Changed

- **The verdict comes from the backend.** `Scanner\Policy::actionFor(status,
  preset)` replaces this application's own thresholds, which classified a
  *normalised* score against numbers of its own: "Balanced" blocked at a raw
  21.0 while the backend blocked at 15.0, everything in between went through,
  and the per-platform overrides in the Spamtroll panel had no effect. The
  preset now decides what the forum does with each verdict rather than moving a
  threshold.

  **Existing forums keep the old behaviour.** The 1.0.3 upgrade sets
  `spamtroll_override_thresholds` to 1, so nothing changes on a forum that was
  already tuned. Fresh installs get the backend verdict. To switch an existing
  forum over, set `spamtroll_override_thresholds` to 0 in
  `core_sys_conf_settings` — the old threshold path then stops being consulted.
- The AdminCP no longer echoes exception messages back to the browser. An
  exception from the HTTP layer can carry the request URL, and the request
  carries the API key; the detail goes to `\IPS\Log` instead.
- The copy-to-clipboard handler moved out of `modules/admin/spamtroll/logs.php`
  into `dev/js/admin/spamtroll.js`. Inline script in the AdminCP is something
  the Content-Security-Policy is entitled to refuse.

### Removed

- `hooks/Member.php::save()` — its only statement was `parent::save()` inside
  the passthrough boilerplate, and its `mixed` return was not covariant with the
  parent's.
- `dev/html/admin/spamtroll/logs.phtml` and `logDetails.phtml` — never
  referenced; the log controller builds its HTML directly.


### Added

- **Quota-aware fail-open** on HTTP 402 / `QUOTA_EXCEEDED`. When the API rejects a scan because the user's daily quota is exhausted, the post (Comment hook) or registration (Member hook) is allowed through unscanned — the rejection was a billing condition, not a spam verdict. Detected by `$response->httpCode === 402` so this works with both SDK 0.9.2 and the unreleased 0.9.3 helpers.
- `Application::recordQuotaSkipped(CheckSpamResponse)` and `getQuotaSkippedStats($days = 7)` keep a rolling 30-day per-day count plus the most recent `usage` block (current / limit / plan / reset_at) in `\IPS\Settings::i()->spamtroll_quota_skipped_log` (JSON-encoded; pruned on every write — no DB schema change).
- AdminCP dashboard sidebar surfaces a quota-skipped action ("X messages skipped — Upgrade →") that deep-links to the Spamtroll billing page when at least one quota-skipped event was recorded in the last 7 days.
- New ACP setting key `spamtroll_quota_skipped_log` (registered in `data/settings.json`).
- PHPStan level 9 + custom IPS framework stubs (`stubs/IPS.stub.php`)
  + thin baseline (`phpstan-baseline.neon`) for residual IPS magic.
  Application code is fully clean — every new error in the live
  paths surfaces as a real diagnostic, not noise.
- php-cs-fixer config (`.php-cs-fixer.php`) — PSR-12 +
  `@PSR12:risky` + `@PHP80Migration:risky` with the PSR-1
  `class_definition` rule disabled (IPS requires the `_ClassName`
  prefix). `hooks/`, `dev/`, and `stubs/` are excluded.
- Pest 2 unit suite (`tests/Unit/ApplicationTest.php`) covering
  `Application::determineStatus()`, `determineAction()`, and
  `shouldBypass()` — the only standalone-testable surface, since IPS
  itself can't be bootstrapped in CI. 13 tests / 19 assertions.
- peck spell-check with IPS-aware `peck.json` dictionary (acpmenu,
  acpsearch, furl, phtml, datastore, csrf, cli-install, …).
- `.github/workflows/qa.yml` — test matrix (PHP 8.2/8.3/8.4) + qa
  job (PHPStan + cs-fixer dry-run + peck on PHP 8.3 with aspell).
  Repo previously had no CI.
- Composer scripts: `test`, `test:coverage`, `lint`, `lint:fix`,
  `stan`, `peck`, `qa` (composite).
- Documentation under `docs/CONTRIBUTING.md` (local setup, quality
  gate, release flow) and `docs/ARCHITECTURE.md` (request flow, why
  hooks are excluded from PHPStan, why `_ClassName` exists, score
  normalization delegation).

### Changed

- `Application.php`, `widgets/spamtrollStats.php`, and the three
  controllers under `modules/admin/spamtroll/` got native type hints
  on properties and methods so `\IPS\Widget` and
  `\IPS\Dispatcher\Controller` overrides match the parent
  signatures.
- `installOther()` typed `void` to satisfy covariance with the
  stubbed `\IPS\Application::installOther()`.
- File headers across all non-hook PHP files reformatted by
  cs-fixer: `declare(strict_types=1)` added, tabs replaced with
  4-space indent, `array()` → `[]`, `strpos === false` →
  `str_contains`, trailing commas in multiline argument lists.

## [1.0.2] - 2026-04-25

### Added
- **Bypass threshold by post count.** New setting `spamtroll_bypass_min_posts`
  (ACP → Spamtroll → Settings → Bypass): members with more than N forum
  posts skip scanning entirely. Default `0` keeps the previous behaviour
  (no post-count threshold). Catches the "established member, never
  spams" case without admins manually maintaining a bypass group.
- **Polish and German translations** — full `dev/lang_pl.php` and
  `dev/lang_de.php`. The CLI installer now picks the right strings per
  language pack based on `core_sys_lang.lang_short`, so PL packs that
  previously inherited the EN default get refreshed on the next run.
  Other locales fall back to EN.

### Changed
- **Private messages are no longer scanned.** The "Posts and private
  messages" option was removed from the scan-scope dropdown; the
  Comment hook now bails out for any `\IPS\core\Messenger\*` item
  before reaching the API. The legacy `spamtroll_check_messages`
  setting is dropped from `data/settings.json` and from the database
  by the 1.0.2 upgrade handler.
- `setup/cli-install.php` now updates `core_sys_lang_words` rows
  whose `word_default` has changed (previously it only inserted
  missing rows). Custom strings that admins have overridden via ACP
  are preserved — only `word_default` plus `word_custom`-when-equal-
  to-default are refreshed.

## [1.0.1] - 2026-04-24

### Changed
- API client extracted to the shared `spamtroll/php-sdk` Composer package.
  `\IPS\spamtroll\Api\Client`, `\IPS\spamtroll\Api\Response`, and
  `\IPS\spamtroll\Api\Exception` were removed; callers now use
  `\Spamtroll\Sdk\Client`, `\Spamtroll\Sdk\Response\CheckSpamResponse`, and
  the `\Spamtroll\Sdk\Exception\*` hierarchy. Retry + score normalization
  (raw / 30) are unchanged in behavior; the only visible difference is the
  exception namespace hooks catch against.
  - New `sources/Api/IpsHttpClient.php` adapter routes SDK requests through
    `\IPS\Http\Url::external()` so IPS-level HTTP settings still apply.
  - `Application::apiClient()` now returns a `\Spamtroll\Sdk\Client`.
  - `hooks/Comment.php`, `hooks/Member.php`, and
    `modules/admin/spamtroll/settings.php::testConnection()` switched to
    the SDK's `CheckSpamRequest` / `SpamtrollException` types.
  - Install: run `composer install --no-dev` in `applications/spamtroll/`
    before packaging or before running `cli-install.php`. The installer
    now aborts early with a clear error if `vendor/autoload.php` is
    missing.

### Fixed
- Hook was attached to the wrong IPS class. `hooks/Post.php` extended `\IPS\forums\Topic\Post` and overrode `processAfterCreate()` — but `processAfterCreate()` is defined on `\IPS\Content\Item` and only runs when a **new topic** is created. Ordinary replies to existing topics never triggered it, so they were never scanned. Replaced `hooks/Post.php` and `hooks/Message.php` with a single `hooks/Comment.php` that hooks `\IPS\Content\Comment::create` (the static factory that IPS calls for every forum reply, every PM, and for the first post of each new topic via `Item::processAfterCreate` → `Comment::create`). Same pattern the CleanTalk antispam plugin uses. Verified against a live post from a real user on the forum — it appeared in `spamtroll_logs` within seconds.
- Hooks in `core_hooks` were invisible to the IPS runtime (`\IPS\IPS::$hooks` stayed empty), so posts / PMs / registrations were never intercepted — the dashboard counter stayed at zero no matter how much traffic the forum got. Root cause: IPS boots its hook cache from a single file, `plugins/hooks.php`, which is only regenerated by `\IPS\Plugin\Hook::writeDataFile()`. `setup/cli-install.php` now calls `writeDataFile()` on every run, and the file contains entries for `\IPS\forums\Topic\Post`, `\IPS\core\Messenger\Message`, and `\IPS\Member`.
- `hooks/Member.php::spamService()` signature didn't match `\IPS\_Member::spamService($type = 'register', $emailAddress = null, &$spamCode = null, &$disposable = false, &$geoBlock = false)`. IPS threw a PHP fatal the moment it tried to load the compiled hook, which happened every time any member was loaded — breaking the entire site for any flow that touches a member object. Fixed by matching the parent signature and forwarding all arguments to `parent::spamService(...)`.
- Template parse error in `logDetails.phtml`: `{{$log['log_content_preview']}}` (raw expression, no echo) changed to `{$log['log_content_preview']}` (echo). The double-brace form compiled to a bare `$log['...']` statement that broke the whole `admin/spamtroll` template group with `template_store_missing`.
- Logs table showed raw translation keys (`SPAMTROLL_LOG_LOG_ID`, `SPAMTROLL_LOG_LOG_MEMBER_ID`, …) because `$table->langPrefix = 'spamtroll_log_'` was being concatenated with column names that already started with `log_`, yielding `spamtroll_log_log_<column>`. Prefix changed to `'spamtroll_'` so `log_id` resolves to `spamtroll_log_id` (which exists in `lang.php`).
- Settings page was missing 9 language keys for the simplified `sensitivity` preset and `scan_scope` dropdown, plus 4 form section headers. Form fell back to hash placeholders. Added all of them to `dev/lang.php`.
- Dashboard "Scan Activity" box used `<canvas>` with Chart.js initialization, but IPS does not bundle Chart.js — the canvas rendered as an empty box. Replaced with a plain `ipsTable` showing total/blocked counts per day (reads `$stats['daily']` directly — no external library needed).
- Test Connection button JavaScript is now inlined into `settings.phtml`. IPS has no `addJavascript` API analogous to `\IPS\Theme::addCss()`, and the forum is not actually in Developer Mode (see note below), so there was no way to get `Output::js()` to return a URL to `dev/js/admin/spamtroll.js`. Inlining the ~30 lines of JS the button needs is simpler than standing up JS build infrastructure.
- Settings page showed the raw `<form>` HTML as escaped text because `{$form}` in the template compiles to `htmlspecialchars($form)`. Changed to `{$form|raw}` — the `|raw` filter is IPS's documented way to emit an object that already returns HTML via `__toString()`. Confirmed by searching core admin templates for the same pattern.
- Dashboard tables rendered on white `ipsTable` backgrounds that clashed with the dark ACP chrome. Replaced `ipsTable ipsTable_zebra` / `ipsTable ipsTable_responsive ipsTable_zebra` with a custom `spamtroll-table` class styled with transparent background and muted borders so it inherits whatever content-area background the ACP is using.
- Dashboard `ipsWidget` / `ipsBox` blocks (API Status, Statistics, Scan Activity, Recent Activity) had white IPS-default backgrounds. Wrapped the dashboard in `<div class="spamtroll-dashboard">` and added scoped overrides in `styles.css` that set `background: transparent` on widgets/boxes, and a subtle translucent tint on their titles — so the whole page honours the admin skin instead of punching white holes into it. The overrides need `!important` because IPS core CSS ships `.ipsBox:not(.ipsBox_transparent):not(.ipsModerated) { background: var(--c0) }` (specificity 0,0,3,0) which otherwise beats our `.spamtroll-dashboard .ipsBox` (0,0,2,0). Verified live via Playwright DOM inspection — computed `backgroundColor` is now `transparent` on every widget/box inside the dashboard.
- `cli-install.php` was compiling CSS/templates only for `\IPS\Theme::load(1)` (the default front-facing theme). The ACP reads assets from `\IPS\Theme::master()` (`_id=0`, file path `uploads/css_built_0/*`), so the ACP was served a stale pre-override CSS file even after re-running the installer. `Theme::load(0)` throws `OutOfRangeException` — you have to use `Theme::master()` for the master set. Installer now compiles for master plus every row in `core_themes`.
- Empty leading `<div class="ipsBox">` was rendered at the top of the dashboard when the app was both configured and enabled (the warning / info block inside was conditionally empty, leaving the wrapper as a ghost white rectangle). Wrapped the wrapper in the same `{{if !$isConfigured}}...{{elseif !$isEnabled}}...{{endif}}` so nothing renders when there's nothing to say.
- Stale CSS under Cloudflare: the CDN caches `/uploads/css_built_1/*.css` for `max-age=315360000` (10 years) on the plain URL. Even after fixing the nameclash by renaming the path, subsequent edits to the CSS still produce the same URL, which is already pinned in CF's cache. Admin controllers now append `?v={filemtime(dev/css/admin/spamtroll/styles.css)}` to every URL returned by `\IPS\Theme::i()->css()`, which changes whenever anyone edits the source file — Cloudflare treats it as a distinct resource and refreshes.

### Added
- `setup/cli-install.php` now imports **CSS** from `dev/css/` into `core_theme_css` and runs `\IPS\Theme::compileCss()` on every run, so `\IPS\Theme::i()->css('spamtroll.css', 'spamtroll', 'admin')` returns a URL right away. Previously CSS was ignored and the admin UI rendered unstyled.
- `setup/cli-install.php` template and CSS imports now **update-or-insert** (match by `app/location/group/name`) instead of skip-if-exists. Editing `dev/html/*.phtml` or `dev/css/*.css` and re-running the installer now picks up the changes.
- `dashboard.php`, `settings.php`, `logs.php` controllers now register their CSS/JS via `\IPS\Output::i()->cssFiles` / `jsFiles` in `execute()`.

### Changed
- CSS moved from `dev/css/admin/spamtroll.css` to `dev/css/admin/spamtroll/styles.css`. Controllers now request `\IPS\Theme::i()->css('spamtroll/styles.css', 'spamtroll', 'admin')`. Motivation: Cloudflare in front of the forum caches asset URLs for `max-age=315360000` (10 years), so editing the old CSS and recompiling left the old URL pinned to the old content. The rename produces a new built-file hash (since IPS derives the path from `app,location,path`) which sidesteps the stale CDN copy.

### Added
- **Scan UUID column in the logs list.** Every entry now carries `log_submission_id` — the UUID returned by the Spamtroll `/scan/check` endpoint — with a copy-to-clipboard button next to a truncated (`abcd1234…`) display. Clicking the button copies the full UUID and briefly flashes "Copied". Same badge also shown in the log-detail modal. Useful for correlating an IPS log entry with a scan in the Spamtroll backend.
  - `sources/Api/Response::getSubmissionId()` reads `submission_id` out of the unwrapped `scanData` payload.
  - `Application::log()` gained an optional `?string $submissionId` parameter.
  - `data/schema.json` + `setup/install.php` added the `log_submission_id VARCHAR(36)` column. Install script auto-runs `ALTER TABLE … ADD COLUMN` on forums installed before the column existed, so no manual migration is needed.
  - `modules/admin/spamtroll/logs.php` registers the column and a parser that emits the UUID badge; an inline delegated-click handler is appended to the page output for the copy behaviour (IPS has no `addJavascript` equivalent on the admin side, and the forum in question is not in real dev mode).
  - `hooks/Comment.php` and `hooks/Member.php` pass `$response->getSubmissionId()` into `log()`.
- `setup/cli-install.php` — idempotent CLI installer that registers the app and imports language strings + templates (steps IPS does NOT do automatically when an application folder is simply dropped into `applications/` with `IN_DEV=1`). Replaces the inline installation snippet that used to live in `README.md` and covered only `core_applications`/`core_modules`/`core_sys_conf_settings`.
- `setup/cli-uninstall.php` — full CLI uninstaller that clears every DB row created by the app (applications, modules, hooks, tasks, widgets, settings, language words, theme templates) and drops `spamtroll_logs`.

### Changed
- README.md install section: split into Method A (CLI via `setup/cli-install.php` on `IN_DEV=1` forums) and Method B (ACP Developer Center `.tar` build for production forums). Added a prominent note explaining that this repo is an **application**, not a **plugin** — uploading it via the Plugins UI will fail with "plugin is invalid".
- README.md troubleshooting: added entries for `template_store_missing`, "plugin is invalid", and the hash-instead-of-title symptom caused by missing language imports.
- CLAUDE.md Development Setup section now points at `setup/cli-install.php` as the authoritative install path and explains why the manual import is needed.
- MIT License file
- MemberSync extension (`extensions/core/MemberSync/`) for cleaning up logs on member deletion/merge
- Uninstall extension (`extensions/core/Uninstall/`) for proper cleanup on application removal
- Extensions registry (`data/extensions.json`)
- Installation setup script (`setup/install.php`)
- ACP search keywords (`data/acpsearch.json`) for finding Spamtroll settings via admin search bar
- Friendly URL definitions (`data/furl.json`)
- Spamtroll Statistics widget (`widgets/spamtrollStats.php`, `data/widgets.json`)
- Widget template (`dev/html/admin/spamtroll/widgetStats.phtml`)
- JavaScript language strings (`dev/jslang.php`) for translatable JS-facing text
- External CSS file (`dev/css/admin/spamtroll.css`) extracted from inline styles
- External JavaScript file (`dev/js/admin/spamtroll.js`) extracted from inline scripts
- Content-type filters in logs view (Posts, Messages, Registrations) using existing lang strings
- Null/guest guard in Post and Message hooks to prevent crashes with null authors
- Empty content check in Member hook before API call
- API client retry logic (max 3 attempts with backoff) for 5xx errors and connection failures
- HTTP status code handling in API client: 401 throws `invalidApiKey`, 429 returns error without retry, 5xx retries
- Timeout vs connection failure distinction in API client catch block
- JSON encoding validation in API client before POST requests
- Numeric validation for spam score in API Response
- Threshold bounds checking (0.0-1.0 clamping) in `determineStatus()` and `determineAction()`
- JSON encode failure safety in `Application::log()`
- Error logging in Uninstall extension catch blocks

### Changed
- Dashboard controller now uses `dashboard.phtml` template instead of inline HTML (`buildDashboardHtml()` removed)
- Dashboard chart (Chart.js) is now functional — chart data passed as template parameters
- Settings controller now uses `settings.phtml` template for test connection button
- Settings `testConnection()` reads `api_key`/`api_url` from request to test unsaved values
- Unified CSS class `.spamtroll-content-preview` (removed duplicate `.spamtroll-content-preview-php`)
- Task key in `data/tasks.json` changed from `spamtrollCleanup` to `cleanup` to match class name
- Merged `Installing_Plugin.md` into `README.md` (comprehensive installation, configuration, troubleshooting, and uninstallation guide)
- Extracted inline CSS from dashboard controller to `dev/css/admin/spamtroll.css`
- Extracted inline JavaScript from settings controller to `dev/js/admin/spamtroll.js`

### Removed
- `Installing_Plugin.md` (content moved to README.md)
- Inline `<style>` blocks from dashboard controller
- Inline `<script>` blocks from settings controller
- `buildDashboardHtml()` method from dashboard controller (~140 lines of inline HTML)

## [0.1.0] - 2026-02-09

### Added
- IPS Community (Invision Power Suite) integration plugin
- Content scanning hooks for posts, messages, and member registration
- Admin settings module for API configuration
- Admin dashboard with scan statistics
- Admin logs viewer with detailed scan results
- Spamtroll API client library (`sources/Api/Client.php`)
- API response and exception handling classes
- Background cleanup task for old scan logs
- Installation guide with step-by-step instructions
- README with configuration and usage documentation
