<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Plugin;

use Magento\Framework\App\PageCache\Version;
use Magento\Framework\App\Request\Http;

/**
 * The visitor sync call (Controller/Visitor/Sync.php) does not renew Magento's
 * `private_content_version` cookie.
 *
 * Magento renews that cookie on every POST, so the browser reloads the visitor's private
 * content blocks (the POST may have changed a cart). The sync call changes no private
 * content. Measured on Luma 2.4.9 behind Varnish: without this plugin a consented visitor
 * got the cookie from the sync answer, and from then on every page view made an uncached
 * `page_cache/block/render` request that also started a PHP session; a visitor on cached
 * pages has neither. Magento skips the same renewal itself for a session-less GraphQL POST
 * (Version::process()).
 */
class NoContentVersionForVisitorSync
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
     * Skip the renewal for the sync path; any other request as Magento does it.
     *
     * @param Version $subject
     * @param callable $proceed
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundProcess(Version $subject, callable $proceed): void
    {
        if (NoSessionForVisitorSync::isSyncPath((string) $this->request->getPathInfo())) {
            return;
        }
        $proceed();
    }
}
