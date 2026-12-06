"""Read-only checks for rendered public pages and XML sitemaps.

Run against the local site: python scripts/check_seo.py http://localhost:8001
Use --all to check every URL advertised by both sitemaps.
"""
import argparse
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
import json
import re
from urllib.error import HTTPError
from urllib.parse import urlsplit, urlunsplit
from urllib.request import urlopen
import xml.etree.ElementTree as ET


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.titles = 0
        self.h1s = 0
        self.descriptions = []
        self.canonicals = []
        self.social = {}
        self.schemas = []
        self.robots = []
        self.in_schema = False
        self.schema = ''

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        self.titles += tag == 'title'
        self.h1s += tag == 'h1'
        if tag == 'meta':
            name = attrs.get('name', attrs.get('property', ''))
            if name == 'description':
                self.descriptions.append(attrs.get('content', ''))
            if name.lower() in ('robots', 'googlebot'):
                self.robots.append(attrs.get('content', '').lower())
            if name.startswith(('og:', 'twitter:')):
                self.social[name] = self.social.get(name, 0) + 1
        if tag == 'link' and attrs.get('rel') == 'canonical':
            self.canonicals.append(attrs.get('href', ''))
        if tag == 'script' and attrs.get('type') == 'application/ld+json':
            self.in_schema = True
            self.schema = ''

    def handle_data(self, data):
        if self.in_schema:
            self.schema += data

    def handle_endtag(self, tag):
        if tag == 'script' and self.in_schema:
            self.schemas.append(self.schema)
            self.in_schema = False


def fetch(url):
    with urlopen(url, timeout=30) as response:
        return response.read().decode('utf-8'), response.geturl(), response.headers


def sitemap_urls(base, path):
    xml, _, _ = fetch(base + path)
    root = ET.fromstring(xml)
    ns = {'s': 'http://www.sitemaps.org/schemas/sitemap/0.9'}
    locations = [e.text for e in root.findall('.//s:loc', ns)]
    assert len(locations) <= 50000, 'Sitemap exceeds protocol URL limit'
    assert len(locations) == len(set(locations)), 'Duplicate sitemap URLs'
    assert all(urlsplit(url).scheme == 'https' for url in locations), 'Non-HTTPS sitemap URL'
    if root.tag.endswith('sitemapindex'):
        return [url for loc in locations for url in sitemap_urls(base, local_path(loc))]
    return locations


def local_path(url):
    parts = urlsplit(url)
    return urlunsplit(('', '', parts.path, parts.query, ''))


def check_page(args):
    base, route = args
    problems = []
    try:
        html, final, headers = fetch(base + route)
        page = Page()
        page.feed(html)
        if local_path(final) != route:
            problems.append('redirects to ' + local_path(final))
        if page.titles != 1:
            problems.append(f'{page.titles} titles')
        if len(page.descriptions) != 1 or not page.descriptions[0].strip():
            problems.append('missing or duplicate description')
        if len(page.canonicals) != 1:
            problems.append(f'{len(page.canonicals)} canonicals')
        elif local_path(page.canonicals[0]).rstrip('/') != route.split('?')[0].rstrip('/'):
            problems.append('canonical points to ' + local_path(page.canonicals[0]))
        if len(page.canonicals) == 1:
            canonical = urlsplit(page.canonicals[0])
            expected = urlsplit(base)
            if (canonical.scheme, canonical.netloc) != (expected.scheme, expected.netloc):
                problems.append('canonical origin differs from crawl origin: ' + page.canonicals[0])
        if any('noindex' in directive for directive in page.robots):
            problems.append('sitemap page sends noindex meta tag')
        if page.h1s != 1:
            problems.append(f'{page.h1s} H1s')
        duplicates = [name for name, count in page.social.items() if count > 1]
        if duplicates:
            problems.append('duplicate social metadata: ' + ', '.join(duplicates))
        for schema in page.schemas:
            try:
                json.loads(schema)
            except ValueError:
                problems.append('invalid JSON-LD')
        if re.search(r'Fatal error:|Parse error:|<b>Warning</b>', html):
            problems.append('PHP error in response')
        if 'noindex' in headers.get('X-Robots-Tag', '').lower():
            problems.append('sitemap page sends noindex header')
    except (HTTPError, OSError, ValueError) as error:
        problems.append(str(error))
    return {'route': route, 'problems': problems}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base', nargs='?', default='http://localhost:8001')
    parser.add_argument('--all', action='store_true')
    parser.add_argument('--output')
    args = parser.parse_args()
    base = args.base.rstrip('/')
    urls = (sitemap_urls(base, '/sitemap.xml')
            + sitemap_urls(base, '/sitemap-notes.xml')
            + sitemap_urls(base, '/BoardExamPreparation.xml'))
    assert len(urls) == len(set(urls)), 'URLs overlap between sitemaps'
    routes = list(dict.fromkeys(local_path(url) for url in urls))
    if not args.all:
        core = ['/', '/about', '/contact', '/privacy-policy', '/terms-and-conditions',
                '/online-question-paper-generator', '/class-notes', '/textbooks',
                '/class-9th-and-10th-online-question-paper-generator',
                '/class-11-and-12-online-question-paper-generator',
                '/class-9-and-10-online-mcqs-prepation-test',
                '/class-11-and-12-online-mcqs-prepation-test',
                '/topic-wise-mcqs-test', '/online-quiz-hosting']
        routes = list(dict.fromkeys(core + routes[::max(1, len(routes) // 30)]))
    with ThreadPoolExecutor(max_workers=4) as pool:
        results = list(pool.map(check_page, [(base, route) for route in routes]))
    failures = [result for result in results if result['problems']]
    report = {'checked': len(results), 'sitemap_urls': len(urls), 'failures': failures}
    if args.output:
        with open(args.output, 'w', encoding='utf-8') as output:
            json.dump(report, output, indent=2)
    print(json.dumps(report, indent=2))
    raise SystemExit(bool(failures))


if __name__ == '__main__':
    main()
