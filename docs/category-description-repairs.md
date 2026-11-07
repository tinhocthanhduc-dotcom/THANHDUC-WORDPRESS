# Preserve rich category descriptions during link repair

WooCommerce category REST updates passed the A3 used-printer description through
WordPress' strict term filter, removing headings, spans and layout markup. This
one-time migration restores the approved rich description of term 260 and fixes
the known legacy href in term 259 without stripping its existing formatting.

The payload contains public descriptions only. It is limited to thanhduc.vn and
product_cat IDs 259/260. Each source must match an explicitly captured SHA-256
hash, or the term is skipped. The desired content is sanitized with WordPress'
post HTML allowlist. Strict term filters are removed only around wp_update_term
and restored in finally, including failures. An atomic option claim prevents
concurrent application; failures and source conflicts are recorded and never
retried automatically. There is no new public write endpoint.

Validation uses WordPress' real HTML sanitizer in the existing local WordPress
Docker image and checks rich tags, source-conflict protection, repeat runs,
filter restoration after exceptions, and the hostname guard:

```sh
docker run --rm --network none -v "$PWD:/src:ro" wordpress:php8.3-apache \
  php /src/tests/category-description-repairs.php
```

After deployment verify both term descriptions through REST and public category
HTML, including headings, styles and repaired hrefs. Restore a reviewed prior
snapshot through the same scoped migration if rollback is needed; ordinary term
REST writes can strip rich HTML again.
