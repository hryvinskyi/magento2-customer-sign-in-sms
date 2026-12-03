<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * The text message method's settings of a website
 */
interface SmsSettingsInterface
{
    /**
     * Whether customers of the website may add a phone number and be offered text messages
     *
     * @param int $websiteId
     * @return bool
     */
    public function isEnabled(int $websiteId): bool;

    /**
     * How long a texted code works
     *
     * @param int $websiteId
     * @return int Seconds, at least a minute
     */
    public function codeLifetimeSeconds(int $websiteId): int;
}
