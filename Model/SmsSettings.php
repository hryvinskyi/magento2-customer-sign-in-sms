<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the text message method's settings from the website's configuration
 *
 * The method is off unless switched on: no transport that reaches a phone ships with it. The code lifetime is set in
 * minutes and read by the suite's one rule for number settings, at least 1: a value that is not written with digits
 * alone or is below a minute, a missing one included, gives the shipped 5 minutes.
 */
class SmsSettings implements SmsSettingsInterface
{
    public const XML_PATH_ENABLED = 'customer_sign_in/sms/enabled';
    public const XML_PATH_CODE_LIFETIME = 'customer_sign_in/sms/code_lifetime';
    private const DEFAULT_CODE_LIFETIME_MINUTES = 5;
    private const LEAST_CODE_LIFETIME_MINUTES = 1;

    /**
     * @param ScopeConfigInterface $config
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly SettingNumberInterface $numbers
    ) {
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
        $minutes = $this->numbers->wholeNumber(
            $this->config->getValue(self::XML_PATH_CODE_LIFETIME, ScopeInterface::SCOPE_WEBSITE, $websiteId),
            self::LEAST_CODE_LIFETIME_MINUTES
        ) ?? self::DEFAULT_CODE_LIFETIME_MINUTES;

        return $minutes * 60;
    }
}
