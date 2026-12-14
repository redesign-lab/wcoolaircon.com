# wcoolaircon.com — Official Website

Premium multi-page business website for **W Cool Aircon Engineering Pte. Ltd.**
(air conditioning services · Singapore · UEN 202655024M) — 54 pages generated
from the master page-spec CSV, plus the hand-built homepage.

## Structure

```text
.
├── index.html              # Homepage (hand-built; chrome synced by generator)
├── services/ …             # Service hub + 14 service pages
├── hdb-…/ condo-…/ …       # Residential & commercial solution pages
├── daikin-…/ panasonic-…/  # Brand pages (7)
├── aircon-servicing-price/ # Pricing pages (2)
├── aircon-servicing-<area>/# Location pages (10)
├── about-us/ contact-us/ booking/ reviews/ our-work/ promotions/
├── blog/                   # Blog hub (post pages: separate content file)
├── privacy-policy/ terms-of-service/
├── css/style.css           # Phase-1 design system (homepage)
├── css/pages.css           # Interior components (mega-menu, heroes, forms…)
├── js/script.js            # Nav, mega-menu, reveal, FAQ, WhatsApp form hand-off
├── scripts/build_site.py   # CSV → HTML generator (51 pages + legal + sitemap)
├── fonts/ assets/ .nojekyll sitemap.xml robots.txt
└── README.md
```

## Brand system

| Token | Value |
|---|---|
| Primary (navy) | `#05233b` |
| Secondary (teal) | `#00a6c2` |
| Accent (CTA orange) | `#f59100` |
| Background tint | `#f3f9fc` |
| Heading text | `#0a1f33` |
| Body text | `#4a6076` |
| Display font | Manrope (400–800) |
| Text font | Inter (400–600) |

Colors are derived directly from the supplied company logo.

## Contact constants

- Phone / WhatsApp: [+65 8627 8810](tel:+6586278810) · [wa.me/6586278810](https://wa.me/6586278810)
- Email: [sales@wcoolaircon.com](mailto:sales@wcoolaircon.com)
- Office: 50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874
- UEN: 202655024M (ACRA, Singapore)

## Deployment (GitHub Pages)

1. Repository **Settings → Pages**
2. Source: **Deploy from a branch**
3. Branch: the branch containing this `index.html` (e.g. `main`), folder `/ (root)`
4. Save — the site publishes at `https://<user>.github.io/<repo>/` (all paths are relative)

No build step, no backend, no dependencies.

## Notes

- `noindex` meta is set — remove the `<meta name="robots">` tag when this becomes the live production domain.
- No fake testimonials, ratings, statistics or certifications are used anywhere on the page.
