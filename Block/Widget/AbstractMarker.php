<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Block\Widget;

use Magento\Cms\Block\Block as CmsBlock;
use Magento\Cms\Model\Block as CmsBlockModel;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\BlockFactory;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;
use Verity\Storefront\Model\SlotMarkup;

/**
 * A personalisation marker widget (ADR-0693): a div with one marker attribute around
 * the content of a CMS block.
 *
 * The CMS block is rendered by Magento's own Magento\Cms\Block\Block, so the current
 * store, the block's active flag and the directive filter apply exactly as for any
 * CMS block. The output carries nothing per visitor (no form key, no customer data,
 * no random id), so it is safe under the full page cache and Varnish.
 *
 * A marker whose value is invalid renders nothing at all, never an unmarked block.
 * Any error while rendering renders nothing and is logged at error level with the
 * block id and the error class only (CMS content is not for a log reader).
 */
abstract class AbstractMarker extends Template implements BlockInterface, IdentityInterface
{
    /**
     * CMS block ids being rendered right now: a block that contains a marker for
     * itself renders it empty instead of recursing until the page dies.
     *
     * @var array<string, true>
     */
    private static array $rendering = [];

    /**
     * @var SlotMarkup
     */
    protected SlotMarkup $slotMarkup;

    /**
     * @var BlockFactory
     */
    private BlockFactory $blockFactory;

    /**
     * The rendered CMS content, once per render.
     *
     * @var string|null
     */
    private ?string $content = null;

    /**
     * @param Context $context
     * @param SlotMarkup $slotMarkup
     * @param BlockFactory $blockFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        SlotMarkup $slotMarkup,
        BlockFactory $blockFactory,
        array $data = []
    ) {
        $this->slotMarkup = $slotMarkup;
        $this->blockFactory = $blockFactory;
        parent::__construct($context, $data);
    }

    /**
     * Whether the marker's own value (handle or key) may be written.
     *
     * @return bool
     */
    abstract protected function isMarkerValid(): bool;

    /**
     * Whether the marker renders with empty content (a slot may; a variant may not).
     *
     * @return bool
     */
    abstract protected function allowsEmptyContent(): bool;

    /**
     * The CMS block's content, filtered for the current store; empty when it does not resolve.
     *
     * @return string
     */
    public function getContentHtml(): string
    {
        if ($this->content !== null) {
            return $this->content;
        }
        $blockId = $this->getBlockId();
        if ($blockId === '' || isset(self::$rendering[$blockId])) {
            return $this->content = '';
        }
        self::$rendering[$blockId] = true;
        try {
            $block = $this->blockFactory->createBlock(CmsBlock::class, ['data' => ['block_id' => $blockId]]);
            $this->content = (string) $block->toHtml();
        } finally {
            unset(self::$rendering[$blockId]);
        }
        return $this->content;
    }

    /**
     * The chosen CMS block's id, or '' for none.
     *
     * @return string
     */
    public function getBlockId(): string
    {
        return trim((string) $this->getData('block_id'));
    }

    /**
     * The chosen CMS block's cache tag, so the page cache is purged when it changes.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        $blockId = $this->getBlockId();
        return $blockId === '' ? [] : [CmsBlockModel::CACHE_TAG . '_' . $blockId];
    }

    /**
     * Render the marker, or nothing when its value is invalid or its content is missing.
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->isMarkerValid()) {
            return '';
        }
        try {
            $content = $this->getContentHtml();
        } catch (\Throwable $e) {
            $this->_logger->error(
                'Verity storefront: rendering a personalisation marker failed; nothing was rendered.',
                ['widget' => static::class, 'block_id' => $this->getBlockId(), 'error' => get_class($e)]
            );
            return '';
        }
        if (trim($content) === '' && !$this->allowsEmptyContent()) {
            return '';
        }
        return parent::_toHtml();
    }
}
