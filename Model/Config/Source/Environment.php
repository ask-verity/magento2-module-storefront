<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The Verity environment the storefront tags load from. Each maps to fixed hosts in code.
 */
class Environment implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'production', 'label' => __('Production')],
            ['value' => 'staging', 'label' => __('Staging')],
        ];
    }
}
