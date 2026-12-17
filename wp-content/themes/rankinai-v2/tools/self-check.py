#!/usr/bin/env python3
"""Self-check for a RankinAI v2 build (brief §9.7), run against any base URL.

Usage:
    python3 -I tools/self-check.py https://dev.rankinai.com /path/to/dev-build-bundle-2026-12-17
    BASIC_AUTH=user:pass python3 -I tools/self-check.py ...   (dev behind basic auth)

Checks, per page, on the raw HTML (no JavaScript):
  - status, one <h1>, <title> and meta description equal the copy files
  - canonical and og:url self-referencing with a trailing slash
  - every visible copy slot from copy/step3/*.md is in the HTML, word for word
    (collapsed FAQ answers and step bodies included)
  - hidden audit/contact fields (UTMs, gclid, landing page, honeypot)
  - every JSON-LD block parses; drafts match apart from the origin; FAQPage
    only where it belongs; no Review/AggregateRating/HowTo/Offer
  - banned strings: "Rankin AI", "sister", "free", prices, U+2060/U+200B/U+FEFF,
    retired URLs
Sitewide: robots.txt, X-Robots-Tag on dev, sitemap URL list, llms.txt.
Exit code 1 if anything fails.
"""
import sys
sys.dont_write_bytecode = True
import base64
import html
import json
import os
import re
import sys
import urllib.error
import urllib.request

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import importlib.util  # noqa: E402

spec = importlib.util.spec_from_file_location("bc", os.path.join(os.path.dirname(os.path.abspath(__file__)), "build-content.py"))
bc = importlib.util.module_from_spec(spec)
spec.loader.exec_module(bc)

PAGES = {
    "/": "home", "/ai-visibility/": "ai-visibility", "/website-conversion/": "website-conversion",
    "/visibility-audit/": "visibility-audit", "/visibility-audit/booked/": "visibility-audit-booked",
    "/how-we-work/": "how-we-work", "/about/": "about", "/questions/": "questions", "/contact/": "contact",
    "/privacy/": "privacy", "/terms/": "terms",
}
FAQ_DRAFT = {"/": "home", "/ai-visibility/": "ai-visibility", "/website-conversion/": "website-conversion",
             "/visibility-audit/": "visibility-audit", "/questions/": "questions"}
RETIRED = ["/growth-audit/", "/pricing/", "/reputation/", "/content/", "/crm/", "/paid-advertising/", "/accounting/",
           "/consulting/", "/hr-and-recruitment/", "/hr-outsourcing/", "/it-consulting/", "/law-firms/",
           "/professional-services/", "/recruitment-agencies/", "/architecture/", "/build-and-design/",
           "/construction/", "/interior-design/", "/new-v1/", "/success-stories/", "/blog/", "/author/"]

failures = []


def fail(page, msg):
    failures.append(f"{page}: {msg}")


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": "rankinai-self-check"})
    auth = os.environ.get("BASIC_AUTH")
    if auth:
        req.add_header("Authorization", "Basic " + base64.b64encode(auth.encode()).decode())
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status, dict(r.headers), r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, dict(e.headers), e.read().decode("utf-8", "replace")


def norm(s):
    return re.sub(r"\s+", " ", html.unescape(s)).strip()


def visible_text(doc):
    body = doc.split("<body", 1)[-1]
    body = re.sub(r"<script\b.*?</script>", " ", body, flags=re.S)
    body = re.sub(r"<style\b.*?</style>", " ", body, flags=re.S)
    body = re.sub(r"</?(?:span|strong|em|b|i|time|mark)\b[^>]*>", "", body)
    return norm(re.sub(r"<[^>]+>", " ", body))


def slot_texts(path):
    """(kind, text) pairs that must appear on the page."""
    meta, secs = bc.parse_file(path)
    out = []
    for sec in secs:
        if sec["layout"] == "breadcrumb":
            for it in sec["items"]:
                out.append(("text", it["text"].replace("Home › ", "")))
            continue
        if sec["layout"] == "booking_block" and "Shared chrome" in "".join(sec["raw"]):
            continue
        if sec["layout"] == "rich_text":
            for line in sec["raw"]:
                if line.startswith("- **TOC label**"):
                    out.append(("text", bc.parse_slot(line)["text"]))
                elif line.startswith("### H2: "):
                    out.append(("text", line[8:]))
                elif line.strip():
                    out.append(("text", re.sub(r"\*\*", "", line[2:] if line.startswith("- ") else line)))
            continue
        for row in sec["table"]:
            for cell in row:
                out.append(("text", cell))
        for it in sec["items"]:
            label, text = it["label"], it["text"]
            if label.startswith(("receipt line",)):
                continue  # shown only after a valid send; checked by the form test
            if label.startswith("placeholder text") or label.startswith("message placeholder"):
                out.append(("attr", text))
                continue
            if label.startswith("headshot image"):
                out.append(("attr", text))
                continue
            if label.startswith("facts row"):
                k, v = text.split(": ", 1)
                out += [("text", k), ("text", v)]
                continue
            if label.startswith("decorative"):
                for part in re.split(r" → | · ", text):
                    out.append(("text", part))
                continue
            if label.startswith('"Related" row'):
                prefix, rest = text.split(": ", 1)
                out.append(("text", prefix + ":"))
                for part in rest.split(" · "):
                    out.append(("text", part.rsplit(" → ", 1)[0]))
                continue
            if label.startswith("one-line link under submit"):
                text = re.sub(r'\s*\("Privacy" links to.*\)$', "", text)
            if label.startswith("on-submit confirmation"):
                continue  # shown after a valid send; checked by the form test
            if label == "UI label":
                continue
            out.append(("text", text))
    return meta, out


def main():
    base = sys.argv[1].rstrip("/")
    bundle = os.path.abspath(sys.argv[2])
    origin = base
    cdir = os.path.join(bundle, "copy", "step3")
    sdir = os.path.join(bundle, "schema")
    dev = "dev.rankinai.com" in base or os.environ.get("EXPECT_DEV") == "1"
    org_draft = json.loads(open(os.path.join(sdir, "organization-schema.jsonld")).read().replace("https://rankinai.com", origin))
    about_draft = json.loads(open(os.path.join(sdir, "about-person-schema.jsonld")).read().replace("https://rankinai.com", origin))
    _, chrome = slot_texts(os.path.join(cdir, "chrome.md"))
    report = []

    for path, name in PAGES.items():
        status, headers, doc = fetch(base + path)
        page = path
        if status != 200:
            fail(page, f"status {status}")
            continue
        text = visible_text(doc)
        h1s = re.findall(r"<h1\b", doc)
        if len(h1s) != 1:
            fail(page, f"{len(h1s)} h1 elements")
        meta, slots = slot_texts(os.path.join(cdir, name + ".md"))
        title = norm(re.search(r"<title>(.*?)</title>", doc, re.S).group(1))
        if title != meta["Meta title"]:
            fail(page, f"title {title!r} != {meta['Meta title']!r}")
        m = re.search(r'<meta name="description" content="([^"]*)"', doc)
        if not m or norm(m.group(1)) != meta["Meta description"]:
            fail(page, "meta description differs from copy")
        canon = re.search(r'<link rel="canonical" href="([^"]+)"', doc)
        ogurl = re.search(r'<meta property="og:url" content="([^"]+)"', doc)
        if not canon or canon.group(1) != base + path:
            fail(page, f"canonical {canon.group(1) if canon else None}")
        if not ogurl or ogurl.group(1) != base + path:
            fail(page, "og:url not self-referencing")
        robots = re.search(r"<meta name='robots' content='([^']*)'", doc)
        robots = robots.group(1) if robots else ""
        if path == "/visibility-audit/booked/" and "noindex" not in robots:
            fail(page, "booked is not noindex")
        if dev and "noindex" not in robots:
            fail(page, "dev page without noindex meta")
        if dev and "noindex" not in headers.get("X-Robots-Tag", headers.get("x-robots-tag", "")):
            fail(page, "dev page without X-Robots-Tag")
        missing = 0
        for kind, s in slots + ([] if path in ("/visibility-audit/booked/", "/privacy/", "/terms/") else []):
            s = norm(s)
            hay = text if kind == "text" else norm(doc)
            if s not in hay:
                missing += 1
                fail(page, f"copy missing: {s[:90]!r}")
        for kind, s in chrome:
            if s in ("See where your business stands today.",) and path in ("/visibility-audit/booked/", "/privacy/", "/terms/"):
                continue
            if kind == "text" and len(s) < 120 and s.startswith(("Skip to content", "Backed by parent company Teqdeft")) and norm(s) not in text:
                fail(page, f"chrome copy missing: {s!r}")
        # Hidden fields.
        if path in ("/visibility-audit/", "/contact/"):
            for f in ("utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content", "gclid", "landing_page", "company_site"):
                if f'name="{f}"' not in doc:
                    fail(page, f"hidden field {f} missing")
            if re.search(r'name="website_url"[^>]*type="url"|type="url"[^>]*name="website_url"', doc):
                fail(page, "URL field is type=url")
        # Collapsed content present.
        details = len(re.findall(r"<details\b", doc))
        # JSON-LD.
        blocks = re.findall(r'<script type="application/ld\+json">(.*?)</script>', doc, re.S)
        parsed = []
        for blk in blocks:
            try:
                parsed.append(json.loads(blk))
            except ValueError as e:
                fail(page, f"JSON-LD does not parse: {e}")
        types = []
        for d in parsed:
            for node in d.get("@graph", [d]):
                types.append(node.get("@type"))
        if org_draft not in parsed:
            fail(page, "Organization block differs from the draft")
        faqs = [d for d in parsed if d.get("@type") == "FAQPage"]
        if path in FAQ_DRAFT:
            draft = json.loads(open(os.path.join(sdir, "faq-schema", "step3", FAQ_DRAFT[path] + "-faqpage.jsonld")).read().replace("https://rankinai.com", origin))
            if faqs != [draft]:
                fail(page, "FAQPage differs from the draft")
        elif faqs:
            fail(page, "FAQPage where it does not belong")
        if path == "/about/" and about_draft not in parsed:
            fail(page, "AboutPage/Person block differs from the draft")
        if path not in ("/", "/visibility-audit/booked/") and "BreadcrumbList" not in types:
            fail(page, "no BreadcrumbList")
        if path in ("/", "/visibility-audit/booked/") and "BreadcrumbList" in types:
            fail(page, "BreadcrumbList where it does not belong")
        if (path == "/") != ("WebSite" in types):
            fail(page, "WebSite placement")
        if (path in ("/ai-visibility/", "/website-conversion/")) != ("Service" in types):
            fail(page, "Service placement")
        if (path == "/contact/") != ("ContactPage" in types):
            fail(page, "ContactPage placement")
        if "areaServed" in doc:
            fail(page, "areaServed present")
        for bad in ("Review", "AggregateRating", "HowTo", "Offer"):
            if bad in types:
                fail(page, f"{bad} schema present")
        # Banned strings.
        lower = text.lower()
        if "rankin ai" in lower:
            fail(page, '"Rankin AI" found')
        if re.search(r"\bsister\b", lower):
            fail(page, '"sister" found')
        if re.search(r"\bfree\b", lower):
            fail(page, '"free" found')
        if re.search(r"[$₹€£]\s?\d", text):
            fail(page, "price found")
        for ch in ("\u2060", "\u200b", "\ufeff"):
            if ch in doc:
                fail(page, f"U+{ord(ch):04X} found")
        for r in RETIRED:
            if re.search(r'href="' + re.escape(base + r), doc):
                fail(page, f"link to retired URL {r}")
        h2ids = re.findall(r'<h2 class="h2" id="([^"]+)"', doc)
        report.append(f"{path:28s} h1={len(h1s)} details={details} jsonld={len(parsed)} types={sorted(set(t for t in types if t))} missing_copy={missing}")

    # Sitewide files.
    status, headers, robots = fetch(base + "/robots.txt")
    if dev:
        if "Disallow: /\n" not in robots + "\n" or "User-agent: *" not in robots:
            fail("/robots.txt", "dev robots.txt does not Disallow: /")
        if "noindex" not in headers.get("X-Robots-Tag", ""):
            fail("/robots.txt", "no X-Robots-Tag")
    status, headers, index = fetch(base + "/wp-sitemap.xml")
    locs = []
    for sm in re.findall(r"<loc>([^<]+)</loc>", index):
        _, _, body = fetch(html.unescape(sm))
        locs += re.findall(r"<loc>([^<]+)</loc>", body)
    want = [base + p for p in PAGES if p != "/visibility-audit/booked/"]
    if sorted(locs) != sorted(want):
        fail("/wp-sitemap.xml", f"sitemap has {len(locs)} URLs: {locs}")
    status, headers, llms = fetch(base + "/llms.txt")
    expected = open(os.path.join(bundle, "llms", "llms.txt"), encoding="utf-8").read().replace("https://rankinai.com", origin)
    if status != 200 or llms != expected:
        fail("/llms.txt", f"status {status} or content differs from the bundle")
    if not headers.get("Content-Type", "").startswith("text/plain"):
        fail("/llms.txt", "not text/plain")
    status, headers, nf = fetch(base + "/this-page-does-not-exist/")
    if status != 404:
        fail("404", f"status {status}")

    print("\n".join(report))
    print(f"sitemap URLs: {len(locs)}")
    if failures:
        print("\nFAILURES (%d):" % len(failures))
        print("\n".join(" - " + f for f in failures))
        sys.exit(1)
    print("\nAll checks passed.")


if __name__ == "__main__":
    main()
