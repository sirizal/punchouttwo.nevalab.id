# Coupa PunchOut & cXML Deployment Plan

This document describes how to deploy the Kärcher → ISS Indonesia Coupa
integration (PunchOut catalog, purchase orders, order confirmations, ASN, and
invoices) to production.

The integration is implemented in phases 1–6:

1. Configuration, schema, and enums.
2. cXML builders and parsers.
3. PunchOut setup, session, and return services.
4. Storefront PunchOut UX (banner, `Kirim ke Coupa`, read-only inspect mode).
5. Inbound `OrderRequest` ingestion.
6. Outbound `ConfirmationRequest`, `ShipNoticeRequest`, and
   `InvoiceDetailRequest`.

The Filament administration screens, readiness command, and automated test
suite are intentionally out of scope for this release.

---

## 1. Prerequisites

| Item | Value |
| --- | --- |
| Public catalog origin | `https://punchout.karcher.nevalab.id` |
| Coupa test instance | `https://test.coupahost.issworld.com` |
| PHP | 8.5 |
| Database | PostgreSQL (production), SQLite (tests) |
| Queue driver | `database` (or Redis) |
| Session driver | `database` |
| Cache | `database` or Redis |

The public origin **must** be reachable by:

- Coupa's servers (for `POST /punchout/setup` and `POST /cxml/order`).
- The buyer's browser (for `GET /punchout/start/{token}`). This is a top-level
  browser navigation, not a server-to-server call.

> The catalog is opened in the buyer's browser. If ISS configures Coupa to
> embed the catalog in an iframe instead of a popup/new tab, third-party cookie
> rules may drop the Laravel session cookie. Confirm with ISS that the PunchOut
> window opens top-level. If an iframe is unavoidable, set
> `SESSION_SAME_SITE=none` and `SESSION_SECURE_COOKIE=true` and re-test.

---

## 2. DNS and TLS

1. Create a DNS `A`/`AAAA` record (or `CNAME`) for
   `punchout.karcher.nevalab.id` pointing at the production load balancer.
2. Issue a valid TLS certificate for the hostname (Let's Encrypt or the
   corporate CA). HTTP must redirect to HTTPS.
3. Terminate TLS at the load balancer and forward `X-Forwarded-Proto`,
   `X-Forwarded-For`, and `Host` to PHP.
4. Configure trusted proxies so Laravel generates `https://` URLs:

   ```php
   // bootstrap/app.php
   $middleware->trustProxies(at: ['10.0.0.0/8', '172.16.0.0/12']);
   ```

   Use the narrowest CIDR range that covers the load balancer.

5. Verify with:

   ```bash
   curl -I https://punchout.karcher.nevalab.id/up
   curl -s https://punchout.karcher.nevalab.id/punchout/setup | head
   ```

---

## 3. Environment variables

Add these to the production `.env` (see `.env.example` for placeholders):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://punchout.karcher.nevalab.id

# PunchOut
COUPA_ENABLED=true
COUPA_PUBLIC_URL=https://punchout.karcher.nevalab.id
COUPA_DEPLOYMENT_MODE=production

# Supplier (Kärcher) and buyer (ISS) credentials
COUPA_CONNECTION_NAME="ISS Indonesia — Coupa Production"
COUPA_BUYER_IDENTITY=ISS_ID
COUPA_BUYER_DOMAIN=DUNS
COUPA_SUPPLIER_IDENTITY=karcher_id
COUPA_SUPPLIER_DOMAIN=DUNS
COUPA_SHARED_SECRET=__ROTATE_ME__

# Coupa outbound endpoints
COUPA_BASE_URL=https://test.coupahost.issworld.com
COUPA_CONFIRMATION_PATH=/cxml/order_confirmation
COUPA_HTTP_TIMEOUT=30

# Session / cookies
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

Notes:

- `COUPA_PUBLIC_URL` is deliberately separate from `APP_URL`. It is the origin
  written into `PunchOutSetupResponse/StartPage/URL`.
- `COUPA_DEPLOYMENT_MODE` is used as the default when a connection cannot be
  resolved from the inbound `Request@deploymentMode`. Connections are matched
  by deployment mode first, then by `From`/`To` identity + shared secret.
- Use the same value Coupa sends (`test` for the sandbox, `production` for
  go-live). Update the `punchout_connections` row (or its env-backed seeder)
  at the same time.
- Store the shared secret in the secret manager, not in the repository.

---

## 4. Database migration and seeders

> Never run `migrate:fresh` or `migrate:refresh` in this project. They drop
> storefront data.

```bash
php artisan migrate --force

# Populate cXML UOM codes on the existing units.
php artisan db:seed --class=UnitCxmlUomSeeder --no-interaction --force

# Create/update the ISS Coupa connection (idempotent by name).
php artisan db:seed --class=CoupaConnectionSeeder --no-interaction --force
```

Do **not** run `php artisan db:seed` without `--class`: the default
`DatabaseSeeder` calls `ShopSeeder`, which force-deletes categories.

Verification:

```bash
php artisan tinker --execute '
  echo App\Models\PunchoutConnection::query()
      ->get(["name", "environment", "buyer_identity", "supplier_identity", "is_active"])
      ->toJson(JSON_PRETTY_PRINT);
'
```

Confirm exactly one active connection for the intended deployment mode.

---

## 5. Application build and cache

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Re-run the cache commands after every `.env` or config change.

Routes added by the integration:

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/punchout/setup` | `PunchOutSetupRequest` → `PunchOutSetupResponse` |
| `GET` | `/punchout/start/{token}` | Opens the catalog, binds the container session |
| `POST` | `/punchout/return` | `PunchOutOrderMessage` auto-posted to Coupa |
| `POST` | `/cxml/order` | Inbound `OrderRequest` → generic `Response` |

`/punchout/setup` and `/cxml/*` are excluded from CSRF validation because Coupa
posts server-to-server. Do not remove those exceptions.

---

## 6. Web server configuration

- Allow request bodies large enough for cXML POs (a few MB is plenty).
- Do not buffer or rewrite the response body; Coupa expects `text/xml`.
- Raise the PHP `post_max_size` and `max_execution_time` if large POs are
  expected.
- Keep `/punchout/setup` and `/cxml/*` served by PHP directly (no static cache).

Example Nginx location:

```nginx
location ~ ^/(punchout|cxml)/ {
    try_files $uri /index.php?$query_string;
    client_max_body_size 8m;
}
```

---

## 7. Queue workers

Outbound confirmation, ASN, and invoice jobs live in `app/Jobs` and implement
`ShouldQueue`. They are retried with the backoff schedule
`60, 300, 900, 3600, 7200` seconds.

Run at least one worker supervised by systemd, Supervisor, or Horizon:

```bash
php artisan queue:work --queue=default --sleep=3 --tries=5 --timeout=90
```

The queue connection must match `QUEUE_CONNECTION` (default `database`). If
`database` is used, make sure the `jobs` and `failed_jobs` tables exist.

Coupa expects a response to a PO within 60 seconds. The inbound
`POST /cxml/order` persists the order and returns a `200 OK` synchronously.
Confirmations, ASNs, and invoices are built and sent by
`CoupaConfirmationService`, `CoupaShipNoticeService`, and
`CoupaInvoiceService`; the matching queued jobs (`SendCoupaConfirmation`,
`SendCoupaShipNotice`, `SendCoupaInvoice`) are available for a later admin or
automation layer to dispatch. The Filament screens that would trigger them are
out of scope for this release.

---

## 8. Coupa configuration (ISS side)

Configure the supplier in Coupa with:

| Coupa field | Value |
| --- | --- |
| PunchOut setup URL | `https://punchout.karcher.nevalab.id/punchout/setup` |
| Supplier identity | `karcher_id` |
| Supplier domain | `DUNS` |
| Buyer identity | `ISS_ID` |
| Buyer domain | `DUNS` |
| Shared secret | the value in `COUPA_SHARED_SECRET` |
| Deployment mode | `test` (sandbox) / `production` (go-live) |
| Catalog logo | 150 × 50 PNG (`config('coupa.logo_path')`, optional) |

Coupa's `BrowserFormPost` URL must be an HTTPS URL whose host matches
`config('coupa.allowed_return_hosts')` (default `*.coupahost.com`,
`*.issworld.com`). Add the Coupa host if ISS uses a different domain.

Outbound document endpoints (relative to `COUPA_BASE_URL`):

| Document | Default path | Status |
| --- | --- | --- |
| Order confirmation | `/cxml/order_confirmation` | **Confirm the exact path with ISS**; Coupa does not publish it consistently |
| ASN | `/cxml/ship_notice_request` | Confirmed |
| Invoice | `/cxml/invoices` | Confirmed |

Both the confirmation path and the base URL are environment-driven, so they can
be corrected without a code change.

---

## 9. Sandbox acceptance run

Run this sequence against the Coupa test instance before go-live.

1. **PunchOut setup**: start a PunchOut from Coupa. Confirm the catalog opens
   and the black `ISS Indonesia · Coupa PunchOut` banner is visible.
2. **Cart return**: add two units, open the cart, click **Kirim ke Coupa**.
   Coupa should receive the `PunchOutOrderMessage` and show the line with
   `IDR 6.000.000` × 2.
3. **Inspect session**: trigger a Coupa "inspect" action. Confirm the banner
   shows **Mode lihat saja**, quantities are read-only, and the original lines
   are echoed back with `operationAllowed="inspect"`.
4. **Purchase order**: submit a requisition/PO in Coupa. Confirm
   `/cxml/order` returns `200 OK` and a row appears in `coupa_orders` with
   matching `order_id`, total, and lines.
5. **Confirmation**: send the confirmation. Confirm Coupa accepts it and the
   order status becomes `confirmed`.
6. **ASN**: create and send a shipment. Confirm Coupa shows the shipment and
   the order status becomes `shipped`.
7. **Invoice**: create and send the invoice. Confirm Coupa shows the invoice
   and the order status becomes `invoiced`.

Useful diagnostics:

```bash
tail -f storage/logs/laravel.log

php artisan tinker --execute '
  echo App\Models\CoupaMessage::query()
      ->latest("id")
      ->limit(20)
      ->get(["direction", "document_type", "http_status", "error_message", "created_at"])
      ->toJson(JSON_PRETTY_PRINT);
'
```

`coupa_messages` stores redacted request/response bodies. The shared secret is
never persisted.

### Local simulator (non-production only)

```bash
# Print the outgoing setup request without posting it.
php artisan coupa:simulate-setup --dry-run

# Post a create request to the local /punchout/setup endpoint.
php artisan coupa:simulate-setup

# Simulate an inspect session for a specific SKU.
php artisan coupa:simulate-setup --operation=inspect --sku=hd-5-11-p-15209600
```

Do not expose the simulator in production; it is a console command only.

---

## 10. Security checklist

- [ ] HTTPS only; HSTS enabled at the edge.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] Shared secret stored in the secret manager and rotated after handover.
- [ ] `punchout_connections.shared_secret` is encrypted at rest by the model
      cast; verify the database user cannot read application keys.
- [ ] CSRF exceptions limited to `punchout/setup` and `cxml/*`.
- [ ] Rate limits active: `throttle:60,1` on PunchOut, `throttle:120,1` on
      cXML orders.
- [ ] Timestamp skew limited to 300 seconds (`COUPA_TIMESTAMP_SKEW`).
- [ ] `BrowserFormPost` restricted to `allowed_return_hosts`.
- [ ] Session cookies `Secure` and `HttpOnly`.
- [ ] Logs and `coupa_messages` do not contain the shared secret (verify with
      `grep -i sharedsecret storage/logs/laravel.log`).
- [ ] Database backups include the `coupa_*` and `punchout_*` tables.

---

## 11. Rollback

1. Disable the integration without touching storefront data:

   ```bash
   COUPA_ENABLED=false
   php artisan config:cache
   ```

   Coupa then receives no new PunchOut sessions; existing storefront pages keep
   working.

2. To remove the schema (only if the integration is being retired):

   ```bash
   php artisan migrate:rollback --step=1
   ```

   This drops the `coupa_*` and `punchout_*` tables and the `units.cxml_uom`
   column. It does **not** touch products, categories, or orders.

3. Re-run the standard storefront deploy to restore the previous release.

---

## 12. Post-launch monitoring

- Alert on `coupa_messages.http_status >= 400` and on
  `error_message IS NOT NULL`.
- Alert when a `coupa_orders` row stays `received` (no confirmation) for more
  than 15 minutes.
- Alert on failed queue jobs.
- Review `punchout_sessions` for expired sessions that never returned.
- Rotate the shared secret with ISS on a agreed schedule, coordinating the
  Coupa-side change.
