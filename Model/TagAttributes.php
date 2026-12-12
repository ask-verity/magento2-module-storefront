<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model;

/**
 * The two tags' attributes from the stored settings: config in, attributes out.
 *
 * The same rules as Verity's own renderers (the Pixel's `snippet_attributes`,
 * the loader's `loader_attributes`); the shared vectors in the Verity monorepo
 * run against both. A value outside its shape renders NO tag rather than a tag
 * that quietly does less: the output lands in the storefront's HTML.
 *
 * Attribute names are a closed set held here; the template writes only these.
 */
class TagAttributes
{
    /**
     * The Pixel's one-line queue stub. Its sha256 is whitelisted in etc/csp_whitelist.xml;
     * a unit test keeps the two equal, so change both or neither.
     */
    public const PIXEL_STUB = 'window.vrt=window.vrt||function(){(vrt.q=vrt.q||[]).push(arguments)};';

    /**
     * The personalisation anti-flicker stub (ADR-0693), rendered with the Pixel tag: when
     * the id-less marker localStorage["vrt_slot"] exists, it sets data-vrt-pending on
     * <html> and removes it again after 1200 ms on its own timer (the fail-safe for
     * every case where the slot script never runs). It stands down when a slot is
     * already in the document: Magento's "Move JS code to the bottom of the page"
     * (dev/js/move_script_to_bottom) moves every inline script below the content with
     * no supported exemption, and a stub that ran there would hide a default that has
     * already painted. Such a store then behaves as one without the stub. Its sha256 is whitelisted in
     * etc/csp_whitelist.xml (script-src); a unit test keeps the two equal, and another
     * keeps it equal to the slot markup contract in the Verity monorepo.
     */
    public const SLOT_STUB = '(function(){try{if(localStorage.getItem("vrt_slot")'
        . '&&!document.querySelector("[data-vrt-slot]")){'
        . 'var h=document.documentElement;h.setAttribute("data-vrt-pending","");'
        . 'setTimeout(function(){h.removeAttribute("data-vrt-pending")},1200)}}catch(e){}})();';

    /**
     * The rule that hides an undecided slot while the stub's attribute is set (ADR-0693).
     * Its sha256 is whitelisted in etc/csp_whitelist.xml (style-src).
     */
    public const SLOT_CSS = 'html[data-vrt-pending] [data-vrt-slot]:not([data-vrt-done]){visibility:hidden}';

    /** The Pixel tag's attributes, in render order. */
    public const PIXEL_ATTRIBUTE_NAMES = [
        'data-site',
        'data-consent-mode',
        'data-consent-purpose',
        'data-onetrust-analytics',
        'data-onetrust-marketing',
    ];

    /**
     * The attribute that keeps customer custom code off a page (ADR-0688, plan 2026-12-09
     * onsite custom code, D6), rendered last on the Pixel tag. Its value is a
     * space-separated list of reasons; the Pixel loader treats any non-empty value as
     * "load no custom code and no preview here". On Magento the one reason is `checkout`:
     * the admin is a separate area (adminhtml) where the Pixel never renders, so the
     * WordPress plugin's `privileged` has no storefront counterpart here.
     */
    public const PIXEL_NO_CODE_ATTRIBUTE_NAME = 'data-vrt-no-code';

    /**
     * The attribute that names the store's visitor sync endpoint (plan 2026-12-12 the shop
     * sets the visitor id as a server cookie, D3/D5): the Pixel then never rewrites the
     * `_vrt_id` cookie itself and POSTs its id to this same-origin path, whose answer sets
     * the cookie (Controller/Visitor/Sync.php). Rendered after the consent attributes and
     * before `data-vrt-no-code`.
     */
    public const PIXEL_SERVER_COOKIE_ATTRIBUTE_NAME = 'data-server-cookie';

    /** The one `data-vrt-no-code` reason on Magento. */
    public const PIXEL_NO_CODE_CHECKOUT = 'checkout';

    /**
     * Full action names (route_controller_action) that start with one of these are
     * checkout, payment or account pages: the one-page checkout and its success and
     * failure pages (but not the cart, checkout_cart_*), multi-address checkout, the
     * PayPal and Braintree review and return pages, the account's login, register,
     * dashboard and address pages, and the guest "Orders and Returns" order view.
     */
    public const NO_CODE_ACTION_PREFIXES = [
        'checkout_',
        'multishipping_',
        'paypal_',
        'braintree_',
        'customer_account_',
        'customer_address_',
        'sales_guest_',
    ];

    /** Full action names under a prefix above that are not checkout pages. */
    public const NO_CODE_ACTION_EXCEPTIONS = ['checkout_cart_'];

    /**
     * The layout handle every My Account page includes (orders, wishlist, newsletter,
     * saved cards, downloads, reviews, also those of third-party modules).
     */
    public const ACCOUNT_LAYOUT_HANDLE = 'customer_account';

    /** The loader tag's attributes, in render order. No data-platform: the loader accepts none for Magento. */
    public const SEARCH_ATTRIBUTE_NAMES = [
        'data-site',
        'data-presentment-currency',
        'data-selector',
    ];

    /** Fixed hosts per environment; never a free host. */
    private const HOSTS = [
        'production' => ['pixel' => 'px.vrtdg.com', 'search' => 'search.vrtdg.com'],
        'staging' => ['pixel' => 'px-staging.vrtdg.com', 'search' => 'search-staging.vrtdg.com'],
    ];

    /**
     * @var Validation
     */
    private Validation $validation;

    /**
     * @param Validation $validation
     */
    public function __construct(Validation $validation)
    {
        $this->validation = $validation;
    }

    /**
     * The script URL of a service in an environment, or null for an unknown one.
     *
     * @param string $environment production|staging
     * @param string $service pixel|search
     * @return string|null
     */
    public function scriptUrl(string $environment, string $service): ?string
    {
        $host = self::HOSTS[$environment][$service] ?? null;
        if ($host === null) {
            return null;
        }
        return 'https://' . $host . ($service === 'pixel' ? '/v1.js' : '/s1.js');
    }

    /**
     * The Pixel tag's attributes (name => value, in render order), or null to render nothing.
     *
     * Mode and purpose render only their non-default value; an unknown one is the
     * default, as in Verity. An empty OneTrust field is unset (the SDK default).
     *
     * @param string $siteKey
     * @param string $consentMode
     * @param string $consentPurpose
     * @param string $oneTrustAnalytics
     * @param string $oneTrustMarketing
     * @return array<string, string>|null
     */
    public function pixel(
        string $siteKey,
        string $consentMode,
        string $consentPurpose,
        string $oneTrustAnalytics,
        string $oneTrustMarketing
    ): ?array {
        if (!$this->validation->isSiteKey($siteKey)) {
            return null;
        }
        $attributes = ['data-site' => $siteKey];
        if ($consentMode === 'manual') {
            $attributes['data-consent-mode'] = 'manual';
        }
        if ($consentPurpose === 'analytics') {
            $attributes['data-consent-purpose'] = 'analytics';
        }
        foreach (['analytics' => $oneTrustAnalytics, 'marketing' => $oneTrustMarketing] as $purpose => $group) {
            if ($group === '') {
                continue;
            }
            if (!$this->validation->isOneTrustGroup($group)) {
                return null;
            }
            $attributes['data-onetrust-' . $purpose] = $group;
        }
        return $attributes;
    }

    /**
     * The path when the Pixel takes it as a sync endpoint (it starts with `/`, and not with
     * `//` or a slash and a backslash, which a browser reads as another host), else null. The Pixel's own rule;
     * the shared vectors' `attribute` rows pin both.
     *
     * @param string $path
     * @return string|null
     */
    public function serverCookiePath(string $path): ?string
    {
        return preg_match('#^/(?![/\\\\])#', $path) === 1 ? $path : null;
    }

    /**
     * The Pixel attributes with `data-server-cookie` appended when the path passes
     * serverCookiePath(), or unchanged (null stays null).
     *
     * @param array<string, string>|null $attributes the Pixel attributes (pixel())
     * @param string $path the sync endpoint's path on this store view
     * @return array<string, string>|null
     */
    public function pixelServerCookie(?array $attributes, string $path): ?array
    {
        $path = $this->serverCookiePath($path);
        if ($attributes === null || $path === null) {
            return $attributes;
        }
        $attributes[self::PIXEL_SERVER_COOKIE_ATTRIBUTE_NAME] = $path;
        return $attributes;
    }

    /**
     * Whether a page is one customer custom code must never run on: a checkout, payment
     * or account page, by its full action name or the My Account layout handle.
     *
     * @param string $fullActionName route_controller_action, lowercase
     * @param string[] $handles the page's layout handles
     * @return bool
     */
    public function isNoCodePage(string $fullActionName, array $handles): bool
    {
        if (in_array(self::ACCOUNT_LAYOUT_HANDLE, $handles, true)) {
            return true;
        }
        $name = strtolower($fullActionName);
        foreach (self::NO_CODE_ACTION_EXCEPTIONS as $exception) {
            if (strpos($name, $exception) === 0) {
                return false;
            }
        }
        foreach (self::NO_CODE_ACTION_PREFIXES as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * The Pixel attributes with `data-vrt-no-code="checkout"` appended on a no-code
     * page, or unchanged (null stays null).
     *
     * @param array<string, string>|null $attributes the Pixel attributes (pixel())
     * @param bool $checkout whether isNoCodePage() holds
     * @return array<string, string>|null
     */
    public function pixelNoCode(?array $attributes, bool $checkout): ?array
    {
        if ($attributes === null || !$checkout) {
            return $attributes;
        }
        $attributes[self::PIXEL_NO_CODE_ATTRIBUTE_NAME] = self::PIXEL_NO_CODE_CHECKOUT;
        return $attributes;
    }

    /**
     * The loader tag's attributes (name => value, in render order), or null to render nothing.
     *
     * A CSS-blank selector is unset (the loader's defaults), as in Verity.
     *
     * @param string $siteKey
     * @param string $selector
     * @param string $currency the store view's current currency
     * @return array<string, string>|null
     */
    public function search(string $siteKey, string $selector, string $currency): ?array
    {
        if (!$this->validation->isSiteKey($siteKey)) {
            return null;
        }
        $attributes = ['data-site' => $siteKey];
        if ($currency !== '') {
            if (!$this->validation->isCurrency($currency)) {
                return null;
            }
            $attributes['data-presentment-currency'] = $currency;
        }
        if (!$this->validation->isCssBlank($selector)) {
            if (!$this->validation->isSelector($selector)) {
                return null;
            }
            $attributes['data-selector'] = $selector;
        }
        return $attributes;
    }
}
