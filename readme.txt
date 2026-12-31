=== IsuDev Reviews ===
Contributors: isudev
Tags: reviews, google reviews, testimonials, block
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 0.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Google reviews stored in your own database and shown with a fast, server-rendered block.

== Description ==

IsuDev Reviews imports reviews of your business into custom tables on your site and shows them with the **Reviews** block (grid or carousel, several templates, rating summary). Pages render from your database only, so they stay fast and work with full-page caching.

* **Free:** manual import of the 8 newest Google reviews through the isuDev cloud API (4 imports per 30 days; the real Google rating and review count are always shown), one source, free templates.
* **Pro:** full review history, automatic sync, Pro templates and several sources.
* **Demo data:** 30 sample reviews you can import without any API, also on local development sites (Reviews → Sources → Try it with 30 sample reviews, or `wp isurev demo`).
* Your own Google Places API key works as an alternative source (Google returns at most 5 reviews).
* **Easy to connect:** paste the Google Maps link to your business; no Place ID to look up.
* Hide or pin single reviews, show just the rating, add a "Write a review" button, turn off photos loaded from Google.
* WP-CLI: `wp isurev sources|source-add|source-delete|sync|set|demo|register|license`.

The cloud import needs a publicly reachable site: the isuDev API verifies the domain by calling the plugin's REST route once.

Updates arrive from GitHub releases through the built-in updater. Define `ISUREV_DISABLE_SELF_UPDATES` as `true` or use the `isurev_self_updates_enabled` filter to turn this off.

== Changelog ==

= 0.6.0 =
* Fix: on the site and in the block editor every review looked like 5 stars. Ratings of 1 to 4 now show the right number of stars.
* Fix: review text was invisible in sections with white text on a dark background.
* Fix: a page view never waits for the license server any more.
* Fix: reviews of a deleted source no longer stay visible on sites with a persistent object cache.
* Fix: a failed automatic update is retried after 6 hours instead of every hour, and does not hold up other sources.
* Fix: updates install only the built ZIP; a release without it is ignored instead of breaking the plugin.
* New: connect a business by pasting its Google Maps link, short links included.
* New: a link that cannot be imported no longer uses up the only source of the free version.
* New: pin reviews, search them and filter by stars, visible, pinned or hidden.
* New: "Rating only" layout, a "Write a review" button and a switch for reviewer photos in the block.
* New: change the name and automatic updates of a source without deleting it. Activating Pro turns automatic updates on.
* New: the license panel says what is wrong and has "Check again".
* Sample reviews disappear from the site once your own business is connected.
* Facebook is no longer offered: the cloud service cannot connect Facebook pages yet. Existing Facebook sources and their reviews stay.
* Simpler Sources and Settings screens; error messages are translated.

= 0.5.0 =
* Polish translation: the block, the block editor and all Reviews screens.
* Fix: review cards no longer overflow their row in themes without a global `box-sizing` rule, and in the previews on the Templates screen.

= 0.4.0 =
* "Get Pro" links on the Settings, Sources and Plugins screens. The link comes from the isuDev platform, so it always points to the current pricing page.
* Pro: a link to manage your license, sites and billing.

= 0.3.1 =
* Fix: the updater's Markdown parser was missing from the package, so checking GitHub for updates failed.

= 0.3.0 =
* Free import: the 8 newest reviews, 4 imports per 30 days per site. Re-importing the same place within 7 days is free.
* Agent docs and CI; the SDK now comes from its own repository.

= 0.2.0 =
* Demo data: 30 sample reviews without any API, for local sites and template testing.
* Self-updates from GitHub releases.
* Fix: the release package includes the bundled SDK.

= 0.1.0 =
* First working version: cloud import (free and Pro), Google Places provider, Reviews block with templates, admin screens, WP-CLI.
