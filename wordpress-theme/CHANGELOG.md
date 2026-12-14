# Changelog

## 1.0.0 — 2026-12-14

## [1.0.1] — Playground QA fixes (2026-12-14)

### Correctness
- Walker: own `wcool_children` map (core `display_element()` overwrites `has_children` with a bool — mega buttons were degrading to plain links); `start_lvl`/`end_lvl` no-ops stop core `<ul class="sub-menu">` leaking into mega/column markup
- Render callbacks normalized for the `($attributes, $content, WP_Block)` contract; `chip_list` internal call content arg
- Installer: recursive `@image:` → attachment ID/URL resolver (was: empty `img src`); `GLOB_BRACE` replaced with per-extension globs (wasm PHP)
- Schema: FAQPage reads `question`/`answer` attrs, finds FAQ blocks nested in `wcool/layout`; `home_url()` replaces undefined `WCOOL_DOMAIN`
- page-shell loads `get_header()`/`get_footer()`; `pg_class` printed as-is (was doubled)
- setup: robots `noindex,nofollow` per project constraint; duplicate theme canonical removed (core `rel_canonical` kept)

### Static-parity fixes
- Topbar rendered on the front page only (matches static site)
- Sidebar variants: dynamic TOC, registered-office card (about/contact), rate-guide box; static CTA labels ("Call +65 8627 8810", "WhatsApp us")
- `page-hero` GST badge attr (pricing / installation-cost)
- Footer always uses `logo-light.png`
- Hero image `fetchpriority="high"` + eager loading, width/height from attachment

### Content
- Converter captures sidebar TOC presence, office card, hero badge
- **Leak fix:** internal rate-guide strategy sentence stripped from the service page; `clean_rate()` marker "Market analysis" added (single static page rebuilt — see DECISIONS §K.10)

### Verified (fresh WP 7.2)
- Run1:53 created /0 errors; run2:53 skipped (idempotent);22 media; menus/logo/favicon/permalinks ✓
-53/53 pages:200, exact titles, noindex,nofollow,1 H1, JSON-LD, single canonical,0 raw `wp:`,0 empty `src`,0 leaks
- `debug.log` clean; zero external requests; visual diff vs static: home0.00%, service0.02%, pricing1.6%, about1.5%

Initial release — full port of the static site (53 pages) as a block-based theme.

### Theme base
- `style.css` header, `functions.php` (constants + requires), `header/footer/page/front-page/index/404/search.php`
- Customizer contact fields → constants; `Walker_Nav_Menu` reproducing static mega + footer markup
- Enqueue via `WCOOL_VERSION`, no inline `<script>/<link>`, zero external requests

### Block system (36 blocks)
- Single source `inc/blocks.php` → `assets/js/blocks-specs.js` (generated) → `assets/js/blocks.js` registers from the same list
- Dynamic blocks (`save = null`) for all custom UI; `wcool/layout` + `wcool/related` use InnerBlocks
- Render callbacks in `inc/render.php`; editor UI (RichText, InspectorControls) + `assets/css/editor.css`

### Content
- `tools/convert.py` → `content/*.html` (53 pages, 1729 block markers, 0 unknown structures) + `content/manifest.json`
- `inc/page-data.php` generated (seo_title, meta, h1, noindex, schema_types, keyword, pg_class, og_image, crumbs, service_type)

### Forms
- `forms/enquiry-form.json` — exact audit fields/labels/options, Send → /thank-you/, notify sales@
- Core fallback (`inc/forms.php`): admin-post → `wcool_enquiry` CPT → `wp_mail`; nonce for logged-in only + honeypot

### SEO / Schema
- Rank Math fields written by installer (`rank_math_title/description/focus_keyword/robots` = noindex,nofollow)
- Theme fallback title/meta/og/canonical/robots when Rank Math inactive
- Schema: WebSite, HVACBusiness, BreadcrumbList, Service, FAQPage (≤1)

### Installer
- Appearance → Setup → Run setup (never auto): permalinks → media → logo/favicon → pages (hash skip + force) → thank-you → front page → menus → Fluent import (once) → sitemap.xml → report

### Docs
- `AUDIT.md`, `DECISIONS.md` (A–J), `README-WORDPRESS.md` (bn+en), this changelog
