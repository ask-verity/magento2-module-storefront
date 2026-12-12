<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Block\Widget;

/**
 * "Verity personalisation variant": `<div data-vrt-variant="KEY" data-vrt-label="LABEL">CONTENT</div>`.
 *
 * Placed on the studio page Verity reads. An invalid key, or a CMS block that does
 * not resolve in this store (missing, disabled, assigned elsewhere, empty), renders
 * nothing: a variant without content is not a variant.
 */
class Variant extends AbstractMarker
{
    /**
     * @var string
     */
    protected $_template = 'Verity_Storefront::widget/variant.phtml';

    /**
     * The key as entered; the template writes it only after isMarkerValid().
     *
     * @return string
     */
    public function getVariantKey(): string
    {
        return (string) $this->getData('variant_key');
    }

    /**
     * The label as the reader stores it; '' means no label attribute.
     *
     * @return string
     */
    public function getLabel(): string
    {
        return $this->slotMarkup->label((string) $this->getData('label'));
    }

    /**
     * @inheritdoc
     */
    protected function isMarkerValid(): bool
    {
        return $this->slotMarkup->isKey($this->getVariantKey());
    }

    /**
     * @inheritdoc
     */
    protected function allowsEmptyContent(): bool
    {
        return false;
    }
}
