<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\ViewModel;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Verity\Storefront\Model\TagAttributes;

/**
 * The current store view's two tags, for view/frontend/templates/tags.phtml.
 *
 * Never breaks the page: any error renders no tag and is logged at error level
 * with the store id and the error class only (no config values, which a log
 * reader need not see).
 *
 * The Pixel tag carries `data-vrt-no-code="checkout"` on checkout, payment and account
 * pages (ADR-0688 D6). That depends on the route only, the same for every visitor of a
 * URL, so it is safe under the full page cache. So does `data-server-cookie`, the path of
 * the visitor sync endpoint on this store view (Controller/Visitor/Sync.php): the same for
 * every visitor of the store view.
 */
class Tags implements ArgumentInterface
{
    private const PATH = 'verity_storefront/';

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var TagAttributes
     */
    private TagAttributes $tagAttributes;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @var Http
     */
    private Http $request;

    /**
     * @var LayoutInterface
     */
    private LayoutInterface $layout;

    /**
     * @var UrlInterface
     */
    private UrlInterface $urlBuilder;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param TagAttributes $tagAttributes
     * @param LoggerInterface $logger
     * @param Http $request
     * @param LayoutInterface $layout
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        TagAttributes $tagAttributes,
        LoggerInterface $logger,
        Http $request,
        LayoutInterface $layout,
        UrlInterface $urlBuilder
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->tagAttributes = $tagAttributes;
        $this->logger = $logger;
        $this->request = $request;
        $this->layout = $layout;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * The Pixel queue stub, rendered before the Pixel tag.
     *
     * @return string
     */
    public function getPixelStub(): string
    {
        return TagAttributes::PIXEL_STUB;
    }

    /**
     * The personalisation anti-flicker stub, rendered with (and only with) the Pixel tag.
     *
     * @return string
     */
    public function getSlotStub(): string
    {
        return TagAttributes::SLOT_STUB;
    }

    /**
     * The rule that hides an undecided slot, rendered with (and only with) the Pixel tag.
     *
     * @return string
     */
    public function getSlotCss(): string
    {
        return TagAttributes::SLOT_CSS;
    }

    /**
     * The Pixel tag as ['src' => url, 'attributes' => name => value], or null.
     *
     * @return array{src: string, attributes: array<string, string>}|null
     */
    public function getPixelTag(): ?array
    {
        return $this->guarded('pixel', function (): ?array {
            if (!$this->flag('pixel/enabled')) {
                return null;
            }
            $attributes = $this->tagAttributes->pixel(
                $this->value('general/site_key'),
                $this->value('pixel/consent_mode'),
                $this->value('pixel/consent_purpose'),
                $this->value('pixel/onetrust_analytics'),
                $this->value('pixel/onetrust_marketing')
            );
            $attributes = $this->tagAttributes->pixelServerCookie($attributes, $this->syncPath());
            $attributes = $this->tagAttributes->pixelNoCode(
                $attributes,
                $attributes !== null && $this->tagAttributes->isNoCodePage(
                    (string) $this->request->getFullActionName(),
                    $this->layout->getUpdate()->getHandles()
                )
            );
            return $this->tag('pixel', $attributes);
        });
    }

    /**
     * The site-search loader tag as ['src' => url, 'attributes' => name => value], or null.
     *
     * @return array{src: string, attributes: array<string, string>}|null
     */
    public function getSearchTag(): ?array
    {
        return $this->guarded('search', function (): ?array {
            if (!$this->flag('search/enabled')) {
                return null;
            }
            $attributes = $this->tagAttributes->search(
                $this->value('general/site_key'),
                $this->value('search/selector'),
                (string) $this->storeManager->getStore()->getCurrentCurrencyCode()
            );
            return $this->tag('search', $attributes);
        });
    }

    /**
     * Pair the attributes with the environment's script URL; log a refused value by feature.
     *
     * @param string $service
     * @param array|null $attributes name => value
     * @return array{src: string, attributes: array<string, string>}|null
     */
    private function tag(string $service, ?array $attributes): ?array
    {
        $src = $this->tagAttributes->scriptUrl(
            (string) $this->scopeConfig->getValue(self::PATH . 'advanced/environment'),
            $service
        );
        if ($attributes === null || $src === null) {
            $this->logger->warning(
                'Verity storefront: a stored setting is outside its shape; the tag is not rendered.',
                ['feature' => $service, 'store_id' => $this->storeId()]
            );
            return null;
        }
        return ['src' => $src, 'attributes' => $attributes];
    }

    /**
     * Run a render step; on any error render nothing and log the class only.
     *
     * @param string $service
     * @param callable $render
     * @return array|null
     */
    private function guarded(string $service, callable $render): ?array
    {
        try {
            return $render();
        } catch (\Throwable $e) {
            $this->logger->error(
                'Verity storefront: rendering the tag failed; nothing was rendered.',
                ['feature' => $service, 'store_id' => $this->storeId(), 'error' => get_class($e)]
            );
            return null;
        }
    }

    /**
     * A store-view setting as a string.
     *
     * @param string $path
     * @return string
     */
    private function value(string $path): string
    {
        return (string) $this->scopeConfig->getValue(self::PATH . $path, ScopeInterface::SCOPE_STORE);
    }

    /**
     * A store-view Yes/No setting.
     *
     * @param string $path
     * @return bool
     */
    private function flag(string $path): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . $path, ScopeInterface::SCOPE_STORE);
    }

    /**
     * The visitor sync endpoint's path on this store view (with its store code when the
     * store puts one in its URLs), no session id.
     *
     * @return string
     */
    private function syncPath(): string
    {
        $url = $this->urlBuilder->getDirectUrl('verity/visitor/sync', ['_nosid' => true]);
        $path = parse_url((string) $url, PHP_URL_PATH);
        return is_string($path) ? $path : '';
    }

    /**
     * The current store id for a log line, or null when it cannot be read.
     *
     * @return int|null
     */
    private function storeId(): ?int
    {
        try {
            return (int) $this->storeManager->getStore()->getId();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
