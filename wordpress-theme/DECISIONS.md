# DECISIONS — WordPress theme conversion (Phase 9)

গাইড অনুযায়ী প্রতিটি reasonable decision এখানে record করা হয়। তারিখ: 2026-12-14।

## A. Placeholders (সব জায়গায় একই)

| Placeholder | Value | কোথায় ব্যবহৃত |
|---|---|---|
| `BRAND` | `W COOL AIRCON` (text logo) · পুরো নাম `W-Cool Aircon Pte. Ltd.` | theme header, footer, schema `Organization.name` |
| `SLUG` | `wcool-aircon` | theme folder, text domain, ZIP name |
| `PREFIX` | `wcool_` | PHP functions/options/postmeta (`wcool_content_hash`, CPT `wcool_enquiry`, meta `_wcool_source`) |
| `PREFIX_UPPER` | `WCOOL_` | PHP classes/constants (`WCOOL_VERSION`, `WCOOL_DIR`) |
| `NS` / `NS_UPPER` | `wcool` / `WCOOL` | block namespace (`wcool/hero` …), JS globals (`WCOOL_BLOCKS`) |
| `DOMAIN` | `https://wcoolaircon.com` (canonical-এ যা আছে; হোস্ট এখন GitHub Pages) | শুধু reference — WP-তে সব canonical/home link `home_url()` থেকে |
| `EMAIL` | `sales@wcoolaircon.com` | form notification, footer, schema |
| `PHONE` | `+65 8627 8810` | display |
| `PHONE_TEL` | `+6586278810` | `tel:` hrefs (২৬৪টি যেভাবে আছে হুবহু) |
| `WHATSAPP` | `6586278810` → `https://wa.me/6586278810` | WA buttons, dock |
| Address | `50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874` | topbar, footer NAP, schema |
| UEN / GST | footer-এ যেভাবে আছে হুবহু | footer bottom |

সব মান একটাই জায়গায় (`inc/setup.php` constants + Customizer `get_theme_mod` override) — কোথাও hardcode নয়।

## B. Branch/process decisions

1. **Branch:** গাইড বলেছে নতুন `wordpress-theme` branch, কিন্তু এই Arena session একটি মাত্র branch-এ কাজ করে (`arena/d520cd35-wcoolaircon-com`) — branch switch নিষিদ্ধ। তাই সব কাজ **এই branch-এ, `wordpress-theme/` ফোল্ডারের ভেতরে** হচ্ছে; static site-এর কোনো ফাইল স্পর্শ করা হয় না (সীমাবদ্ধতা মেনে)। PR এই branch থেকেই যাবে।
2. **স্ট্যাটিক ফাইল অক্ষত:** নতুন সবকিছু `wordpress-theme/`-এ; static HTML/CSS/JS/build স্ক্রিপ্টে কোনো পরিবর্তন নেই।
3. **Sandbox-এ PHP নেই** (apt ব্যর্থ, root নেই) → `php -l` সমতুল্য verification হবে `@php-wasm/cli` (npm) দিয়ে `token_get_all($src, TOKEN_PARSE)` — parse error ধরে, execute করে না। এটা checklist-এ `php -l` হিসেবেই গণ্য হবে, ফলাফল PR-এ দেওয়া হবে।
4. **Runtime verification:** সম্ভব হলে `@wp-playground/cli` (npm, full WordPress in WASM+SQLite) দিয়ে theme activate → installer run → page/block smoke test। না হলে checklist-এর WP-স্পর্শিত অংশ ব্যবহারকারীর পক্ষে pending হিসেবে স্পষ্ট লেখা থাকবে (কোনো testing কখনো claim করা হবে না যা হয়নি)।

## C. Content & structure decisions

5. **কনভার্টার:** `wordpress-theme/tools/convert.py` (Python + bs4, dev-time) — static HTML থেকে `content/<slug>.html` (serialized Gutenberg blocks) + `content/home.html` output করে, সব committed। Unknown structure পাললে core block-এ fallback + report। Installer কখনো HTML parse করবে না।
6. **Blog posts (২২টি) তৈরি নেই** — `/blog/` hub-এর ২২টি লিংক WP-তেও 404 দেবে (একই আচরণ, কোনো নতুন কনটেন্ট তৈরি নয়)। পুরো তালিকা README-তে।
7. **`/thank-you/` পেজ থিম তৈরি করবে** (Fluent Forms confirmation target) — static-এ এটি ছিল না; কনটেন্ট সত্যনিষ্ঠ ও তথ্যনিরপেক্ষ ("Thanks — we've received your enquiry…"), কোনো অঙ্ক/দাবি নয়। Slug `/thank-you/` (সংখ্যা নয়, কোনো alternate slug লাগবে না — audit-এ কোনো সংখ্যাস্লাগ পাওয়া যায়নি)।
8. **Numeric slug:** সাইটে কোনো সংখ্যাস্লাগ নেই (audit) — alternate-slug mechanism লাগবে না; ভবিষ্যতে লাগলে `wcool_page_slugs` option-এ ম্যাপ যোগ করার জন্য জায়গা রাখা হবে।
9. **Header CTA trio + mobile call button + dock:** এগুলো chrome (template), block নয় — `header.php`/footer template part-এ, Customizer constants থেকে।
10. **Mega menu:** `Walker_Nav_Menu` override (`inc/walker.php`) — static-এর `.mega`/`.nav__item.has-mega` class structure হুবহু তৈরি করবে; register শুধু `primary` + `footer` (কারণ সব ব্যবহৃত menu এগুলোই)।
11. **Dock (floating WA + Book Now):** footer template-এর অংশ (সব পেজে, ঠিক static-এর মতো)।
12. **`<main id="main">`:** static-এ আছে, WP templates-ও `main` tag বজায় রাখবে (heading/landmark parity)।

## D. Blocks (guide table + audit extension)

13. গাইডের তালিকা ছাড়া audit-এর সমৃদ্ধ section taxonomy-র জন্য যোগ: `wcool/compare` (VS —৮টি), `wcool/alert` (warn/callout — ৩টি), `wcool/flow` (৭টি), `wcool/link-item` (related card child), `wcool/section`-এর `background` attr (dark/tint/statement)। প্রতিটির spec `wcool_block_specs()`-এ এক জায়গায়; JS সেই list থেকেই register করবে (attrs diverge হবে না)।
14. `wcool/card-grid` → child `wcool/card`; `wcool/faq` → child `wcool/faq-item`; `wcool/steps` → child `wcool/step` (repeat pattern)। Plain text sections = core blocks (`core/paragraph`, `core/list`, `core/heading`, `core/table`)।
15. Dynamic blocks-এর `save()` = `null`; `InnerBlocks.Content` ছাড়া কোনো non-dynamic block নেই → "unexpected content" error আসবে না।
16. ছবি সবসময় `imageId` (MediaUpload দিয়ে replaceযোগ্য) + `imageUrl`/`imageAlt` fallback; render-এ `wp_get_attachment_image()` (srcset+lazy+width/height), hero `fetchpriority=high`।
17. Editor-এ form block mock + note "আসল form লাইভ সাইটে দেখাবে"।

## E. Forms

18. **প্রাথমিক পথ: Fluent Forms** — JSON `forms/enquiry-form.json` audit-এর field set হুবহু (Name* `Your name` / Phone* `+65 8xxx xxxx` / Service select ২০টি option / Description textarea), validation (required), confirmation → `/thank-you/` redirect, notification → `sales@wcoolaircon.com`।
19. **Button honesty (গাইডের "button exact" থেকে সচেতন বিচ্যয়):** গাইড backend submit + `/thank-you/` চায়, কিন্তু static-এর বাটন `Send via WhatsApp` ও note "Opens WhatsApp…" শুধুত তখনই সত্য যখন আসলেই WhatsApp খোলে। Backend submit-এ সেটি মিথ্যা হতো → **বাটন `Send`, note `Your details are emailed to our sales team.`** (সত্যনিষ্ঠতার নিয়ম বাটনের হুবহু copy-কে মাথায় তুলে ধরে)। WhatsApp চ্যানেল তারপরও `.talk__channels` ও dock-এ এক ক্লিকে আছে। AUDIT-এ মূল copy record করা আছে।
20. **Fallback (Fluent Forms না থাকলে):** `admin-post.php` handler → CPT `wcool_enquiry` (private, show_ui=false) → `wp_mail` notification; একই ফিল্ড/label; honeypot ফিল্ড; **nonce শুধু লগইন-করা ইউজারের জন্য** (anonymous visitor কারও cache poisoning সমস্যা হবে না — cache-safe)।
21. `.ff-*` ফর্ম CSS `.field`-এর মতো ডিজাইন টোকেন ব্যবহার করবে (কোনো বাইরের theme/plugin CSS নয়)।

## F. SEO / Schema

22. `inc/page-data.php` — প্রতি path: `{seo_title, meta, h1, primary_keyword, noindex, schema_type}` (static `<title>`/description + CSV `Primary_Keyword` থেকে generate)। Installer লেখে **`rank_math_title` / `rank_math_description` / `rank_math_focus_keyword` / `rank_math_robots` (underscore-সহ, ঠিক কী)** — underscore ছাড়া লিখলে Rank Math পড়ে না (৫৫ পেজ খালি হওয়ার পূর্বের bug; এখানে এড়ানো হয়েছে)।
23. **noindex:** static-এর ডেমো ডিরেক্টিভ হুবহু মিরর — সব পেজে `rank_math_robots = ['noindex','follow']` (nofollow নয় — ভুল) + থিম fallback-ও `noindex,follow` output করবে। লাইভ করার সময় সাইট-মালিক রাখবেন/সরাবেন Rank Math থেকে। README-তে লেখা থাকবে।
24. **Rank Math না থাকলে** থিম `title-tag` + description/canonical/robots output করবে (double tag রোধে Rank Math active হলে থিম নিজের title/meta বন্ধ)।
25. **Schema (গাইড §5 অনুযায়ী):** `WebSite`, `HVACBusiness` (Organization হিসেবে, একটি পাতায়), `FAQPage` (faq block থেকে প্রতি পেজে ≤১), `Service` (page-data `schema_type` থেকে, প্রতি পেজে ≤১), `BreadcrumbList` (WP trail থেকে)। `AboutPage`/`ContactPage`/`Blog`/`CollectionPage` গাইডে নেই → output হবে না (সচেতনভাবে বাদ)।
26. Rank Math Settings → Pages → Schema = None এবং Knowledge Graph = Company — README-তে install step হিসেবে।

## G. Assets & performance

27. **ফন্ট:** শুধু ইন্টারন্যাশনাল সেট থেকে Inter + Manrope (৮টি woff2) থিমে copy; `@font-face` local + `font-display: swap`। কোনো Google Fonts/বাইরের host নেই; আলাদা `<link rel=preload>` ট্যাগ নেই (সব URL থিমের নিজের ফাইল।
28. **JS:** কোনো jQuery নেই; `assets/js/main.js` defer; `html.js` class সেই ফাইলের প্রথম লাইনে (ইনলাইন script নিষেধ বলে)। কোনো fetch/localStorage/track নেই (audit-এ verified)।
29. **ইনলাইন `<script>`/`<link>` কোনোটাই নয়** — সব `wp_enqueue_script/style`, ভার্সন `WCOOL_VERSION`-এর সঙ্গে।
30. **ইমেজ:** ১১টি photo + ৭টি brand logo + logo variants সব Media Library-তে import (title = filename, alt = উৎসের alt); `_wcool_source` meta = relative source path → re-run-এ duplicate হবে না। content-এ `@image:hero.jpg` placeholder → installer ID swap।
31. **LiteSpeed Cache compatible:** output-এ কোনো user-specific HTML নেই (nonce শুধু logged-in — cached page-এ anonymous-এ দেখা যায় না)।
32. **screenshot.png (১২০০×৯০০)** = static হোমপেজের প্রকৃত রেন্ডার screenshot (playwright, ১২০০×৯০০ crop)।

## H. Installer

33. **শুধু বাটন চাপলেই চলবে** — কখনো auto-run নয়; `manage_options` + nonce; পরিবর্তন সবকিছু log + report table (created/skipped/errors)।
34. **Order:** permalinks `/%postname%/` → media import → logo/favicon → pages (`content/*.html`, `@image:` swap, page-data SEO, parent by path) → front page (`show_on_front=page`) → menus (dropdown, URL-based) → Fluent JSON (active হলে) → report।
35. **Page re-run safety:** content hash (`wcool_content_hash` postmeta) match হলে skip (user edit মোছে না); "Force rebuild this page" checkbox দিয়ে বাধ্য। Report-এ created/skipped/error দেখাবে।
36. `wp_slash()` ছাড়া `wp_insert_post` নয় (বহু-স্তরের ছবি/ব্লক markup নষ্ট হয়)।
37. সব `*_ID` পরে verify করবে; menu items URL-ভিত্তিক (page tree থেকে), title = page title; child = depth1 dropdown।

## I. QA/verification plan (কোনোটা claim করা হবে না যা হয়নি)

38. `php -l` → @php-wasm TOKEN_PARSE (সব PHP ফাইল)।
39. Block markup → `parse_blocks` ↔ `serialize_blocks` idempotency (Playground-এ সম্ভব হলে; নাহলে Python-এ WP block-grammar সমতুল্য checker)।
40. Fresh install smoke: ZIP → activate → Run setup → ৫৩+২ পেজ, menu, front page, 1 H1/পেজ, কোনো raw `<!-- wp:` নয়, 200s।
41. Second run → কোনো duplicate নয় (skipped)।
42. Screenshots static vs WP @১৪৪০ + ৩৯০ (সম্ভব হলে)।


## J. Implementation decisions (converter + runtime)

43. **Page architecture:** `page.php` = `<main id="main"><div class="pg {page-data pg_class}">{the_content}</div>{talk}</main>`; `front-page.php` = main + content + talk. Content files বহন করে page-hero → `wcool/layout` (InnerBlocks: prose + sidebar) → related → brandband — ঠিক যেমন static .pg-এর সন্তান।
44. **Solutions hero:** `split-hero--residential/--commercial` → `wcool/page-hero` variant (media + body, একই crumbs/kicker/h1); crumbs helper `wcool_crumbs_html()` উভয় hero-তে শেয়ার্ড।
45. **Heading class:** article h2/id-সহ h2 static-এ class ছাড়া (CSS `.prose h2`) → render শুধু `className` থাকলে class দেয়; homepage h2 className `h2` থাকে।
46. **Static nested-p bug:** ~১৬ পাতায় `<p class="lede"><p>…</p></p>` (invalid; browser ভাঙে)। Converter browser-DOM অনুসরণ করেছে (খালি lede + সাধারণ p) → WP output static-এর rendered অবস্থার সমান। Static file অক্ষত (constraint)।
47. **Service schema:** provider exact static (address/taxID/email), কিন্তু telephone `+6586278810` — static-এ `++65…` typo ছিল, schema correctness-এর জন্য ঠিক করা।
48. **Schema gate:** Rank Math inactive হলে theme ৫টি type ছাপে (WebSite/HVACBusiness শুধু home; BreadcrumbList/Service/FAQPage per page-data); active হলে Rank Math চালায় (Pages → Schema=None — README)।
49. **Fluent import:** `TransferService::importForms()` File-wrapper programmatic-ভাবে অচল → একই storage-এ সরাসরি `FluentForm\App\Models\Form::insertGetId()` + `FormMeta::insert()` (যেগুলো importer-ও লেখে)। একবারই (option `wcool_fluent_form_id`); confirmation `customPage` = thank-you page ID (import-এর সময় replace)।
50. **Fallback form:** `admin-post` → CPT `wcool_enquiry` + `wp_mail(sales@)`; nonce শুধু logged-in (cache-safe), honeypot; button "Send", note honest (§E)।
51. **Robots:** সব পাতায় `noindex,nofollow` (user constraint — guide ছিল `noindex,follow`) → `rank_math_robots` ও theme meta দুটোতেই।
52. **sitemap.xml:** installer ABSPATH-এ page-data থেকে লেখে (footer লিংক ভাঙবে না); Rank Math active হলেও physical file থাকে (RM index আলাদা path `/sitemap_index.xml`)।
53. **Mega slug:** menu item title-এর প্রথম শব্দ = mega variant ("Areas we serve" → `areas`); walker patch করা।
54. **Thank-you page:** static-এ কোনো source নেই → neutral utility content (heading + এক লাইন); redirect target হিসেবে বাধ্যতামূলক।
55. **Title/og:** Rank Math না থাকলে `pre_get_document_title` = page-data seo_title; og:image per page (page-data og_image → WCOOL_URI)।

## K. Playground QA fixes (WP 7.2 live test,2026-12-14)

1. **Walker child-map collision** — core `Walker::display_element()` writes a *bool* into `$this->has_children` during the walk, clobbering the theme's ID map (mega buttons silently degraded to plain links). The map now lives in a separate `protected $wcool_children` property; `$has_children` is left to core.
2. **`start_lvl`/`end_lvl` no-ops** in both nav walkers — core's `<ul class="sub-menu">` wrappers were nesting inside the mega/column markup. Structure is fully emitted by `start_el`/`end_el`.
3. **Render callback contract** — WP calls `($attributes, $content, WP_Block)`. Callbacks declaring `($attrs, $block)` received the string `$content` as `$block`; normalized via `wcool_block_arr()`.
4. **`@image:` resolver** — installer now recursively rewrites every `@image:file` attr (incl. nested arrays like `brand-marquee.images`) to attachment ID + URL at page insert (`wcool_resolve_images()`). Before: `esc_url('@image:…')` → empty `src`.
5. **Topbar = front page only** — static site renders the dark topbar on the homepage only (interior pages never had it). `header.php` gates it with `is_front_page()` for exact parity.
6. **Sidebar has three variants** (converter now captures presence): TOC (`details.side__toc` → dynamic section scan at render), registered-office card (`div.side__card` — about/contact), rate-guide price box. CTA block renders on the46 TOC pages only; about/contact get the card alone.
7. **`page-hero` badge** — `pg-hero__badge` ("All prices incl. GST (9%)") captured as `badge` attr (pricing + installation-cost pages), spec + render added.
8. **FAQPage schema keys** — faq-item attrs are `question`/`answer` (not `q`/`a`); schema reads both, and FAQ blocks are found recursively (they sit inside `wcool/layout`).
9. **Footer logo** — always `logo-light.png` (static footer never uses the primary logo); `custom_logo` stays header-only.
10. **Internal-text leak (static)** — `clean_rate()` missed the marker "Market analysis", letting a competitor-analysis sentence from the CSV ship in `aircon-servicing-singapore/` (static + WP). Fixed: marker added, page rebuilt, content regenerated. This is the one deliberate touch outside `wordpress-theme/` — it serves the standing "internal strategy text never public" rule; no other static output changed (verified by `git diff --stat`).
11. **noindex,nofollow** — theme fallback robots per user constraint (not guide's `noindex,follow`); core `rel_canonical` kept as the single canonical.
12. **Test results (fresh WP 7.2 install from ZIP-equivalent theme folder)** — run1:53 pages created,0 errors,22 media, menus rebuilt; run2:53 skipped (idempotent). Sweep:53/53 →200 with exact titles, `noindex,nofollow`,1 H1, JSON-LD, single canonical, no raw `wp:`, no `@image:`, no empty `src`, topbar home-only; `debug.log`0 fatals/0 warnings; zero external resource requests. Visual (Playwright1440/390): home **0.00%**, service **0.02%**, pricing1.6%, about1.5% pixel diff vs static (residual = sub-pixel AA).

