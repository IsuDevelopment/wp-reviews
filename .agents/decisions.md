# Decision log

Newest first, append-only: a changed decision gets a new entry that says what it replaces. Earlier history (2026-10-15 → 10-19, Polish) is in `.agents/plan.md`; cross-plugin decisions are in the `isudev-plugins` skill.

Format: `## YYYY-MM-DD: title`, then **Decision**, **Why**, **Decided by**, **Affects**.

## 2026-12-31: One field to connect a business, limits explained in words (0.6.0)

- **Decision:** the add form is one field for a Google Maps link. `Place_Id` computes the Place ID from the `0x…:0x…` pair in the link (base64url of a protobuf with two fixed64 numbers) and follows short links on Google's hosts only. Platform is detected from the input. The provider choice moved to "More options", name and interval are editable per source, the API URL and Google key moved to "Advanced".
- **Decision:** a source is deleted again when its first import fails, with the pasted link kept in the form. On the free version the form is hidden once the one source is used.
- **Decision:** Pro turns daily sync on for existing sources and is the default for new ones.
- **Decision:** `Api_Errors` maps API codes to translated texts; the platform's English message is shown only for unknown codes.
- **Decision:** `.isurev-stars` has `width: max-content`. Stretched in a flex column, its gradient spanned the card and 3 stars looked like 5.
- **Decision:** the updater requires the built ZIP and uses only the latest-release strategy.
- **Decision:** Facebook is not offered in the plugin until the platform can connect a customer's page. Existing Facebook sources keep working; the `facebook` license feature stays in the contract.
- **Left out on purpose:** review schema markup (Google does not show stars for reviews a business publishes about itself), shortcode, more templates.
- **Why:** site owners do not know what a Place ID is, a wrong one blocked the only free source, and Pro did nothing until each source was deleted and added again.
- **Decided by:** agent, on the user's request to test, fix and simplify the plugin.
- **Affects:** `class-place-id.php`, `class-api-errors.php`, `includes/admin/*`, `class-source-repository.php`, `class-renderer.php`, block, `class-update-checker.php`, `Plugin::has()`.

## 2026-12-29: Cards set their own box-sizing (0.5.0)

- **Decision:** `.isurev-card` and `.isurev-spot` use `box-sizing: border-box`. New templates with `height: 100%` and padding must do the same.
- **Why:** without a global rule in the theme (and in wp-admin) the padding made cards taller than their grid row, so they touched the next one.
- **Decided by:** user (fix and release).
- **Affects:** `templates/*/style.css`.

## 2026-12-28: Polish translation ships with the plugin

- **Decision:** source strings stay English; `languages/` holds `pl_PL` as `.po`, `.mo` and script JSON. WordPress loads them from the `Domain Path` header, so there is no `load_plugin_textdomain()` call. `Templates::bundled_labels()` repeats the title and description of the plugin's own templates as translatable strings; templates from other folders still use their `template.json`.
- **Why:** the plugin is not on WordPress.org, so no language packs arrive from there. String extraction does not read `template.json`, so the template names stayed English.
- **Decided by:** user (translation), agent (template labels).
- **Affects:** `languages/*`, `bin/i18n-map.json`, `class-templates.php`.

## 2026-10-22: Purchase links come from the platform (0.4.0)

- **Decision:** "Get Pro" and "Manage" links use `Plugin::link()` (SDK `Links`, v0.2.0), read from the platform's catalog and license check, with a fallback to `accounts.isudev.com/buy/reviews`. Buying happens on the platform's buy page (guest Paddle checkout, key by mail) until isudev.com has plugin pages.
- **Why:** the platform is the single source of truth; a moved pricing page is fixed in its admin, not by a plugin release.
- **Decided by:** user.
- **Affects:** `Plugin::cloud()` (`links`), `Plugin::link()`, `views/settings.php`, `views/sources.php`, `Admin::action_links`, `assets/admin.css`, SDK `^0.2`.

## 2026-10-22: Free import is 8 reviews (0.3.0)

- **Decision:** `Cloud_Provider::FREE_LIMIT` 18 → 8, matching the platform's new free tier (8 reviews, 4 fresh imports per 30 days, 7-day cache, cache hits free). Replaces the 18-review entry below.
- **Why:** about 90% of users will be free; one SerpApi search per import keeps the cost near zero, and Pro sells on auto-sync and history.
- **Decided by:** user.
- **Affects:** `class-cloud-provider.php`, readme, version 0.3.0.

## 2026-10-22: SDK from its own public repo, CI on every push

- **Decision:** `isudev/plugin-sdk` comes from `https://github.com/IsuDevelopment/isudev-plugin-sdk` (public, tags `vX.Y.Z`, dev files `export-ignore`d) instead of a local path repo. CI runs Composer (with Strauss), checks that `vendor-prefixed/` is committed and current, then phpcs, code map, ESLint, Stylelint and the build.
- **Why:** a path repo only works on one machine; the SDK code ships inside the public plugin anyway.
- **Decided by:** user.
- **Affects:** `composer.json` `repositories`, `composer.lock`, `vendor-prefixed/`, `.github/workflows/ci.yml`.

## 2026-10-22: Public repo with GitHub releases and self-updates

- **Decision:** the plugin lives in the public repo `IsuDevelopment/wp-reviews`; tags `vX.Y.Z` build a ZIP release (`release.yml`), and installs update themselves through Plugin Update Checker, as `isudev-consent` does. `vendor-prefixed/` is committed (CI cannot install the local SDK path repo). Version 0.2.0 is the first release.
- **Why:** the user wants the plugin on Git now and a real commercial launch (CTA, payments) later. GPL code exposes nothing valuable: limits and provider keys are on the server. A private repo would need a token on every site.
- **Decided by:** user (public, updater like isudev-consent).
- **Affects:** `.github/workflows/release.yml`, `includes/class-update-checker.php`, `Plugin::boot`, `composer.json` (PUC, Strauss `exclude_from_prefix`), `.gitignore`, `readme.txt`, `package.json` `files`.

## 2026-10-22: Demo data provider

- **Decision:** provider `demo` serves 30 sample reviews from `assets/demo/reviews.json` (fictional business, dates relative to the import day). Sources page button and `wp isurev demo`. Ignores the license and the free one-source limit; it never calls the API.
- **Why:** local sites cannot register with the cloud API, so nobody could try the plugin locally.
- **Decided by:** user.
- **Affects:** `includes/providers/class-demo-provider.php`, `Provider_Registry`, `Admin::handle_add_demo`, `views/sources.php`, `Cli::demo`, `assets/demo/reviews.json`.

## 2026-10-22: Free import is 18 reviews

- **Decision:** `Cloud_Provider::FREE_LIMIT` 10 → 18, matching the platform.
- **Why:** SerpApi's first page is 8 reviews and the next 20, so 18 costs the same two searches as 10.
- **Decided by:** user.
- **Affects:** `class-cloud-provider.php`.

## 2026-10-22: Agent files for the plugin

- **Decision:** `AGENTS.md` + `CLAUDE.md` and `.agents/` (state, generated code map, architecture, operations with a debugging table, decisions), like `isudev-platform`. `composer check` = phpcs + code-map check.
- **Why:** an agent should continue the plugin from the repo alone, without debugging it from scratch.
- **Decided by:** user.
- **Affects:** `AGENTS.md`, `CLAUDE.md`, `.agents/*`, `bin/code-map.php`, `composer.json`.

## 2026-10-22: Free import is the 10 newest reviews, cached on the server

- **Decision:** `Cloud_Provider::FREE_LIMIT` 20 → 10 to match the platform. The platform caches a fetch of the same place for 72 h (free) or 6 h (paid) across all sites.
- **Why:** SerpApi's free plan is 250 searches a month; one insistent free user must not use it up.
- **Decided by:** user.
- **Affects:** `includes/providers/class-cloud-provider.php`; platform `FetchReviewsController`, `ReviewsProduct`.

## 2026-10-22: Package includes vendor-prefixed

- **Decision:** `vendor-prefixed` is in the `package.json` `files` list (used by `plugin-zip` and the test-site rsync).
- **Why:** the plugin requires `vendor-prefixed/autoload.php`; a zip without it is fatal.
- **Decided by:** agent (bug fix).
- **Affects:** `package.json`.

## 2026-10-19: Cloud plumbing comes from the shared SDK

- **Decision:** `Api_Client`, `Site_Registration`, `License` and the `register`/`license` CLI live in `isudev/plugin-sdk`, vendored with Strauss under `IsuDev\Reviews\Vendor\`.
- **Why:** every isuDev plugin shares the same API contract.
- **Decided by:** user.
- **Affects:** `class-plugin.php` (`Plugin::cloud()`), `composer.json`, `vendor-prefixed/`.
