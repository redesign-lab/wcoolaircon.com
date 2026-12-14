# AUDIT — Static site → WordPress theme

উৎস: `/home/user/wcoolaircon.com` (GitHub Pages static site)। সবটি প্রতিটি পেজ স্ক্যান করে তৈরি (2026-12-14)।
সংক্ষেপ: **৫৩টি HTML পেজ, ১১টি ছবি, ১টি CSS pair, ১টি JS, ৮টি ফন্ট, সব পেজে ১টি H1, সব পেজ `noindex`**।

---

## ১. সব পেজের তালিকা (path, title, meta, h1, canonical, noindex)

কলাম: Title/Meta সংক্ষিপ্ত (মূল টেকস্ট পরে কনভার্ট সময় পুরো নেওয়া হয়)।
`noindex` সব পেজেই আছে (ডেমো ডিরেক্টিভ — লাইভ করার সময় সাইট মালিক Rank Math দিয়ে উল্টাবেন)।
Canonical + `og:url`: সব পেজে `https://wcoolaircon.com/…` (প্রোডাকশন ডোমেইন; হোস্ট এখন GitHub Pages) — WP-তে `home_url()` হবে যা ইনস্টল করা ডোমেইন নেবে।

| # | Path | Type | Title | Meta description | H1 | Canonical | Robots |
|---|------|------|-------|------------------|----|-----------|--------|
| 1 | `/about-us/` | Company | About W COOL AIRCON \| Aircon Specialists in Singapore | Meet W COOL AIRCON — a Singapore aircon service team built on honest scope, transparent pr | About W COOL AIRCON Engineering Pte. Ltd. | Y | noindex, nofollow |
| 2 | `/aircon-chemical-overhaul-singapore/` | Service | Aircon Chemical Overhaul Singapore \| Full Dismantle Clean \| W COOL | Aircon chemical overhaul in Singapore: full dismantle-and-strip deep clean for neglected u | Aircon Chemical Overhaul Singapore — When Only a Full Strip-Down Will Do | Y | noindex, nofollow |
| 3 | `/aircon-chemical-wash-singapore/` | Service | Aircon Chemical Wash Singapore \| S$88/Unit, When You Need It \| W COOL | Aircon chemical wash in Singapore: what it fixes, honest triggers (weak airflow, smell, le | Aircon Chemical Wash Singapore — The Deep Clean, Explained Honestly | Y | noindex, nofollow |
| 4 | `/aircon-condenser-cleaning-singapore/` | Service | Aircon Condenser Cleaning Singapore \| Outdoor Unit Care \| W COOL | Aircon condenser cleaning in Singapore: outdoor unit coil cleaning that protects your comp | Aircon Condenser Cleaning — Protect the Heart of Your System | Y | noindex, nofollow |
| 5 | `/aircon-gas-leak-repair-singapore/` | Service | Aircon Gas Leak Repair Singapore \| Find &amp; Fix the Leak \| W COOL | Aircon gas leak repair in Singapore: electronic leak detection, pipe &amp; joint repairs,  | Aircon Gas Leak Repair Singapore — Fix the Leak, Not Just the Symptom | Y | noindex, nofollow |
| 6 | `/aircon-gas-top-up-singapore/` | Service | Aircon Gas Top-Up Singapore \| Leak Check First \| R32, R410A, R22 | Aircon gas top-up in Singapore done right: leak check before recharge, R32/R410A/R22 prici | Aircon Gas Top-Up Singapore — Diagnosis First, So You Pay Once | Y | noindex, nofollow |
| 7 | `/aircon-installation-cost-singapore/` | Pricing | Aircon Installation Cost Singapore 2026 \| HDB &amp; Condo Guide | What aircon installation really costs in Singapore: System 1–5 ranges, HDB vs condo driver | Aircon Installation Cost in Singapore — What to Budget, Honestly | Y | noindex, nofollow |
| 8 | `/aircon-installation-singapore/` | Service | Aircon Installation Singapore \| HDB, Condo &amp; Landed \| W COOL | Aircon installation in Singapore: brand-neutral advice, System 1–5 sizing, HDB &amp; MCST  | Aircon Installation Singapore — Brand-Neutral, Built to Spec | Y | noindex, nofollow |
| 9 | `/aircon-maintenance-singapore/` | Service | Aircon Maintenance Singapore \| Preventive Plans \| W COOL AIRCON | Preventive aircon maintenance in Singapore for homes &amp; businesses: scheduled checks, p | Aircon Maintenance Singapore — Prevention That Actually Pays Off | Y | noindex, nofollow |
| 10 | `/aircon-parts-replacement-singapore/` | Service | Aircon Parts Replacement Singapore \| PCB, Fan Motor &amp; More \| W COO | Aircon parts replacement in Singapore: PCB boards, fan motors, capacitors, thermistors &am | Aircon Parts Replacement — Right Part, Honest Options | Y | noindex, nofollow |
| 11 | `/aircon-piping-installation-singapore/` | Service | Aircon Piping Installation Singapore \| Copper Piping &amp; Trunking \|  | Aircon piping installation in Singapore: new &amp; replacement copper piping, trunking run | Aircon Piping Installation & Replacement | Y | noindex, nofollow |
| 12 | `/aircon-repair-singapore/` | Service | Aircon Repair Singapore \| Diagnosis-First Repairs \| W COOL AIRCON | Aircon repair in Singapore: diagnosis-first fault finding, clear quotes before work, commo | Aircon Repair Singapore — We Diagnose First, Then Quote | Y | noindex, nofollow |
| 13 | `/aircon-replacement-singapore/` | Service | Aircon Replacement Singapore \| When Replacement Beats Repair \| W COOL | Aircon replacement in Singapore: when to replace instead of repair, straight-swap vs re-pi | Aircon Replacement Singapore — The Honest Repair-vs-Replace Call | Y | noindex, nofollow |
| 14 | `/aircon-servicing-ang-mo-kio/` | Location | Aircon Servicing Ang Mo Kio \| W COOL AIRCON Singapore | Professional aircon servicing in Ang Mo Kio: maintenance, chemical wash, repair and instal | Aircon Servicing in Ang Mo Kio | Y | noindex, nofollow |
| 15 | `/aircon-servicing-bedok/` | Location | Aircon Servicing Bedok \| W COOL AIRCON Singapore | Professional aircon servicing in Bedok: maintenance, chemical wash, repair and installatio | Aircon Servicing in Bedok | Y | noindex, nofollow |
| 16 | `/aircon-servicing-clementi/` | Location | Aircon Servicing Clementi \| W COOL AIRCON Singapore | Professional aircon servicing in Clementi: maintenance, chemical wash, repair and installa | Aircon Servicing in Clementi | Y | noindex, nofollow |
| 17 | `/aircon-servicing-hougang/` | Location | Aircon Servicing Hougang \| W COOL AIRCON Singapore | Professional aircon servicing in Hougang: maintenance, chemical wash, repair and installat | Aircon Servicing in Hougang | Y | noindex, nofollow |
| 18 | `/aircon-servicing-jurong/` | Location | Aircon Servicing Jurong \| W COOL AIRCON Singapore | Professional aircon servicing in Jurong: maintenance, chemical wash, repair and installati | Aircon Servicing in Jurong (West & East) | Y | noindex, nofollow |
| 19 | `/aircon-servicing-price/` | Pricing | Aircon Servicing Price Singapore \| Full Rate Card \| W COOL | W COOL AIRCON rate card: per-unit aircon servicing, chemical wash, overhaul &amp; gas pric | Aircon Servicing Price & Packages — The Full, Honest Rate Card | Y | noindex, nofollow |
| 20 | `/aircon-servicing-sengkang-punggol/` | Location | Aircon Servicing Sengkang &amp; Punggol \| W COOL AIRCON Singapore | Professional aircon servicing in Sengkang &amp; Punggol: maintenance, chemical wash, repai | Aircon Servicing in Sengkang & Punggol | Y | noindex, nofollow |
| 21 | `/aircon-servicing-singapore/` | Service | Aircon Servicing Singapore \| From S$42/Unit Incl. GST \| W COOL AIRCON | Professional aircon servicing in Singapore: 10-step service per unit, transparent per-unit | Aircon Servicing Singapore — What a Proper Service Actually Includes | Y | noindex, nofollow |
| 22 | `/aircon-servicing-tampines/` | Location | Aircon Servicing Tampines \| W COOL AIRCON Singapore | Professional aircon servicing in Tampines: maintenance, chemical wash, repair and installa | Aircon Servicing in Tampines | Y | noindex, nofollow |
| 23 | `/aircon-servicing-toa-payoh-novena/` | Location | Aircon Servicing Toa Payoh &amp; Novena \| W COOL AIRCON Singapore | Professional aircon servicing in Toa Payoh &amp; Novena: maintenance, chemical wash, repai | Aircon Servicing in Toa Payoh & Novena | Y | noindex, nofollow |
| 24 | `/aircon-servicing-woodlands/` | Location | Aircon Servicing Woodlands \| W COOL AIRCON Singapore | Professional aircon servicing in Woodlands: maintenance, chemical wash, repair and install | Aircon Servicing in Woodlands | Y | noindex, nofollow |
| 25 | `/aircon-servicing-yishun/` | Location | Aircon Servicing Yishun \| W COOL AIRCON Singapore | Professional aircon servicing in Yishun: maintenance, chemical wash, repair and installati | Aircon Servicing in Yishun | Y | noindex, nofollow |
| 26 | `/aircon-troubleshooting-singapore/` | Service | Aircon Troubleshooting Singapore \| Professional Fault-Finding \| W COOL | Aircon troubleshooting in Singapore: DIY-safe first checks, red-flag symptoms, and profess | Aircon Troubleshooting — Know When to DIY, When to Call | Y | noindex, nofollow |
| 27 | `/aircon-water-leakage-repair-singapore/` | Service | Aircon Water Leakage Repair Singapore \| Root-Cause Fixes \| W COOL | Aircon leaking water? Root-cause repair in Singapore: choked drains, misaligned trays, fro | Aircon Water Leakage Repair Singapore — We Fix the Cause | Y | noindex, nofollow |
| 28 | `/blog/` | Hub | Aircon Guides &amp; Tips Singapore \| W COOL AIRCON Blog | Practical aircon guides for Singapore homes: troubleshooting, maintenance, pricing explain | Aircon Guides — Written by Working Technicians | Y | noindex, nofollow |
| 29 | `/booking/` | Conversion | Book Aircon Service or Request a Quote \| W COOL AIRCON | Book aircon servicing, repair or installation in Singapore. Choose your service, unit coun | Book Your Aircon Service or Request a Quote | Y | noindex, nofollow |
| 30 | `/cassette-aircon-servicing-singapore/` | Commercial | Cassette Aircon Servicing Singapore \| Ceiling Cassette Specialists | Cassette aircon servicing in Singapore: ceiling cassette cleaning, chemical wash &amp; ove | Cassette Aircon Services — Ceiling Units, Properly Serviced | Y | noindex, nofollow |
| 31 | `/commercial-aircon-maintenance-contract/` | Commercial | Aircon Maintenance Contract Singapore \| Residential &amp; Commercial \| | Aircon maintenance contracts in Singapore: annual &amp; quarterly plans, scope per unit ty | Aircon Maintenance Contracts — Clear Scope, Written Commitments | Y | noindex, nofollow |
| 32 | `/commercial-aircon-servicing-singapore/` | Commercial | Commercial Aircon Servicing Singapore \| Offices, F&amp;B &amp; Retail  | Commercial aircon servicing in Singapore: unit registers, written service reports, schedul | Commercial Aircon Servicing — Process-Driven, Documented, Reliable | Y | noindex, nofollow |
| 33 | `/condo-aircon-servicing/` | Residential | Condo Aircon Servicing &amp; Installation Singapore \| W COOL AIRCON | Condo aircon servicing &amp; installation in Singapore: MCST approval handled, service-yar | Condo Aircon Services — MCST-Fluent, Tenant-Friendly | Y | noindex, nofollow |
| 34 | `/contact-us/` | Company | Contact W COOL AIRCON \| Call or WhatsApp for Aircon Service | Contact W COOL AIRCON for aircon servicing, repair &amp; installation in Singapore. Call,  | Contact Us — Get Your Aircon Sorted | Y | noindex, nofollow |
| 35 | `/daikin-aircon-servicing/` | Brand | Daikin Aircon Servicing Singapore \| W COOL AIRCON | Daikin aircon servicing in Singapore: model-aware maintenance, chemical wash, repair &amp; | Daikin Aircon Servicing in Singapore | Y | noindex, nofollow |
| 36 | `/ducted-aircon-services-singapore/` | Commercial | Ducted Aircon Servicing Singapore \| Concealed System Experts \| W COOL | Ducted aircon servicing in Singapore: access planning for concealed units, duct inspection | Ducted Aircon Services — Care for Concealed Systems | Y | noindex, nofollow |
| 37 | `/fujitsu-aircon-servicing/` | Brand | Fujitsu Aircon Servicing Singapore \| W COOL AIRCON | Fujitsu aircon servicing in Singapore: model-aware maintenance, chemical wash, repair &amp | Fujitsu Aircon Servicing in Singapore | Y | noindex, nofollow |
| 38 | `/hdb-aircon-servicing/` | Residential | HDB Aircon Servicing &amp; Installation Singapore \| W COOL AIRCON | HDB aircon servicing &amp; installation: aircon ledge expertise, System 2–4 packages for f | HDB Aircon Services — Built Around How HDB Flats Actually Work | Y | noindex, nofollow |
| 39 | `/` | Homepage | Aircon Servicing, Repair &amp; Installation Singapore \| W COOL AIRCON | W COOL AIRCON: transparent per-unit aircon servicing, repair &amp; installation across Sin | Aircon Services Singapore — Servicing, Repair & Installation Done Properly. | Y | noindex, nofollow |
| 40 | `/landed-property-aircon-servicing/` | Residential | Landed Property Aircon Servicing Singapore \| W COOL AIRCON | Aircon servicing for landed homes in Singapore: multi-storey systems, ducted setups, Syste | Landed Property Aircon Services — Whole-Home Cooling Cared For | Y | noindex, nofollow |
| 41 | `/midea-aircon-servicing/` | Brand | Midea Aircon Servicing Singapore \| W COOL AIRCON | Midea aircon servicing in Singapore: model-aware maintenance, chemical wash, repair &amp;  | Midea Aircon Servicing in Singapore | Y | noindex, nofollow |
| 42 | `/mitsubishi-electric-aircon-servicing/` | Brand | Mitsubishi Electric Aircon Servicing Singapore \| W COOL AIRCON | Mitsubishi Electric aircon servicing in Singapore: model-aware maintenance, chemical wash, | Mitsubishi Electric Aircon Servicing in Singapore | Y | noindex, nofollow |
| 43 | `/mitsubishi-heavy-industries-aircon-servicing/` | Brand | Mitsubishi Heavy Industries Aircon Servicing Singapore \| W COOL AIRCON | Mitsubishi Heavy Industries aircon servicing in Singapore: model-aware maintenance, chemic | Mitsubishi Heavy Industries Aircon Servicing in Singapore | Y | noindex, nofollow |
| 44 | `/office-aircon-servicing/` | Commercial | Office Aircon Servicing Singapore \| After-Hours Available \| W COOL | Office aircon servicing in Singapore: 24/7 scheduling, meeting-room &amp; server-room care | Office Aircon Servicing — Scheduled Around Your Workday | Y | noindex, nofollow |
| 45 | `/our-work/` | Trust | Our Aircon Service Work in Singapore \| Before &amp; After \| W COOL AIR | See real W COOL AIRCON jobs across Singapore — servicing, chemical washes, repairs &amp; i | Our Work — Real Jobs Across Singapore | Y | noindex, nofollow |
| 46 | `/panasonic-aircon-servicing/` | Brand | Panasonic Aircon Servicing Singapore \| W COOL AIRCON | Panasonic aircon servicing in Singapore: model-aware maintenance, chemical wash, repair &a | Panasonic Aircon Servicing in Singapore | Y | noindex, nofollow |
| 47 | `/privacy-policy/` | Utility | Privacy Policy | Privacy Policy | Privacy Policy | Y | noindex, nofollow |
| 48 | `/promotions/` | Promotion | Aircon Service Promotions &amp; Offers \| W COOL AIRCON Singapore | Current W COOL AIRCON promotions for aircon servicing &amp; installation in Singapore. Rea | Current Promotions | Y | noindex, nofollow |
| 49 | `/reviews/` | Trust | Customer Reviews &amp; Testimonials \| W COOL AIRCON Singapore | Read what Singapore customers say about W COOL AIRCON aircon servicing, repair &amp; insta | Real Reviews from Real Customers | Y | noindex, nofollow |
| 50 | `/services/` | Hub | Aircon Services Singapore \| Servicing, Repair, Installation \| W COOL A | All W COOL AIRCON services in Singapore: servicing, chemical wash, repair, gas, installati | Every Aircon Service in Singapore — One Honest Team | Y | noindex, nofollow |
| 51 | `/terms-of-service/` | Legal | Terms of Service | Terms of Service | Terms of Service | Y | noindex, nofollow |
| 52 | `/toshiba-aircon-servicing/` | Brand | Toshiba Aircon Servicing Singapore \| W COOL AIRCON | Toshiba aircon servicing in Singapore: model-aware maintenance, chemical wash, repair &amp | Toshiba Aircon Servicing in Singapore | Y | noindex, nofollow |
| 53 | `/vrv-vrf-aircon-services-singapore/` | Commercial | VRV / VRF Aircon Servicing Singapore \| Multi-Zone Systems \| W COOL | VRV &amp; VRF aircon servicing in Singapore: multi-zone refrigerant circuits, centralised  | VRV / VRF System Servicing — Multi-Zone Complexity, Handled | Y | noindex, nofollow |

## ২. প্রতিটি পেজের সেকশন ধরন (section kinds), HTML structure, class names

### ২.১ Global chrome (সব ৫৩ পেজে অভিন্ন)

| Kind | Classes | কাঠামো |
|------|---------|--------|
| Skip link | `.skip-link` | প্রথম এলিমেন্ট, sr-only → focus |
| Topbar | `.topbar > .container .topbar__inner` | ঠিকানা (map icon) + right: `tel:` ও `mailto:` লিংক (কোনো hours/EN toggle নেই) |
| Header | `.header` (sticky, `.is-stuck`) > `.container .header__inner` | `.brand` (logo+text, `custom-logo` হবে) · `.nav > .nav__list` (Services/Solutions/Areas = `.has-mega` + `.chev`; Pricing/Blog/About = `.nav__item--plain`) · `.nav__cta` = `.header__phone` (icon+টেলিংক) + `.btn--wa-icon` (44×44) + `.btn--teal` Book Now → `booking` · `.header__callbtn` (মোবাইল ডানে) · `.burger` (৩ লাইন) |
| Mega menus | `.mega.mega--services` (৪ কলাম: ২২ লিংক + `.mega__lead` কার্ড + ৭ ব্র্যান্ড ছবি), `.mega--solutions` (২ কলাম ৯টি + ২ কলাম ৭টি), `.mega--areas` (৪০ এলাকা চিপ, `.mega__panel--wide`) | বন্ধ: click-outside / ESC / resize (script.js) — আলাদা close বাটন নেই |
| Mobile drawer | `.nav` → `.nav.is-open` (focus trap, ESC, body scroll lock, `.burger.is-open` + aria-expanded) | |
| CTA band + form | `.talk` (সব পেজে ১টি) > `.talk__media` (bg `cta.jpg`, `.talk__scrim`) + `.container .talk__grid` = `.talk__intro` (kicker/title/sub) + `.talk__channels` (৩টি চ্যানেল: Call / WhatsApp —Fastest reply / Email) + `.talkform` (৪ ফিল্ড ফর্ম) + `.talk__note` | |
| Footer | `.footer` > `.container .footer__grid` = `.footer__brand` (logo+tag+phone) + ৬টি `.footer__col` (Services/Solutions/Locations/Company/Blog/Support) + `.footer__nap` (address/phone/hours) · `.footer__bottom` (copy, UEN, GST) | |
| Floating dock | `.dock` = `.dock__btn--wa` + `.dock__btn--book` (সব পেজে, মোবাইলে দুটোই দৃশ্যমান) | |
| Reveal | `[data-reveal]` + IntersectionObserver (700ms), `html.js` guard | |

### ২.২ Homepage (`/`) — WC-HOME-01

`.hero` (eyebrow·h1·lead·২২-সার্ভিস ছক্কা→২ কলাম list `.services__list` প্রথম ১০টি + লেখা, CTA) → `.trust` (৩ ভার্চুয়াল-স্ট্যাটস + note) → `.brandband` (মার্কি, প্রথম ৭ ব্র্যান্ড অর্জিত) → `section.about` (মিডিয়া+২০১৫ note+৪ পয়েন্ট) → `section.services.section--dark` (৪টি feature card + ১০টি numbered `.list--num`) → `.solutions` (৩ মিডিয়া কার্ড + ২২ চিপ-লিংক) → `section.snapshot.section--dark` (৩ দাম-কলাম + CTA) → `section.why` (৬ ভ্যালু) → `section.process.section--tint` (৪ ধাপ) → `section.brandsys.section--tint` (৫ ব্র্যান্ড-কলাম + note) → `section.areas.section--dark` (৪০ এলাকা) → `section.faq` (৯ প্রশ্ন) → `.talk` → footer → dock

### ২.৩ Service pages (১৪টি, `pg pg--service`)

`.pg-hero--service` (kicker · h1 · `.pg-hero__title`) → `.page-interior .container .pg__layout` = `.pg__main.prose` + `.side` (৪০০px sticky: `.side__sticky` = breadcrumb+CTA) → `.related` (`.rel-card` × ২-৩, tag + title + go) → `.brandband` → `.talk` → footer/dock

prose ভেতরের section kinds (Phase-7 rich components — সব `.content-sec`):
| Kind | Marker classes | Count |
|------|----------------|-------|
| plain prose | `.content-sec` + `p/ul/ol/table` | প্রতি পেজ ১+ |
| feature split | `.split` (`.split__media img` + `.split__side`) | ২৩ (technician/svc-wash/svc-repair/svc-install/svc-gas) |
| compare | `.vs` `.vs--cyan` `.vs--navy` (২ `.vs__side` + label) | ৮ |
| tint band | `.content-sec--tint` | ৩৭ |
| statement | `.content-sec--statement` | ২২ |
| price strip | `.pricestrip` (`.pricestrip__cell` × ৩ + CTA) | ১০ |
| warn/alert | `.content-sec--warn` (`.warn__head` + list) | ৩ |
| flow | `.flow` (২-col step rows) | ৭ |
| FAQ | `.faq__list--page > .faq__item` (button + `.faq__body`) | ৪৯ পেজে |
| Lede | `.lede` | প্রায় সব |
| CTA list | `.cta` (`btn btn--navy btn--lg`) | অধিকাংশ |
| Table | `.tprice` / `.thigh` (৩-কলাম দাম/সময়) | ৮ |

**Section style taxonomy (rich renderer):** `plain` 182, `tint` 37, `statement` 22, `compare` 8, `price` 10, `warn` 3, `flow` 7 (231 section instances across all pages) — প্রতিটি `.content-sec`-এর `data-*`/class দিয়ে শনাক্তযোগ্য।

### ২.৪ Solutions pages (৯টি, `pg pg--solutions`)

`.pg-hero--service` → `.split` feature (৬৯০px ছবি) → prose + warn/tint → `.related` → `.brandband` → talk

### ২.৫ Location pages (১০টি, `pg pg--location`)

`.pg-hero--location` (bg image + `.side__label` + h1 + actions) → prose + tint/warn/price/flow/compare/feature → related → brandband → talk

### ২.৬ Hub (৩টি), Brand (৭), Pricing (২), Company (২), Conversion (১), Trust (২), Utility (১)

- Hub: `.pg--hub` / `.pg--brand` = h1 + `.dir-grid` cards (tag/title/excerpt/`.rel-card__go`) + prose sections + related + brandband
- Brand hub: ব্র্যান্ডসমূহ (৭ cards, `.brandcard`) + `.prose.brandcard__grid`
- Pricing: h1 + intro + ২-২ কার্ড + note → prose (price strips) + related
- Company: about/contact = `.pg--info pg--about|contact` prose + `.split`/tint/CTA
- Conversion (booking): `.pg--info pg--booking` prose + CTA
- Trust (reviews/promotions): `.pg--info pg--reviews|promotions` prose + related
- Utility: privacy policy `.pg--info` prose-only (৯ সংক্ষিপ্ত section, no related/brandband)

### ২.৭ Blog hub (১টি, `/blog/`)

`.pg--blog`: h1 + `.blog-grid` (২২ `.blog-card`, প্রতিটিতে `.blog-card__meta`, tag chip, h2 title, excerpt, read-more) + brandband + talk। **সব ২২টি পোস্ট URL এখনো তৈরি হয়নি (সেকশন ৭ দেখুন)।**

---

## ৩. Header / footer / nav / mega menu কাঠামো (menu tree)

**Primary menu (থিমে `wcool_nav_menu`):**
```
Services (mega: Servicing & maintenance ×5 · Repairs & fault finding ×6 · Installation & works ×3 + lead card + 7 brand logos)
Solutions (mega: For HDB flats ×7 · For property types ×7 + lead card)
Areas we serve (mega: 40 area chips ×4 columns + lead card)
Pricing        (/pricing/)
Blog           (/blog/)
About          (/about/)
```
**CTA অংশ (menu নয় — থিমের header template):** `.header__phone` (+65 8627 8810) · WhatsApp icon button (44×44) · Book Now → `#booking` → `/booking/` · মোবাইল: ডান পাশে call button + burger।

**Footer menu (`wcool_footer_menu`):** ৬ কলাম (৫৩ পেজে অভিন্ন) —
**Services** (৯: Chemical Wash, Overhaul, Repair, Installation, Gas Top-Up, Maintenance, Condenser Cleaning, /services/) ·
**Solutions** (৯: HDB, Condo, Landed, Commercial, Office, Ducted, VRV/VRF, Cassette, Commercial Maintenance Contracts) ·
**Resources** (৬: Servicing price & packages, Installation cost guide, Blog & guides, Promotions, Customer reviews, Our work) ·
**Areas we serve** (১০: Tampines, Bedok, Jurong, Woodlands, Yishun, Sengkang & Punggol, Hougang, Ang Mo Kio, Clementi, Toa Payoh & Novena) ·
**Company** (৩: About us, Contact us, Booking / request a quote) ·
**Legal** (৩: Privacy policy, Terms of service, Sitemap → sitemap.xml)। সঙ্গে `.footer__nap` (address/phone/hours)।

**Menus যেসব ব্যবহার হয়: `primary` + `footer` (শুধু এগুলোই register)।**

---

## ৪. Form (নাম, field, label, placeholder, required, button, validation, action, hidden fields)

**ফর্ম:** সব ৫৩ পেজে `.talk__grid` ভেতরে একটি করে `.talkform` (১টি CTA band = ১টি ফর্ম, কোথাও একাধিক নয় — verify: form count per page = 1 ✓)।

| Field | tag | name | Label | Placeholder | Required | Validation |
|-------|-----|------|-------|-------------|----------|------------|
| ১ | input text | `name` | **Name** | `Your name` | ✓ | browser required |
| ২ | input tel | `phone` | **Phone number** | `+65 8xxx xxxx` | ✓ | required; JS চেকেসে hint দেখায় |
| ৩ | select | `service` | **Service** | — | নয় | ২০টি option (Aircon Servicing … Not sure — need advice) |
| ৪ | textarea | `desc` | **Description** | `Unit type, the problem, your address, preferred timing…` | নয় | — |

- **Button:** `Send via WhatsApp` (`.btn--teal btn--lg`) — type=submit
- **Action/behavior:** JS (`data-wa="6586278810"`, `novalidate`) → ভ্যালিড হলে `https://wa.me/6586278810?text=...` নতুন ট্যাবে ও `.talkform__hint` **JS দিয়ে তৈরি** হয় (`WhatsApp is opening with your details ready to send.`); খালি/ভুল হলে কোনো পপআপ খোলে না, ফিল্ডে `aria-invalid` + `.field--error` (সব ব্রাউজারে পরীক্ষিত হয়নি)
- **Note:** `Opens WhatsApp with your details pre-filled to +65 8627 8810. No spam, no automated calls.`
- **Hidden fields:** নেই (১টি `data-wa` attribute)। `novalidate` আছে।
- **Honeypot/nonce:** static-এ নেই (কোনো backend নেই) — WP fallback-এ যোগ করতে হবে (৫ নম্বর দেখুন)।

---

## ৫. সব asset: ছবি, ফন্ট, css, js, inline svg

**ছবি (assets/images, সব 1408×768 বা কাছাকাছি, JPEG):** hero, technician, svc-wash, svc-repair, svc-install, svc-gas, about, areas, commercial, residential, cta (1376×768) — সবতে alt আছে (উৎসে `alt` সহ; কেবল মার্কির `aria-hidden` ডুপ্লিকেট সিকোয়েন্সে alt নেই → WP-তে `alt=""` দিতে হবে)।

**লোগো/ফেভিকন:** logo-primary.png, logo-light.png (1100×385), logo-icon.png (512²), favicon-32/512, apple-touch-icon (180²) · ব্র্যান্ড লোগো ৭টি (brands/*.png, 325-700px চওড়া) — মার্কিতে ব্যবহৃত প্রতিটি `.brandmq__item`-এ কোনো alt নেই (ডুপ্লিকেট সিকোয়েন্স; প্রথম সিকোয়েন্সেও নেই — দেখুন §৭)।

**ফন্ট (fonts/, self-hosted woff2):** Inter 400/500/600 (latin) · Manrope 400/500/600/700/800 (latin) · `font-display: swap` ✓ · কোনো বাইরের CDN নেই ✓

**CSS:** `css/style.css` (৩৩KB — tokens, base, header/nav/mega/dock/talk/footer, buttons, forms) + `css/pages.css` (৩৬KB — pg variants, prose/rich components, FAQ, marquee, blog grid, Phase-8 trio) · `:root` CSS variables · clamp/calc syntax valid ✓

**JS:** `js/script.js` (৭.৬KB, no deps, no jQuery) — sticky header, burger+drawer+focus-trap, mega toggle (ESC/click-out/resize), `[data-reveal]` IO, homepage scroll-spy, FAQ single-open, WhatsApp-prefill, footer year, `html.js` class। **কোনো fetch/localStorage/API নেই** — `document.documentElement.classList.add('js')` ইনলাইন থাকে (CSP-তে ঝুঁকিপূর্ণ, §৭)।

**Inline SVG:** সব `.ico` লাইন-আইকন (২৪×২৪, `stroke:currentColor`) — থিম নিজে রেখে দেবে (icons.php)।

---

## ৬. সব JSON-LD schema: কোন পেজে কী আছে

| Page type | # | JSON-LD on page |
|-----------|---|-----------------|
| Homepage | 1 | `WebSite`, `HVACBusiness` (+`id`), `FAQPage` (৯ প্রশ্ন) |
| Service | 14 | `Service`, `FAQPage`, `BreadcrumbList` |
| Location | 10 | `Service`, `FAQPage`, `BreadcrumbList` |
| Brand | 7 | `Service`, `FAQPage`, `BreadcrumbList` |
| Residential | 3 | `Service`, `FAQPage`, `BreadcrumbList` |
| Commercial | 6 | `Service`, `FAQPage`, `BreadcrumbList` |
| Pricing | 2 | `Service`, `FAQPage`, `BreadcrumbList` |
| Company | 2 | `AboutPage`+`FAQPage` / `ContactPage`+`FAQPage`, `BreadcrumbList` |
| Conversion | 1 | `FAQPage`, `BreadcrumbList` |
| Trust (reviews/promotions) | 2 | `FAQPage`, `BreadcrumbList` |
| Hub (services/solutions/blog) | 3 | `CollectionPage` / `CollectionPage` / `Blog`, `BreadcrumbList` |
| Privacy | 1 | `BreadcrumbList` |

মোট: `BreadcrumbList` ৫২, `FAQPage` ৪৯, `Service` ৪২, একক — `AboutPage`, `ContactPage`, `Blog`, `CollectionPage`, `HVACBusiness`, `WebSite` (২ কপি: ডাটালয়েন + ইনলাইন স্ক্রিপ্ট — ডুপ্লিকেট, §৭)।
যেসব কী থিম-এ আউটপুট হবে (guide §5): `WebSite`, `HVACBusiness`(organization হিসেবে), `FAQPage` (faq ব্লক থেকে, পেজে ≤১), `Service` (page-data থেকে, পেজে ≤১), `BreadcrumbList` (WP অভিজ্ঞতা-ভিত্তিক) — `AboutPage`/`ContactPage`/`Blog`/`CollectionPage` গাইড অনুযায়ী নয়, তাই বাদ।

---

## ৭. সমস্যা যা কনভার্ট করার সময় মোটেই যাবে না (problems found)

| # | সমস্যা | কোথায় | সমাধান |
|---|--------|--------|--------|
| 1 | `robots: noindex,nofollow` **সব ৫৩ পেজেই** (ডেমো ডিরেক্টিভ — সার্চে যাবে না) | সব `<head>` | WP-তে `rank_math_robots = noindex,follow` (nofollow নয়) + থিম output; লাইভ হলে সাইট-মালিক Rank Math থেকে সরাবেন |
| 2 | Canonical + `og:url` সব পেজে `https://wcoolaircon.com/…` — হোস্ট আলাদা (GitHub Pages-এ চলছে) | সব `<head>` | WP-তে `home_url()` থেকে canonical (ইনস্টল-ডোমেইন) |
| 3 | `sitemap.xml`, `robots.txt` প্রায় খালি (সব URL `noindex` — সম্পাদনা-যোগ্য নয়) | রুট | WP-তে Rank Math সাইটম্যাপ দেবে; robots.txt WP পড়বে |
| 4 | `blog/` hub-এ **২২টি পোস্ট লিংক ভাঙা** (কোনো পোস্ট আছে না) | `/blog/` + ২২টি ভেতরের পেজ থেকে (১৯×1, ১১×1, …) | থিমে সেগুলো হুবহু আসবে ও এখনও 404 দেবে — README-তে তালিকা; কোনো নতুন কনটেন্ট তৈরি করা হবে না |
| 5 | ব্র্যান্ড মার্কির **সব ছবিতে `alt` নেই** (৭ ব্র্যান্ড × ডুপ্লিকেট সিকোয়েন্স) | `index.html` + ১৫ পেজে `.brandmq__item` | থিম কনভার্টার `alt=""` দেবে (ডুপ্লিকেট) / ব্র্যান্ড-নাম alt (প্রথম সিকোয়েন্স) — ডিজাইন অপরিবর্তিত |
| 6 | ইনলাইন `<script>document.documentElement.classList.add('js')</script>` — CSP হলে ভেঙে যায়, `data-reveal` সব লুকিয়ে থাকে | সব `<head>` | থিম এটা করবে `assets/js/main.js` defer-এ; inline বাদ |
| 7 | যোগাযোগ লিংক সব সঠিক ও ধারাবাহিক — `tel:+6586278810` (২৬৪টি), `wa.me/6586278810` (২১৯টি), `mailto:sales@wcoolaircon.com` (১১২টি); **কোনো অসংগতি নেই** ✓ | — | WP-তেও একটি কনস্ট্যান্ট থেকে আউটপুট |
| 8 | `.talkform`-এ `novalidate` — custom validation কিন্তু error state CSS `.field--error` সব ব্রাউজারে পরীক্ষিত হয়নি | ৫৩ পেজ | WP fallback-এ `aria-invalid` + `.field--error` রাখব |
| 9 | `data-reveal` সহায়তা ছাড়া কোনো print/no-JS fallback: `.js` না থাকলে সব visible ✓ ভালো | — | রাখব (ঠিক আছে) |
| 10 | `<main id="main">` সব ৫৩ পেজেই আছে ✓ — WP template-এও `<main id="content">` থাকবে | — | — |
| 11 | `og:*` সব ৫৩ পেজে আছে (title/description/image/url/type/locale; `og:image = https://wcoolaircon.com/assets/images/hero.jpg`) কিন্তু **`twitter:card` কেবল হোমপেজে** — ৫২ পেজে নেই; `og:image:width/height` নেই | ৫২ পেজ | থিম/Rank Math সব পেজে টুইটার কার্ড + পরিমাপসহ দেবে |
| 12 | HTML-এ কোনো nonce/honeypot নেই (backend নেই বলে) | ফর্ম | WP fallback-এ যোগ (nonce শুধু লগইন-করা ইউজারে — ক্যাশ-নিরাপদ) |
| 13 | `/privacy-policy/` একমাত্র পেজ যাতে `.related`/`.brandband` নেই — ভিন্ন layout | privacy | converter template আলাদা করবে |
| 14 | Blog hub-এ h1 + h2 আছে (h2 = card titles) — সঠিক, তবে hub-এ `Blog` schema + `CollectionPage` ডুপ্লিকেট কাজ নেই | `/blog/`, `/services/`, `/solutions/` | WP-তে একটি Blog/CollectionPage (হোম নয়) |
| 15 | পুরনো `og:image` নেই কোনো পেজেই — social preview কালো | সব | Rank Math + featured image |

**যা সমস্যা নয় (verified OK):** H1 প্রতি পেজে ঠিক ১টি ✓ · টাইটেল সব জায়গায় আলাদা ✓ · কোনো placeholder/lorem/TODO নেই ✓ · ভাঙা লিংক ব্লগবাদে (২২টি blog post ছাড়া) ০ ✓ · CSS math syntax valid ✓ · সব ফন্ট self-hosted, শুধু ইন্টারন্যাশনাল সেট (Inter/Manrope) ✓ · JS-তে কোনো external/track call নেই ✓ · সব ছবির width/height আছে ✓ (lazy=`loading="lazy"`, হিরো `fetchpriority="high"`) · `noindex` ছাড়া কোনো অনুমোদনহীন জায়গায় কোনো লুকানো স্ক্রিপ্ট/ইফ্রেম নেই ✓
