# SEO and GEO audit — 6 December 2026

The implementation improves the public PHP templates and the URLs generated from the local database. It preserves existing working-tree changes. It has not been deployed to production, submitted to Search Console, or submitted for AdSense approval.

## Findings and changes

| Finding | Implemented change |
| --- | --- |
| Long keyword-driven essays below tools | Replaced them with short instructions, relevant answers and links on paper selectors, AI paper generation, MCQ tools and test-series pages. Shortened shared subject guidance and the hosting guide. |
| Repeated or contradictory titles, descriptions and social tags | Consolidated 17 public page heads through the shared metadata renderer. Removed obsolete keyword tags from those heads and the shared shell. |
| Hard-coded aggregate ratings | Removed unverified 4.8/2,100 and 4.9/1,250 rating claims from generator markup. |
| FAQ markup describing removed content or unsupported claims | Removed the affected graphs. Kept useful visible answers and existing markup that still describes visible content. |
| Broad notes rewrite intercepted MCQ and test-series URLs | Moved the catch-all behind the named routes. The initial crawl found 208 sitemap URLs resolving to the notes directory. |
| Exercise titles ending in numbers were interpreted as note IDs | Resolve complete note and download slugs first; preserve matching legacy ID URLs as redirects. |
| Public sitemap was an old static XML file | Route `/sitemap.xml` to the database-backed generator. The checked-in static file is no longer served at that route when Apache rewrites are enabled. |
| Sitemap chapter URLs differed from page canonicals | Reuse the MCQ page URL builder. Correct the enum-to-class comparison for note chapter joins, include available class note directories, and omit unresolved chapter aliases. |
| Duplicate notes sitemap URLs and invented fallback dates | Deduplicate paths within each sitemap part; omit unknown modification dates. Validate the configured HTTPS origin. |
| A programming question broke its JSON-LD script | Escape HTML-sensitive characters when serializing question data. A literal closing script tag in a question can no longer truncate that graph. |
| Inconsistent headings and internal links | Add the topic tool's main heading, change the textbook viewer's second H1 to H2, and link shared Home/Notes navigation to canonical destinations. |
| AI-readable guide overstated the service | Describe AI assistance, available material and plan limits accurately; add the uploaded-notes directory. |

The content keeps the actual educational tools and question resources central. It avoids promises of exam predictions, guaranteed results, universal syllabus coverage, fabricated credentials and deliberate spelling mistakes. Some legacy URLs still contain `2026`; they remain addressable to preserve existing links and workflows.

## Verification

- Crawled all **314 URLs** advertised by the two dynamic sitemaps against `http://localhost:8001`: zero failures for HTTP responses, redirecting canonicals, title/description/canonical counts, H1 count, duplicate social metadata, JSON-LD parsing, PHP errors and `X-Robots-Tag` noindex conflicts.
- Rechecked a representative set after the shared metadata update: **45 pages passed**.
- PHP syntax checks passed for the changed PHP files. `git diff --check` passed.
- Compared edited templates with their pre-edit working-tree snapshots: form controls and non-JSON-LD script blocks were preserved. Note slug resolution changed only to repair URL handling.
- Browser inspection confirmed the matric selector renders its five class choices, one main heading and the shorter guide. At the browser's enforced narrow viewport, there was no horizontal overflow or broken image.
- Local responses already use gzip for HTML, CSS and JavaScript. No claim of a production Core Web Vitals pass is made; localhost timings are not field measurements.

Reproduce the crawl with:

```powershell
python scripts/check_seo.py http://localhost:8001 --all
```

The checker uses GET requests. Existing application GET handlers may update view counts, caches or Drive availability records. Run broad checks in development first.

## AdSense and editorial work still required

**This is not an AdSense approval certificate.** Original learning material, rights to publish it, accurate answers and the live visitor experience need review beyond metadata.

1. **Advertising and privacy disclosures conflict.** `includes/monetag_ads.php` enables push/vignette placements on note download pages, while the privacy policy and cookie banner say third-party advertising is disabled. Those placements are not controlled by the analytics consent choice. Advertising and consent behavior were preserved under the requirement to retain functionality. Resolve this discrepancy before applying for AdSense.
2. **Review uploaded resources and AI questions.** Check ownership or permission, answer accuracy, subject/chapter labels, source attribution and author/reviewer information. The local data includes some notes assigned to chapters outside the selected subject. They should be corrected editorially, rather than hidden behind generated copy. No uploaded learning files were deleted or rewritten.
3. **Choose AdSense placements carefully.** Do not automatically put ads on empty results, login/payment screens, navigation-only screens or unreviewed generated output. The download must remain easy to find and distinguish from ads.
4. **Handle duplicate resource slugs.** Repeated uploads can share a canonical slug. The sitemap removes duplicates within each part. Collections exceeding 25,000 notes also need a cross-part collision review; different documents with the same slug need a deliberate content/URL decision.

## Production rollout and measurement

Sitemap layout: `/sitemap.xml` contains the remaining public pages, `/sitemap-notes.xml` contains individual note and download pages, and `/BoardExamPreparation.xml` is the separate board-exam snapshot. The main generator excludes URLs listed in that snapshot. Refresh the board snapshot when adding board pages; new pages remain discoverable in the main sitemap until then. Deploy the XML snapshot with the generator.

1. Deploy the reviewed PHP files and `.htaccess` together. Confirm Apache honors rewrites and headers, and that the configured public URL is `https://ahmadlearninghub.com.pk`.
2. Fetch all three live sitemaps and run the checker against production. Live data, Drive availability and hosting configuration can differ from development.
3. Submit `/sitemap.xml`, `/sitemap-notes.xml` and `/BoardExamPreparation.xml` in Search Console. Inspect a paper generator, MCQ chapter, notes page and test-series page. Check selected canonicals, indexing and rendered content.
4. Use Google's Rich Results Test for applicable markup. Valid JSON is necessary but does not establish eligibility for a rich result.
5. Measure production LCP, INP and CLS with PageSpeed Insights and Search Console. Review mobile download usability, overlays and third-party requests.
6. Track impressions, clicks, useful search queries and completed learning tasks over time. Improve genuine subject resources and explanations where visitors need them. Search Console access, traffic baselines, ranking positions, backlinks and content rights were not available for this audit; no numerical overall SEO score is asserted.

GEO here means accessible text, clear answers, consistent organization identity and truthful structured data. The existing wildcard robots policy permits public search crawling. `llms.txt` is a supplementary guide, not a guarantee of indexing or AI citations.

## Primary guidance used

- [Google Search Essentials](https://developers.google.com/search/docs/essentials)
- [Helpful, reliable, people-first content](https://developers.google.com/search/docs/fundamentals/creating-helpful-content) — Google has no preferred word count.
- [Google AI search optimization](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) — established SEO and useful original content remain the foundation.
- [Google guidance on generative AI content](https://developers.google.com/search/docs/fundamentals/using-gen-ai-content)
- [Canonical URL consolidation](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls)
- [Build and submit a sitemap](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap)
- [AdSense site readiness](https://support.google.com/adsense/answer/7299563?hl=en)
- [Publisher policy: screens without valuable publisher content](https://support.google.com/publisherpolicies/answer/11112688?hl=en)
- [Publisher policy: replicated content](https://support.google.com/publisherpolicies/answer/11190248?hl=en)

Search rankings, traffic growth, AI citations and AdSense approval remain decisions and outcomes outside this code change.
