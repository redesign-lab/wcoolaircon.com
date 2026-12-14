#!/usr/bin/env python3
"""
W COOL AIRCON — multi-page static site generator.

Reads the master pages CSV and renders every page with the shared
design system (header mega-menu, footer, "Talk to us" form section).

Run:  python3 scripts/build_site.py
"""

import csv
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
CSV_PATH = Path("/tmp/arena-coding-uploads/W_COOL_AIRCON_MASTER_PAGES (1).csv")
DOMAIN = "https://wcoolaircon.com"

PHONE_TEL = "+6586278810"
PHONE_PRETTY = "+65 8627 8810"
WA = "https://wa.me/6586278810"
EMAIL = "sales@wcoolaircon.com"
UEN = "202655024M"
ADDRESS_LINES = "50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874"

# --------------------------------------------------------------------------
# Data
# --------------------------------------------------------------------------

def load_pages():
    with open(CSV_PATH, newline="", encoding="utf-8") as fh:
        rows = list(csv.reader(fh))
    header = rows[8]
    out = []
    for r in rows[9:]:
        if not r or not r[0].startswith("WC-"):
            continue
        d = dict(zip(header, r))
        out.append(d)
    return out


PAGES = load_pages()
BY_ID = {p["Page_ID"]: p for p in PAGES}
BY_URL = {p["Target_URL"]: p for p in PAGES}

SERVICES = [p for p in PAGES if p["Page_Type"] == "Service"]
RESIDENTIAL = [p for p in PAGES if p["Page_Type"] == "Residential"]
COMMERCIAL = [p for p in PAGES if p["Page_Type"] == "Commercial"]
BRANDS = [p for p in PAGES if p["Page_Type"] == "Brand"]
PRICING = [p for p in PAGES if p["Page_Type"] == "Pricing"]
LOCATIONS = [p for p in PAGES if p["Page_Type"] == "Location"]

SERVICE_GROUPS = [
    ("Servicing & maintenance", [
        "WC-SVC-01", "WC-SVC-02", "WC-SVC-03", "WC-SVC-04", "WC-SVC-15"]),
    ("Repairs & fault finding", [
        "WC-SVC-06", "WC-SVC-07", "WC-SVC-11", "WC-SVC-12", "WC-SVC-10", "WC-SVC-14"]),
    ("Installation & works", [
        "WC-SVC-08", "WC-SVC-09", "WC-SVC-13"]),
]

NAV_EXTRA = [  # (label, url) — non-CSV utility pages
    ("About", "/about-us/"),
    ("Contact", "/contact-us/"),
]


# --------------------------------------------------------------------------
# URL helpers
# --------------------------------------------------------------------------

def rel(url, prefix=""):
    """Turn a site URL (absolute or root-relative) into a relative link."""
    if url.startswith("http") and not url.startswith(DOMAIN):
        return url, True  # external
    path = url
    if path.startswith(DOMAIN):
        path = path[len(DOMAIN):]
    if path.startswith("/"):
        path = path[1:]
    if path == "" or path == "index.html":
        return prefix or "./", False
    return prefix + path, False


def esc(s):
    return (s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")
             .replace('"', "&quot;"))


# --------------------------------------------------------------------------
# Markdown-ish body renderer
# --------------------------------------------------------------------------

LINK_RE = re.compile(r"\[([^\]]+)\]\(([^)\s]+)\)")
BOLD_RE = re.compile(r"\*\*([^*]+)\*\*")


def inline(text, prefix):
    text = esc(text)
    text = BOLD_RE.sub(r"<strong>\1</strong>", text)

    def _link(m):
        anchor = m.group(1)
        href, external = rel(m.group(2), prefix)
        extra = ' target="_blank" rel="noopener"' if external else ""
        return f'<a href="{href}"{extra}>{anchor}</a>'

    # links may contain bold already escaped — operate on raw-ish text
    text = LINK_RE.sub(_link, text)
    return text


def split_sections(body):
    """Return [(heading|None, markdown_chunk), ...] split on '## '."""
    parts = re.split(r"^##\s+", body, flags=re.M)
    out = []
    for i, part in enumerate(parts):
        part = part.strip("\n")
        if not part.strip():
            continue
        if i == 0 and not parts[0].startswith("#") and "\n" not in part[:0]:
            pass
        if i == 0:
            # text before first ##
            if part.strip():
                out.append((None, part))
            continue
        lines = part.split("\n", 1)
        heading = lines[0].strip()
        rest = lines[1] if len(lines) > 1 else ""
        out.append((heading, rest.strip("\n")))
    return out


def is_table_line(l):
    s = l.strip()
    return s.startswith("|") and s.endswith("|") and len(s) > 2


def render_table(lines, prefix):
    def cells(l):
        return [c.strip() for c in l.strip().strip("|").split("|")]

    head = cells(lines[0])
    body_rows = [cells(l) for l in lines[2:]] if len(lines) > 2 else []
    h = ['<div class="tbl-wrap"><table class="tbl"><thead><tr>']
    for c in head:
        h.append(f"<th>{inline(c, prefix)}</th>")
    h.append("</tr></thead><tbody>")
    for row in body_rows:
        h.append("<tr>" + "".join(f"<td>{inline(c, prefix)}</td>" for c in row) + "</tr>")
    h.append("</tbody></table></div>")
    return "".join(h)


def render_chunk(md, prefix):
    """Render a markdown chunk (paragraphs / lists / tables) to HTML."""
    lines = md.split("\n")
    out = []
    i = 0
    para = []

    def flush_para():
        if para:
            out.append("<p>" + inline(" ".join(para), prefix) + "</p>")
            para.clear()

    while i < len(lines):
        line = lines[i]
        s = line.strip()
        if not s:
            flush_para()
            i += 1
            continue
        if is_table_line(s) and i + 1 < len(lines) and re.match(r"^\|[\s:\-\|]+\|$", lines[i + 1].strip()):
            flush_para()
            tbl = []
            while i < len(lines) and is_table_line(lines[i].strip()):
                tbl.append(lines[i])
                i += 1
            out.append(render_table(tbl, prefix))
            continue
        if re.match(r"^[-*]\s+", s):
            flush_para()
            items = []
            while i < len(lines) and re.match(r"^[-*]\s+", lines[i].strip()):
                items.append(re.sub(r"^[-*]\s+", "", lines[i].strip()))
                i += 1
            out.append("<ul class='bullets'>" + "".join(
                f"<li>{inline(it, prefix)}</li>" for it in items) + "</ul>")
            continue
        if re.match(r"^\d+\.\s+", s):
            flush_para()
            items = []
            while i < len(lines) and re.match(r"^\d+\.\s+", lines[i].strip()):
                items.append(re.sub(r"^\d+\.\s+", "", lines[i].strip()))
                i += 1
            out.append("<ol class='steps-list'>" + "".join(
                f"<li>{inline(it, prefix)}</li>" for it in items) + "</ol>")
            continue
        para.append(s)
        i += 1
    flush_para()
    return "\n".join(out)


FAQ_BOLD_RE = re.compile(r"<strong>(.*?)</strong>", re.S)


def faq_from_chunk(html_chunk):
    """Split a FAQ chunk ('<strong>Q?</strong> A …') into [(q, a_html)]."""
    text = html_chunk
    matches = list(FAQ_BOLD_RE.finditer(text))
    out = []
    for idx, m in enumerate(matches):
        q = m.group(1).strip()
        if not q.endswith("?"):
            # only treat question-like bolds as FAQ entries
            if len(q) > 90:
                continue
        start = m.end()
        end = matches[idx + 1].start() if idx + 1 < len(matches) else len(text)
        a = text[start:end].strip()
        a = re.sub(r"^[:\s]+", "", a)
        if a:
            out.append((q, a))
    return out


def normalize_h1(h1):
    return re.sub(r"[^a-z0-9]+", "", h1.lower())


CALLOUT_RE = re.compile(
    r"<p>(\s*(?:Not sure\?|Tip:|Note:|Good to know|Remember,|Heads up|Worth knowing)[\s\S]*?)</p>")


def enrich_section(inner):
    """Presentation-only upgrades: checklist panel for long lists of short
    items, callout box for advisory lines. Adds classes — no text changes."""
    def fix_ul(m):
        block = m.group(0)
        lis = re.findall(r"<li>[\s\S]*?</li>", block)
        if len(lis) >= 4:
            texts = [re.sub(r"<[^>]+>", "", l) for l in lis]
            if all(len(t.strip()) <= 110 for t in texts):
                return block.replace("class='bullets'", "class='bullets bullets--grid'", 1)
        return block
    inner = re.sub(r"<ul class='bullets'>[\s\S]*?</ul>", fix_ul, inner)
    inner = CALLOUT_RE.sub(r'<p class="callout">\1</p>', inner)
    return inner


# --- rich section components (service/solutions pages) ---------------------
PHOTO_ALTS = {
    "svc-wash.jpg": "Chemical wash foam on an open air conditioner evaporator coil",
    "svc-install.jpg": "Technician mounting a bracket for a wall air conditioner",
    "svc-repair.jpg": "Technician testing an air conditioner circuit with a multimeter",
    "svc-gas.jpg": "Refrigerant gauges connected to an outdoor air-conditioning unit",
    "technician.jpg": "W COOL AIRCON service technician in branded polo uniform",
    "residential.jpg": "Modern Singapore living room with a wall-mounted split air conditioner",
    "commercial.jpg": "Air-conditioned modern commercial office space in Singapore",
}

WARN_RE = re.compile(
    r"not fix|won'?t|will not|red flag|myth|never|stop using|mistake|avoid|doesn'?t fix",
    re.I)
PRICE_RE = re.compile(r"price|pricing|cost|how much|\brate\b", re.I)
FLOW_RE = re.compile(r"process|how we|recharge|damage control|diy-safe|we detect", re.I)


def page_photo(row):
    """Existing photo for the feature split (honest alt text per asset)."""
    if row["Page_Type"] in ("Residential", "Commercial"):
        return "technician.jpg"   # hero already uses residential/commercial.jpg
    url = row["Target_URL"].lower()
    if "chemical-wash" in url or "chemical-overhaul" in url:
        return "svc-wash.jpg"
    if "gas-leak" in url:
        return "svc-repair.jpg"
    if "gas-top-up" in url:
        return "svc-gas.jpg"
    if "install" in url or "piping" in url or "replacement" in url:
        return "svc-install.jpg"
    if "repair" in url or "troubleshooting" in url or "water-leakage" in url:
        return "svc-repair.jpg"
    return "technician.jpg"


def _li_count(html):
    return len(re.findall(r"<li[ >]", html))


def classify_section(heading, inner):
    """Map a rendered section to a visual component kind."""
    if "<table" in inner:
        return "compare"
    if "<ol" in inner:
        return "flow" if FLOW_RE.search(heading) and _li_count(inner) <= 6 else "panel"
    if "<ul" in inner:
        return "grid" if _li_count(inner) >= 4 else "list"
    if WARN_RE.search(heading):
        return "warn"
    if PRICE_RE.search(heading):
        return "price"
    return "prose"


def build_vs(inner):
    """3-column markdown table → side-by-side VS component (keeps all text)."""
    ths = re.findall(r"<th>(.*?)</th>", inner, re.S)
    trs = re.findall(r"<tr>(.*?)</tr>", inner, re.S)
    rows = []
    for tr in trs[1:]:
        tds = re.findall(r"<td>(.*?)</td>", tr, re.S)
        if len(tds) == 3:
            rows.append(tds)
    if len(ths) < 3 or not rows:
        return inner
    cap = f'<p class="vs__caption">{ths[0].strip()}</p>' if ths[0].strip() else ""
    sides = []
    for i, (head, col) in enumerate(((ths[1], 1), (ths[2], 2))):
        dl = "".join(
            f'<div class="vs__row"><dt>{r[0]}</dt><dd>{r[col]}</dd></div>'
            for r in rows)
        mod = " vs__side--alt" if i else ""
        sides.append(
            f'<div class="vs__side{mod}" data-reveal>'
            f'<p class="vs__head">{head.strip()}</p>'
            f'<dl class="vs__rows">{dl}</dl></div>')
    badge = '<span class="vs__badge" data-reveal aria-hidden="true">VS</span>'
    return f'{cap}<div class="vs">{sides[0]}{badge}{sides[1]}</div>'


def build_flow(inner):
    """Ordered process list → animated vertical timeline card."""
    items = re.findall(r"<li>(.*?)</li>", inner, re.S)
    if not items:
        return inner
    lis = "".join(
        f'<li class="flow__item" data-reveal>'
        f'<span class="flow__no">{i + 1:02d}</span>'
        f'<span class="flow__txt">{it}</span></li>'
        for i, it in enumerate(items))
    return f'<ol class="flow">{lis}</ol>'


WARN_SVG = ('<svg viewBox="0 0 24 24" aria-hidden="true">'
            '<path d="M12 4 3 20h18L12 4Z"/><path d="M12 10.5v4.2"/>'
            '<path d="M12 17.4h.01"/></svg>')


def render_rich_section(sid, heading, inner, photo, prefix, state):
    """Render one content section as a designed, animated component."""
    kind = classify_section(heading, inner)
    warn = kind == "warn" or (
        kind in ("list", "grid", "panel") and bool(WARN_RE.search(heading)))
    price = (not warn) and kind in ("price", "prose") and bool(
        PRICE_RE.search(heading))
    cls = ["content-sec"]
    body = inner
    reveal_sec = True

    if (not state["split_used"] and photo
            and kind in ("prose", "grid", "panel", "list")
            and not WARN_RE.search(heading)):
        # one photo feature per page — breaks the blog-style text column
        state["split_used"] = True
        flip = state["split_n"] % 2 == 1
        state["split_n"] += 1
        cls_img = " feature--flip" if flip else ""
        body = (
            f'<div class="feature{cls_img}" data-reveal>'
            f'<div class="feature__media"><img src="{prefix}assets/images/{photo}" '
            f'alt="{esc(PHOTO_ALTS.get(photo, ""))}" width="1408" height="768" '
            f'loading="lazy"></div>'
            f'<div class="feature__body">{inner}</div></div>')
        warn = price = False
        reveal_sec = False
    elif kind == "compare":
        body = build_vs(inner)
        cls.append("sec--compare")
        reveal_sec = False
    elif kind == "flow":
        body = build_flow(inner)
        cls.append("sec--flow")
        reveal_sec = False
    elif warn:
        cls.append("sec--warn")
        body = (f'<div class="warnbox" data-reveal>'
                f'<span class="warnbox__ico" aria-hidden="true">{WARN_SVG}</span>'
                f'<div class="warnbox__body">{inner}</div></div>')
        reveal_sec = False
    elif price:
        cls.append("sec--price")
        body = inner
    elif kind == "panel":
        cls.append("sec--tint")
        state["last_tint"] = True
    elif kind == "list":
        cls.append("sec--tint")
        state["last_tint"] = True
    elif kind == "grid":
        state["last_tint"] = False
    else:  # prose — editorial rhythm: plain / tint card / statement
        state["prose_n"] += 1
        text_len = len(re.sub(r"<[^>]+>", " ", inner).strip())
        pick = ("plain", "tint", "statement")[state["prose_n"] % 3]
        if pick == "statement" and text_len >= 430:
            pick = "plain"
        if pick == "tint" and state["last_tint"]:
            pick = "plain"
        state["last_tint"] = pick == "tint"
        if pick == "tint":
            cls.append("sec--tint")
        elif pick == "statement":
            cls.append("sec--statement")

    if price:
        state["last_tint"] = False
    rv = "" if reveal_sec else ""
    if reveal_sec:
        rv = " data-reveal"
    return (f'<section class="{" ".join(cls)}" id="{sid}"{rv}>'
            f'<h2>{esc(heading)}</h2>{body}</section>')


# Brand pages shared boilerplate leads — rewritten per page so no sentence
# repeats across pages (anti-cannibalization pass).
BRAND_LEAD_VARIANTS = {
    "WC-BRD-03": [
        ("Install and swap service — [installation]",
         "Install and replacement service — [installation]"),
        ("Standard per-unit pricing, all brands equal — [rate card]",
         "Per-unit pricing, same for every brand — [rate card]"),
    ],
    "WC-BRD-04": [
        ("Standard per-unit pricing — [rate card]",
         "Published per-unit pricing — [rate card]"),
    ],
    "WC-BRD-05": [
        ("Install and swap service — [installation]",
         "Supply, install and swap — [installation]"),
        ("Standard per-unit pricing — [rate card]",
         "Straight per-unit rates — [rate card]"),
    ],
    "WC-BRD-06": [
        ("Install and swap service — [installation]",
         "New installs and full swaps — [installation]"),
        ("Standard per-unit pricing — [rate card]",
         "Fixed per-unit pricing — [rate card]"),
    ],
}


def build_body(body, prefix, h1, rich=False, photo=None):
    """Return (html, sections[(id, title)], faqs[(q,a), ...])."""
    # strip internal strategy notes that must not appear in public copy
    body = (body or "").replace(
        "Market figures compiled Dec 2026 from published installer rates "
        "(CoolChannels, Newway, Fortified and others). ", "")
    body = body.replace(" rates client-approved Dec 2026 \u2192 ", " ")
    sections = split_sections(body)
    html_out = []
    toc = []
    faqs = []
    slug_seen = {}

    def slugify(t):
        s = re.sub(r"[^a-z0-9]+", "-", t.lower()).strip("-")[:48] or "section"
        n = slug_seen.get(s, 0)
        slug_seen[s] = n + 1
        return s if n == 0 else f"{s}-{n+1}"

    first = True
    rich_state = {"split_used": False, "split_n": 0, "prose_n": 0, "last_tint": False}
    for heading, chunk in sections:
        if heading is None:
            html_out.append(f'<p class="lede">{inline(chunk.strip(), prefix)}</p>')
            continue
        # first section repeating the H1 → render as intro, no heading
        if first and heading and normalize_h1(heading) == normalize_h1(h1):
            html_out.append(f'<p class="lede">{render_chunk(chunk, prefix)}</p>')
            first = False
            continue
        first = False
        custom = re.search(r"\s*\{#([A-Za-z0-9_-]+)\}\s*$", heading)
        if custom:
            sid = custom.group(1)
            heading = heading[: custom.start()].rstrip()
        else:
            sid = slugify(heading)
        if heading.strip().lower() in ("faq", "faqs", "frequently asked questions"):
            faqs = faq_from_chunk(render_chunk(chunk, prefix))
            if faqs:
                toc.append((sid, "FAQ"))
                items = "".join(
                    f'<details class="faq__item"><summary>{esc(q)}'
                    f'<span class="faq__sign" aria-hidden="true"></span></summary>'
                    f'<div class="faq__body"><p>{a}</p></div></details>'
                    for q, a in faqs)
                html_out.append(
                    f'<section class="content-sec" id="{sid}">'
                    f'<h2>{esc(heading)}</h2>'
                    f'<div class="faq__list faq__list--page">{items}</div></section>')
                continue
        toc.append((sid, heading))
        inner = enrich_section(render_chunk(chunk, prefix))
        if rich:
            html_out.append(
                render_rich_section(sid, heading, inner, photo, prefix, rich_state))
        else:
            html_out.append(
                f'<section class="content-sec" id="{sid}"><h2>{esc(heading)}</h2>{inner}</section>')
    return "\n".join(html_out), toc, faqs


# --------------------------------------------------------------------------
# Shared chrome — header / footer / talk form
# --------------------------------------------------------------------------

CHEVRON = ('<svg class="chev" viewBox="0 0 24 24" aria-hidden="true">'
           '<path d="m7 10 5 5 5-5"/></svg>')

WA_ICON = ('<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'
           '<path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5Z"/>'
           '<path d="M8.9 8.4c.4 3.4 3.3 6.2 6.7 6.6l1.2-1.5-2.1-1-.9.9c-1.2-.5-2.2-1.5-2.7-2.7l.9-.9-1-2.1-1.5 1.2Z" '
           'fill="currentColor" stroke="none"/></svg>')

PHONE_ICON = ('<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'
              '<path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6 6L16.5 13l4 1.5v3a2.5 2.5 0 0 1-2.7 2.5'
              'C10.4 19.6 4.4 13.6 4 6.2A2.5 2.5 0 0 1 6.5 3.5Z"/></svg>')

CAL_ICON = ('<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'
            '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/>'
            '<path d="M3.5 9.5h17M8 3v4M16 3v4"/></svg>')

MAIL_ICON = ('<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'
             '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>')


def nav_link(href, label, prefix, cls="nav__link", active=False):
    h, _ = rel(href, prefix)
    a = " is-active" if active else ""
    return f'<a class="{cls}{a}" href="{h}">{label}</a>'


def header_html(prefix, active_group=""):
    def svc_item(pid):
        p = BY_ID[pid]
        h, _ = rel(p["Target_URL"], prefix)
        return f'<li><a href="{h}">{esc(p["Page_Name"])}</a></li>'

    mega_cols = ""
    for title, ids in SERVICE_GROUPS:
        mega_cols += (f'<div class="mega__col"><h4>{esc(title)}</h4><ul>'
                      + "".join(svc_item(i) for i in ids) + "</ul></div>")

    brands_links = "".join(
        f'<li><a href="{rel(b["Target_URL"], prefix)[0]}">{esc(b["Page_Name"].replace(" Aircon Servicing",""))}</a></li>'
        for b in BRANDS)
    hub_h, _ = rel("/services/", prefix)

    res_links = "".join(
        f'<li><a href="{rel(p["Target_URL"], prefix)[0]}">{esc(p["Page_Name"])}</a></li>'
        for p in RESIDENTIAL)
    com_links = "".join(
        f'<li><a href="{rel(p["Target_URL"], prefix)[0]}">{esc(p["Page_Name"])}</a></li>'
        for p in COMMERCIAL)
    loc_links = "".join(
        f'<li><a href="{rel(p["Target_URL"], prefix)[0]}">'
        + esc(p["Page_Name"].replace("Aircon Servicing ", "").replace("Aircon Servicing", "").strip(" —"))
        + "</a></li>" for p in LOCATIONS)
    pricing_links = "".join(
        f'<li><a href="{rel(p["Target_URL"], prefix)[0]}">{esc(p["Page_Name"])}</a></li>'
        for p in PRICING)

    booking_h, _ = rel("/booking/", prefix)
    about_h, _ = rel("/about-us/", prefix)
    blog_h, _ = rel("/blog/", prefix)
    home_h, _ = rel("/", prefix)

    svc_active = " is-active" if active_group == "services" else ""
    sol_active = " is-active" if active_group == "solutions" else ""
    loc_active = " is-active" if active_group == "areas" else ""
    prc_active = " is-active" if active_group == "pricing" else ""
    blg_active = " is-active" if active_group == "blog" else ""
    abt_active = " is-active" if active_group == "about" else ""

    return f"""<!-- @@HEADER@@ -->
<header class="header" id="top">
  <div class="container header__inner">
    <a class="brand" href="{home_h}" aria-label="W Cool Aircon Engineering Pte. Ltd. — home">
      <img src="{prefix}assets/logo/logo-primary.png" alt="W Cool Aircon Engineering Pte. Ltd. — Repair, Service, Engineering" width="1100" height="385">
    </a>
    <nav class="nav" id="site-nav" aria-label="Main navigation">
      <ul class="nav__list">
        <li class="nav__item has-mega" data-mega>
          <button type="button" class="nav__link{svc_active}" aria-expanded="false">Services {CHEVRON}</button>
          <div class="mega mega--services">
            <div class="mega__inner">
              <a class="mega__lead" href="{hub_h}">
                <strong>All services hub</strong>
                <span>Every service we offer — routed to the right one.</span>
              </a>
              <div class="mega__cols">{mega_cols}</div>
              <div class="mega__brands">
                <span class="mega__brands-label">Brands we service</span>
                <ul>{brands_links}</ul>
              </div>
            </div>
          </div>
        </li>
        <li class="nav__item has-mega" data-mega>
          <button type="button" class="nav__link{sol_active}" aria-expanded="false">Solutions {CHEVRON}</button>
          <div class="mega mega--solutions">
            <div class="mega__inner mega__inner--two">
              <div class="mega__panel">
                <h4>Residential</h4>
                <ul>{res_links}</ul>
              </div>
              <div class="mega__panel">
                <h4>Commercial</h4>
                <ul>{com_links}</ul>
              </div>
            </div>
          </div>
        </li>
        <li class="nav__item has-mega" data-mega>
          <button type="button" class="nav__link{loc_active}" aria-expanded="false">Areas we serve {CHEVRON}</button>
          <div class="mega mega--areas">
            <div class="mega__inner">
              <div class="mega__panel mega__panel--wide">
                <h4>Singapore — by town</h4>
                <ul class="mega__areas">{loc_links}</ul>
              </div>
            </div>
          </div>
        </li>
        <li class="nav__item nav__item--plain">{nav_link("/aircon-servicing-price/", "Pricing", prefix, active=prc_active)}</li>
        <li class="nav__item nav__item--plain">{nav_link("/blog/", "Blog", prefix, active=blg_active)}</li>
        <li class="nav__item nav__item--plain">{nav_link("/about-us/", "About", prefix, active=abt_active)}</li>
      </ul>
      <div class="nav__cta">
        <a class="header__phone" href="tel:{PHONE_TEL}">{PHONE_ICON}<span>{PHONE_PRETTY}</span></a>
        <a class="btn btn--wa-icon" href="{WA}" target="_blank" rel="noopener" aria-label="WhatsApp us">{WA_ICON}</a>
        <a class="btn btn--teal" href="{booking_h}">Book Now</a>
      </div>
    </nav>
    <a class="btn btn--teal header__callbtn" href="tel:{PHONE_TEL}" aria-label="Call {PHONE_PRETTY}">{PHONE_ICON}<span>Call Now</span></a>
    <button class="burger" id="nav-toggle" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
      <span class="burger__line"></span><span class="burger__line"></span><span class="burger__line"></span>
    </button>
  </div>
</header>
<!-- @@HEADER_END@@ -->"""


def footer_html(prefix):
    def col(title, links):
        items = "".join(f'<li><a href="{h}">{esc(t)}</a></li>' for t, h in links)
        return f'<div class="footer__col"><h3>{title}</h3><ul>{items}</ul></div>'

    svc = [(BY_ID[i]["Page_Name"], rel(BY_ID[i]["Target_URL"], prefix)[0])
           for i in ["WC-SVC-01", "WC-SVC-03", "WC-SVC-04", "WC-SVC-06",
                     "WC-SVC-08", "WC-SVC-10", "WC-SVC-02", "WC-SVC-15"]]
    svc += [("/services/ — all services", rel("/services/", prefix)[0])]
    sol = ([(p["Page_Name"], rel(p["Target_URL"], prefix)[0]) for p in RESIDENTIAL]
           + [(p["Page_Name"], rel(p["Target_URL"], prefix)[0]) for p in COMMERCIAL])
    res = ([("Servicing price & packages", rel("/aircon-servicing-price/", prefix)[0]),
            ("Installation cost guide", rel("/aircon-installation-cost-singapore/", prefix)[0]),
            ("Blog & guides", rel("/blog/", prefix)[0]),
            ("Promotions", rel("/promotions/", prefix)[0]),
            ("Customer reviews", rel("/reviews/", prefix)[0]),
            ("Our work", rel("/our-work/", prefix)[0])])
    areas = [(p["Page_Name"].replace("Aircon Servicing ", "").replace("Aircon Servicing", "").strip(" —"),
              rel(p["Target_URL"], prefix)[0]) for p in LOCATIONS]
    comp = [("About us", rel("/about-us/", prefix)[0]),
            ("Contact us", rel("/contact-us/", prefix)[0]),
            ("Booking / request a quote", rel("/booking/", prefix)[0])]
    legal = [("Privacy policy", rel("/privacy-policy/", prefix)[0]),
             ("Terms of service", rel("/terms-of-service/", prefix)[0]),
             ("Sitemap", rel("/sitemap.xml", prefix)[0])]

    return f"""<!-- @@FOOTER@@ -->
<footer class="footer">
  <div class="container footer__grid">
    <div class="footer__brand">
      <img src="{prefix}assets/logo/logo-light.png" alt="W Cool Aircon Engineering Pte. Ltd." width="1100" height="385" loading="lazy">
      <p>Professional aircon installation, servicing, repair and maintenance solutions in Singapore.</p>
      <p class="footer__uen">Company Reg. No. (UEN) <strong>{UEN}</strong><br>Registered with ACRA, Singapore</p>
    </div>
    {col("Services", svc)}
    {col("Solutions", sol)}
    {col("Resources", res)}
    {col("Areas we serve", areas)}
    {col("Company", comp)}
    {col("Legal", legal)}
    <div class="footer__nap">
      <h3>W COOL AIRCON ENGINEERING PTE. LTD.</h3>
      <p>{ADDRESS_LINES}</p>
      <p>
        <a href="tel:{PHONE_TEL}">{PHONE_PRETTY}</a> ·
        <a href="mailto:{EMAIL}">{EMAIL}</a> ·
        UEN {UEN}
      </p>
      <p class="footer__gst">All prices quoted on this site are inclusive of GST (9%) unless stated otherwise.</p>
    </div>
  </div>
  <div class="container footer__bottom">
    <p>© <span id="year">2026</span> W Cool Aircon Engineering Pte. Ltd. All rights reserved.</p>
    <p>Repair · Service · Engineering — Singapore</p>
  </div>
</footer>
<!-- @@FOOTER_END@@ -->"""


SERVICE_OPTIONS = [p["Page_Name"] for p in SERVICES] + [
    "HDB aircon services", "Condo aircon services", "Landed property aircon services",
    "Commercial aircon services", "Aircon servicing price / packages",
    "Not sure — need advice",
]


def talk_html(prefix, preselect=""):
    opts = []
    for name in SERVICE_OPTIONS:
        sel = " selected" if preselect and name.lower() == preselect.lower() else ""
        opts.append(f'<option value="{esc(name)}"{sel}>{esc(name)}</option>')
    if preselect and preselect not in SERVICE_OPTIONS:
        opts.insert(0, f'<option value="{esc(preselect)}" selected>{esc(preselect)}</option>')

    # varied headline per service page (avoids one repeated H2 across the site)
    title = "Get your aircon sorted today."
    service_names = {p["Page_Name"] for p in SERVICES}
    if preselect and preselect in service_names:
        short = re.sub(r"^Aircon\s+", "", preselect, flags=re.I)
        title = f"Get your {short.lower()} sorted today."

    return f"""<!-- @@TALK@@ -->
<section class="talk" id="contact">
  <div class="talk__media" aria-hidden="true">
    <img src="{prefix}assets/images/cta.jpg" alt="" width="1376" height="768" loading="lazy">
  </div>
  <div class="talk__scrim" aria-hidden="true"></div>
  <div class="container talk__grid">
    <div class="talk__intro" data-reveal>
      <p class="kicker kicker--light"><span class="kicker__line"></span>Talk to us</p>
      <h2 class="talk__title">{title}</h2>
      <p class="talk__sub">Send your details and we will follow up — or reach us directly:</p>
      <ul class="talk__channels">
        <li><a href="tel:{PHONE_TEL}">{PHONE_ICON}<span><strong>Call</strong>{PHONE_PRETTY}</span></a></li>
        <li><a href="{WA}" target="_blank" rel="noopener">{WA_ICON}<span><strong>WhatsApp</strong>Fastest reply</span></a></li>
        <li><a href="mailto:{EMAIL}">{MAIL_ICON}<span><strong>Email</strong>{EMAIL}</span></a></li>
      </ul>
      <p class="talk__note">Registered office: {ADDRESS_LINES}</p>
    </div>
    <form class="talkform" data-reveal data-wa="6586278810" novalidate>
      <div class="talkform__row">
        <label class="field">
          <span class="field__label">Name</span>
          <input type="text" name="name" autocomplete="name" required placeholder="Your name">
        </label>
        <label class="field">
          <span class="field__label">Phone number</span>
          <input type="tel" name="phone" autocomplete="tel" required placeholder="+65 8xxx xxxx">
        </label>
      </div>
      <label class="field">
        <span class="field__label">Service</span>
        <select name="service">
          {"".join(opts)}
        </select>
      </label>
      <label class="field">
        <span class="field__label">Description</span>
        <textarea name="desc" rows="3" placeholder="Unit type, the problem, your address, preferred timing…"></textarea>
      </label>
      <button class="btn btn--teal btn--lg talkform__submit" type="submit">Send via WhatsApp</button>
      <p class="talkform__note">Opens WhatsApp with your details pre-filled to {PHONE_PRETTY}. No spam, no automated calls.</p>
    </form>
  </div>
</section>
<!-- @@TALK_END@@ -->"""


# --------------------------------------------------------------------------
# Head + page shell
# --------------------------------------------------------------------------

def breadcrumb_html(prefix, trail, page_id=None):
    """trail: list of (label, url|None)."""
    parts = ['<nav class="crumbs" aria-label="Breadcrumb"><ol>']
    for i, (label, url) in enumerate(trail):
        last = i == len(trail) - 1
        if url and not last:
            h, _ = rel(url, prefix)
            parts.append(f'<li><a href="{h}">{esc(label)}</a></li>')
        else:
            parts.append(f'<li aria-current="page">{esc(label)}</li>')
    parts.append("</ol></nav>")
    return "".join(parts)


def crumbs_schema(trail, page_url):
    items = []
    for i, (label, url) in enumerate(trail):
        items.append({
            "@type": "ListItem",
            "position": i + 1,
            "name": label,
            "item": (url if url else page_url),
        })
    return {"@context": "https://schema.org", "@type": "BreadcrumbList",
            "itemListElement": items}


def faq_schema(faqs, page_url):
    return {
        "@context": "https://schema.org",
        "@type": "FAQPage",
        "mainEntity": [
            {"@type": "Question", "name": q,
             "acceptedAnswer": {"@type": "Answer", "text": re.sub(r"<[^>]+>", "", a)}}
            for q, a in faqs
        ],
    }


def org_ref():
    return {
        "@type": "Organization",
        "name": "W COOL AIRCON ENGINEERING PTE. LTD.",
        "url": DOMAIN + "/",
        "telephone": "+" + PHONE_TEL,
        "email": EMAIL,
        "taxID": UEN,
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "50 Chin Swee Road, #05-05, Thong Chai Building",
            "addressLocality": "Singapore",
            "postalCode": "169874",
            "addressCountry": "SG",
        },
    }


def shell(row, prefix, main_html, schemas, active_group="", body_class="",
          preselect="", title=None, description=None):
    full_url = row["Full_URL"] if row.get("Full_URL") else DOMAIN + row["Target_URL"]
    title = title or row["SEO_Title"]
    description = description or row["Meta_Description"]
    # CSV price placeholders → published rate-card figures
    if "$X" in title:
        title = title.replace("From $X/Unit", "From S$42/Unit")
        title = title.replace("$X/Unit", "S$88/Unit")
    if "$X" in description:
        description = description.replace("From $X/Unit", "From S$42/Unit")
        description = description.replace("$X/Unit", "S$88/Unit")
    booking_h, _ = rel("/booking/", prefix)
    ld = "".join(
        '<script type="application/ld+json">' + json.dumps(s, ensure_ascii=False) + "</script>"
        for s in schemas)
    return f"""<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{esc(title)}</title>
  <meta name="description" content="{esc(description)}">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#05233b">
  <link rel="canonical" href="{full_url}">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{esc(title)}">
  <meta property="og:description" content="{esc(description)}">
  <meta property="og:url" content="{full_url}">
  <meta property="og:image" content="{DOMAIN}/assets/images/hero.jpg">
  <meta property="og:locale" content="en_SG">
  <link rel="icon" href="{prefix}assets/logo/favicon.ico" sizes="any">
  <link rel="icon" type="image/png" href="{prefix}assets/logo/favicon-32.png" sizes="32x32">
  <link rel="icon" type="image/png" href="{prefix}assets/logo/favicon-512.png" sizes="512x512">
  <link rel="apple-touch-icon" href="{prefix}assets/logo/apple-touch-icon.png">
  <script>document.documentElement.classList.add('js');</script>
  <link rel="stylesheet" href="{prefix}css/style.css">
  <link rel="stylesheet" href="{prefix}css/pages.css">
  {ld}
</head>
<body class="{body_class}">
  <a class="skip-link" href="#main">Skip to content</a>
{header_html(prefix, active_group)}
  <main id="main">
{main_html}
{talk_html(prefix, preselect)}
  </main>
{footer_html(prefix)}
  <div class="dock" aria-label="Quick contact">
    <a class="dock__btn dock__btn--wa" href="{WA}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">{WA_ICON}<span>WhatsApp</span></a>
    <a class="dock__btn dock__btn--book" href="{booking_h}">{CAL_ICON}<span>Book Now</span></a>
  </div>
  <script src="{prefix}js/script.js" defer></script>
</body>
</html>
"""


# --------------------------------------------------------------------------
# Page-type renderers
# --------------------------------------------------------------------------

def clean_rate(text: str) -> str:
    """Strip internal strategy notes (competitor analysis, approval flags)
    from the CSV's Recommended_Pricing column before public display."""
    t = (text or "").strip()
    for marker in ("POSITIONING LOGIC", "Market analysis", "Market (Dec 2026",
                   "Market context", "Market (Dec", "sourced — see Research",
                   "Research Sources"):
        i = t.find(marker)
        if i != -1:
            t = t[:i]
    t = re.sub(r"^(RECOMMENDED RATE CARD|FULL RECOMMENDED PRICE CARD|"
               r"RECOMMENDED PRICING|RECOMMENDED)[^:]*:\s*", "", t, flags=re.I)
    t = re.sub(r"client-approved[^.;]*", "", t, flags=re.I)
    t = re.sub(r"pending W COOL[^.;]*", "", t, flags=re.I)
    t = t.replace("(incl. GST — )", "(incl. GST)").replace("(incl. GST —)", "(incl. GST)")
    t = re.sub(r"\s{2,}", " ", t)
    return t.strip(" -–;:,.") or ""


def hero_html(prefix, row, variant, eyebrow, lede="", trail=None, extra=""):
    h1 = row["H1"]
    crumbs = breadcrumb_html(prefix, trail) if trail else ""
    lede_p = f'<p class="pg-hero__lede">{inline(lede, prefix)}</p>' if lede else ""
    return f"""<section class="pg-hero pg-hero--{variant}">
  <div class="container pg-hero__inner">
    {crumbs}
    <p class="kicker kicker--light pg-hero__eyebrow"><span class="kicker__line"></span>{esc(eyebrow)}</p>
    <h1 class="pg-hero__title">{esc(h1)}</h1>
    {lede_p}
    {extra}
  </div>
</section>"""


def sidebar_html(prefix, toc, row, related=None):
    toc_items = "".join(
        f'<li><a href="#{sid}">{esc(t)}</a></li>' for sid, t in toc)
    toc_block = ""
    if toc_items:
        toc_block = f"""<details class="side__toc" open>
          <summary>On this page</summary>
          <ul>{toc_items}</ul>
        </details>"""

    price = clean_rate(row.get("Recommended_Pricing") or "")
    price_block = ""
    if price and price not in ("—", "-", "–"):
        price_block = f"""<div class="side__price">
            <span class="side__label">Rate guide</span>
            <p>{esc(price)}.</p>
          </div>"""

    return f"""<aside class="side" aria-label="Page utilities">
  <div class="side__sticky">
    {toc_block}
    {price_block}
    <div class="side__cta">
      <span class="side__label">Need this service?</span>
      <a class="btn btn--teal" href="tel:{PHONE_TEL}">{PHONE_ICON}Call {PHONE_PRETTY}</a>
      <a class="btn btn--navy" href="{WA}" target="_blank" rel="noopener">{WA_ICON}WhatsApp us</a>
      <a class="btn btn--outline" href="{rel('/booking/', prefix)[0]}">{CAL_ICON}Book online</a>
    </div>
  </div>
</aside>"""


def related_strip(prefix, current_id, pool, label, columns=4):
    others = [p for p in pool if p["Page_ID"] != current_id][:columns]
    if not others:
        return ""
    cards = "".join(
        f'<a class="rel-card" href="{rel(p["Target_URL"], prefix)[0]}">'
        f'<span class="rel-card__tag">{esc(p["Page_Type"])}</span>'
        f'<strong>{esc(p["Page_Name"])}</strong>'
        f'<span class="rel-card__go">View page →</span></a>'
        for p in others)
    return f"""<section class="related">
  <div class="container">
    <header class="related__head">
      <p class="kicker"><span class="kicker__line"></span>{esc(label)}</p>
    </header>
    <div class="related__grid" style="--cols:{columns}">{cards}</div>
  </div>
</section>"""


def areas_chips(prefix, exclude_url=""):
    items = []
    for p in LOCATIONS:
        if p["Target_URL"] == exclude_url:
            continue
        town = p["Page_Name"].replace("Aircon Servicing ", "").replace("Aircon Servicing", "").strip(" —")
        items.append(f'<li><a href="{rel(p["Target_URL"], prefix)[0]}">{esc(town)}</a></li>')
    return '<ul class="chip-wall">' + "".join(items) + "</ul>"


def brand_strip(prefix, current_id=""):
    items = []
    for p in BRANDS:
        name = p["Page_Name"].replace(" Aircon Servicing", "")
        cls = ' class="is-current"' if p["Page_ID"] == current_id else ""
        items.append(f'<li{cls}><a href="{rel(p["Target_URL"], prefix)[0]}">{esc(name)}</a></li>')
    return f"""<div class="brandbar" aria-label="Brands we service">
  <div class="container"><span class="brandbar__label">Brands we service</span>
  <ul>{"".join(items)}</ul></div>
</div>"""


BRAND_LOGOS = [
    ("daikin", "Daikin", "/daikin-aircon-servicing/"),
    ("mitsubishi-electric", "Mitsubishi Electric", "/mitsubishi-electric-aircon-servicing/"),
    ("mitsubishi-heavy", "Mitsubishi Heavy Industries", "/mitsubishi-heavy-industries-aircon-servicing/"),
    ("panasonic", "Panasonic", "/panasonic-aircon-servicing/"),
    ("toshiba", "Toshiba", "/toshiba-aircon-servicing/"),
    ("midea", "Midea", "/midea-aircon-servicing/"),
    ("fujitsu", "Fujitsu", "/fujitsu-aircon-servicing/"),
]


def _png_size(path):
    import struct
    try:
        with open(path, "rb") as f:
            data = f.read(26)
        if data[:8] != b"\x89PNG\r\n\x1a\n":
            return (0, 0)
        return struct.unpack(">II", data[16:24])
    except OSError:
        return (0, 0)


def brand_marquee_html(prefix):
    """Auto-scrolling strip of original brand logos (homepage + service pages)."""
    def seq(dup=False):
        items = []
        for slug, name, url in BRAND_LOGOS:
            h, _ = rel(url, prefix)
            w, hgt = _png_size(ROOT / "assets/logo/brands" / f"{slug}.png")
            alt = "" if dup else f' alt="{name}"'
            aria = ' aria-hidden="true"' if dup else ""
            tab = ' tabindex="-1"' if dup else ""
            items.append(
                f'<a class="brandmq__item" href="{h}"{tab}{aria}>'
                f'<img src="{prefix}assets/logo/brands/{slug}.png"{alt} '
                f'width="{w}" height="{hgt}" loading="lazy"></a>')
        dup_attr = ' aria-hidden="true"' if dup else ""
        return f'<div class="brandmq__seq"{dup_attr}>{"".join(items)}</div>'

    return f'''<section class="brandband" aria-labelledby="brandband-title">
  <div class="container">
    <h2 class="brandband__title" id="brandband-title">Brands we serve</h2>
    <div class="brandmq" aria-label="Brands we service and install">
      <div class="brandmq__viewport">
        <div class="brandmq__track">{seq()}{seq(dup=True)}</div>
      </div>
    </div>
  </div>
</section>'''


# --- individual page builders -------------------------------------------

def page_service(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    content, toc, faqs = build_body(body, prefix, row["H1"],
                                    rich=True, photo=page_photo(row))
    trail = [("Home", "/"), ("Services", "/services/"), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"])]
    schemas.append({
        "@context": "https://schema.org", "@type": "Service",
        "name": row["H1"], "provider": org_ref(),
        "areaServed": {"@type": "Country", "name": "Singapore"},
        "url": row["Full_URL"],
        "serviceType": row["Page_Name"],
    })
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))

    hero = hero_html(prefix, row, "service",
                     row["Primary_Keyword"] or "Aircon service",
                     lede="", trail=trail)
    # strip the leading lede from content if present (hero has none) — keep in content
    main = f"""<div class="pg pg--service">
  {hero}
  <div class="container pg__layout">
    <article class="pg__main prose">{content}</article>
    {sidebar_html(prefix, toc, row)}
  </div>
  {related_strip(prefix, row["Page_ID"], SERVICES, "Related services")}
  {brand_marquee_html(prefix)}
</div>"""
    return shell(row, prefix, main, schemas, active_group="services",
                 body_class="page-interior", preselect=row["Page_Name"])


def page_hub(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    sections = split_sections(body)
    # directory design: each '##' group with link-bullets becomes a panel
    panels = []
    intro = ""
    for i, (heading, chunk) in enumerate(sections):
        if heading is None:
            intro = chunk.strip()
            continue
        if heading.lower() in ("faq",):
            continue
        html_chunk = render_chunk(chunk, prefix)
        # link-list → cards
        lis = re.findall(r"<li>(.*?)</li>", html_chunk, flags=re.S)
        link_lis = [l for l in lis if "<a href=" in l]
        if link_lis and len(link_lis) >= 2:
            cards = []
            for l in link_lis:
                m = re.search(r'<a href="([^"]+)"[^>]*>(.*?)</a>(.*)', l, flags=re.S)
                if not m:
                    continue
                href, anchor, rest = m.group(1), re.sub(r"<[^>]+>", "", m.group(2)), m.group(3)
                rest = re.sub(r"^[\s—–-]+", "", re.sub(r"<[^>]+>", "", rest)).strip()
                cards.append(
                    f'<a class="dir-card" href="{href}">'
                    f'<strong>{esc(anchor)}</strong>'
                    + (f'<span>{esc(rest)}</span>' if rest else "")
                    + '<span class="dir-card__go">→</span></a>')
            others = html_chunk if not cards else ""
            panels.append(
                f'<section class="content-sec dir-sec"><h2>{esc(heading)}</h2>'
                f'<div class="dir-grid">{"".join(cards)}</div></section>')
        else:
            panels.append(
                f'<section class="content-sec prose"><h2>{esc(heading)}</h2>{html_chunk}</section>')

    trail = [("Home", "/"), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "CollectionPage",
                "name": row["H1"], "url": row["Full_URL"], "isPartOf": org_ref()}]
    hero = hero_html(prefix, row, "hub", row["Primary_Keyword"] or "Services",
                     lede=intro, trail=trail)
    main = f"""<div class="pg pg--hub">
  {hero}
  <div class="container pg__wide prose">
    {"".join(panels)}
  </div>
  {related_strip(prefix, row["Page_ID"], BRANDS, "Brands we service", columns=4)}
  {brand_marquee_html(prefix)}
</div>"""
    return shell(row, prefix, main, schemas, active_group="services",
                 body_class="page-interior", preselect="")


def page_solutions(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    content, toc, faqs = build_body(body, prefix, row["H1"],
                                    rich=True, photo=page_photo(row))
    kind = "residential" if row["Page_Type"] == "Residential" else "commercial"
    photo = "residential.jpg" if kind == "residential" else "commercial.jpg"
    trail = [("Home", "/"),
             ("Residential" if kind == "residential" else "Commercial",
              None), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "Service",
                "name": row["H1"], "provider": org_ref(),
                "areaServed": {"@type": "Country", "name": "Singapore"},
                "url": row["Full_URL"], "serviceType": row["Page_Name"]}]
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))

    hero = f"""<section class="split-hero split-hero--{kind}">
  <div class="split-hero__media"><img src="{prefix}assets/images/{photo}" alt="" width="1408" height="768"></div>
  <div class="split-hero__body">
    <div class="container">
      {breadcrumb_html(prefix, trail)}
      <p class="kicker kicker--light"><span class="kicker__line"></span>{'Residential' if kind=='residential' else 'Commercial'} solutions</p>
      <h1 class="pg-hero__title">{esc(row['H1'])}</h1>
    </div>
  </div>
</section>"""

    pool = RESIDENTIAL if kind == "residential" else COMMERCIAL
    main = f"""<div class="pg pg--solutions">
  {hero}
  <div class="container pg__layout pg__layout--narrow">
    <article class="pg__main prose">{content}</article>
    {sidebar_html(prefix, toc, row)}
  </div>
  {related_strip(prefix, row["Page_ID"], pool, 'More ' + kind + ' solutions', columns=3)}
</div>"""
    return shell(row, prefix, main, schemas, active_group="solutions",
                 body_class="page-interior", preselect=row["Page_Name"])


def page_brand(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    for old, new in BRAND_LEAD_VARIANTS.get(row["Page_ID"], []):
        if old in body:
            body = body.replace(old, new, 1)
    content, toc, faqs = build_body(body, prefix, row["H1"])
    trail = [("Home", "/"), ("Services", "/services/"), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "Service",
                "name": row["H1"], "provider": org_ref(),
                "areaServed": {"@type": "Country", "name": "Singapore"},
                "url": row["Full_URL"], "serviceType": row["Page_Name"]}]
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))
    hero = hero_html(prefix, row, "brand", "Brand expertise", trail=trail)
    main = f"""<div class="pg pg--brand">
  {hero}
  {brand_strip(prefix, row['Page_ID'])}
  <div class="container pg__layout">
    <article class="pg__main prose">{content}</article>
    {sidebar_html(prefix, toc, row)}
  </div>
  {related_strip(prefix, row["Page_ID"], BRANDS, "Other brands we service", columns=4)}
</div>"""
    return shell(row, prefix, main, schemas, active_group="services",
                 body_class="page-interior", preselect=row["Page_Name"])


def page_pricing(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    content, toc, faqs = build_body(body, prefix, row["H1"])
    trail = [("Home", "/"), ("Pricing", None), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "Service",
                "name": row["H1"], "provider": org_ref(),
                "url": row["Full_URL"], "serviceType": "Aircon pricing"}]
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))
    gst_badge = ('<span class="pg-hero__badge">All prices incl. GST (9%)</span>')
    hero = hero_html(prefix, row, "pricing", "Pricing", trail=trail, extra=gst_badge)
    main = f"""<div class="pg pg--pricing">
  {hero}
  <div class="container pg__layout">
    <article class="pg__main prose prose--pricing">{content}</article>
    {sidebar_html(prefix, toc, row)}
  </div>
  {related_strip(prefix, row["Page_ID"], PRICING + SERVICES[:2], "Related pages", columns=3)}
</div>"""
    return shell(row, prefix, main, schemas, active_group="pricing",
                 body_class="page-interior", preselect="Aircon servicing price / packages")


def page_location(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    content, toc, faqs = build_body(body, prefix, row["H1"])
    town = row["Page_Name"].replace("Aircon Servicing ", "").strip()
    trail = [("Home", "/"), ("Areas we serve", None), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "Service",
                "name": row["H1"], "provider": org_ref(),
                "areaServed": {"@type": "City", "name": town + ", Singapore"},
                "url": row["Full_URL"], "serviceType": "Aircon servicing"}]
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))

    hero = f"""<section class="pg-hero pg-hero--location">
  <div class="pg-hero__bg" aria-hidden="true"><img src="{prefix}assets/images/areas.jpg" alt="" width="1408" height="768"></div>
  <div class="pg-hero__inner container">
    {breadcrumb_html(prefix, trail)}
    <p class="kicker kicker--light pg-hero__eyebrow"><span class="kicker__line"></span>Singapore · Areas we serve</p>
    <h1 class="pg-hero__title">{esc(row['H1'])}</h1>
    <p class="pg-hero__lede">Serving homes and businesses across {esc(town)} — island-wide Singapore.</p>
    <div class="pg-hero__actions">
      <a class="btn btn--teal" href="{rel('/booking/', prefix)[0]}">{CAL_ICON}Book in {esc(town)}</a>
      <a class="btn btn--ghost" href="{WA}" target="_blank" rel="noopener">WhatsApp us</a>
    </div>
  </div>
</section>"""

    others = f"""<section class="area-wall">
      <div class="container">
        <p class="kicker"><span class="kicker__line"></span>Other areas we serve</p>
        {areas_chips(prefix, row['Target_URL'])}
      </div>
    </section>"""

    main = f"""<div class="pg pg--location">
  {hero}
  <div class="container pg__layout">
    <article class="pg__main prose">{content}</article>
    {sidebar_html(prefix, toc, row)}
  </div>
  {others}
</div>"""
    return shell(row, prefix, main, schemas, active_group="areas",
                 body_class="page-interior", preselect="Aircon Servicing".replace("Aircon Servicing", row["Page_Name"]) or "")


def page_info(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    content, toc, faqs = build_body(body, prefix, row["H1"])
    pid = row["Page_ID"]
    trail = [("Home", "/"), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"])]
    if pid == "WC-INFO-01":
        schemas.append({"@context": "https://schema.org", "@type": "AboutPage",
                        "name": row["H1"], "url": row["Full_URL"],
                        "mainEntity": org_ref()})
    elif pid == "WC-INFO-02":
        schemas.append({"@context": "https://schema.org", "@type": "ContactPage",
                        "name": row["H1"], "url": row["Full_URL"]})
    if faqs:
        schemas.append(faq_schema(faqs, row["Full_URL"]))

    variant = {
        "WC-INFO-01": "about", "WC-INFO-02": "contact",
        "WC-INFO-03": "booking", "WC-INFO-04": "reviews",
        "WC-INFO-05": "work", "WC-INFO-06": "promotions",
    }.get(pid, "info")

    extra = ""
    preselect = ""
    if pid == "WC-INFO-03":
        extra = ('<div class="pg-hero__actions"><a class="btn btn--teal" href="#contact">'
                 'Jump to booking form</a><a class="btn btn--ghost" href="'
                 + WA + '" target="_blank" rel="noopener">WhatsApp instead</a></div>')
        preselect = ""
    if pid == "WC-INFO-02":
        extra = ('<div class="pg-hero__actions">'
                 f'<a class="btn btn--teal" href="tel:{PHONE_TEL}">{PHONE_ICON}Call {PHONE_PRETTY}</a>'
                 f'<a class="btn btn--ghost" href="mailto:{EMAIL}">Email us</a>'
                 f'<a class="btn btn--ghost" href="{WA}" target="_blank" rel="noopener">WhatsApp</a>'
                 '</div>')

    hero = hero_html(prefix, row, variant, row["Page_Name"], trail=trail, extra=extra)

    # side card with company facts for about/contact
    fact_card = ""
    if pid in ("WC-INFO-01", "WC-INFO-02"):
        fact_card = f"""<aside class="side"><div class="side__sticky">
          <div class="side__card">
            <span class="side__label">Registered office</span>
            <p>{ADDRESS_LINES}</p>
            <a class="btn btn--navy" href="tel:{PHONE_TEL}">{PHONE_PRETTY}</a>
            <a class="btn btn--ghost-dark" href="mailto:{EMAIL}">{EMAIL}</a>
          </div>
        </div></aside>"""
    else:
        fact_card = sidebar_html(prefix, toc, row)

    main = f"""<div class="pg pg--info pg--{variant}">
  {hero}
  <div class="container pg__layout">
    <article class="pg__main prose">{content}</article>
    {fact_card}
  </div>
</div>"""
    return shell(row, prefix, main, schemas, active_group="about" if pid == "WC-INFO-01" else "",
                 body_class="page-interior", preselect=preselect)


def page_bloghub(row, prefix):
    body = row["PAGE_CONTENT_FULL"]
    sections = split_sections(body)
    panels = []
    intro = ""
    for heading, chunk in sections:
        if heading is None:
            intro = chunk.strip()
            continue
        html_chunk = render_chunk(chunk, prefix)
        lis = re.findall(r"<li>(.*?)</li>", html_chunk, flags=re.S)
        link_lis = [l for l in lis if "<a href=" in l]
        if link_lis:
            cards = []
            for l in link_lis:
                m = re.search(r'<a href="([^"]+)"[^>]*>(.*?)</a>', l, flags=re.S)
                if m:
                    cards.append(f'<a class="dir-card dir-card--post" href="{m.group(1)}">'
                                 f'<strong>{esc(re.sub(r"<[^>]+>", "", m.group(2)))}</strong>'
                                 f'<span class="dir-card__go">→</span></a>')
            panels.append(f'<section class="content-sec"><h2>{esc(heading)}</h2>'
                          f'<div class="dir-grid">{"".join(cards)}</div></section>')
        else:
            panels.append(f'<section class="content-sec prose"><h2>{esc(heading)}</h2>{html_chunk}</section>')

    trail = [("Home", "/"), (row["Page_Name"], None)]
    schemas = [crumbs_schema(trail, row["Full_URL"]),
               {"@context": "https://schema.org", "@type": "Blog",
                "name": row["H1"], "url": row["Full_URL"], "publisher": org_ref()}]
    hero = hero_html(prefix, row, "blog", "Guides & resources", lede=intro, trail=trail)
    main = f"""<div class="pg pg--blog">
  {hero}
  <div class="container pg__wide">{"".join(panels)}</div>
</div>"""
    return shell(row, prefix, main, schemas, active_group="blog",
                 body_class="page-interior")


BUILDERS = {
    "Service": page_service,
    "Hub": lambda r, p: page_hub(r, p) if r["Page_ID"] == "WC-SVC-00" else page_bloghub(r, p),
    "Residential": page_solutions,
    "Commercial": page_solutions,
    "Brand": page_brand,
    "Pricing": page_pricing,
    "Location": page_location,
    "Company": page_info,
    "Conversion": page_info,
    "Trust": page_info,
    "Promotion": page_info,
}


# --------------------------------------------------------------------------
# Legal pages + sitemap + robots
# --------------------------------------------------------------------------

def legal_page(path, title, h1, paragraphs, prefix="../"):
    row = {"Page_ID": "LEGAL", "Page_Name": title, "SEO_Title": title,
           "Meta_Description": title, "H1": h1, "Target_URL": path,
           "Full_URL": DOMAIN + path, "Primary_Keyword": "",
           "PAGE_CONTENT_FULL": "", "Recommended_Pricing": "",
           "Page_Type": "Legal"}
    trail = [("Home", "/"), (title, None)]
    content = "".join(f"<p>{esc(p)}</p>" for p in paragraphs)
    main = f"""<div class="pg pg--info">
  {hero_html(prefix, row, "info", "Legal", trail=trail)}
  <div class="container pg__layout"><article class="pg__main prose">{content}</article></div>
</div>"""
    schemas = [crumbs_schema(trail, row["Full_URL"])]
    return shell(row, prefix, main, schemas, body_class="page-interior")


def write_sitemap():
    urls = ["/"] + [p["Target_URL"] for p in PAGES] + [
        "/privacy-policy/", "/terms-of-service/"]
    rows = "\n".join(
        f"  <url><loc>{DOMAIN}{u}</loc></url>" for u in urls)
    (ROOT / "sitemap.xml").write_text(
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
        + rows + "\n</urlset>\n", encoding="utf-8")
    (ROOT / "robots.txt").write_text(
        "User-agent: *\nAllow: /\n\nSitemap: " + DOMAIN + "/sitemap.xml\n",
        encoding="utf-8")


def update_homepage():
    """Swap homepage header/footer/talk section with the shared chrome."""
    idx = ROOT / "index.html"
    html = idx.read_text(encoding="utf-8")
    marker_sets = [
        ("<!-- @@HEADER@@ -->", "<!-- @@HEADER_END@@ -->", header_html("", "")),
        ("<!-- @@FOOTER@@ -->", "<!-- @@FOOTER_END@@ -->", footer_html("")),
        ("<!-- @@TALK@@ -->", "<!-- @@TALK_END@@ -->", talk_html("", "")),
    ]
    for start, end, replacement in marker_sets:
        s = html.find(start)
        e = html.find(end)
        if s != -1 and e != -1:
            html = html[:s] + replacement + html[e + len(end):]
        elif s == -1 and e == -1:
            # first run: wrap existing blocks
            pass

    # ensure interior-page stylesheet is loaded
    if "pages.css" not in html:
        html = html.replace(
            '<link rel="stylesheet" href="css/style.css">',
            '<link rel="stylesheet" href="css/style.css">\n'
            '  <link rel="stylesheet" href="css/pages.css">',
            1,
        )
    idx.write_text(html, encoding="utf-8")


# --------------------------------------------------------------------------
# Main
# --------------------------------------------------------------------------

def main():
    written = 0
    for row in PAGES:
        url = row["Target_URL"]
        builder = BUILDERS.get(row["Page_Type"])
        if builder is None:
            print("!! no builder for", row["Page_ID"], row["Page_Type"], file=sys.stderr)
            continue
        prefix = "../"
        page_html = builder(row, prefix)
        out_dir = ROOT / url.strip("/")
        out_dir.mkdir(parents=True, exist_ok=True)
        (out_dir / "index.html").write_text(page_html, encoding="utf-8")
        written += 1

    # legal pages
    priv = legal_page("/privacy-policy/", "Privacy Policy", "Privacy Policy", [
        "W COOL AIRCON ENGINEERING PTE. LTD. (UEN 202655024M) respects your privacy. This page explains what happens to the information you send us through this website.",
        "Information you submit through the enquiry form (name, phone number, service interest and description) is used only to respond to your enquiry and to arrange the service you asked for. The form hands your details to WhatsApp so that they reach us directly — we do not store form submissions on this website.",
        "We do not sell, rent or share your personal information with third parties for marketing. Standard technical data (such as anonymous analytics) may be processed by our hosting provider to keep the site reliable.",
        "To ask what information we hold about you, or to request correction or deletion, email " + EMAIL + " or call " + PHONE_PRETTY + ".",
        "This policy may be updated from time to time; the latest version always appears on this page.",
    ])
    (ROOT / "privacy-policy" / "index.html").parent.mkdir(exist_ok=True)
    (ROOT / "privacy-policy" / "index.html").write_text(priv, encoding="utf-8")

    terms = legal_page("/terms-of-service/", "Terms of Service", "Terms of Service", [
        "These terms apply to services booked with W COOL AIRCON ENGINEERING PTE. LTD. (UEN 202655024M).",
        "Quotations: prices shown on this website are inclusive of GST (9%) and are confirmed in writing before any work starts. Scope, timing and price can change only if you approve a revised quote.",
        "Bookings: appointments are confirmed by our team via phone, WhatsApp or email. Please provide accurate unit and access details so technicians can arrive prepared.",
        "Work performed: services are carried out with professional care. If an issue recurs within a reasonable period due to our workmanship, contact us and we will make it right.",
        "Parts & gas: any parts, refrigerant or materials used are itemised in your invoice. Gas work always includes a leak check first.",
        "For questions about these terms, contact " + EMAIL + " or " + PHONE_PRETTY + ".",
    ])
    (ROOT / "terms-of-service" / "index.html").parent.mkdir(exist_ok=True)
    (ROOT / "terms-of-service" / "index.html").write_text(terms, encoding="utf-8")

    write_sitemap()
    update_homepage()
    print(f"OK — {written} CSV pages + 2 legal pages + sitemap/robots + homepage chrome")


if __name__ == "__main__":
    main()
