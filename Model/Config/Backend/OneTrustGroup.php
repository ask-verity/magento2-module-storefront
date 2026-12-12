<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Verity\Storefront\Model\Validation;

/**
 * Refuses a OneTrust group id that is not a short code; stores it without surrounding whitespace.
 *
 * Empty leaves the Pixel's default group.
 */
class OneTrustGroup extends Value
{
    /**
     * @var Validation
     */
    private Validation $validation;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param Validation $validation
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        Validation $validation,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->validation = $validation;
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @inheritdoc
     */
    public function beforeSave()
    {
        $value = (string) $this->getValue();
        if ($value !== '') {
            $group = $this->validation->normaliseOneTrustGroup($value);
            if ($group === null) {
                throw new LocalizedException(
                    __(
                        '%1 must be a short code such as C0004: letters, digits, _ or -, at most 32.',
                        $this->fieldLabel()
                    )
                );
            }
            $this->setValue($group);
        }
        return parent::beforeSave();
    }

    /**
     * The admin label of the field being saved, for the error message.
     *
     * @return string
     */
    private function fieldLabel(): string
    {
        $fieldConfig = $this->getData('field_config');
        $label = is_array($fieldConfig) ? ($fieldConfig['label'] ?? '') : '';
        return is_string($label) && $label !== '' ? $label : 'OneTrust group';
    }
}
