# Product quote requests

The store approved the quote-button design and requested production rollout. The feature adds a quote button after the native add-to-cart form and before Call/Zalo. Products without a price or without stock use a filled red button; purchasable in-stock products use an outlined secondary button.

## Customer flow

Four fields: model/cartridge (prefilled from SKU or product name, editable), quantity, delivery area and phone. A fresh signed product-scoped token is fetched when the dialog opens, so cached product HTML does not embed an expiring token. The responsive dialog validates inputs, keeps entered values on failure and shows a BG reference only after the server confirms storage. Quote requests do not create orders, reserve stock, change prices or calculate delivery. Delivery is quoted separately. There is no email or SMS notification. Internal Zalo alerts come from n8n polling a private feed, see [internal-notify.md](internal-notify.md).

## Management

WooCommerce → **Yêu cầu báo giá**:
`/wp-admin/edit.php?post_type=tdt_quote_request`

Records are private and access requires `manage_woocommerce`; editor/subscriber roles cannot read or edit them. Native REST collection and record routes are also explicitly capability-gated. Records are forced to private visibility. Staff can set status (new, contacting, quoted, won, closed), assign a user with the WooCommerce-management capability, and add handling notes. New records can only be created by the quote-intake handler, not via the generic post editor/API. No personal data is returned by public endpoints.

Private quote create/update/delete events are excluded from the existing full-page cache purge. Public post/product invalidation retains its prior behavior. This release does not change cache rules or force a site-wide cold cache; existing public HTML may refresh according to its normal TTL (currently up to ten minutes).

## Intake safeguards

- Only published, unprotected products (and variations with public parents) are accepted.
- JSON body capped at 4096 bytes; bounded fields, integer quantity 1–9999, sanitized text and normalized Vietnamese mobile/landline numbers.
- Product-bound HMAC token with a 30-minute lifetime; same-origin checks and honeypot.
- Payload-based five-minute deduplication, including retries with a new token or an equivalent +84 phone format; atomic per-payload lock prevents concurrent duplicates.
- Rate counters: five distinct accepted attempts per normalized phone and thirty per REMOTE_ADDR within fifteen minutes. Counter identifiers use HMAC instead of storing raw network addresses or phone numbers. No proxy-supplied forwarding address is trusted.
- Intake/token responses are no-store. Failed or timed-out submissions never display a false success state.

The intake is public by design; these controls reduce accidental duplicates and basic spam and are not a replacement for hosting-level abuse protection. Data lives in the WordPress database and can be deleted by authorized managers using the normal trash/delete controls.

## Verification

Local WordPress integration fixture (not production):

```sh
cd /workspace/wordpress-dev
docker compose run --rm --entrypoint wp cli --exec='$_SERVER["REQUEST_METHOD"]="POST";' eval-file /tests/quote-requests.php
```

The fixture uses real WordPress REST routing, DB persistence, users/capabilities and cache hooks. If WooCommerce is not installed locally it supplies a minimal product adapter; full theme/WooCommerce integration must also be checked on the deployed site. It validates malformed fields, forged/expired tokens, foreign origins, private-product rejection, private management access, publish protection, deduplication, rate limiting, status/assignment persistence, cache isolation, no mail and no inventory mutation.

The early CLI exec sets a non-GET request method so the installed origin-cache MU plugin cannot serve or save an unrelated cached homepage during CLI execution. Use the same prefix when rendering `tests/quote-form-fixture.php` for isolated browser checks. Browser checks cover desktop/393 px/320 px, validation, transient HTTP failures, preserved fields, duplicate-click prevention, success references, reopen/close and restored page scrolling.

Before production signoff, verify the button on one priced and one contact-price product, submit one clearly marked test quote, read it with authorized REST credentials, update its workflow metadata, confirm anonymous access is forbidden, then delete only that test record. Verify product price/stock remain unchanged. No real order or external notification should be sent.

The module only starts when its view, JS and CSS are readable, allowing a partial FTP upload to leave the old product flow intact. Rollback: remove the module entry from the plugin bootstrap; retained private quote records are not deleted. Do not publish the CPT or expose its metadata to a public API.
