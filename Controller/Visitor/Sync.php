<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Controller\Visitor;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;
use Verity\Storefront\Model\Validation;
use Verity\Storefront\Model\VisitorCookie;

/**
 * `POST /verity/visitor/sync`: the store's own server sets the Pixel's readable `_vrt_id`
 * cookie (plan 2026-12-12 the shop sets the visitor id as a server cookie, D2/D5). The
 * module's one controller; it sets that cookie and nothing else, and writes nothing to
 * the database and makes no outgoing request.
 *
 * - Consent is decided in the browser: the server cannot see it, so the Pixel only calls
 *   after consent and deletes the cookie again on a withdrawal.
 * - The cookie rides only on this POST answer (`Cache-Control: no-store, private`),
 *   never on a page the full page cache or Varnish can store.
 * - The form-key check is replaced by the Origin check in VisitorCookie::decide(): the
 *   form key lives in a private section the Pixel cannot carry reliably on a cached page,
 *   and a cross-site page cannot make Origin and Host agree.
 * - The route answers 404 on a store view where the Pixel is off or its site key is
 *   invalid, the same condition as the tag that names it.
 * - A refusal is logged by its reason only, never the id, the Origin or the body.
 */
class Sync implements HttpPostActionInterface, CsrfAwareActionInterface
{
    private const PATH = 'verity_storefront/';

    /**
     * @var Http
     */
    private Http $request;

    /**
     * @var RawFactory
     */
    private RawFactory $rawFactory;

    /**
     * @var CookieManagerInterface
     */
    private CookieManagerInterface $cookieManager;

    /**
     * @var CookieMetadataFactory
     */
    private CookieMetadataFactory $cookieMetadataFactory;

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @var Validation
     */
    private Validation $validation;

    /**
     * @var VisitorCookie
     */
    private VisitorCookie $visitorCookie;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param Http $request
     * @param RawFactory $rawFactory
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param ScopeConfigInterface $scopeConfig
     * @param Validation $validation
     * @param VisitorCookie $visitorCookie
     * @param LoggerInterface $logger
     */
    public function __construct(
        Http $request,
        RawFactory $rawFactory,
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        ScopeConfigInterface $scopeConfig,
        Validation $validation,
        VisitorCookie $visitorCookie,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->rawFactory = $rawFactory;
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->scopeConfig = $scopeConfig;
        $this->validation = $validation;
        $this->visitorCookie = $visitorCookie;
        $this->logger = $logger;
    }

    /**
     * Decide, set the cookies, answer.
     *
     * @return Raw
     */
    public function execute()
    {
        $result = $this->rawFactory->create();
        $result->setHeader('Cache-Control', 'no-store, private', true);
        if (!$this->pixelOn()) {
            return $result->setHttpResponseCode(404);
        }
        $origin = $this->request->getHeader('Origin');
        $host = $this->request->getServer('HTTP_HOST');
        $answer = $this->visitorCookie->decide(
            (string) $this->request->getMethod(),
            is_string($origin) ? $origin : null,
            is_string($host) ? $host : null,
            (string) $this->request->getContent()
        );
        if ($answer['reason'] !== null) {
            $this->logger->warning(
                'Verity storefront: visitor sync refused.',
                ['reason' => $answer['reason']]
            );
            return $result->setHttpResponseCode($answer['status']);
        }
        try {
            foreach ($answer['cookies'] as $cookie) {
                $this->send($cookie);
            }
        } catch (\Throwable $e) {
            $this->logger->error(
                'Verity storefront: setting the visitor cookie failed.',
                ['error' => get_class($e)]
            );
            return $result->setHttpResponseCode(500);
        }
        return $result->setHttpResponseCode($answer['status']);
    }

    /**
     * The Origin check in execute() stands in for the form key.
     *
     * @param RequestInterface $request
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * The Origin check in execute() stands in for the form key.
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    /**
     * Set or expire one cookie from VisitorCookie::decide(). Every attribute is set here,
     * so no store default (a cookie domain, HttpOnly) can change it: the Pixel must read
     * and delete it, and the vectors fix its shape.
     *
     * @param array{value: string, max_age: int, domain: string|null, secure: bool} $cookie
     * @return void
     */
    private function send(array $cookie): void
    {
        $metadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setPath('/')
            ->setDomain($cookie['domain'] ?? '')
            ->setSecure($cookie['secure'])
            ->setHttpOnly(false)
            ->setSameSite('Lax');
        if ($cookie['max_age'] > 0) {
            $metadata->setDuration($cookie['max_age']);
            $this->cookieManager->setPublicCookie(VisitorCookie::COOKIE, $cookie['value'], $metadata);
            return;
        }
        $this->cookieManager->deleteCookie(VisitorCookie::COOKIE, $metadata);
    }

    /**
     * Whether the Pixel renders on this store view: on, with a valid site key.
     *
     * @return bool
     */
    private function pixelOn(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'pixel/enabled', ScopeInterface::SCOPE_STORE)
            && $this->validation->isSiteKey(
                (string) $this->scopeConfig->getValue(self::PATH . 'general/site_key', ScopeInterface::SCOPE_STORE)
            );
    }
}
