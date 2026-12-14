# W COOL AIRCON — WordPress Theme (বাংলা + English)

Static site-এর ডিজাইন ও কনটেন্ট যথাযথভাবে WordPress-এ রূপান্তর করা theme। কোনো page builder/ACF নেই, কোনো build step নেই, install-এর পর কোনো বাইরের কোনো জায়গা থেকে কিছু লোড হয় না।

A faithful WordPress port of the static site's design and content. No page builder, no ACF, no build step, and nothing loads from outside the site after install.

---

## ইনস্টল / Install

1. `build-zip.sh` চালিয়ে `wcool-aircon-<version>.zip` বানান (থেকে `wordpress-theme/` ডিরেক্টরি)।
   Build the zip: run `build-zip.sh` from `wordpress-theme/`.
2. WordPress-এ **Appearance → Themes → Add New → Upload Theme** → ZIP আপলোড → **Activate**।
   Upload the zip under Appearance → Themes → Add New → Upload Theme, then Activate.
3. **Appearance → Setup → Run setup** চাপুন (একবার; আবার চাপলে অপরিবর্তিত পেজ skip হয়)।
   Click **Appearance → Setup → Run setup** (idempotent — unchanged pages are skipped on re-run).

Run setup যা করে / What Run setup does:

| ধাপ / Step | কী হয় / What happens |
|---|---|
| Permalinks | `/%postname%/` |
| Media | `assets/images/*` Media Library-তে (alt + `_wcool_source` meta) |
| Logo / favicon | `custom_logo` + `site_icon` set |
| Pages | `content/*.html` (serialized blocks) → ৫২ interior + Home; SEO (`rank_math_*`) + content-hash skip |
| Front page | Home → `show_on_front=page` |
| Menus | Primary (3 mega dropdown + Pricing/Blog/About) + Footer (৬ কলাম) — URL-based |
| Enquiry form | Fluent Forms active হলে JSON import (একবার); নাহলে core fallback |
| sitemap.xml | site root-এ লেখা হয় (footer লিংক) |

Report screen-এ created/updated/skipped/errors + "Force rebuild this page" লিংক পাওয়া যায়।

---

## Rank Math (SEO) — ঐচ্ছিক / optional

Theme নিজে title/meta/canonical/robots + schema ছাপে যদি Rank Math **না** থাকে।
The theme prints title/meta/canonical/robots + schema itself when Rank Math is **not** active.

Rank Math ব্যবহার করলে (recommended for sitemaps):

1. **Rank Math → Titles & Meta → Pages** → Schema = **None** (ডুপ্লিকেট এড়াতে / avoid duplicates)।
2. **Rank Math → Global Settings → Knowledge Graph** → Organization; নাম **Company** (Advanced ট্যাব)।
3. Run setup চালানোর সময় theme লিখে দেয়: `rank_math_title`, `rank_math_description`, `rank_math_focus_keyword`, `rank_math_robots` = `noindex,nofollow` (সব পাতা — demo directive)।
4. Rank Math-এর sitemap: `/?sitemap=1` বা Rank Math settings অনুযায়ী। থিমও site root-এ `sitemap.xml` লেখে (footer লিংক)।

Schema যা থিম ছাপে (Rank Math inactive হলে): **WebSite, HVACBusiness** (শুধু home), **BreadcrumbList, Service, FAQPage** (per page-data)। AboutPage/ContactPage/Blog/CollectionPage ইচ্ছাকৃতভাবে বাদ (DECISIONS §A.4)।

---

## Forms

- **Fluent Forms active:** Run setup `forms/enquiry-form.json` import করে — নাম/ফোন (required), Service (২০টি option), Description; **Send** বাটন; confirmation → `/thank-you/`; notification → `sales@wcoolaircon.com`। প্রতিটি Talk-to-us slot-এ `[fluentform id=…]` (div `.form-card`-এ)।
- **না থাকলে:** nonce (শুধু logged-in) + honeypot সহ core fallback → admin-post → `wcool_enquiry` CPT + `wp_mail` → `/thank-you/`। কোনো fake success message নেই।
- WhatsApp prefill form-এ নেই — WhatsApp chip + floating dock-এ আছে (DECISIONS §E)।

---

## QA checklist (যা করা হয়েছে / what was verified)

- [x] সব PHP ফাইল lint (php 8.1–8.3 syntax, @php-wasm) — ALL_OK
- [x] `node --check` সব JS (ES5, কোনো npm/JSX নেই)
- [x] Blocks: ৩৬টি spec single source (`inc/blocks.php` → `assets/js/blocks-specs.js`), dynamic save=null, render callbacks — ৫৩ পাতায় ১৭২৯ block marker, unknown structure ০
- [x] Content converter: ৫৩/৫৩ পাতা (০ unknown), manifest + `inc/page-data.php` generated
- [x] `parse_blocks`-সমতুল্য delimiter balance check (opens == closes per block type)
- [x] ১ H1/পাতা (page-data h1 = static h1)
- [x] `noindex,nofollow` ৫৩/৫৩ (page-data + rank_math_robots)
- [x] কোনো external request নেই (সব URL theme-এর নিজের ফাইল; fonts local woff2)
- [x] Screenshots: `screenshot.png` 1200×900

সম্ভব হলে (needs a live WP install — Playground/manual):

- [ ] ZIP → fresh WP → activate → Run setup → সম্পূর্ণ সাইট
- [ ] Second run → কোনো duplicate নয়
- [ ] Gutenberg প্রতিটি পাতা clean খোলে
- [ ] Static vs WP screenshot @1440 + @390
- [ ] Rank Math fields populated; form submit → /thank-you/

---

## ফাইল তালিকা / Key files

```
wcool-aircon/
  style.css            theme header (Template Version)
  functions.php        constants + requires only
  screenshot.png       1200×900
  header.php footer.php page.php front-page.php index.php 404.php search.php
  template-parts/     page-shell.php, talk.php (4-field form slot)
  inc/
    setup.php          enqueue, menus, title/meta/og fallback, editor styles
    customizer.php     contact info (get_theme_mod → constants)
    walker.php         header mega + footer column walkers
    blocks.php         wcool_block_specs() — single source, 36 blocks
    render.php         render callbacks (frontend + editor shared)
    page-data.php      generated per-path SEO/template data (53 paths)
    forms.php          Fluent slot + fallback form + CPT + handler
    schema.php         WebSite/HVACBusiness/BreadcrumbList/Service/FAQPage
    installer.php      Appearance → Setup → Run setup
  content/*.html       serialized blocks (converter output)
  forms/enquiry-form.json
  assets/css/main.css  static style.css+pages.css + Fluent slot styles
  assets/css/editor.css
  assets/js/main.js    static script.js (vanilla, defer)
  assets/js/blocks.js + blocks-specs.js (generated from inc/blocks.php)
  assets/images/ fonts/
../tools/convert.py    static HTML → content/*.html + page-data.php
../tools/gen-spec.php  blocks.php → blocks-specs.js
```

সব সিদ্ধান্ত: [`DECISIONS.md`](DECISIONS.md) · পুরো অডিট: [`AUDIT.md`](AUDIT.md)
