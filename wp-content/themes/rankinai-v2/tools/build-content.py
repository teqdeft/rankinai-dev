#!/usr/bin/env python3
"""Build the theme's bundled copy from the step 3 copy files.

Usage:
    python3 -I tools/build-content.py /path/to/dev-build-bundle-2026-12-17

Reads copy/step3/*.md, schema/*.jsonld, schema/faq-schema/step3/*.jsonld and
llms/llms.txt from the bundle and writes:

    content/pages.json    every page's settings and sections (ACF shape)
    content/options.json  shared chrome: CTAs, header, booking_block, footer
    content/schema/*      the JSON-LD drafts, unchanged
    content/llms.txt      the llms.txt draft, unchanged

Visible text is copied word for word. Slot labels, word counts, italic notes
and "-> /target/" annotations are never copied into the text. U+2060, U+200B,
U+FEFF and U+00A0 are stripped. The script fails loudly if a slot it expects is
missing, so a changed copy file cannot silently drop text.

This file is a build tool only; the theme never runs it.
"""
import html
import json
import os
import re
import shutil
import sys

INVISIBLE = dict.fromkeys(map(ord, "\u2060\u200b\ufeff"), None)
CALENDLY = "{calendly}"  # resolved to the Calendly URL from Options at render time


def clean(s):
    s = s.translate(INVISIBLE).replace("\u00a0", " ")
    return s.strip()


SLOT = re.compile(r"^- \*\*(?P<label>.+?)\*\*(?P<rest>.*)$")
TARGET = re.compile(r"^(?P<text>.*?) → (?P<url>(?:[/#][^\s]*|https?://\S+))$")


def parse_slot(line):
    m = SLOT.match(line)
    if not m:
        return None
    label, rest = m.group("label"), m.group("rest")
    if "): " in rest:
        content = rest.split("): ", 1)[1]
    elif rest.startswith(": "):
        content = rest[2:]
    elif label.endswith(":"):
        content = rest.strip()
        label = label[:-1]
    else:
        content = rest.strip()
    content = clean(content)
    target = None
    lt = re.search(r"→ (\S+?)\)?$", label) or re.search(r"→ (\S+)", label)
    if lt:
        target = lt.group(1)
        if target == "Calendly":
            target = CALENDLY
    m2 = TARGET.match(content)
    if m2 and " · " not in m2.group("text"):
        content, target = clean(m2.group("text")), m2.group("url")
    return {"label": clean(label), "text": content, "url": target}


def parse_file(path):
    """Return (meta, sections). Each section: {title, layout, items, table, raw}."""
    meta, sections, cur = {}, [], None
    with open(path, encoding="utf-8") as fh:
        lines = [l.rstrip("\n") for l in fh]
    for line in lines:
        if line.startswith("## "):
            title = line[3:].strip()
            lm = re.search(r"ACF `([^`]+)`", title)
            cur = {"title": title, "layout": lm.group(1) if lm else None, "items": [], "table": [], "raw": []}
            sections.append(cur)
            continue
        if cur is None:
            s = parse_slot(line)
            if s:
                meta[s["label"]] = s["text"]
            continue
        cur["raw"].append(line)
        if line.startswith("|"):
            cells = [clean(c) for c in line.strip().strip("|").split("|")]
            if not all(re.fullmatch(r"-+", c) for c in cells):
                cur["table"].append(cells)
            continue
        s = parse_slot(line)
        if s:
            cur["items"].append(s)
    return meta, sections


def section(sections, layout=None, title_start=None):
    for s in sections:
        if layout and s["layout"] == layout and (title_start is None or s["title"].startswith(title_start)):
            return s
        if layout is None and title_start and s["title"].startswith(title_start):
            return s
    raise SystemExit(f"missing section layout={layout} title={title_start}")


def sections_of(sections, layout):
    return [s for s in sections if s["layout"] == layout]


def lab(item, *prefixes):
    return any(item["label"].startswith(p) for p in prefixes)


def expect(cond, msg):
    if not cond:
        raise SystemExit("copy check failed: " + msg)


# ---------------------------------------------------------------- blocks

def hero(sec, **extra):
    b = {"acf_fc_layout": "hero", "anchor_id": "", "variant": "page", "eyebrow": "", "heading": "", "lead": "",
         "body": "", "primary_cta": False, "secondary_cta": False, "ticks": [], "visual": "none",
         "visual_title": "", "visual_items": [], "bullets_intro": "", "bullets": [], "text_link_label": "",
         "text_link_url": "", "pills": [], "receipt": "", "receipt_copy": "", "list_intro": "", "steps": [],
         "outro": "", "links": []}
    b.update(extra)
    for it in sec["items"]:
        t = it["text"]
        if lab(it, "eyebrow"):
            b["eyebrow"] = t
        elif it["label"] == "H1":
            b["heading"] = t
        elif lab(it, "entity sentence", "answer-first"):
            b["body"] = t
        elif lab(it, "1-line lead"):
            b["lead"] = t
        elif lab(it, "primary button"):
            expect(t == "Book a call", "primary button label " + t)
            b["primary_cta"] = True
        elif lab(it, "secondary button"):
            expect(t == "Request a visibility audit", "secondary button label " + t)
            b["secondary_cta"] = True
        elif lab(it, "assurance tick"):
            b["ticks"].append({"text": t})
        elif lab(it, "Last updated"):
            expect(t == "Last updated: [Last updated date]", "last updated slot " + t)
        elif lab(it, "decorative card labels"):
            b["visual"] = "journey"
            b["visual_items"] = [{"text": x.strip()} for x in t.split(" → ")]
        elif lab(it, "decorative checklist"):
            parts = [x.strip() for x in t.split(" · ")]
            b["visual"] = "checklist"
            b["visual_title"] = parts[0]
            b["visual_items"] = [{"text": x} for x in parts[1:]]
        elif lab(it, "bullets intro"):
            b["bullets_intro"] = t
        elif lab(it, "list item"):
            b["bullets"].append({"text": t})
        elif lab(it, "text link → Calendly"):
            b["text_link_label"], b["text_link_url"] = t, CALENDLY
        elif lab(it, "jump pill"):
            b["pills"].append({"label": t, "anchor": it["url"].lstrip("#")})
        elif lab(it, "receipt line"):
            first, second = t.split(". A copy", 1)
            b["receipt"] = first + "."
            b["receipt_copy"] = "A copy" + second
        elif lab(it, "list intro"):
            b["list_intro"] = t
        elif lab(it, "next step"):
            b["steps"].append({"text": t})
        elif it["label"] == "<p>":
            b["outro"] = t
        elif lab(it, "text link"):
            b["links"].append({"label": t, "url": it["url"]})
        else:
            raise SystemExit(f"hero: unknown slot {it['label']!r}")
    return b


def cards_block(sec, layout, **extra):
    """problem_router, services_grid, deliverables, process_timeline, trust_path."""
    b = {"acf_fc_layout": layout, "anchor_id": "", "heading": "", "intro": ""}
    key = "steps" if layout in ("process_timeline", "trust_path") else "cards"
    b[key] = []
    if layout in ("problem_router",):
        b.update({"unsure_text": "", "unsure_link_label": "", "unsure_link_url": ""})
    if layout in ("deliverables",):
        b.update({"style": "numbered", "columns": "3", "inline_cta": False, "inline_cta_text": "",
                  "inline_cta_link_label": ""})
    if layout in ("process_timeline",):
        b.update({"style": "grid", "link_label": "", "link_url": ""})
    b.update(extra)
    card = None
    for it in sec["items"]:
        t = it["text"]
        if it["label"] == "H2":
            b["heading"] = t
        elif it["label"] in ("<p>", "Teqdeft paragraph") or lab(it, "answer-first <p> under H2"):
            expect(card is None, f"{layout}: intro after cards")
            b["intro"] = t
        elif it["label"] == "H3":
            card = {"title": t, "body": ""}
            if layout == "services_grid":
                card.update({"items": [], "link_label": "", "link_url": ""})
            if layout == "problem_router":
                card.update({"link_label": "", "link_url": ""})
            b[key].append(card)
        elif lab(it, "card body"):
            card["body"] = t
        elif lab(it, "list item"):
            card["items"].append({"text": t})
        elif lab(it, '"unsure" row'):
            q, rest = t.split("? ", 1)
            b["unsure_text"], b["unsure_link_label"], b["unsure_link_url"] = q + "?", rest, it["url"]
        elif lab(it, "inline CTA strip text"):
            b["inline_cta"], b["inline_cta_text"] = True, t
        elif lab(it, "button"):
            expect(t == "Book a call", "inline button " + t)
        elif lab(it, "text link"):
            if layout == "deliverables":
                expect(it["url"] == "/visibility-audit/", "inline cta link target")
                b["inline_cta_link_label"] = t
            elif layout == "process_timeline":
                b["link_label"], b["link_url"] = t, it["url"]
            else:
                card["link_label"], card["link_url"] = t, it["url"]
        else:
            raise SystemExit(f"{layout}: unknown slot {it['label']!r}")
    return b


def comparison(sec):
    b = {"acf_fc_layout": "options_comparison", "anchor_id": "", "heading": "", "intro": "", "columns": [], "rows": []}
    for it in sec["items"]:
        if it["label"] == "H2":
            b["heading"] = it["text"]
        elif lab(it, "answer-first"):
            b["intro"] = it["text"]
        else:
            raise SystemExit(f"comparison: unknown slot {it['label']!r}")
    head, *rows = sec["table"]
    expect(len(head) == 4 and len(rows) == 6, "comparison table shape")
    b["columns"] = [{"label": h} for h in head]
    b["rows"] = [{"criterion": r[0], "diy": r[1], "general": r[2], "rankinai": r[3]} for r in rows]
    return b


def faq(sec, schema, **extra):
    b = {"acf_fc_layout": "faq", "anchor_id": "", "heading": "", "faq_schema": schema, "first_open": True,
         "items": [], "cta_every_n": 0, "cta_text": "", "link_label": "", "link_url": "",
         "related_label": "", "related": []}
    b.update(extra)
    q = None
    for it in sec["items"]:
        t = it["text"]
        if it["label"] == "H2":
            b["heading"] = t
        elif lab(it, "<summary> Q"):
            q = {"question": t, "answer": "", "skip_in_schema": False}
            b["items"].append(q)
        elif it["label"] == "answer":
            q["answer"] = t
        elif lab(it, '"Related" row'):
            prefix, rest = t.split(": ", 1)
            b["related_label"] = prefix + ":"
            for part in rest.split(" · "):
                text, url = part.rsplit(" → ", 1)
                b["related"].append({"label": text.strip(), "url": url.strip()})
        elif lab(it, "inline strip text"):
            b["cta_text"] = t
        elif lab(it, "button"):
            expect(t == "Book a call", "faq strip button")
        elif lab(it, "text link"):
            b["link_label"], b["link_url"] = t, it["url"]
        else:
            raise SystemExit(f"faq: unknown slot {it['label']!r}")
    return b


def booking_block():
    return {"acf_fc_layout": "booking_block", "anchor_id": "", "title": "", "body": ""}


def audit_form(sec):
    labels = [it for it in sec["items"]]
    get = lambda pfx, n=0: [it["text"] for it in labels if it["label"].startswith(pfx)][n]
    note = get("one line under Submit")
    note_text, note_link = note.split(" · ")
    return {"acf_fc_layout": "audit_form", "anchor_id": "audit-form",
            "url_label": get("field label (required)", 0), "url_placeholder": get("placeholder text", 0),
            "email_label": get("field label (required)", 1), "email_placeholder": get("placeholder text", 1),
            "details_summary": get("<details> summary"),
            "name_label": get("field label (optional)", 0), "question_label": get("field label (optional)", 1),
            "submit_label": get("submit button"), "note_text": note_text, "note_link_label": note_link,
            "error_url": get("error: URL missing"), "error_email": get("error: email invalid")}


def contact_details(sec):
    d = {"acf_fc_layout": "contact_details", "anchor_id": "contact-form"}
    req = []
    for it in sec["items"]:
        t, l = it["text"], it["label"]
        if l.startswith("details card title"):
            d["details_title"] = t
        elif l == "address":
            d["address"] = t
        elif l.startswith("email"):
            d["email"] = t
        elif l.startswith("phone"):
            d["phone"] = t
            d["phone_href"] = re.search(r"\((tel:[^)]+)\)", l).group(1)
        elif l.startswith("→ https://"):
            d["linkedin_label"], d["linkedin_url"] = t, it["url"]
        elif l.startswith("Teqdeft line"):
            d["teqdeft_line"] = t
        elif l.startswith("primary button"):
            expect(t == "Book a call", "contact button")
        elif l.startswith("form title"):
            d["form_title"] = t
        elif l.startswith("field label"):
            req.append(t)
        elif l.startswith("message placeholder"):
            d["message_placeholder"] = t
        elif l.startswith("submit button"):
            d["submit_label"] = t
        elif l.startswith("one-line link under submit"):
            t = re.sub(r'\s*\("Privacy" links to.*\)$', "", t)
            d["note_text"], d["note_link_label"] = t.split(" · ")
        elif l.startswith("on-submit confirmation"):
            d["confirmation"] = t
        else:
            raise SystemExit(f"contact_details: unknown slot {l!r}")
    d["name_label"], d["email_label"], d["website_label"], d["message_label"] = req
    return d


def founder(sec):
    b = {"acf_fc_layout": "founder", "anchor_id": "", "heading": "", "bio": "", "headshot_alt": "", "facts": []}
    for it in sec["items"]:
        t, l = it["text"], it["label"]
        if l == "H2":
            b["heading"] = t
        elif l.startswith("bio"):
            b["bio"] = t
        elif l.startswith("headshot image"):
            b["headshot_alt"] = t
        elif l.startswith("facts row"):
            k, v = t.split(": ", 1)
            url = it["url"] or ""
            if "(tel:" in l:
                url = "tel:" + re.sub(r"[^\d+]", "", v)
            if "(mailto:" in l:
                url = "mailto:" + v
            b["facts"].append({"label": k, "value": v, "url": url})
        else:
            raise SystemExit(f"founder: unknown slot {l!r}")
    return b


def legal_body(sec):
    out, toc_label, para, in_list = [], "", [], False
    for line in sec["raw"]:
        if line.startswith("- **TOC label**"):
            toc_label = parse_slot(line)["text"]
            continue
        if line.startswith("### H2: "):
            if in_list:
                out.append("</ul>")
                in_list = False
            out.append("<h2>" + html.escape(clean(line[8:]), quote=False) + "</h2>")
        elif line.startswith("- "):
            if not in_list:
                out.append("<ul>")
                in_list = True
            item = html.escape(clean(line[2:]), quote=False)
            item = re.sub(r"^\*\*(.+?)\*\*", r"<strong>\1</strong>", item)
            out.append("<li>" + item + "</li>")
        elif line.strip():
            if in_list:
                out.append("</ul>")
                in_list = False
            out.append("<p>" + html.escape(clean(line), quote=False) + "</p>")
    if in_list:
        out.append("</ul>")
    expect("**" not in "".join(out), "legal markdown left in output")
    return {"acf_fc_layout": "rich_text", "anchor_id": "", "toc": True, "toc_label": toc_label,
            "content": "\n".join(out)}


# ---------------------------------------------------------------- pages

def settings(meta, crumb_sec, schema_type, last_updated="none", noindex=False, breadcrumb=True,
             prefooter=True, title=""):
    crumb = ""
    if crumb_sec is not None:
        for it in crumb_sec["items"]:
            crumb = it["text"]
        if not crumb:
            for line in crumb_sec["raw"]:
                if line.startswith("- Home › "):
                    crumb = clean(line[2:])
        expect(crumb.startswith("Home › "), "breadcrumb label " + crumb)
        crumb = crumb[len("Home › "):]
    return {"meta_title": meta["Meta title"], "meta_description": meta["Meta description"], "og_title": "",
            "og_description": "", "og_image": "", "noindex": noindex, "breadcrumb_label": crumb,
            "show_breadcrumb": breadcrumb, "show_prefooter": prefooter, "schema_type": schema_type,
            "last_updated": "", "last_updated_position": last_updated}


def build(bundle):
    cdir = os.path.join(bundle, "copy", "step3")
    P = lambda name: parse_file(os.path.join(cdir, name + ".md"))
    pages = []

    # Home
    meta, S = P("home")
    pages.append({"slug": "", "path": "/", "title": "Home", "parent": "", "settings": settings(meta, None, "home", breadcrumb=False), "sections": [
        hero(section(S, "hero"), variant="split"),
        cards_block(section(S, "problem_router"), "problem_router"),
        cards_block(section(S, "services_grid"), "services_grid"),
        cards_block(section(S, "deliverables"), "deliverables"),
        cards_block(section(S, "process_timeline"), "process_timeline", style="accordion"),
        cards_block(section(S, "trust_path"), "trust_path"),
        faq(section(S, "faq"), True),
        booking_block()]})

    # Service pages
    for slug, title in (("ai-visibility", "AI Visibility"), ("website-conversion", "Website Conversion")):
        meta, S = P(slug)
        pages.append({"slug": slug, "path": f"/{slug}/", "title": title, "parent": "",
                      "settings": settings(meta, section(S, "breadcrumb"), "service", last_updated="hero"), "sections": [
            hero(section(S, "hero"), variant="split"),
            cards_block(section(S, "problem_router"), "problem_router"),
            cards_block(section(S, "deliverables"), "deliverables"),
            comparison(section(S, "options_comparison")),
            cards_block(section(S, "process_timeline"), "process_timeline", style="grid"),
            faq(section(S, "faq"), True),
            booking_block()]})

    # Visibility audit
    meta, S = P("visibility-audit")
    pages.append({"slug": "visibility-audit", "path": "/visibility-audit/", "title": "Visibility Audit", "parent": "",
                  "settings": settings(meta, section(S, "breadcrumb"), "webpage"), "sections": [
        hero(section(S, "hero"), variant="audit"),
        audit_form(section(S, "audit_form")),
        cards_block(section(S, "deliverables"), "deliverables", columns="4"),
        cards_block(section(S, "process_timeline"), "process_timeline", style="cards"),
        faq(section(S, "faq"), True),
        booking_block()]})

    # Booked
    meta, S = P("visibility-audit-booked")
    pages.append({"slug": "booked", "path": "/visibility-audit/booked/", "title": "Audit Request Received",
                  "parent": "visibility-audit",
                  "settings": settings(meta, None, "webpage", noindex=True, breadcrumb=False, prefooter=False),
                  "sections": [hero(section(S, "hero"), variant="centred")]})

    # How we work
    meta, S = P("how-we-work")
    scoped = section(S, None, "How engagements are scoped")
    pages.append({"slug": "how-we-work", "path": "/how-we-work/", "title": "How we work", "parent": "",
                  "settings": settings(meta, section(S, "breadcrumb"), "webpage", last_updated="hero"), "sections": [
        hero(section(S, "hero"), variant="page"),
        cards_block(section(S, "process_timeline"), "process_timeline", style="rows"),
        cards_block(section(S, "deliverables"), "deliverables"),
        cards_block(scoped, "deliverables", anchor_id="scoped", style="rule"),
        cards_block(section(S, "trust_path"), "trust_path"),
        faq(section(S, "faq"), False),
        booking_block()]})

    # About
    meta, S = P("about")
    pages.append({"slug": "about", "path": "/about/", "title": "About", "parent": "",
                  "settings": settings(meta, section(S, "breadcrumb"), "about"), "sections": [
        hero(section(S, "hero"), variant="page"),
        founder(section(S, None, "Founder + entity facts")),
        cards_block(section(S, "trust_path"), "trust_path"),
        cards_block(section(S, "services_grid"), "services_grid"),
        cards_block(section(S, "deliverables"), "deliverables", columns="4"),
        booking_block()]})

    # Questions
    meta, S = P("questions")
    groups = sections_of(S, "faq (cta_every_n: 5)")
    expect(len(groups) == 3, "questions groups")
    ids = ["ai-visibility", "website-conversion", "working-together"]
    for g, i in zip(groups, ids):
        expect(f'<h2 id="{i}">' in g["title"], "group id " + i)
    pages.append({"slug": "questions", "path": "/questions/", "title": "Questions", "parent": "",
                  "settings": settings(meta, section(S, "breadcrumb"), "webpage", last_updated="hero"), "sections": [
        hero(section(S, "hero"), variant="page")] + [
        faq(g, True, anchor_id=i, cta_every_n=5) for g, i in zip(groups, ids)] + [booking_block()]})

    # Contact
    meta, S = P("contact")
    pages.append({"slug": "contact", "path": "/contact/", "title": "Contact", "parent": "",
                  "settings": settings(meta, section(S, "breadcrumb"), "contact"), "sections": [
        hero(section(S, "hero"), variant="page"),
        contact_details(section(S, "contact_details")),
        faq(section(S, "faq"), False),
        booking_block()]})

    # Legal
    for slug, title in (("privacy", "Privacy"), ("terms", "Terms")):
        meta, S = P(slug)
        h = section(S, "hero")
        b = hero(h, variant="page")
        pages.append({"slug": slug, "path": f"/{slug}/", "title": title, "parent": "",
                      "settings": settings(meta, section(S, "breadcrumb"), "webpage", last_updated="bottom",
                                           prefooter=False),
                      "sections": [b, legal_body(section(S, "rich_text"))]})
        # "Last updated" slot at the bottom of the legal pages
        lu = section(S, None, "Last updated")
        expect(any(l.strip() == "- Last updated: [Last updated date]" for l in lu["raw"]), "legal last updated")

    return pages


def chrome(bundle):
    meta, S = parse_file(os.path.join(bundle, "copy", "step3", "chrome.md"))
    raw = lambda title: section(S, None, title)["raw"]
    hdr = section(S, None, "Header")["items"]
    o = {"cta_primary_label": "Book a call", "cta_secondary_label": "Request a visibility audit",
         "calendly_url": "https://calendly.com/kulwant-saini/rankinai", "audit_url": "/visibility-audit/"}
    for it in hdr:
        if it["label"] == "Skip link":
            o["skip_link"] = it["text"]
        elif it["label"] == "Logo":
            o["logo_alt"] = re.search(r"`([^`]+)`", it["text"]).group(1)
        elif it["label"] == "Nav links":
            o["nav"] = []
            for part in it["text"].split(" · "):
                part = part.replace("(desktop, in order): ", "")
                text, url = part.rsplit(" → ", 1)
                o["nav"].append({"label": text.strip(), "url": url.strip()})
        elif it["label"] == "Primary button":
            expect(it["text"].startswith("(right): Book a call") or it["text"] == "Book a call", "header button")
    for it in section(S, None, "Mobile bar")["items"]:
        if it["label"] == "Menu toggle aria-label":
            o["menu_open_label"], o["menu_close_label"] = [x.strip().strip('"') for x in it["text"].split(" / ")]
    for it in section(S, None, "Mobile drawer")["items"]:
        if it["label"] == "Pinned outline button":
            expect(it["text"] == "Request a visibility audit", "drawer button")
    for it in section(S, "booking_block")["items"]:
        if it["label"].startswith("Title"):
            o["booking_title"] = it["text"]
        elif it["label"].startswith("Body"):
            o["booking_body"] = it["text"]
    f = raw("Footer")
    body = [l for l in f if l.startswith("- ")]
    o["footer_brand_line"] = re.sub(r"^- Line \(locked\): ", "", body[1])
    o["address"] = body[2][2:]
    em = re.match(r"- (\S+) \(mailto:\) · (.+?) \((tel:[^)]+)\)", body[3])
    o["email"], o["phone"], o["phone_href"] = em.group(1), em.group(2), em.group(3)
    li = re.match(r"- (\S+) → (\S+) \(link text \"([^\"]+)\", aria-label \"([^\"]+)\"\)", body[4])
    o["linkedin_url"], o["linkedin_label"], o["linkedin_aria"] = li.group(2), li.group(3), li.group(4)
    cols = {}
    for l in f:
        m = re.match(r"^\*\*(Services|Company|Legal)\*\*: (.+)$", l)
        if m:
            cols[m.group(1)] = [x.strip() for x in m.group(2).split(" · ")]
    o["footer_columns"] = cols
    bl = [l for l in f if l.startswith("- **Bottom line**")][0]
    o["copyright"] = bl.split(": ", 1)[1]
    expect(o["copyright"] == "© {current year} RankinAI. All rights reserved.", "copyright line")
    return o


def main():
    bundle = os.path.abspath(sys.argv[1])
    theme = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    out = os.path.join(theme, "content")
    pages = build(bundle)
    opts = chrome(bundle)
    with open(os.path.join(out, "pages.json"), "w", encoding="utf-8") as fh:
        json.dump(pages, fh, ensure_ascii=False, indent=1)
        fh.write("\n")
    with open(os.path.join(out, "options.json"), "w", encoding="utf-8") as fh:
        json.dump(opts, fh, ensure_ascii=False, indent=1)
        fh.write("\n")
    sdir = os.path.join(out, "schema")
    os.makedirs(sdir, exist_ok=True)
    for name in ("organization-schema.jsonld", "about-person-schema.jsonld"):
        shutil.copyfile(os.path.join(bundle, "schema", name), os.path.join(sdir, name))
    for name in sorted(os.listdir(os.path.join(bundle, "schema", "faq-schema", "step3"))):
        if name.endswith(".jsonld"):
            shutil.copyfile(os.path.join(bundle, "schema", "faq-schema", "step3", name), os.path.join(sdir, name))
    shutil.copyfile(os.path.join(bundle, "llms", "llms.txt"), os.path.join(out, "llms.txt"))
    print(f"{len(pages)} pages, {sum(len(p['sections']) for p in pages)} sections")


if __name__ == "__main__":
    main()
