<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Required consent purpose options, as in the Pixel settings in Verity.
 */
class ConsentPurpose implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'marketing', 'label' => __('Marketing')],
            ['value' => 'analytics', 'label' => __('Analytics')],
        ];
    }
}
