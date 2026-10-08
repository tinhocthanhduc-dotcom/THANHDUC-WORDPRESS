import json
import re
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from collections import Counter
from html.parser import HTMLParser

BASE = "https://thanhduc.vn"
MAX_PAGES = 80
MAX_LINK_CHECKS = 75

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links = []
        self.in_box = False
        self.depth = 0
        self.box_links = []
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag in ("nav", "section") and ("tdt-topic-links" in a.get("class", "") or "tdt-seo-guides" in a.get("class", "")):
            self.in_box = True
            self.depth = 1
        elif self.in_box and tag in ("nav", "section"):
            self.depth += 1
        if tag == "a" and a.get("href"):
            (self.box_links if self.in_box else self.links).append(a["href"])
    def handle_endtag(self, tag):
        if self.in_box and tag in ("nav", "section"):
            self.depth -= 1
            if self.depth == 0:
                self.in_box = False

def get(url):
    req = urllib.request.Request(url, headers={"User-Agent": "ThanhDuc-InternalLinkAudit/1.0"})
    with urllib.request.urlopen(req, timeout=20) as r:
        return r.status, r.geturl(), r.read(2500000)

def local(url, parent):
    target = urllib.parse.urljoin(parent, url)
    p = urllib.parse.urlparse(target)
    if p.hostname not in ("thanhduc.vn", "www.thanhduc.vn") or p.scheme not in ("http", "https"):
        return None
    return "https://thanhduc.vn" + (p.path or "/")

def sitemap_urls():
    pending = [BASE + "/sitemap_index.xml"]
    pages = []
    seen = set()
    while pending and len(pages) < MAX_PAGES * 8:
        src = pending.pop(0)
        if src in seen:
            continue
        seen.add(src)
        try:
            _, _, body = get(src)
            root = ET.fromstring(body)
        except Exception as e:
            print("SITEMAP WARNING", src, str(e))
            continue
        root_type = root.tag.split("}")[-1]
        urls = [child.text.strip() for entry in root for child in entry if child.tag.split("}")[-1] == "loc" and child.text]
        if root_type == "sitemapindex":
            pending.extend(u for u in urls if re.search(r"(post|product|category|sitemap)", u, re.I))
        else:
            pages.extend(u for u in urls if urllib.parse.urlparse(u).hostname in ("thanhduc.vn", "www.thanhduc.vn") and not re.search(r"\.(?:jpe?g|png|gif|webp|avif|svg|pdf|xml)$", urllib.parse.urlparse(u).path, re.I))
    # Keep a representative sample across article and commerce URLs rather than
    # consuming the first sitemap exclusively.
    unique = list(dict.fromkeys(pages))
    buckets = {"products": [], "categories": [], "articles": []}
    for u in unique:
        p = urllib.parse.urlparse(u).path
        if re.search(r"/(?:product-category|danh-muc-san-pham|may-in|muc-in)/", p, re.I):
            buckets["categories"].append(u)
        elif re.search(r"/(?:may-in-|muc-in-|hop-muc-|drum-|bao-lua-)", p, re.I):
            buckets["products"].append(u)
        else:
            buckets["articles"].append(u)
    sample = []
    while len(sample) < MAX_PAGES and any(buckets.values()):
        for group in ("articles", "products", "categories"):
            if buckets[group] and len(sample) < MAX_PAGES:
                sample.append(buckets[group].pop(0))
    return sample

pages = sitemap_urls()
for url in (BASE + "/may-in-hp-706n/", BASE + "/muc-in/"):
    if url not in pages:
        pages.append(url)
rows = []
targets = Counter()
for url in pages:
    try:
        status, final, body = get(url)
        parser = Links()
        parser.feed(body.decode("utf-8", "replace"))
        links = [v for u in parser.links + parser.box_links if (v := local(u, url))]
        box = [v for u in parser.box_links if (v := local(u, url))]
        for target in box:
            targets[target] += 1
        page_html = body.decode("utf-8", "replace")
        body_tag = re.search(r"<body[^>]*>", page_html, re.I)
        body_attrs = body_tag.group(0) if body_tag else ""
        class_match = re.search("class=[\\\"']([^\\\"']+)", body_attrs, re.I)
        classes = set(class_match.group(1).split()) if class_match else set()
        page_type = ("post" if ("single-post" in classes or "tdt-single-post-v1836" in classes) else
                     "product" if "single-product" in classes else
                     "product_category" if "tax-product_cat" in classes else "other")
        rows.append({"url": url, "status": status, "internal": len(links),
                     "unique_internal": len(set(links)), "contextual": box,
                     "page_type": page_type})
    except Exception as e:
        rows.append({"url": url, "error": str(e)})
broken = []
for url, count in targets.most_common(MAX_LINK_CHECKS):
    try:
        status, final, _ = get(url)
        if status >= 400 or local(final, url) != url:
            broken.append({"url": url, "http": status, "final": final, "count": count})
    except Exception as e:
        broken.append({"url": url, "error": str(e), "count": count})
missing = [r["url"] for r in rows if r.get("page_type") in ("post", "product", "product_category") and not r["contextual"]]
report = {"pages_checked": len(rows), "contextual_targets_checked": min(len(targets), MAX_LINK_CHECKS),
          "broken_or_redirected": broken, "no_contextual_links_on_eligible_pages": missing,
          "pages": rows, "method_note": "Sampled sitemap pages excluding media URLs. Relatedness requires editorial review; missing contextual blocks are not automatically errors."}
with open("internal-link-audit.json", "w", encoding="utf-8") as f:
    json.dump(report, f, ensure_ascii=False, indent=2)
with open("internal-link-audit.md", "w", encoding="utf-8") as f:
    f.write("# Internal Linking Audit\n\n")
    f.write(f"Pages: {len(rows)} | Contextual targets: {len(targets)} | Broken/redirected checked: {len(broken)}\n\n")
    f.write("## Broken/redirected targets\n")
    for x in broken[:30]: f.write(f"- {x['url']} — {x.get('http', x.get('error'))}\n")
    f.write("\n## Eligible content pages without contextual links (review, not automatic failure)\n")
    for url in missing[:50]: f.write(f"- {url}\n")
print(f"Audited {len(rows)} pages; {len(targets)} distinct module links; {len(broken)} suspect targets")
