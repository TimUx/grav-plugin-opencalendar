# v1.3.8
## 01/02/2027

1. [](#improved)
    * Ships sabre/vobject 5.0.0 (previously 4.6.1), the version the tests run against. The PHP requirement stays at 8.2+
    * CI checks that the shipped `vendor/` matches `composer.lock`
2. [](#bugfix)
    * Recurring events with zero-padded rule values (`BYMONTH=06`, `BYHOUR=09`) expand correctly with sabre/vobject 5

# v1.3.7
## 01/02/2027

1. [](#improved)
    * ICS export: event UIDs now include the source key, so events from different sources no longer collide. UIDs change once; subscribed calendars may briefly show events twice
    * Full-sync webhook responds with HTTP 500 and `ok: false` when a source fails, instead of reporting success
    * The source-completed hook also fires for skipped syncs (disabled, not due, not modified)
    * `?category=` narrows the configured categories instead of widening them
2. [](#bugfix)
    * Category filter finds names with umlauts, slashes, and other characters that JSON escapes
    * Local sources: later base directories are searched when a file is missing in the first one
    * Calendar uploads no longer overwrite a different source with a similar name
    * Data migration keeps custom `user-data://` paths, backs up SQLite databases with their WAL files, and preserves local files with colliding names

# v1.3.6
## 11/15/2026

1. [](#improved)
    * Development tooling: PHPUnit 11.5 and PHPStan 2.3.5; tests pass on PHP 8.2, 8.3, 8.4 and 8.5
    * Dependabot keeps PHPUnit below 12 while PHP 8.2 (Grav 1.7) is supported

# v1.3.5
## 11/04/2026

1. [](#improved)
    * CI verifies compatibility on PHP 8.2, 8.3, 8.4, and 8.5

# v1.3.2
## 08/13/2026

1. [](#improved)
    * Keep the plugin directory software-only: runtime SQLite and local calendar files live under `user/data/opencalendar/`
    * Auto-migrate legacy `user/plugins/opencalendar/data/` files and rewrite `storage.path` / local source URLs on boot
    * Local sources may only resolve under `user/data/opencalendar/` (Admin uploads), never under the plugin tree — prevents GPM `rmdir … Directory not empty` on uninstall/reinstall

# v1.3.1
## 08/01/2026

1. [](#bugfix)
    * Ship production Composer `vendor/` (sabre/vobject + autoload) in the repository so GPM and release ZIP installs work without running `composer install`
2. [](#improved)
    * Installation docs: GPM/release packages are ready to use; Composer is only required for development checkouts

# v1.3.0
## 07/31/2026

1. [](#new)
    * Grav 2.0 compatibility: Admin Next sync field (`admin-next/fields/opencalendar_sync.js`), API routes under `/api/v1/opencalendar/*`, dashboard notifications
    * Twig content sandbox allow-list for OpenCalendar functions (`onBuildTwigSandboxPolicy`)
2. [](#improved)
    * Event subscriptions no longer gated on `isAdmin()` at boot (required for Admin Next / API)
    * Declared `compatibility.grav: ['1.7', '2.0']` — same plugin works on Grav 1.7 classic admin and Grav 2.0

# v1.2.1
## 07/30/2026

1. [](#improved)
    * Release / GPM packages exclude docs, tests, CI, and GitHub community files via `.gitattributes` `export-ignore` (and Composer `archive.exclude`)
    * README documentation links point to GitHub so installed packages do not need the `docs/` tree

# v1.2.0
## 07/30/2026

1. [](#new)
    * Admin Synchronization tab: upload `.ics` / `.ical` / `.json` calendar files, register as local sources, and import immediately
2. [](#improved)
    * Local sources may resolve under `user/data/opencalendar/` (uploads) as well as the plugin directory
    * Documented Admin upload in README, Sources, Synchronization, Configuration, FAQ, Troubleshooting, and Installation (EN/DE)

# v1.1.1
## 07/30/2026

1. [](#new)
    * Shortcode/Twig options `max_events` and `no_pagination` for list caps and pager control
    * Shortcode/Twig option `group_by` (`none`, `day`, `week`, `month`, `year`) for list headings
    * Network calendar subscription feed (`webcal://`, refresh hints, ETag, subscribe UI)
2. [](#improved)
    * Documented every usable `[opencalendar]` parameter (including `show_past`)
    * Accepted `sources` / `calendar_view` aliases and shortcode `categories`
    * Admin list grouping includes `year`
    * ICS export tuned for phone/mail auto-refresh (`REFRESH-INTERVAL`, default date window)

# v1.1.0
## 07/29/2026

1. [](#new)
    * Admin home dashboard widget with sync status summary
    * Webhook endpoint for push-triggered forced sync (shared secret)
    * Public ICS export feed (`export.route` and `/export.ics` via API)
    * Event pipeline hooks for custom processing (`opencalendar.*` Grav events)
    * Language packs: French, Spanish, Dutch, and Italian
2. [](#improved)
    * Optional sync on Grav cache clear (`advanced.scheduler.on_cache_clear`)
    * Twig helper `opencalendar_export_url()` for subscribe links

# v1.0.1
## 07/29/2026

1. [](#improved)
    * Declared Grav 1.7 compatibility for GPM listing
    * Documented CalDAV, JSON, and local source adapters
    * Linked public demo site for the plugin listing

# v1.0.0
## 07/28/2026

1. [](#new)
    * Initial public release of OpenCalendar
    * ICS source synchronization with RFC5545 parsing (RRULE, EXDATE, timezones)
    * SQLite storage with FTS5 search, pagination, and filtering
    * Calendar and list frontend views powered by Event Calendar 5.10.1
    * Twig helpers, shortcodes, optional REST API, and Admin configuration
    * Extensible source architecture with ICS, CalDAV, JSON, and local adapters
    * PHPUnit, PHPStan level 8, PHP_CodeSniffer, and GitHub Actions CI
