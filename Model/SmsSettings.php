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

/**
 * Reads the text message method's settings from the website's configuration
 *
 * The method is off unless switched on: no transport that reaches a phone ships with it. The code lifetime is set in
 * minutes; a value below one minute counts as one.
 */
class SmsSettings implements SmsSettingsInterface
{
    public const XML_PATH_ENABLED = 'customer_sign_in/sms/enabled';
    public const XML_PATH_CODE_LIFETIME = 'customer_sign_in/sms/code_lifetime';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->config->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function codeLifetimeSeconds(int $websiteId): int
    {
        $minutes = $this->config->getValue(self::XML_PATH_CODE_LIFETIME, ScopeInterface::SCOPE_WEBSITE, $websiteId);

        return max(1, is_numeric($minutes) ? (int)$minutes : 0) * 60;
    }
}
