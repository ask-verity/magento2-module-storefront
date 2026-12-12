<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Plugin;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Session\SessionStartChecker;

/**
 * The visitor sync call (Controller/Visitor/Sync.php) starts no PHP session.
 *
 * Measured on Luma 2.4.9 behind Varnish: a visitor on cached pages has no PHPSESSID, and
 * without this plugin the Pixel's sync call gave every consented visitor one (the customer
 * context plugins read the session on every frontend action), a session the call never
 * uses. Magento's own hook for exactly this, as Magento_Paypal uses it for the POST return
 * URLs of its payment pages (Magento\Paypal\Plugin\TransparentSessionChecker).
 */
class NoSessionForVisitorSync
{
    /**
     * @var Http
     */
    private Http $request;

    /**
     * @param Http $request
     */
    public function __construct(Http $request)
    {
        $this->request = $request;
    }

    /**
     * No session for the sync path; any other request as Magento decided.
     *
     * @param SessionStartChecker $subject
     * @param bool $result
     * @return bool
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterCheck(SessionStartChecker $subject, bool $result): bool
    {
        return $result && !self::isSyncPath((string) $this->request->getPathInfo());
    }

    /**
     * Whether a path info is the sync route (a trailing slash allowed).
     *
     * @param string $pathInfo
     * @return bool
     */
    public static function isSyncPath(string $pathInfo): bool
    {
        return trim($pathInfo, '/') === 'verity/visitor/sync';
    }
}
