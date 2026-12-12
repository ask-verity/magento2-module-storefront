# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-12

The first public release (1.0.0 was never published; its changes are part of this one).

### Added

- Settings under Stores > Configuration > Verity > Storefront, per store view:
  site key, site search, Pixel consent settings and the environment.
- Save-time validation of the site key, the search field selector and the OneTrust
  group ids.
- Two widgets for Verity content personalization: "Verity personalisation
  slot" (handle, default CMS block) and "Verity personalisation variant" (key, label,
  CMS block), usable in Page Builder, CMS content and Content > Widgets. The markup is
  the same for every visitor, so it is safe under the full page cache. An invalid
  handle or key renders nothing.
- With the Pixel tag: one fixed CSS rule and one fixed inline line that keep a slot's
  default hidden for at most 1200 ms on a returning visitor's page, so a variant does
  not flash in after the default. They are whitelisted by static CSP hashes. The line
  stands down when Magento's "Move JS code to the bottom of the page" is on.
- The Pixel tag marks checkout, payment and customer account pages
  (`data-vrt-no-code="checkout"`), so custom code added in Verity never runs there.
- The store's own server sets the Pixel's readable visitor cookie `_vrt_id`: the Pixel
  tag names `POST /verity/visitor/sync` (`data-server-cookie`), and the Pixel calls it
  only after consent. The answer sets the cookie for 400 days, `SameSite=Lax`, never
  `HttpOnly`, so Safari no longer deletes it after 7 days. The call is refused unless its
  `Origin` is the store's own host, starts no PHP session, does not renew
  `private_content_version` and is never cached. It answers 404 where the Pixel is off.
- Requires `magento/module-cms` and `magento/module-widget`.
