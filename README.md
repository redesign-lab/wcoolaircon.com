# wcoolaircon.com — Official Website

Premium single-page business website for **W Cool Aircon Engineering Pte. Ltd.**
(air conditioning services · Singapore · UEN 202655024M)

## Structure

```text
.
├── index.html          # Homepage (single page, semantic HTML5)
├── css/style.css       # Design system + responsive styles (mobile-first)
├── js/script.js        # Navigation, reveal animations, FAQ, scroll spy
├── fonts/              # Self-hosted Manrope + Inter (woff2, latin)
├── assets/
│   ├── logo/           # Primary / light / icon logo variants + favicons
│   └── images/         # Art-directed photography (hero, services, areas…)
├── .nojekyll           # Serve as-is on GitHub Pages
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
