"""Check public URL normalization and missing-resource responses using GET only.

Run: python scripts/check_public_urls.py http://localhost:8001
"""
import argparse
from concurrent.futures import ThreadPoolExecutor
import json
from urllib.error import HTTPError
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, build_opener


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


REDIRECTS = {
    '/about/': '/about',
    '/contact/': '/contact',
    '/privacy-policy/': '/privacy-policy',
    '/reviews/': '/reviews',
    '/about.php': '/about',
    '/contact.php': '/contact',
    '/privacy-policy.php': '/privacy-policy',
    '/terms-and-conditions.php': '/terms-and-conditions',
    '/reviews.php?rating=5': '/reviews?rating=5',
    '/quiz/quiz-host-index.php': '/online-quiz-hosting',
    '/notes/Mcqs/index.php': '/class-9-10-11-12-mcqs-for-board-exams',
    '/Class-9-and-10-Online-Question-Paper-generator': '/class-9th-and-10th-online-question-paper-generator',
    '/online-mcqs-test-for-9th-and-10th-board-exams?class_id=9&book_id=7': '/class-9-and-10-online-mcqs-prepation-test?class_id=9&book_id=7',
    '/online-quiz-hosting/': '/online-quiz-hosting',
}
MISSING = [
    '/class-9-definitely-missing-seo-audit-20261206',
    '/class-9-notreal-chapterwise-test-series-with-solutions',
    '/class-999999-all-subjects-test-series-with-solutions',
]


def check(base, path, status, destination=None):
    try:
        try:
            response = build_opener(NoRedirect()).open(base + path, timeout=30)
        except HTTPError as error:
            response = error
        with response:
            problems = []
            if response.code != status:
                problems.append(f'expected {status}, got {response.code}')
            location = response.headers.get('Location', '')
            if destination is None and location:
                problems.append('missing resource unexpectedly redirects')
            if destination is not None:
                expected = base + destination
                if location != expected:
                    problems.append(f'expected Location {expected}, got {location}')
                # Check the actual target, without following another redirect.
                if not problems:
                    with build_opener(NoRedirect()).open(expected, timeout=30) as target:
                        if target.code != 200:
                            problems.append(f'redirect target returned {target.code}')
            return {'path': path, 'problems': problems}
    except OSError as error:
        return {'path': path, 'problems': [str(error)]}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base', nargs='?', default='http://localhost:8001')
    args = parser.parse_args()
    base = args.base.rstrip('/')
    if urlsplit(base).scheme not in ('http', 'https'):
        parser.error('base must be an HTTP or HTTPS URL')
    cases = [(base, path, 301, target) for path, target in REDIRECTS.items()]
    cases += [(base, path, 404) for path in MISSING]
    with ThreadPoolExecutor(max_workers=4) as pool:
        results = list(pool.map(lambda case: check(*case), cases))
    failures = [result for result in results if result['problems']]
    print(json.dumps({'checked': len(results), 'failures': failures}, indent=2))
    raise SystemExit(bool(failures))


if __name__ == '__main__':
    main()
