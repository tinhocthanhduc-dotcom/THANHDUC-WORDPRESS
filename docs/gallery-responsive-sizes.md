# Gallery responsive sizes

On the Epson L1310 desktop gallery, WordPress prepends `auto` to `sizes` on
native lazy images. Flatsome subsequently replaces native lazy loading while
leaving `auto` in place. Chromium then selects the 1254px original for the last
slide despite its 370px visible width. A controlled test on the same HTML chose
the 768px variant after removing only the leading `auto, `.

The attachment attribute filter removes that prefix only for the existing smart
gallery virtual size on frontend product pages. It retains the explicit sizes
fallback, srcset, alt, loading, and full zoom/lightbox URL. Thumbnail, normalized
related-product, archive, admin and dimensional image requests are unchanged.
The origin-cache revision advances so deployment warmup clears old HTML through
the existing cache migration.

Validation:

```sh
php tests/gallery-responsive-sizes.php
php tests/heading-integrity.php
python3 -m unittest discover -s tests -p 'test_*.py'
```

The gallery suite checks scope, retained attributes, malformed/missing sizes,
case/whitespace and idempotence. The existing technical SEO workflow runs it on
changes to the gallery module or test. After deployment, check the ordinary and
uncached Epson product URLs, all four slides at mobile/desktop widths, and the
full zoom destination. An origin HTML purge does not prove CDN cache freshness;
verify the served HTML and selected resource explicitly.

Rollback: revert the gallery filter and advance the cache revision again before
redeploying. Media originals and product data are not modified by this patch.
