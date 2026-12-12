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
 * Refuses a search field selector the loader would drop. Empty uses the defaults.
 *
 * The value is stored exactly as entered.
 */
class Selector extends Value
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
        if ($value !== '' && !$this->validation->isSelector($value)) {
            throw new LocalizedException(
                __(
                    'Search field selector must be at most %1 characters and not only spaces.',
                    Validation::SELECTOR_MAX_UTF16
                )
            );
        }
        return parent::beforeSave();
    }
}
