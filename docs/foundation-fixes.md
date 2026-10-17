# Foundation fixes

These changes are prepared in the repository. They have not been deployed to thanhduc.vn.

## Behavior

- Repair the known product/category H1 closing-tag mismatch without consuming a valid heading's following paragraph. Exclude scripts, styles and comments from the new repair path.
- Remove the known transparent 12px/13px legacy heading only when a separate primary H1 exists. If it is the only heading, retain it and correct its closing tag; making those remaining titles visible requires a separate template decision.
- Replace three verified obsolete internal category hrefs in `the_content`, using the WordPress HTML tag processor: `/may-in-a4-cu/` → `/may-a4-cu/`, `/may-in-a3-cu/` → `/may-a3-cu/`, `/muc-in-gia-re/` → `/muc-gia-re/`. Preserve query strings/fragments. External URLs, scripts, comments and the unresolved Epson L360 link remain unchanged. This does not modify the database or install HTTP redirects for old URLs. WordPress without the tag processor leaves content unchanged.
- For `/wpms-html-sitemap/` only, add noindex and exclude it from the Yoast sitemap when content/excerpt are empty or the unresolved legacy marker. Real content or a registered legacy sitemap shortcode disables this exclusion. This does not rebuild a complete HTML sitemap or delete the page.
- Replace the SEO workflow's overescaped regex with a standard-library HTML parser and failing checks. Live checks run on manual dispatch after deployment to avoid racing the FTP deploy workflow. Push runs parser and isolated heading tests.

## Validation

```sh
cd /workspace/THANHDUC-WORDPRESS
python3 -m unittest discover -s tests -p 'test_*.py'
docker run --rm --network none -v /workspace/THANHDUC-WORDPRESS:/src:ro \
  wordpress:php8.3-apache php /src/tests/heading-integrity.php
# Local WordPress, not production:
docker compose -f /workspace/wordpress-dev/compose.yaml run --rm \
  -v /workspace/THANHDUC-WORDPRESS/tests:/tests:ro cli \
  wp eval-file /tests/legacy-content-links.php
docker compose -f /workspace/wordpress-dev/compose.yaml run --rm \
  -v /workspace/THANHDUC-WORDPRESS/tests:/tests:ro cli \
  wp eval-file /tests/placeholder-sitemap.php
# Read-only; the unmodified live site still fails known heading checks:
python3 scripts/technical-seo-audit.py
```

The 1,249 downloaded HTML documents were replayed through the new generic heading path. 934 changed; script/style/footer blocks and link/image tags were preserved byte-for-byte and repeated repair was idempotent. All 934 known malformed legacy closures were corrected. Three documents still have multiple H1 elements outside this narrow pattern. Six documents retain their sole transparent legacy H1, now correctly closed. These are follow-up template work, not silently deleted headings.

Eight saved-HTML renders (home/category/product/article at mobile/desktop widths) were checked again after repair. No horizontal overflow or broken images were observed; scripts and third-party networking were restricted in the same way as the baseline audit. This is fixture validation, not production runtime or checkout validation.

## Deployment and rollback

The repository's existing deploy workflow publishes plugins when matching changes reach `main`. No push or deployment was performed for this patch. Before deployment, retain the previous plugin package. Deploy the matching bootstrap plus both new modules together, purge the site's origin/CDN HTML cache through its normal administration tools, then manually dispatch the read-only technical audit. Check the three repaired content-link targets and the placeholder page robots/sitemap behavior.

If necessary restore the previous package and purge HTML caches again. Do not change prices, inventory, cache rules or payment configuration as part of this patch. The Epson L360 link and source database links still require an approved destination/content update. A complete production-equivalent staging environment was explicitly skipped; local validation does not replace it.


## Epson L360 follow-up — 18/10/2026

Verified `/epson-l360/` returns HTTP 200 and describes the Epson L360 printer (print/scan/copy), matching the retired `/may-in-phun-mau-epson-l360/` links. The content-link map now uses that destination. A narrow 301 redirect handles GET/HEAD requests to the old path only when WordPress reports 404; query parameters are preserved. A page restored at the old URL and non-GET/HEAD requests are not overridden. Added redirect-target tests and advanced the existing origin-cache revision to refresh source pages on deployment. This resolves the Epson destination limitation recorded above; other follow-up items remain separate.
