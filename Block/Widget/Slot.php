<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Block\Widget;

/**
 * "Verity personalisation slot": `<div data-vrt-slot="HANDLE">DEFAULT</div>`.
 *
 * The default CMS block is optional: a slot without one (or whose block does not
 * resolve in this store) renders empty and shows only a variant. An invalid handle
 * renders nothing.
 */
class Slot extends AbstractMarker
{
    /**
     * @var string
     */
    protected $_template = 'Verity_Storefront::widget/slot.phtml';

    /**
     * The handle as entered; the template writes it only after isMarkerValid().
     *
     * @return string
     */
    public function getHandle(): string
    {
        return (string) $this->getData('handle');
    }

    /**
     * @inheritdoc
     */
    protected function isMarkerValid(): bool
    {
        return $this->slotMarkup->isHandle($this->getHandle());
    }

    /**
     * @inheritdoc
     */
    protected function allowsEmptyContent(): bool
    {
        return true;
    }
}
