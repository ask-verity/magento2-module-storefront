<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Consent mode options, as in the Pixel settings in Verity.
 */
class ConsentMode implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'auto', 'label' => __('Automatic')],
            ['value' => 'manual', 'label' => __('Manual')],
        ];
    }
}
