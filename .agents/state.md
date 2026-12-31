# Plugin state

**The handover file.** Read after `AGENTS.md`; update at the end of every task (replace stale lines, history lives in `decisions.md`).

_Last updated: 2026-12-31_

## Where we are

- Version `0.6.0` (link instead of Place ID, correct stars, pinning, filters, rating-only layout, simpler admin; see `readme.txt`), **prepared, not released yet**. Tested 2026-12-31 in WP 7.2 with MySQL against a mocked API: free, limits and errors, license states, Pro, cron, block on the page and in the editor, phone width. Not tested against the live API.
- Repo `IsuDevelopment/wp-reviews` (public), releases with self-update: **verified 0.3.1 → 0.4.0 on test.isuke.pl** (2026-10-22). 0.2.0 and 0.3.0 cannot update themselves (Parsedown missing); install 0.3.1+ by hand there. Works end to end against **live** `papi.isudev.com` with real Google reviews (SerpApi): tested 2026-10-22 on `https://test.isuke.pl` (registered, IsuDev place synced: 4 reviews, 5.0) and once from `isudev-library.local` through a tunnel.
- Verified earlier in WP 7.1 Playground (`.agents/plan.md` §6): free import, dedupe, free → Pro backfill then incremental, list with hide/show, template gallery, block in the iframed editor, grid and carousel, mobile.
- Free = 8 newest Google reviews per manual import (one SerpApi search), 4 fresh imports per 30 days per site (repeats within 7 days come from the API cache and are free), one source, free templates. Demo data (30 sample reviews, `wp isurev demo` or the Sources page button) works without the API, also on `.local`. Pro = full history, auto-sync, Pro templates, several sources.
- Lint: phpcs (WPCS), ESLint, Stylelint clean; CI runs them, the code-map check, the `vendor-prefixed` check and the build on every push (SDK from `IsuDevelopment/isudev-plugin-sdk` v0.1.1, public, 2026-10-22).
- Polish translation (`languages/isudev-reviews-pl_PL.*`: `.po`, `.mo`, JSON for the block editor), shipped in 0.5.0. Checked 2026-12-28 in WP 7.2 with demo data: with the core Polish language pack: block (grid, carousel, summary), editor sidebar and all four Reviews screens. After changing a string, follow operations.md → Translations.

## Open items

- Reviews deleted or edited on Google are not updated on the site after a Pro incremental sync (`since` only brings newer ones).
- A `.local` site cannot activate Pro: the license check needs a registered, public site.
- Commercial launch (landing, CTA, Pro checkout in the plugin) waits until the plugin is usable; for now it ships as public GitHub releases.
- Facebook is hidden in the plugin since 0.6.0: each page needs its own token and the platform has no "Connect Facebook" flow. To bring it back: `Cloud_Provider::platforms()`, the add form, the Pro texts.
- Plugin-side Pro checkout (buy Pro from wp-admin) is not built; licenses come from the platform admin for now.
- The `google_places` provider (owner's own key) returns at most 5 reviews; Google Business Profile API for owners is a candidate free source (not started, needs Google's approval).
- Local `isudev-library.local` still has the token of a removed tunnel host; it re-registers by itself only where the host is public. Test against live on `test.isuke.pl`.

## Next step for an agent

1. Ask the user what to work on; candidates above.
2. Before handing back: `composer check`, `npm run build`, deploy to `test.isuke.pl` (operations.md) and run `wp isurev sync 1` there.
