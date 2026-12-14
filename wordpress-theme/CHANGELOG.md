# Changelog

## 1.0.0 — 2026-12-14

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
