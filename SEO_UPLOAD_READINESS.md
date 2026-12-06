# Public SEO/GEO, links, URLs and redirects — 6 December 2026

**Updated status: the six reported issue groups have been fixed and verified locally.** Ready for deployment validation within the public SEO/GEO, links, URLs and redirects scope. Production TLS, hosting rewrites and live content must still be checked after upload.

## Fixes and verification

- Public trailing-slash variants now return permanent redirects instead of HTTP 500.
- Shared origin configuration now supplies the page metadata and both dynamic sitemaps. Local metadata preserves its port; production metadata rejects localhost/HTTP configuration and normalizes the main www domain.
- Public note listings omit unavailable Drive records. Missing notes and invalid class/subject test-series pages render an actual HTTP 404 with navigation and noindex.
- Search/AI crawler rules now share one continuous robots group. Parsed access checks passed for eight user agents: public pages/assets allowed, internal paths disallowed.
- Retired aliases redirect to canonical destinations. Public navigation and note-download return links now use final destinations. Query parameters for MCQ class/subject selection and review filters are preserved; review POST submissions use the clean URL.
- The SEO checker now compares the full canonical origin and detects noindex meta tags, closing the gaps in the earlier audit.

Validation completed:

- `python scripts/check_seo.py http://localhost:8001 --all --output scratch/seo-after-fixes.json`: **314 pages, zero failures** with full canonical-origin checks.
- Internal-link crawl after the principal repairs: **314 source pages and 120 additional destinations, zero HTTP failures**. Remaining public navigation redirects found by that crawl were replaced with direct links; login-gated destinations retain their normal behavior.
- `python scripts/check_public_urls.py http://localhost:8001`: **17 URL regressions passed**, covering slash normalization, legacy aliases, preserved query parameters, direct 200 redirect targets and missing-resource 404s.
- PHP syntax checks and `git diff --check` passed for the repair work.

Deploy the changed PHP files, the new `includes/public_not_found.php`, `.htaccess`, `robots.txt` and the board sitemap snapshot together. Repeat both checker commands against `https://ahmadlearninghub.com.pk`, and verify HTTP/www normalization on the hosting server. No deployment was performed.

## Original findings (before fixes)

The remainder of this document records the original evidence and recommendations. The issues below are historical findings resolved by the fixes listed above.

Scope: public rendered pages, metadata, canonical URLs, sitemap coverage, crawler rules, internal anchor links and representative URL variants. Admin was excluded. At the time of the original audit, no application code had been changed. Requests were GETs against the running Apache site at `http://localhost:8001`; existing GET handlers can update counters, availability metadata and caches.

## Evidence

- `python scripts/check_seo.py http://localhost:8001 --all --output scratch/seo-current-check.json`: **314 URLs checked, zero failures** across the three advertised sitemaps. XML parsing, uniqueness, HTTPS sitemap entries, title/description/canonical counts, one H1, JSON-LD parsing and X-Robots-Tag checks passed.
- Extracted same-site anchors from those 314 pages and fetched **180 additional unique destinations**. No final HTTP 4xx/5xx responses occurred in that set, but one note destination redirected to an unrelated directory instead of its resource.
- **71** additional destinations redirected, including legitimate login gates. This is not a count of 71 broken links.
- Checked meta robots separately: no sitemap page contained a noindex meta directive.
- Additional variants exposed errors and duplicate aliases outside the sitemap.
- Machine-readable evidence: `scratch/seo-current-check.json` and `scratch/seo-link-audit.json`. The latter retains source pages for discovered links.

## High priority before upload

### 1. Several trailing-slash URLs return HTTP 500

`/about/`, `/contact/`, `/privacy-policy/` and `/reviews/` each returned **500**. Their normal slashless URLs work. Other slash variants, such as `/online-quiz-hosting/`, return 200 instead, so normalization is inconsistent.

Review `.htaccess:357–360` and apply permanent normalization for public page URLs before the extensionless fallback. Preserve real directory URLs and application workflows. Acceptance: each public slash variant reaches its canonical slashless URL without a 500 or loop. The observed 500 is confirmed; its exact server-side cause was not established from logs.

### 2. Canonical origin configuration is inconsistent

**15 sitemap pages** emitted canonicals using `http://localhost` instead of the tested origin `http://localhost:8001`. These include `/online-quiz-hosting` and class/subject quiz pages. See `quiz/quiz-host-index.php:11` and `quiz/quiz.php:882`: both use `APP_URL` / `SITE_URL`, while the shared SEO helper and sitemaps use other configuration keys.

This is a confirmed local configuration inconsistency and a production deployment risk, not proof that production currently emits localhost. Align the origin source and verify every canonical, og:url and structured-data URL uses `https://ahmadlearninghub.com.pk` on production. The existing checker compares canonical paths only, so it misses a wrong host, scheme or port.

### 3. A public note link does not reach the note

`/class-9-math-ex-1-2-solution` returns **302 → /class-notes → 200**. It is linked from `/class-notes`, `/class-9-notes`, `/class-9-math-notes` and `/class-9-math-notes/chapter-1`.

The directory query at `uploadingNotesForClasses/index.php:104` filters approval status but not Drive availability. The viewer checks availability and redirects unavailable resources. Resolve the note's availability/slug, or omit unavailable resources from public lists. A final 200 on the directory does not make this a working resource link.

## Medium priority URL and crawler cleanup

### 4. robots.txt restrictions do not apply consistently

In `robots.txt`, the wildcard group has only `Allow: /`. Googlebot, Bingbot and other named groups each have their own allow rule. The disallow list appears after `User-agent: PerplexityBot`, so those restrictions belong to that final group, rather than all crawlers.

Use one shared group for the intended common policy, or repeat the restrictions deliberately. Public search and AI crawling are allowed, but the apparent private/internal crawl policy is not applied consistently. This finding concerns robots grouping only; admin functionality was not inspected. Robots rules are not access controls.

[Google's robots grouping specification](https://developers.google.com/crawling/docs/robots-txt/robots-txt-spec) confirms that a matching specific group does not inherit the wildcard group's rules.

### 5. Legacy aliases remain in internal navigation

Examples returning 200 instead of redirecting to the chosen canonical:

- `/about.php` → canonical `/about`.
- `/contact.php` → canonical `/contact`.
- `/Class-9-and-10-Online-Question-Paper-generator` → canonical `/class-9th-and-10th-online-question-paper-generator`.
- `/online-mcqs-test-for-9th-and-10th-board-exams` → canonical `/class-9-and-10-online-mcqs-prepation-test`.
- `/quiz/quiz-host-index.php` → canonical `/online-quiz-hosting`.
- `/notes/Mcqs/index.php` → canonical `/class-9-10-11-12-mcqs-for-board-exams`.

Canonical tags already help consolidate these; duplicate aliases alone are not a critical indexing failure. Prefer permanent redirects for retired public GET aliases and link directly to canonical destinations. Preserve query parameters that preselect a class or subject. `index.php:159`, `index.php:187`, `header.php:1144` and `uploadingNotesForClasses/download_note_landing.php:190` show examples of legacy or redirecting link generation.

[Google's canonical guidance](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls) recommends consistent signals and internal links to canonical URLs.

### 6. Missing resource URLs redirect to unrelated pages

`/class-9-definitely-missing-seo-audit-20261206` returns **302 → /class-notes → 200**. `/class-9-notreal-chapterwise-test-series-with-solutions` returns **302 → /index.php → 301 → / → 200**. A generic nonexistent path correctly returns 404.

For nonexistent resources, return a real 404/410 with useful navigation. Use a redirect only when there is a relevant replacement. Inspect `uploadingNotesForClasses/view_note.php:146` and `examPreparation/select_chapters_for_test.php:21`. In PHP, setting a 404 and then a default Location header results in the observed redirect rather than preserving the desired error response.

## GEO assessment within this scope

The shared metadata supplies organization/site identity; public pages provide server-rendered HTML; search and AI crawlers can access public resources; `llms.txt` exists and links to the principal services. These are useful technical foundations. The canonical-origin and crawler-policy inconsistencies above also affect AI discovery.

This was not a full editorial, author-credentials or citation-quality audit. No ranking or AI citation score is claimed. [Google's AI search guidance](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) continues to emphasize foundational SEO and useful original content; llms.txt does not establish visibility by itself.

## Release verification still required

Production requests were unavailable from this environment, including through the web fetch tool. This does not establish that the public website is down. Live TLS, HTTP/www redirects, production database content and hosting behavior remain unverified.

After the high-priority fixes, deploy PHP and `.htaccess` together with correct production URL settings and `BoardExamPreparation.xml`. Check live HTTP and www normalization, the three sitemaps, canonical origins, slash variants and repaired note destinations before submitting sitemaps to Search Console.

Coverage limits: anchors from sitemap pages and their immediate destinations were checked; this was not an unlimited recursive crawl. External links, document downloads, action URLs and admin were excluded. Existing tests do not establish rich-result eligibility, content accuracy, or every possible URL permutation.
