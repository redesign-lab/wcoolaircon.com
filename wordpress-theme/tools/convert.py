#!/usr/bin/env python3
"""
convert.py — static site HTML → Gutenberg block markup for the W COOL AIRCON theme.

Reads the 53 static pages, writes:
  wcool-aircon/content/<slug>.html   — serialized block markup (installer imports it)
  content/manifest.json              — per-page SEO + template data (→ inc/page-data.php)

Rules:
  * images become @image:<filename> placeholders (the installer imports them
    from the theme's assets/images and swaps in attachment IDs)
  * internal links are rewritten to the DOMAIN placeholder
    (https://wcoolaircon.com) — the installer swaps in home_url()
  * unknown structures fall back to core blocks and are listed in the report

Run:  python3 tools/convert.py   (bs4 required)
"""
import csv
import json
import re
import struct
import sys
from html import escape as htmlesc
from pathlib import Path
from urllib.parse import urljoin

from bs4 import BeautifulSoup, NavigableString, Tag

TOOLS = Path(__file__).resolve().parent          # wordpress-theme/tools
THEME = TOOLS.parent / 'wcool-aircon'            # wordpress-theme/wcool-aircon
REPO = TOOLS.parent.parent                      # repo root
CONTENT = THEME / 'content'
DOMAIN = 'https://wcoolaircon.com'
CSV_PATH = Path('/tmp/arena-coding-uploads/W_COOL_AIRCON_MASTER_PAGES (1).csv')

report = {'pages': 0, 'blocks': 0, 'unknown': [], 'warnings': []}

# --------------------------------------------------------------------------
# serialization
# --------------------------------------------------------------------------

def jattrs(d):
    d = {k: v for k, v in d.items() if v not in (None, '', [], {})}
    if not d:
        return ''
    return json.dumps(d, ensure_ascii=False, separators=(',', ':'))


def blk(name, attrs, inner=None):
    """Custom block. inner=None → self-closing (dynamic leaf)."""
    a = jattrs(attrs)
    if inner is None:
        return f'<!-- wp:{name} {a} /-->' if a else f'<!-- wp:{name} /-->'
    head = f'<!-- wp:{name} {a} -->' if a else f'<!-- wp:{name} -->'
    if isinstance(inner, list):
        inner = '\n'.join(inner)
    return f'{head}\n{inner}\n<!-- /wp:{name} -->'


def core(name, attrs, html_):
    a = jattrs(attrs)
    head = f'<!-- wp:{name} {a} -->' if a else f'<!-- wp:{name} -->'
    return f'{head}{html_}<!-- /wp:{name} -->'


def unknown(kind, detail, path):
    report['unknown'].append(f'{path}: {kind} — {detail}')


# --------------------------------------------------------------------------
# URL / image helpers
# --------------------------------------------------------------------------

def abs_url(href, page_path):
    """Rewrite a static relative href to the DOMAIN placeholder."""
    if not href:
        return ''
    if href.startswith(('http://', 'https://', 'mailto:', 'tel:', '#', 'data:', 'javascript:')):
        return href
    base = DOMAIN + ('/' if page_path == '/' else page_path)
    return urljoin(base, href)


def img_ref(src, page_path):
    """Return @image:filename placeholder for a static asset image."""
    if not src:
        return ''
    if src.startswith(('http://', 'https://')):
        return src
    return '@image:' + src.split('/')[-1]


def png_size(path):
    try:
        data = path.read_bytes()
        if data[:8] == b'\x89PNG\r\n\x1a\n':
            return struct.unpack('>II', data[16:24])
        if data[:2] == b'\xff\xd8':
            i = 2
            while i < len(data) - 9:
                if data[i] != 0xFF:
                    i += 1
                    continue
                m = data[i + 1]
                if m in (0xC0, 0xC1, 0xC2, 0xC3):
                    h, w = struct.unpack('>HH', data[i + 5:i + 9])
                    return (w, h)
                if m in (0xD8, 0x01) or 0xD0 <= m <= 0xD9:
                    i += 2
                    continue
                ln = struct.unpack('>H', data[i + 2:i + 4])[0]
                i += 2 + ln
    except Exception:
        pass
    return (0, 0)


def btn_attrs(a, page_path):
    """Convert an <a class="btn …"> to a button attr dict."""
    cls = ' '.join(a.get('class', []))
    variant = 'teal'
    for v in ('navy', 'ghost', 'outline', 'teal'):
        if f'btn--{v}' in cls:
            variant = v
            break
    out = {
        'text': a.get_text(' ', strip=True),
        'url': abs_url(a.get('href', ''), page_path),
        'variant': variant,
    }
    if 'btn--lg' in cls:
        out['className'] = 'btn--lg'
    if a.get('target') == '_blank':
        out['newTab'] = True
    svg = a.find('svg')
    if svg is not None:
        d = ' '.join(p.get('d', '') for p in svg.find_all('path'))
        if 'M12 3.5a8.5' in d:
            out['icon'] = 'wa'
        elif 'M6.5 3.5h3' in d:
            out['icon'] = 'phone'
        elif 'M3.5 9.5h17' in d:
            out['icon'] = 'cal'
        elif 'm5 13 4 4L19 7' in d:
            out['icon'] = 'check'
        elif 'M5 12h14' in d:
            out['icon'] = 'arrow'
    return out


def kicker_text(p):
    return p.get_text(' ', strip=True)


def inline_html(el, page_path):
    """HTML of an element with URLs rewritten — used for rich attrs (title/lede/body)."""
    if el is None:
        return ''
    clone = BeautifulSoup(str(el), 'lxml')
    for a in clone.find_all('a', href=True):
        a['href'] = abs_url(a['href'], page_path)
    inner = ''.join(str(c) for c in clone.body.children) if clone.body else str(clone)
    # unwrap the element itself if it is a simple wrapper
    return inner.strip()


def el_html(el, page_path):
    """Inner HTML of an element (children only) with URLs rewritten."""
    if el is None:
        return ''
    parts = []
    for c in el.children:
        if isinstance(c, NavigableString):
            parts.append(str(c))
        else:
            s = BeautifulSoup(str(c), 'lxml')
            for a in s.find_all('a', href=True):
                a['href'] = abs_url(a['href'], page_path)
            if s.body:
                parts.extend(str(x) for x in s.body.children)
            else:
                parts.append(str(s))
    return ''.join(parts).strip()


# --------------------------------------------------------------------------
# generic converters
# --------------------------------------------------------------------------

def convert_children(node, page_path, path, ctx=None):
    """Convert the children of a container node into a list of block strings."""
    out = []
    for child in node.children:
        if isinstance(child, NavigableString):
            if child.strip():
                unknown('text', repr(child.strip()[:60]), path)
            continue
        if not isinstance(child, Tag):
            continue
        out.extend(convert_node(child, page_path, path, ctx))
    return out


def convert_node(el, page_path, path, ctx=None):
    cls = ' '.join(el.get('class', []))
    name = el.name

    # ---- headings ----
    if name in ('h2', 'h3', 'h4', 'h5'):
        level = int(name[1])
        hid = el.get('id', '')
        classes = ' '.join(el.get('class', []))
        content = el_html(el, page_path)
        if hid:
            return [blk('wcool/heading', {'level': level, 'content': content, 'id': hid,
                                          'className': classes})]
        cls_attr = (' class="' + htmlesc(classes) + '"') if classes else ''
        attrs = {'className': classes} if classes else {}
        html = '<' + name + cls_attr + '>' + content + '</' + name + '>'
        return [core('heading', attrs, html)]

    # ---- paragraphs ----
    if name == 'p':
        classes = ' '.join(el.get('class', []))
        cls_attr = (' class="' + htmlesc(classes) + '"') if classes else ''
        attrs = {'className': classes} if classes else {}
        html = '<p' + cls_attr + '>' + el_html(el, page_path) + '</p>'
        return [core('paragraph', attrs, html)]


    # ---- lists ----
    if name in ('ul', 'ol'):
        classes = el.get('class', [])
        attrs = {'className': ' '.join(classes)} if classes else {}
        inner = list_html(el, page_path)
        return [core('list', attrs, inner)]

    # ---- tables ----
    if name == 'table':
        return [convert_table(el, page_path)]

    # ---- images as standalone ----
    if name == 'img':
        unknown('standalone-img', cls or '', path)
        return []

    # ---- content sections ----
    if name == 'section' and 'content-sec' in cls:
        return convert_content_sec(el, page_path, path)

    if name == 'section' and 'split-hero' in cls.split():
        return [convert_split_hero(el, page_path, path)]

    if name == 'section' and 'area-wall' in cls:
        inner = []
        k = el.find('p', class_='kicker')
        if k:
            inner.append(core('paragraph', {'className': 'kicker'},
                              f'<p class="kicker">{el_html(k, page_path)}</p>'))
        cw = el.find(class_='chip-wall')
        if cw:
            inner.append(convert_chip_wall(cw, page_path, path, {}))
        return [blk('wcool/section', {'className': 'area-wall'}, inner)]

    # ---- compare / feature / faq lists / grids inside prose ----
    if name == 'div':
        if 'brandbar' in cls.split():
            return [convert_brandbar(el, page_path, path)]
        if 'vs' in cls.split():
            return [convert_vs(el, page_path)]
        if 'feature' in cls.split():
            return [convert_feature(el, page_path, path)]
        if 'faq__list' in cls:
            return [convert_faq_list(el, page_path, path)]
        if 'dir-grid' in cls:
            return [convert_dir_grid(el, page_path, path, 'dir')]
        if 'chip-wall' in cls:
            return [convert_chip_wall(el, page_path, path, {})]
        if 'warnbox' in cls.split():
            return [convert_warnbox(el, page_path, path)]
        if 'ctaband' in cls.split():
            return [convert_ctaband(el, page_path, path)]
        if 'pricestrip' in cls.split() or 'snapshot' in cls.split():
            unknown('div', cls, path)
            return []
        # generic container → recurse
        if el.find(True):
            return convert_children(el, page_path, path, ctx)
        unknown('empty-div', cls, path)
        return []

    if name in ('header', 'div', 'article', 'aside', 'figure'):
        if el.find(True):
            return convert_children(el, page_path, path, ctx)
        unknown('empty-' + name, cls, path)
        return []

    if name == 'details':
        return [convert_faq_item(el, page_path)]

    if name == 'br':
        return []

    unknown(name, cls, path)
    # last resort: keep content as core/html so nothing is lost
    return [core('html', {}, f'<div>{str(el)}</div>')]


def list_html(ul, page_path):
    """Serialize a ul/ol exactly like core/list would."""
    classes = ' '.join(ul.get('class', []))
    attrs = f' class="{htmlesc(classes)}"' if classes else ''
    tag = ul.name
    items = ''
    for li in ul.find_all('li', recursive=False):
        items += '<li>' + li_inner(li, page_path) + '</li>'
    return f'<{tag}{attrs}>{items}</{tag}>'


def li_inner(li, page_path):
    parts = []
    for c in li.children:
        if isinstance(c, NavigableString):
            parts.append(str(c))
        elif isinstance(c, Tag) and c.name in ('ul', 'ol'):
            parts.append(list_html(c, page_path))
        else:
            s = BeautifulSoup(str(c), 'lxml')
            for a in s.find_all('a', href=True):
                a['href'] = abs_url(a['href'], page_path)
            html = ''.join(str(x) for x in s.body.children) if s.body else str(s)
            parts.append(html)
    return ''.join(parts)


def convert_table(el, page_path):
    classes = ' '.join(el.get('class', []))
    head = []
    thead = el.find('thead')
    if thead:
        for th in thead.find_all(['th', 'td']):
            head.append(el_html(th, page_path))
    rows = []
    tbody = el.find('tbody') or el
    for tr in tbody.find_all('tr'):
        cells = [el_html(td, page_path) for td in tr.find_all(['td', 'th'])]
        if cells:
            rows.append(cells)
    return blk('wcool/table', {'head': head, 'rows': rows, 'className': classes})


def convert_content_sec(sec, page_path, path):
    cls = ' '.join(sec.get('class', []))
    sid = sec.get('id', '')
    # warn / flow are self-contained blocks
    if 'sec--warn' in cls:
        h2 = sec.find(['h2', 'h3'])
        box = sec.find(class_='warnbox')
        return [blk('wcool/alert', {
            'title': el_html(h2, page_path) if h2 else '',
            'body': el_html(box.find(class_='warnbox__body'), page_path) if box else '',
            'id': sid,
            'className': 'sec--warn',
        })]
    if 'sec--flow' in cls:
        h2 = sec.find(['h2', 'h3'])
        items = []
        for i, li in enumerate(sec.select('ol.flow > li'), 1):
            no = li.find(class_='flow__no')
            tx = li.find(class_='flow__txt')
            items.append({
                'no': no.get_text(strip=True) if no else f'{i:02d}',
                'text': el_html(tx, page_path) if tx else li.get_text(' ', strip=True),
            })
        return [blk('wcool/flow', {
            'title': el_html(h2, page_path) if h2 else '',
            'items': items,
            'id': sid,
            'className': 'sec--flow',
        })]

    inner = convert_children(sec, page_path, path)
    attrs = {'className': cls}
    if sid:
        attrs['id'] = sid
    return [blk('wcool/section', attrs, inner)]


def convert_vs(el, page_path):
    sides = el.find_all(class_='vs__side', recursive=False)
    if len(sides) < 2:
        sides = el.find_all(class_='vs__side')
    data = []
    for side in sides[:2]:
        head = side.find(class_='vs__head')
        rows = []
        for row in side.select('dl .vs__row, .vs__rows .vs__row'):
            dt = row.find('dt')
            dd = row.find('dd')
            rows.append({'dt': el_html(dt, page_path) if dt else '',
                         'dd': el_html(dd, page_path) if dd else ''})
        data.append({'head': head.get_text(' ', strip=True) if head else '', 'rows': rows})
    while len(data) < 2:
        data.append({'head': '', 'rows': []})
    return blk('wcool/compare', {'left': data[0], 'right': data[1]})


def convert_feature(el, page_path, path):
    img = el.find('img')
    body = el.find(class_='feature__body')
    heading = body.find(['h2', 'h3']) if body else None
    list_el = body.find(['ol', 'ul']) if body else None
    return blk('wcool/media-block', {
        'variant': 'feature',
        'heading': el_html(heading, page_path) if heading else '',
        'list': [li.get_text(' ', strip=True) for li in list_el.find_all('li')] if list_el else [],
        'imageId': 0,
        'imageUrl': img_ref(img.get('src', ''), page_path) if img else '',
        'imageAlt': img.get('alt', '') if img else '',
    })


def convert_warnbox(el, page_path, path):
    body = el.find(class_='warnbox__body')
    return blk('wcool/alert', {
        'title': '',
        'body': el_html(body, page_path) if body else el_html(el, page_path),
        'className': 'sec--warn',
    })


def convert_ctaband(el, page_path, path):
    h2 = el.find(['h2', 'h3'])
    p = el.find('p')
    buttons = [btn_attrs(a, page_path) for a in el.find_all('a', class_='btn')]
    return blk('wcool/cta-band', {
        'title': el_html(h2, page_path) if h2 else '',
        'text': el_html(p, page_path) if p else '',
        'buttons': buttons,
    })


def convert_faq_list(el, page_path, path):
    items = [convert_faq_item(d, page_path) for d in el.find_all('details', class_='faq__item', recursive=False)]
    if not items:
        items = [convert_faq_item(d, page_path) for d in el.find_all('details', class_='faq__item')]
    return blk('wcool/faq', {'variant': 'page'}, items)


def convert_faq_item(d, page_path):
    summary = d.find('summary')
    body = d.find(class_='faq__body')
    q = ''
    if summary:
        # strip the +/- sign span
        sign = summary.find(class_='faq__sign')
        if sign:
            sign.decompose()
        q = el_html(summary, page_path)
    a = el_html(body, page_path) if body else ''
    # body often wraps content in <p> — keep as-is (render wraps in <p class="p">)
    a = re.sub(r'^<p[^>]*>', '', a)
    a = re.sub(r'</p>$', '', a.strip())
    return blk('wcool/faq-item', {'question': q, 'answer': a})


def convert_dir_grid(el, page_path, path, variant):
    cards = []
    for a in el.find_all('a', class_='dir-card', recursive=False):
        strong = a.find('strong')
        span = a.find('span', class_=lambda c: c and 'dir-card__go' not in c)
        cards.append(blk('wcool/card', {
            'variant': 'post' if 'dir-card--post' in ' '.join(a.get('class', [])) else variant,
            'title': el_html(strong, page_path) if strong else a.get_text(' ', strip=True),
            'text': el_html(span, page_path) if span else '',
            'url': abs_url(a.get('href', ''), page_path),
        }))
    return blk('wcool/card-grid', {'className': 'dir-grid'}, cards)


def convert_chip_wall(el, page_path, path, attrs):
    items = []
    for li in el.find_all('li', recursive=False):
        a = li.find('a')
        li_cls = ' '.join(li.get('class', []))
        items.append(blk('wcool/chip-item', {
            'label': a.get_text(' ', strip=True) if a else li.get_text(' ', strip=True),
            'url': abs_url(a.get('href', ''), page_path) if a else '',
            'accent': 'areas__chip--accent' in li_cls,
        }))
    a = dict(attrs)
    return blk('wcool/chip-list', a, items)


# --------------------------------------------------------------------------
# page-hero / layout / related / brandband
# --------------------------------------------------------------------------

PAGE_CRUMBS = {}


def convert_page_hero(hero, page_path, path):
    cls = ' '.join(hero.get('class', []))
    variant = 'service'
    m = re.search(r'pg-hero--([a-z]+)', cls)
    if m:
        variant = m.group(1)
    attrs = {'variant': variant}

    crumbs = []
    nav = hero.find('nav', class_='crumbs')
    if nav:
        for li in nav.find_all('li'):
            a = li.find('a')
            crumbs.append({
                'label': li.get_text(' ', strip=True),
                'url': abs_url(a.get('href', ''), page_path) if a else '',
            })
    if crumbs:
        attrs['crumbs'] = crumbs
        PAGE_CRUMBS[path] = crumbs

    eyebrow = hero.find(class_='pg-hero__eyebrow')
    if eyebrow:
        attrs['eyebrow'] = eyebrow.get_text(' ', strip=True)

    h1 = hero.find('h1')
    attrs['title'] = el_html(h1, page_path) if h1 else ''

    badge = hero.find(class_='pg-hero__badge')
    if badge:
        attrs['badge'] = badge.get_text(' ', strip=True)

    lede = hero.find(class_='pg-hero__lede')
    if lede:
        attrs['lede'] = el_html(lede, page_path)

    actions = hero.find(class_='pg-hero__actions')
    if actions:
        attrs['actions'] = [btn_attrs(a, page_path) for a in actions.find_all('a', class_='btn')]

    bg = hero.find(class_='pg-hero__bg')
    if bg:
        img = bg.find('img')
        if img:
            attrs['imageId'] = 0
            attrs['imageUrl'] = img_ref(img.get('src', ''), page_path)
            attrs['imageAlt'] = img.get('alt', '')

    return blk('wcool/page-hero', attrs)


def convert_split_hero(sec, page_path, path):
    """Solutions-page hero: split-hero with media + body (crumbs/kicker/h1)."""
    cls = ' '.join(sec.get('class', []))
    m = re.search(r'(split-hero--[a-z]+)', cls)
    variant = m.group(1) if m else 'split-hero--residential'
    attrs = {'variant': variant}
    body = sec.find(class_='split-hero__body')
    scope = body if body else sec
    nav = scope.find('nav', class_='crumbs')
    crumbs = []
    if nav:
        for li in nav.find_all('li'):
            a = li.find('a')
            crumbs.append({'label': li.get_text(' ', strip=True),
                           'url': abs_url(a.get('href', ''), page_path) if a else ''})
    if crumbs:
        attrs['crumbs'] = crumbs
        PAGE_CRUMBS[path] = crumbs
    k = scope.find('p', class_='kicker')
    if k:
        attrs['eyebrow'] = k.get_text(' ', strip=True)
    h1 = scope.find('h1')
    attrs['title'] = el_html(h1, page_path) if h1 else ''
    lede = scope.find(class_='pg-hero__lede')
    if lede:
        attrs['lede'] = el_html(lede, page_path)
    img = sec.find(class_='split-hero__media').find('img') if sec.find(class_='split-hero__media') else None
    if img:
        attrs['imageId'] = 0
        attrs['imageUrl'] = img_ref(img.get('src', ''), page_path)
        attrs['imageAlt'] = img.get('alt', '')
    return blk('wcool/page-hero', attrs)


def convert_brandbar(el, page_path, path):
    """Brand hub sub-navigation bar."""
    label = el.find(class_='brandbar__label')
    items = []
    for li in el.find_all('li', recursive=True):
        a = li.find('a')
        if not a:
            continue
        items.append(blk('wcool/chip-item', {
            'label': a.get_text(' ', strip=True),
            'url': abs_url(a.get('href', ''), page_path),
            'current': 'is-current' in li.get('class', []),
        }))
    return blk('wcool/chip-list', {
        'variant': 'brandbar',
        'label': label.get_text(' ', strip=True) if label else 'Brands we service',
    }, items)


def convert_sidebar(aside, page_path, path):
    attrs = {'toc': bool(aside.find('details', class_='side__toc'))}
    card = aside.find('div', class_='side__card')
    if card:
        office = {}
        label = card.find(class_='side__label')
        if label:
            office['label'] = label.get_text(' ', strip=True)
        para = card.find('p')
        if para:
            office['text'] = para.get_text(' ', strip=True)
        btns = []
        for a in card.find_all('a', class_='btn'):
            cls = ' '.join(a.get('class', []))
            variant = 'navy'
            if 'ghost-dark' in cls:
                variant = 'ghost-dark'
            btns.append({'text': a.get_text(' ', strip=True),
                         'url': abs_url(a.get('href', ''), page_path),
                         'variant': variant})
        if btns:
            office['buttons'] = btns
        attrs['office'] = office
    price = aside.find(class_='side__price')
    if price:
        label = price.find(class_='side__label')
        attrs['priceTitle'] = label.get_text(' ', strip=True) if label else 'Rate guide'
        rows = []
        for p in price.find_all('p'):
            rows.append(el_html(p, page_path))
        if rows:
            attrs['priceRows'] = rows
        link = price.find('a', class_='btn')
        if link:
            attrs['priceLink'] = {'text': link.get_text(' ', strip=True),
                                  'url': abs_url(link.get('href', ''), page_path)}
    return blk('wcool/sidebar', attrs)


def convert_layout(div, page_path, path):
    article = div.find('article')
    aside = div.find('aside')
    inner = []
    if article:
        inner.extend(convert_children(article, page_path, path))
    if aside:
        inner.append(convert_sidebar(aside, page_path, path))
    return blk('wcool/layout', {} if aside else {'hasSide': False}, inner)


def convert_related(sec, page_path, path):
    head = sec.find('header')
    kicker = ''
    if head:
        k = head.find('p')
        if k:
            kicker = k.get_text(' ', strip=True)
    cards = []
    for a in sec.select('.related__grid a.rel-card'):
        tag = a.find(class_='rel-card__tag')
        strong = a.find('strong')
        cards.append(blk('wcool/rel-card', {
            'tag': tag.get_text(' ', strip=True) if tag else '',
            'title': strong.get_text(' ', strip=True) if strong else '',
            'url': abs_url(a.get('href', ''), page_path),
        }))
    attrs = {'kicker': kicker} if kicker else {}
    return blk('wcool/related', attrs, cards)


BRAND_DIMS = {}


def convert_brandband(sec, page_path, path):
    title = sec.find(class_='brandband__title')
    imgs = []
    seq = sec.select_one('.brandmq__seq')
    if seq:
        for a in seq.find_all('a', class_='brandmq__item'):
            img = a.find('img')
            if not img:
                continue
            src = img.get('src', '')
            fname = src.split('/')[-1]
            w, h = BRAND_DIMS.get(fname, (0, 0))
            imgs.append({
                'imageId': 0,
                'imageUrl': '@image:' + fname,
                'imageAlt': img.get('alt', ''),
                'link': abs_url(a.get('href', ''), page_path),
                'width': w,
                'height': h,
            })
    attrs = {'images': imgs}
    if title:
        attrs['title'] = title.get_text(' ', strip=True)
    return blk('wcool/brand-marquee', attrs)


# --------------------------------------------------------------------------
# homepage section converters
# --------------------------------------------------------------------------

def conv_home_hero(sec, page_path, path):
    kicker = sec.find(class_='kicker')
    h1 = sec.find('h1')
    sub = sec.find(class_='hero__sub')
    actions = sec.find(class_='hero__actions')
    facts = []
    for li in sec.select('.hero__facts li'):
        strong = li.find('strong')
        span = li.find('span')
        facts.append({'strong': strong.get_text(' ', strip=True) if strong else '',
                      'span': span.get_text(' ', strip=True) if span else ''})
    img = sec.find(class_='hero__media').find('img') if sec.find(class_='hero__media') else None
    return blk('wcool/hero', {
        'kicker': kicker.get_text(' ', strip=True) if kicker else '',
        'title': el_html(h1, page_path) if h1 else '',
        'sub': el_html(sub, page_path) if sub else '',
        'actions': [btn_attrs(a, page_path) for a in actions.find_all('a', class_='btn')] if actions else [],
        'facts': facts,
        'imageId': 0,
        'imageUrl': img_ref(img.get('src', ''), page_path) if img else '',
        'imageAlt': img.get('alt', '') if img else '',
    })


def conv_trust(sec, page_path, path):
    items = []
    for it in sec.select('.trust__item'):
        strong = it.find('strong')
        span = it.find('span')
        icon = 'check'
        svg = it.find('svg')
        if svg is not None:
            d = ' '.join(p.get('d', '') for p in svg.find_all('path'))
            if 'M12 21s7' in d:
                icon = 'map'
            elif 'M6.5 3.5h3' in d:
                icon = 'phone'
            elif 'M12 3.5a8.5' in d:
                icon = 'wa'
            elif 'm4 7 8 6' in d:
                icon = 'mail'
            elif 'm5 13 4 4' in d:
                icon = 'check'
        items.append({'strong': strong.get_text(' ', strip=True) if strong else '',
                      'span': span.get_text(' ', strip=True) if span else '',
                      'icon': icon})
    return blk('wcool/trust-strip', {'items': items})


def head_attrs(sec, page_path, light=False):
    head = sec.find(class_='section__head')
    out = {}
    if not head:
        return out
    k = head.find('p', class_='kicker')
    if k:
        out['kicker'] = k.get_text(' ', strip=True)
    h2 = head.find('h2')
    if h2:
        out['title'] = el_html(h2, page_path)
    intro = head.find(class_='section__intro')
    if intro:
        out['intro'] = el_html(intro, page_path)
    return out


def conv_about(sec, page_path, path):
    img = sec.find(class_='about__visual').find('img') if sec.find(class_='about__visual') else None
    badge = sec.find(class_='about__badge')
    badge_d = None
    if badge:
        label = badge.find(class_='about__badge-label')
        strong = badge.find('strong')
        sub = badge.find(class_='about__badge-sub')
        badge_d = {'label': label.get_text(strip=True) if label else '',
                   'value': strong.get_text(strip=True) if strong else '',
                   'sub': sub.get_text(strip=True) if sub else ''}
    body = sec.find(class_='about__body')
    kicker = body.find(class_='kicker') if body else None
    h2 = body.find('h2') if body else None
    lead = body.find(class_='lead') if body else None
    ps = [p for p in body.find_all('p', class_='p', recursive=False)] if body else []
    points = [li.get_text(' ', strip=True) for li in sec.select('.about__points li')]
    link = sec.find('a', class_='btn')
    attrs = {
        'kicker': kicker.get_text(' ', strip=True) if kicker else '',
        'title': el_html(h2, page_path) if h2 else '',
        'lead': el_html(lead, page_path) if lead else '',
        'body': el_html(ps[0], page_path) if ps else '',
        'points': points,
        'imageId': 0,
        'imageUrl': img_ref(img.get('src', ''), page_path) if img else '',
        'imageAlt': img.get('alt', '') if img else '',
    }
    if badge_d:
        attrs['badge'] = badge_d
    if link:
        attrs['linkText'] = link.get_text(' ', strip=True)
        attrs['linkUrl'] = abs_url(link.get('href', ''), page_path)
    return blk('wcool/about-split', attrs)


def conv_feature_index(sec, page_path, path):
    attrs = head_attrs(sec, page_path, light=True)
    cards = []
    for a in sec.select('.feat a.feat__card'):
        cls = ' '.join(a.get('class', []))
        size = ''
        if 'feat__card--tall' in cls:
            size = 'tall'
        elif 'feat__card--wide' in cls:
            size = 'wide'
        img = a.find('img')
        label = a.find(class_='feat__label')
        card = {
            'label': label.get_text(' ', strip=True) if label else '',
            'url': abs_url(a.get('href', ''), page_path),
            'imageId': 0,
            'imageUrl': img_ref(img.get('src', ''), page_path) if img else '',
            'imageAlt': img.get('alt', '') if img else '',
        }
        if size:
            card['size'] = size
        cards.append(card)
    rows = []
    for i, li in enumerate(sec.select('ol.index > li'), 1):
        a = li.find('a')
        no = li.find(class_='index__no')
        name = li.find(class_='index__name')
        note = li.find(class_='index__note')
        row = {
            'no': no.get_text(strip=True) if no else f'{i:02d}',
            'name': name.get_text(' ', strip=True) if name else '',
            'url': abs_url(a.get('href', ''), page_path) if a else '',
        }
        if note:
            row['note'] = note.get_text(' ', strip=True)
        rows.append(row)
    attrs['cards'] = cards
    attrs['rows'] = rows
    return blk('wcool/feature-index', attrs)


def conv_solutions(sec, page_path, path):
    head = sec.find(class_='solutions__head')
    attrs = {}
    if head:
        k = head.find('p', class_='kicker')
        if k:
            attrs['kicker'] = k.get_text(' ', strip=True)
        h2 = head.find('h2')
        if h2:
            attrs['title'] = el_html(h2, page_path)
    panels = []
    for a in sec.find_all('a', class_='solutions__panel', recursive=False):
        img = a.find('img')
        tag = a.find(class_='solutions__tag')
        strong = a.find(class_='solutions__strong') or a.find('strong')
        copy = a.find(class_='solutions__copy')
        link = a.find(class_='solutions__link')
        panels.append({
            'tag': tag.get_text(' ', strip=True) if tag else '',
            'strong': strong.get_text(' ', strip=True) if strong else '',
            'copy': copy.get_text(' ', strip=True) if copy else '',
            'link': link.get_text(' ', strip=True) if link else '',
            'url': abs_url(a.get('href', ''), page_path),
            'imageId': 0,
            'imageUrl': img_ref(img.get('src', ''), page_path) if img else '',
            'imageAlt': img.get('alt', '') if img else '',
        })
    attrs['panels'] = panels
    props_label = sec.find(class_='solutions__props-label')
    if props_label:
        attrs['propsLabel'] = props_label.get_text(' ', strip=True)
    chips = []
    cw = sec.find('ul', class_='chip-wall')
    if cw:
        for li in cw.find_all('li', recursive=False):
            a = li.find('a')
            chips.append({'label': a.get_text(' ', strip=True) if a else li.get_text(strip=True),
                          'url': abs_url(a.get('href', ''), page_path) if a else ''})
    attrs['props'] = chips
    return blk('wcool/solutions-panels', attrs)


def conv_snapshot(sec, page_path, path):
    attrs = head_attrs(sec, page_path, light=True)
    cells = []
    for li in sec.select('.snapshot__grid > li'):
        label = li.find(class_='snapshot__label')
        fig = li.find(class_='snapshot__fig')
        note = li.find(class_='snapshot__note')
        a = li.find('a')
        cell = {
            'label': label.get_text(' ', strip=True) if label else '',
            'value': el_html(fig, page_path) if fig else '',
        }
        if note:
            cell['note'] = note.get_text(' ', strip=True)
        if a:
            cell['linkText'] = a.get_text(' ', strip=True)
            cell['url'] = abs_url(a.get('href', ''), page_path)
        cells.append(cell)
    attrs['cells'] = cells
    actions = sec.find(class_='snapshot__actions')
    if actions:
        attrs['actions'] = [btn_attrs(a, page_path) for a in actions.find_all('a', class_='btn')]
    return blk('wcool/price-snapshot', attrs)


def conv_value_grid(sec, page_path, path, cls, block, item_block, item_tag):
    """why (value-grid) / process (steps) sections."""
    head = head_attrs(sec, page_path)
    inner = []
    if head.get('kicker'):
        inner.append(core('paragraph', {'className': 'kicker'},
                          f'<p class="kicker"><span class="kicker__line"></span>{htmlesc(head["kicker"])}</p>'))
    if head.get('title'):
        inner.append(blk('wcool/heading', {'level': 2, 'content': head['title'], 'className': 'h2'}))
    items = []
    for i, li in enumerate(sec.select(f'ol.{item_tag} > li'), 1):
        no = li.find(class_=lambda c: c and 'no' in c)
        h3 = li.find('h3')
        p = li.find('p')
        a = {'title': h3.get_text(' ', strip=True) if h3 else '',
             'text': el_html(p, page_path) if p else ''}
        if no:
            a['no'] = no.get_text(strip=True)
        else:
            a['no'] = f'{i:02d}'
        items.append(blk(item_block, a))
    inner.append(blk(block, {}, items))
    return [blk('wcool/section', {'className': cls}, inner)]


def conv_areas(sec, page_path, path):
    img = sec.find(class_='areas__media').find('img') if sec.find(class_='areas__media') else None
    content = sec.find(class_='areas__content')
    attrs = {}
    if img:
        attrs['imageId'] = 0
        attrs['imageUrl'] = img_ref(img.get('src', ''), page_path)
        attrs['imageAlt'] = img.get('alt', '')
    if content:
        div = content.find('div', recursive=False)
        scope = div if div else content
        k = scope.find('p', class_='kicker')
        if k:
            attrs['kicker'] = k.get_text(' ', strip=True)
        h2 = scope.find('h2')
        if h2:
            attrs['title'] = el_html(h2, page_path)
        lead = scope.find(class_='areas__lead')
        if lead:
            attrs['lead'] = el_html(lead, page_path)
        chips = [li.get_text(' ', strip=True) for li in scope.select('.areas__chips li')]
        attrs['chips'] = chips
    return blk('wcool/areas-band', attrs)


def conv_brand_groups(sec, page_path, path):
    attrs = head_attrs(sec, page_path)
    groups = []
    for g in sec.select('.brandsys__group'):
        h3 = g.find('h3')
        items = []
        for li in g.find_all('li', recursive=False):
            a = li.find('a')
            if a:
                items.append({'label': a.get_text(' ', strip=True),
                              'url': abs_url(a.get('href', ''), page_path)})
            else:
                items.append({'label': li.get_text(' ', strip=True)})
        groups.append({'title': h3.get_text(' ', strip=True) if h3 else '', 'items': items})
    attrs['groups'] = groups
    return blk('wcool/brand-groups', attrs)


def conv_home_faq(sec, page_path, path):
    head = sec.find(class_='section__head')
    attrs = {'variant': 'home'}
    if head:
        k = head.find('p', class_='kicker')
        if k:
            attrs['kicker'] = k.get_text(' ', strip=True)
        h2 = head.find('h2')
        if h2:
            attrs['title'] = el_html(h2, page_path)
        intro = head.find(class_='section__intro')
        if intro:
            attrs['intro'] = el_html(intro, page_path)
    items = [convert_faq_item(d, page_path) for d in sec.find_all('details', class_='faq__item')]
    return blk('wcool/faq', attrs, items)


# --------------------------------------------------------------------------
# page drivers
# --------------------------------------------------------------------------

def convert_homepage(soup, path):
    main = soup.find('main')
    out = []
    for child in main.find_all(recursive=False):
        if child.name == 'section' and 'talk' in child.get('class', []):
            continue
        cls = ' '.join(child.get('class', []))
        if child.name == 'section' and child.get('id') == 'contact':
            continue
        if 'hero' in cls.split():
            out.append(conv_home_hero(child, path, path))
        elif 'trust' in cls.split():
            out.append(conv_trust(child, path, path))
        elif 'brandband' in cls.split():
            out.append(convert_brandband(child, path, path))
        elif 'about' in cls.split():
            out.append(conv_about(child, path, path))
        elif 'services' in cls.split():
            out.append(conv_feature_index(child, path, path))
        elif 'solutions' in cls.split():
            out.append(conv_solutions(child, path, path))
        elif 'snapshot' in cls.split():
            out.append(conv_snapshot(child, path, path))
        elif 'why' in cls.split():
            out.extend(conv_value_grid(child, path, path, 'why section', 'wcool/value-grid', 'wcool/value-item', 'why__grid'))
        elif 'process' in cls.split():
            out.extend(conv_value_grid(child, path, path, 'process section section--tint', 'wcool/steps', 'wcool/step', 'steps'))
        elif 'brandsys' in cls.split():
            out.append(conv_brand_groups(child, path, path))
        elif 'areas' in cls.split():
            out.append(conv_areas(child, path, path))
        elif 'faq' in cls.split():
            out.append(conv_home_faq(child, path, path))
        else:
            unknown('home-section', cls, path)
    return out


def convert_interior(soup, path):
    main = soup.find('main')
    pg = main.find(class_=lambda c: c and c.startswith('pg '))
    if not pg:
        pg = main.find('div', class_=re.compile(r'\bpg\b'))
    if not pg:
        unknown('no-pg', '', path)
        return []
    out = []
    for child in pg.find_all(recursive=False):
        cls = ' '.join(child.get('class', []))
        if 'pg-hero' in cls:
            out.append(convert_page_hero(child, path, path))
        elif 'pg__layout' in cls:
            out.append(convert_layout(child, path, path))
        elif 'pg__wide' in cls:
            inner = convert_children(child, path, path)
            out.append(blk('wcool/section', {'className': 'container pg__wide'}, inner))
        elif 'related' in cls.split():
            out.append(convert_related(child, path, path))
        elif 'brandband' in cls.split():
            out.append(convert_brandband(child, path, path))
        elif 'area-wall' in cls.split():
            out.extend(convert_node(child, path, path))
        else:
            # unknown direct child of .pg
            out.extend(convert_node(child, path, path))
    return out


def load_keywords():
    kw = {}
    if not CSV_PATH.exists():
        return kw
    rows = list(csv.reader(open(CSV_PATH, encoding='utf-8')))
    hdr = rows[8]
    for r in rows[9:]:
        if not r or not r[0].strip():
            continue
        d = dict(zip(hdr, r))
        kw[d.get('Target_URL', '')] = d.get('Primary_Keyword', '')
    return kw


def php_str(s):
    return "'" + str(s).replace('\\', '\\\\').replace("'", "\\'") + "'"


def write_page_data(manifest):
    """Emit inc/page-data.php — per-path SEO + template data."""
    lines = [
        '<?php',
        '/**',
        ' * Page data generated by tools/convert.py from the static site.',
        ' * Keys: seo_title, meta, h1, noindex, schema_types, primary_keyword, pg_class, og_image.',
        ' *',
        ' * @package wcool_aircon',
        ' */',
        '',
        'if ( ! defined( \'ABSPATH\' ) ) {',
        '\texit;',
        '}',
        '',
        '/**',
        ' * All page data, keyed by path (\'/\' = front page).',
        ' *',
        ' * @return array<string,array>',
        ' */',
        'function wcool_page_data() {',
        '\tstatic $data = null;',
        '\tif ( null === $data ) {',
        '\t\t$data = array(',
    ]
    for path in sorted(manifest.keys()):
        d = manifest[path]
        lines.append(f'\t\t\t{php_str(path)} => array(')
        lines.append(f"\t\t\t\t'seo_title' => {php_str(d['seo_title'])},")
        lines.append(f"\t\t\t\t'meta' => {php_str(d['meta'])},")
        lines.append(f"\t\t\t\t'h1' => {php_str(d['h1'])},")
        lines.append(f"\t\t\t\t'noindex' => " + ('true' if d['noindex'] else 'false') + ',')
        types = ','.join(php_str(x) for x in d['schema_types'])
        lines.append(f"\t\t\t\t'schema_types' => array({types}),")
        lines.append(f"\t\t\t\t'primary_keyword' => {php_str(d['primary_keyword'])},")
        lines.append(f"\t\t\t\t'pg_class' => {php_str(d['pg_class'])},")
        og = d['og_image'].replace(DOMAIN, '') if d['og_image'] else ''
        lines.append(f"\t\t\t\t'og_image' => {php_str(og)},")
        if d.get('service_type'):
            lines.append(f"\t\t\t\t'service_type' => {php_str(d['service_type'])},")
        if d.get('crumbs'):
            inner = ', '.join(
                "array('label' => " + php_str(c['label']) + ", 'url' => " + php_str(c['url']) + ")"
                for c in d['crumbs'])
            lines.append(f"\t\t\t\t'crumbs' => array({inner}),")
        lines.append('\t\t\t),')
    lines += [
        '\t\t);',
        '\t\t$data = apply_filters( \'wcool_page_data\', $data );',
        '\t}',
        '\treturn $data;',
        '}',
        '',
        '/**',
        ' * Data for a path, or null.',
        ' *',
        ' * @param string $path Path like \'/about-us/\'.',
        ' * @return array|null',
        ' */',
        'function wcool_page_data_for( $path ) {',
        '\t$all = wcool_page_data();',
        '\treturn isset( $all[ $path ] ) ? $all[ $path ] : null;',
        '}',
        '',
        '/**',
        ' * Data for the current request (singular pages), else null.',
        ' *',
        ' * @return array|null',
        ' */',
        'function wcool_page_data_current() {',
        '\tif ( is_front_page() ) {',
        '\t\treturn wcool_page_data_for( \'/\' );',
        '\t}',
        '\tif ( is_singular() ) {',
        '\t\t$post = get_queried_object();',
        '\t\tif ( $post instanceof WP_Post ) {',
        '\t\t\treturn wcool_page_data_for( \'/\' . $post->post_name . \'/\' );',
        '\t\t}',
        '\t}',
        '\treturn null;',
        '}',
        '',
        '/**',
        ' * Wrapper class for page.php (\'pg pg--service\' etc.).',
        ' *',
        ' * @return string',
        ' */',
        'function wcool_pg_class() {',
        '\t$pd = wcool_page_data_current();',
        '\treturn ( $pd && ! empty( $pd[\'pg_class\'] ) ) ? $pd[\'pg_class\'] : \'pg pg--info\';',
        '}',
        '',
    ]
    out = '\n'.join(lines)
    (THEME / 'inc' / 'page-data.php').write_text(out, encoding='utf-8')
    print(f"WROTE inc/page-data.php ({len(manifest)} paths)")


def find_service_type(soup):
    for s in soup.find_all('script', type='application/ld+json'):
        try:
            d = json.loads(s.string or '{}')
        except Exception:
            continue
        if isinstance(d, dict) and d.get('@type') == 'Service':
            return d.get('serviceType', '')
    return ''


def main():
    files = sorted(p for p in REPO.rglob('index.html')
                   if '.git' not in p.parts and 'node_modules' not in p.parts
                   and 'image-search' not in p.parts and 'wordpress-theme' not in p.parts)
    keywords = load_keywords()

    # brand image dimensions
    for p in (REPO / 'assets' / 'logo' / 'brands').glob('*.png'):
        BRAND_DIMS[p.name] = png_size(p)

    CONTENT.mkdir(parents=True, exist_ok=True)
    manifest = {}

    for f in files:
        rel = f.relative_to(REPO)
        if str(rel) == 'index.html':
            path = '/'
            slug = 'home'
        else:
            path = '/' + str(rel.parent).replace('\\', '/') + '/'
            slug = rel.parent.name

        text = f.read_text(encoding='utf-8')
        soup = BeautifulSoup(text, 'lxml')

        # ---- SEO / template data ----
        title = soup.find('title')
        desc = soup.find('meta', attrs={'name': 'description'})
        robots = soup.find('meta', attrs={'name': 'robots'})
        og_image = soup.find('meta', attrs={'property': 'og:image'})
        h1 = soup.find('h1')
        pg_div = soup.find('div', class_=re.compile(r'\bpg\b'))
        pg_class = ' '.join(pg_div.get('class', [])) if pg_div else ''
        schema_types = []
        for s in soup.find_all('script', type='application/ld+json'):
            try:
                d = json.loads(s.string or '{}')
                tt = d.get('@type', '')
                if isinstance(tt, list):
                    schema_types.extend(tt)
                elif tt:
                    schema_types.append(tt)
            except Exception:
                pass

        manifest[path] = {
            'seo_title': title.get_text() if title else '',
            'meta': desc['content'] if desc else '',
            'h1': h1.get_text(' ', strip=True) if h1 else '',
            'noindex': bool(robots and 'noindex' in robots.get('content', '')),
            'og_image': og_image['content'] if og_image else '',
            'schema_types': sorted(set(schema_types)),
            'primary_keyword': keywords.get(path, ''),
            'pg_class': pg_class,
        }

        # ---- content ----
        if path == '/':
            blocks = convert_homepage(soup, path)
        else:
            blocks = convert_interior(soup, path)

        manifest[path]['crumbs'] = PAGE_CRUMBS.get(path, [])
        manifest[path]['service_type'] = find_service_type(soup)

        out = '\n\n'.join(blocks) + '\n'
        (CONTENT / f'{slug}.html').write_text(out, encoding='utf-8')
        report['pages'] += 1
        report['blocks'] += out.count('<!-- wp:')

    (CONTENT / 'manifest.json').write_text(
        json.dumps(manifest, ensure_ascii=False, indent=1), encoding='utf-8')

    write_page_data(manifest)

    print(f"pages: {report['pages']}, block markers: {report['blocks']}")
    print(f"unknown structures: {len(report['unknown'])}")
    for u in report['unknown'][:60]:
        print('  ?', u)


if __name__ == '__main__':
    main()
