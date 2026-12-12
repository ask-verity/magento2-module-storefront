# Verity for Magento 2

This module renders the Verity site-search loader and the Verity Pixel tag in the
`<head>` of your Magento storefront. It holds no secrets and makes no server-side
calls to Verity: it prints two script tags, configured per store view, and answers
one request from the visitor's own browser, to set the visitor cookie (see
[The visitor cookie](#the-visitor-cookie)).

## Install

```bash
composer require verity/module-storefront
bin/magento setup:upgrade
```

We advise pinning an exact version in your `composer.json`.

## Settings

**Stores > Configuration > Verity > Storefront**

- **General: Site key.** Your Pixel site key (`pxs_…`) from Verity. One key per
  domain: set it on the store view. Empty switches the module off.
- **Site search: Enabled** and, only if your theme's search field is not found,
  **Search field selector** (copy it from your site search settings in Verity).
- **Pixel: Enabled**, **Consent mode**, **Consent purpose**, **OneTrust analytics
  group** and **OneTrust marketing group**. Copy these from your Pixel settings in
  Verity.
- **Advanced: Environment** (default scope only): Production, unless Verity asks
  you to use Staging.

A value of the wrong shape is refused when you save, with a message naming the field.

**Flush the page cache after changing these settings** (System > Cache Management),
or cached pages keep the old tags.

**Switch off any other search module** (for example Spotler Search or Mirasvit)
when site search is on: two search overlays on one field get in each other's way.

## The visitor cookie

With the Pixel on, the Pixel keeps a random visitor id in the cookie `_vrt_id`.
Safari deletes a cookie written by a script after 7 to 30 days without a visit, and
after 24 hours on a page reached from an ad click. So after the visitor's consent the
Pixel asks your store (`POST /verity/visitor/sync`, per store view, following the store
view's base URL) to set the cookie, and your store sets it in its answer. That cookie
lasts about 400 days, so a returning visitor is recognised.

- The request goes from the visitor's browser to your own store, never from your
  server to Verity. Without consent there is no request and no cookie.
- The cookie holds only the random visitor id the Pixel already used (SameSite=Lax,
  Path=/). The Pixel can read it, so it deletes it again when consent is withdrawn.
- The answer is never cached (`Cache-Control: no-store`), writes nothing to your
  database and starts no customer session. Your store refuses a request from another
  website (its Origin must be your store).
- Full page cache and Varnish never store a POST, and the request is same-origin, so
  no cache or Content Security Policy change is needed.
- There is no switch: it follows the Pixel being enabled and a valid site key.
- Declare `_vrt_id` in your consent banner as before: same name, same purpose.
  Nothing changes in your CMP setup.

## Compatibility

Supported: Magento Open Source and Adobe Commerce 2.4.7 and later, on the PHP
versions each release supports (2.4.7: PHP 8.1 to 8.3; 2.4.9: PHP 8.3 to 8.5).
Works with Luma and Hyvä themes.

What has been tested. "Smoke install" means a fresh install in production mode
behind Varnish, with the module's output checked on the storefront. "Browser
check" means the storefront was driven in a real browser.

| Magento | PHP | Smoke install | Browser check |
| --- | --- | --- | --- |
| 2.4.7-p10 | 8.1 | passed (also from the release zip) | Luma, visitor cookie |
| 2.4.7-p10 | 8.2 | passed | Luma and Hyvä 1.5.3, visitor cookie |
| 2.4.7-p10 | 8.3 | passed | not run |
| 2.4.9 | 8.3 | passed | not run |
| 2.4.9 | 8.4 | passed | not run |
| 2.4.9 | 8.5 | passed | Luma, visitor cookie |

## License

MIT, see [LICENSE](LICENSE).
