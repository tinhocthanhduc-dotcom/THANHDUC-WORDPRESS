"""Read-only technical SEO checks. Uses only the Python standard library."""
import argparse
import json
import os
import sys
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.canonical = []
        self.robots = []
        self.schemas = []
        self.schema_errors = []
        self.h1_count = 0
        self._schema = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'h1':
            self.h1_count += 1
        if tag == 'link' and 'canonical' in attrs.get('rel', '').lower().split():
            self.canonical.append(attrs.get('href', ''))
        if tag == 'meta' and attrs.get('name', '').lower() == 'robots':
            self.robots.append(attrs.get('content', ''))
        if tag == 'script' and attrs.get('type', '').lower() == 'application/ld+json':
            self._schema = []

    def handle_data(self, data):
        if self._schema is not None:
            self._schema.append(data)

    def handle_endtag(self, tag):
        if tag == 'script' and self._schema is not None:
            try:
                # Script text is raw JSON: decoding HTML entities can corrupt strings.
                self.schemas.append(json.loads(''.join(self._schema)))
            except ValueError as exc:
                self.schema_errors.append(str(exc))
            self._schema = None


def validate_page(document, expected_url):
    page = Page()
    page.feed(document)
    errors = []
    if page.canonical != [expected_url]:
        errors.append(f'expected one self-canonical, got {page.canonical!r}')
    if len(page.robots) != 1:
        errors.append(f'expected one robots tag, got {len(page.robots)}')
    elif {'noindex', 'none'} & {x.strip().lower() for x in page.robots[0].split(',')}:
        errors.append('public target is noindex')
    if page.h1_count != 1:
        errors.append(f'expected one H1, got {page.h1_count}')
    if not page.schemas:
        errors.append('missing valid JSON-LD')
    if page.schema_errors:
        errors.append(f'{len(page.schema_errors)} invalid JSON-LD blocks')
    return page, errors


def fetch(url):
    request = urllib.request.Request(url, headers={'User-Agent': 'ThanhDuc-TechnicalSEO-Audit/2.0'})
    with urllib.request.urlopen(request, timeout=30) as response:
        if response.status != 200:
            raise ValueError(f'HTTP {response.status}')
        return response.geturl(), response.read().decode('utf-8', 'replace')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base-url', default='https://thanhduc.vn')
    args = parser.parse_args()
    base = args.base_url.rstrip('/')
    paths = ['/', '/may-in-hp-706n/', '/may-in-canon-lbp-8720/',
             '/may-in-phun-mau-epson-l1310/', '/muc-in/']
    report = ['# Technical SEO audit', '']
    failed = False
    for path in paths:
        try:
            final, document = fetch(base + path)
            page, errors = validate_page(document, base + path)
            if final != base + path:
                errors.append(f'unexpected redirect to {final}')
            failed |= bool(errors)
            result = '; '.join(errors) if errors else 'PASS'
            report.append(f'- {path}: {result}; H1={page.h1_count}; JSON-LD={len(page.schemas)}')
        except Exception as exc:
            failed = True
            report.append(f'- {path}: FAIL {type(exc).__name__}: {exc}')
    for path in ['/robots.txt', '/sitemap_index.xml']:
        try:
            final, document = fetch(base + path)
            if final != base + path:
                raise ValueError(f'unexpected redirect to {final}')
            if path.endswith('.xml'):
                root = ET.fromstring(document)
                if root.tag != '{http://www.sitemaps.org/schemas/sitemap/0.9}sitemapindex' or not root.findall('{*}sitemap/{*}loc'):
                    raise ValueError('expected nonempty sitemap index')
            elif f'Sitemap: {base}/sitemap_index.xml' not in document:
                raise ValueError('robots.txt missing expected sitemap declaration')
            report.append(f'- {path}: PASS')
        except Exception as exc:
            failed = True
            report.append(f'- {path}: FAIL {type(exc).__name__}: {exc}')
    output = '\n'.join(report) + '\n'
    print(output, end='')
    if os.environ.get('GITHUB_STEP_SUMMARY'):
        with open(os.environ['GITHUB_STEP_SUMMARY'], 'a', encoding='utf-8') as summary:
            summary.write(output)
    return 1 if failed else 0


if __name__ == '__main__':
    sys.exit(main())
