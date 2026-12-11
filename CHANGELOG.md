# Changelog

All notable changes to Ichiban will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [0.5.1-alpha] - 2026-12-10

### Fixed

- Build sitemaps in durable, short admin batches instead of one long web
  request. Resume by page ID, recover interrupted journal writes, and prevent
  concurrent batches with an operating-system lock. Prepare XML separately,
  replace complete files atomically and publish the index last.
- Keep changes made during generation marked for another refresh. Missing
  maps and LazyCron advance a bounded batch instead of rebuilding the entire
  site inside a public request.

### Added

- Sitemap progress and resume in the admin; shared resumable CLI generation.
- `--ichiban-sitemap-maintain` for server cron: finish pending work, refresh
  changed/due data, and skip current or disabled maps.

## [0.5.0-alpha] - 2026-12-03

- Group Ichiban navigation into two levels and show the active section's tabs.

- Load Search Insights from saved data, refresh Google reports in the background, and keep the last successful results when a refresh fails. Bound detail tables and load audit data only for the displayed pages.

- Show progress for the current notification queue, the next scheduled batch capacity, and saved Google URL inspection totals in Indexing Log.

- Save the image variation setting and restrict custom markup settings to superusers.
- Report failed Search Console requests without caching zero metrics.
- Bind Search Console authorization to a single-use session state and preserve the previous credentials when the exchange fails.

- Add an Indexing Log with pending URLs, accepted notifications, errors, and attempt timestamps.

- Manage the Google notification queue and daily budget in SEO Settings, with a native cron command.

- Show the local Google Indexing API budget in Insights and the CLI, and enforce it across concurrent notification requests.

### Fixed

- Make the built-in SEO description fallback translatable when it includes the
  site name. Page and template overrides and `Ichiban::resolvedSeoValue` keep
  their existing precedence.
- Run CLI commands after site lifecycle hooks have loaded.

### Added

- Added bounded CLI batches for public URL inspection, Indexing API eligibility
  previews, and explicit Google notifications across all supported content types.
- Added a sitemap hook for application-specific publication and expiry rules.

## [0.4.0-alpha] - 2026-11-12

### Added

- Inspect a specific public URL from Insights and show recent coverage results,
  crawl dates, and canonical URLs. The indexed count describes checked URLs.
- Notify Google about eligible public job postings and livestreams with a
  separately configured Indexing API service account.

## [0.3.9-alpha] - 2026-10-16

### Added

- Added a read-only PocketWire provider for rendered SEO metadata on published,
  viewable pages while preserving the no-image-generation preview boundary.

## [0.3.8-alpha] - 2026-10-09

### Added

- Added backward-compatible per-language page overrides for SEO title and
  description sources, canonical URL, Open Graph copy/image/image alt, and raw
  JSON-LD, stored by ProcessWire language ID inside the existing JSON field.
- Added language-aware page editing, Bulk Editor writes, CLI inspection/import/
  fix options, and revision restore coverage while keeping structural controls
  language-neutral.

### Changed

- Existing top-level page values now act as default-language values and remain
  the fallback for untranslated languages, requiring no destructive migration.

## [0.3.7-alpha] - 2026-09-30

### Fixed

- Contained configuration code, dashboard grids, data tables, and the optional Tracy toolbar within narrow admin viewports so Ichiban no longer creates horizontal page overflow on phones.

## [0.3.6-alpha] - 2026-09-26

### Fixed

- Made Search Console cache expiry checks database-independent so cached dashboard reads work on MySQL/MariaDB, SQLite, and PostgreSQL, with consistent cached CTR formatting across drivers.

## [0.3.5-alpha] - 2026-09-26

### Fixed

- Refresh audit-index timestamps explicitly during upserts so SQLite reports the actual last indexing time even though it ignores MySQL `ON UPDATE CURRENT_TIMESTAMP` clauses.

## [0.3.4-alpha] - 2026-09-26

### Fixed

- Create complete SeoMaestro migration snapshots with portable
  `CREATE TABLE ... AS SELECT` syntax so backups work with ProcessWire's
  MySQL/MariaDB, SQLite, and PostgreSQL drivers.

## [0.3.3-alpha] - 2026-08-25

### Fixed

- Invoke `Ichiban::collectSitemapUrlSegments` for included Pages whose
  templates enable either URL segments or page numbers, covering dynamic
  author routes and pagination such as `page2/`.
- Document runtime-derived provider results rather than implying that segment
  values must be hardcoded.

## [0.3.2-alpha] - 2026-08-25

### Added

- Added an explicit MCP provider with a bounded read-only SEO preview for one
  public, viewable ProcessWire page.

## [0.3.1-alpha] - 2026-08-24

### Added

- Added the hookable `Ichiban::collectSitemapUrlSegments` provider for
  application-defined URL segments on included Pages.
- Segment entries inherit Page sitemap metadata and pass through URL
  validation, exclusion rules, and final deduplication.

## [0.3.0-alpha] - 2026-08-11

### Added

- Added trusted custom markup settings for the document `<head>` and the end
  of `<body>`, suitable for analytics, consent, verification, and integration
  snippets.
- Added `renderCustomHeadCode()` and `renderBodyEnd()` public methods, plus an
  independent opt-in automatic body-end injection setting.

## [0.2.8-alpha] - 2026-07-30

### Added

- Added a configurable Open Graph image variation mode. The recommended
  `existing` mode reuses a prepared `1200×630` file and falls back to the
  original image without running an image resize in a frontend request.
- Kept explicit `on_demand` and `original` modes for backwards compatibility
  and sites with different media pipelines.

## [0.2.7-alpha] - 2026-07-30

### Changed

- Clarified in the settings UI and documentation that `field:` source
  expressions cannot be concatenated with literal text, and that shared title
  prefixes or suffixes belong in Title Format.

## [0.2.6-alpha] - 2026-07-30

### Fixed

- FieldtypeIchiban, InputfieldIchiban, and ProcessIchiban now explicitly
  require the main Ichiban module, preventing the satellite modules from
  remaining installed without the autoloader and services they depend on.

## [0.2.5-alpha] - 2026-07-30

### Fixed

- Sitemap URL exclusions now treat ordinary entries as literal substrings.
  Regular expressions require an explicit `regex:` prefix, preventing path
  entries such as `/ai/` from accidentally excluding unrelated URLs that
  contain matching character sequences such as `paid`.

## [0.2.4-alpha] - 2026-07-30

### Fixed

- Page saves now compare pending SEO values with the persisted field row, and
  both full-page and field-only saves are tracked. CLI write commands register
  these hooks before dispatch, so page edits, Bulk Editor fixes, and imports
  create accurate restorable SEO revisions.
- Canonical page, sitemap, report, admin, Schema.org, and `llms.txt` URLs now
  keep the configured HTTPS site origin when ProcessWire runs from CLI.
- Schema Builder navigation items no longer exceed their grid column or
  overlap the editor when schema names and template lists are long.
- Concurrent requests for the same resumable audit job no longer execute the
  same database batch or block each other until the FastCGI timeout.
- Saved report snapshots are immediately readable in the same request, and
  report identity now falls back to the Website brand name.
- Automatic slug-change redirects now capture the persisted path instead of
  the already-mutated in-memory page path.
- Local Open Graph, Twitter, and Schema.org image URLs now keep the configured
  HTTPS origin in CLI rendering, and `ImageObject` uses the resolved image
  value rather than a raw source expression.

### Added

- The Revisions table now exposes a CSRF-protected Restore action with a
  confirmation step, making the existing revision restore service accessible
  from the admin interface.

## [0.2.3-alpha] - 2026-07-30

### Added

- Public `getMappings()` and transactional `replaceMappings()` APIs on the
  Schema Graph service for repeatable project configuration.
- Complete Twitter/X title, description, image, and image-alt output.

### Changed

- Schema Builder admin saves now use the public schema service instead of
  duplicating direct table writes in the Process controller.
- Builder-generated article nodes receive publication dates and publisher
  identity when those properties are not mapped explicitly.
- Removed duplicate charset output from Ichiban meta rendering.

## [0.2.2-alpha] - 2026-07-29

### Changed
- Audit rebuilds now stream page IDs through bounded batches and release loaded
  pages between iterations instead of retaining every Page object in memory.
- Browser rebuilds run as short resumable requests with visible progress; the
  CLI keeps the same command while using the batched engine internally.
- Existing audit rows remain available while a new revision is built and are
  removed only after the final batch completes.

### Fixed
- Large audit indexes no longer depend on a single long Apache/FastCGI request,
  preventing intermittent 500 responses when sites grow beyond request limits.
- The AJAX rebuild endpoint now exposes resumable job state instead of blocking
  until the entire site has been indexed.
- Closing or losing a browser rebuild request no longer leaves the visible
  audit index partially empty.

## [0.2.1-alpha] - 2026-07-29

### Added
- Added `{tagline}`, `{parent_title}`, and `{template_title}` placeholders to
  the global Title Format.
- Added optional title and meta-description length guards plus a configurable
  meta-description fallback.

### Changed
- Empty page or template source expressions now continue through the cascade
  instead of suppressing lower-level defaults.
- Built-in descriptions now use the first available content field and a
  page-specific site fallback.

### Fixed
- Open Graph images now fall back to the Website default social image.
- Schema type now falls back to `WebPage` when no more specific mapping exists.

## [0.2.0-alpha] - 2026-07-29

### Removed
- Removed the development-only UI Reference destination from Website interface
  settings so it cannot be exposed through public shell integrations.

## [0.1.9-alpha] - 2026-07-28

### Added
- Added Telegram and VK to the Website social profile settings and Schema.org
  `sameAs` fallbacks.
- Added reusable Community, Help, About, Documents, Account Settings, and UI
  Reference destinations to the Website settings workspace.

## [0.1.8-alpha] - 2026-07-24

### Fixed
- Audit rebuilds and incremental audit refreshes now resolve original OG image
  URLs without generating 1200×630 frontend image variations for every page.

## [0.1.7-alpha] - 2026-07-24

### Added
- Added page-aware template title formats and composite SeoMaestro field-token
  interpolation such as `{title} — {parent.title}`.

### Fixed
- SeoMaestro migration now preserves template-level title, description, Open
  Graph, robots and sitemap defaults plus template-specific title formats.
- Migration candidate rows now report actual template assignments.
- Removed the long synchronous audit rebuild from the browser migration request;
  the success notice now directs administrators to the Audit screen or CLI.

## [0.1.6-alpha] - 2026-07-12

### Added
- Added a global Website settings workspace for brand, contact, address, social profile, media, and custom JSON values.
- Added `Ichiban::siteSettings()`, `Ichiban::websiteSettings()`, and `Ichiban::siteSetting()` helpers for templates and integrations.
- Added Dashboard release checks with a full-width update banner and a guarded one-click GitHub release installer.
- Added update settings for GitHub repository, release channel, update checks, and installer availability.

### Changed
- Site name, llms.txt, and baseline Schema.org identity can now fall back to global Website settings when dedicated SEO Identity fields are empty.

## [0.1.5-alpha] - 2026-07-07

### Added
- Added Cookie/Collections-style CSV translation files for 32 European languages covering the Ichiban admin interface.
- Added a generator for rebuilding the European CSV translation set from `languages/catalog.json`.

### Fixed
- Text values resolved from rich-text fields are now converted to plain text before being used in meta descriptions, Open Graph descriptions, and Schema.org properties.
- Schema.org type resolution now honors template/global defaults in rendering, audit indexing, and the page-edit preview, including older pages that only stored the previous default `WebPage` value.
- Ichiban admin URLs are now resolved from the actual Process page, so links and AJAX endpoints keep working if the admin page is renamed or moved.

## [0.1.4-alpha] - 2026-06-16

### Fixed
- Global and template defaults now resolve flat keys such as `meta_title` and `meta_description`, dot keys such as `meta.title`, and nested structures such as `{ "meta": { "title": "field:title" } }`.
- Empty page-level source fields now inherit from template and global defaults instead of blocking them with an empty custom value.
- Empty Bulk Editor title and description fields are now saved as inherited values instead of empty custom overrides.

## [0.1.3-alpha] - 2026-06-16

### Added
- Rendering settings can now disable frontend hreflang alternate links independently from the rest of the head output.
- Rendering settings can now disable frontend JSON-LD schema output completely for sites that generate their own structured data.

## [0.1.2-alpha] - 2026-05-22

### Added
- Global Title Format setting for appending site-level text to rendered `<title>` values with `{meta_title}`, `{site_name}`, `{entity_name}`, and `{host}` placeholders.
- `Ichiban::resolvedSeoValue` hook for adjusting final resolved SEO values before previews, rendering, audit, Dashboard stats, and Bulk Editor use them.

### Fixed
- Admin social preview and resolved image hints now recognize dotted source expressions such as `{combo.image}` and `combo.image`, matching the backend Open Graph image resolver.
- Audit and Bulk Editor title length checks now include the configured Title Format.
- Bulk Editor now shows the formatted rendered title below the editable raw meta title when Title Format adds a suffix or other text.

## [0.1.1-alpha] - 2026-05-22

### Added
- Open Graph image sources now support ProFields-style dot notation for nested fields, including Combo, Table, Repeater Matrix, Matrix-to-Repeater paths, and wildcard Table/Matrix lookups.

### Changed
- Documented nested image source examples for `field:combo.image`, `{combo.image}`, `field:blocks.hero.image`, and `field:prices.*.image`.

### Fixed
- `og_image` source expressions are preserved on save instead of being sanitized as plain URLs, so nested field tokens resolve correctly at render time.

## [0.1.0-alpha] - 2026-05-16

### Added
- Backlinks admin section backed by Moz Links API with links, linking domains, and anchor text views.
- Moz API token authentication using the `x-moz-token` header, with legacy Access ID / Secret Key fallback.
- Saved backlink snapshots in `ichiban_backlink_snapshots` and `ichiban_backlink_rows` so Backlinks reloads use cached data instead of spending Moz quota.
- Moz quota snapshots in `ichiban_backlink_quota`, with a manual Refresh quota action.
- AI test results now show finish reason and output token count when providers return that metadata.
- Empty OpenRouter responses now display a diagnostic message instead of an empty result panel.
- Single-page audit index refresh after Ichiban SEO field saves.

### Changed
- Backlinks refresh now defaults to 5 rows to protect small/free Moz API quotas.
- AI test requests now use the configured Max tokens setting instead of a hard-coded test limit.
- The AI settings button now opens Ichiban settings instead of Context module settings.
- Settings now persist the automatic head injection toggle.
- Page-edit saves now persist nested Ichiban SEO field data before revision diffs are recorded.
- README now documents every Ichiban admin section: Dashboard, Bulk Editor, Audit, Redirects, Insights, Sitemap, Schemas, Revisions, Cleanup, Migration, Reports, and AI.
- README now describes Ichiban's built-in XML sitemap generator instead of the old companion-module wording.
- README now documents the duplicate-tag risk when automatic head injection is used together with theme-level SEO tags.
- Tightened Ichiban admin navigation spacing.
- Improved Audit severity badge contrast and removed circular backgrounds from Issues/Affected counts.

### Fixed
- Automatic head injection could be enabled in the config form but was not saved by the Ichiban Settings UI.
- SEO revisions could miss page-edit changes when ProcessWire did not persist nested field value changes before the revision hook ran.
- Audit, Bulk Editor, and Dashboard data could remain stale after an individual page save until a manual Rebuild Index.

## [0.1.0-alpha-preview] - 2026-05-10

### Added
- Meta / OpenGraph / Twitter fields with typed source system (inherit / custom / field:name / field:name|truncate:N)
- SERP preview (desktop/mobile toggle) with live character counters
- Facebook, Twitter/X, LinkedIn social preview cards
- Schema.org JSON-LD graph: WebSite, WebPage, Article, BlogPosting, BreadcrumbList, Organization/Person, ImageObject
- Identity object (global Organization or Person) with sameAs social profiles
- Connected @id graph linking all schema nodes
- Site-wide SEO Audit with 9 rules (TitlePresent, TitleLength, TitleUnique, DescriptionPresent, DescriptionLength, DescriptionUnique, OgImagePresent, NoindexOnPublic, SchemaPresent)
- Scored audit report (0-100) with per-rule breakdown and CSV export
- ichiban_index table for fast audit queries without per-page loading
- Redirect Manager: 301, 302, 307, 410, 451; regex support; hit counter; import/export CSV
- Redirect rows include quick open links for source and target URLs
- Auto-redirect on page slug change (Pages::saveReady hook)
- Bulk SEO Editor: inline edit meta title and description for all pages
- robots.txt visual editor
- llms.txt generation (auto and manual mode)
- Webmaster verification: Google, Bing, Yandex
- Index Now ping on page publish
- hreflang alternate tags for LanguageSupportPageNames
- Native URL segment handling for canonical, og:url, twitter:url, and hreflang URLs
- SEO Revisions: JSON diff of changes on every save, restore to any revision, configurable max per page
- Email Reports: weekly or monthly via LazyCron + WireMail; includes score, top issues, GSC summary
- Crawl Cleanup: remove RSD, WLW manifest, shortlink, prev/next, generator tags
- Search Cleanup: block spam queries matching CJK/TALK:/QQ: patterns; log to ichiban_cleanup_log
- ProcessIchiban admin panel: Dashboard, Bulk Editor, Audit, Redirects, Insights, Sitemap, Schemas, Revisions, Cleanup, Migration, Reports, AI, and Settings
- Google Search Console integration: OAuth 2.0, property URL setting, clicks/impressions/CTR/position, 6-hour cache in ichiban_gsc_cache
- Built-in XML sitemap generator with public sitemap serving, template-specific files, image entries, hreflang alternates, custom URLs, exclusions, and LazyCron regeneration
- Hookable API: renderMetaTags, renderSchemaGraph, resolveSourceValue, auditRules, redirectMatch, buildIdentity

### Alpha limitations
- Google Search Console requires manual OAuth client configuration.
- Rank tracking, visual revision diffs, and deeper companion-module integrations are not included yet.
- llms.txt support is optional and experimental because the convention is not formally standardized.
