<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The store view of the request, named by the store name set under Store Information, else by the store view's own
 * name
 */
class CurrentStore implements CurrentStoreInterface
{
    private const XML_PATH_STORE_NAME = 'general/store_information/name';

    /**
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $config
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $config
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(): int
    {
        return (int)$this->storeManager->getStore()->getWebsiteId();
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        $store = $this->storeManager->getStore();
        $name = $this->config->getValue(self::XML_PATH_STORE_NAME, ScopeInterface::SCOPE_STORE, $store->getId());

        return is_string($name) && trim($name) !== '' ? trim($name) : (string)$store->getName();
    }
}
