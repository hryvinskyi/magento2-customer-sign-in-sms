<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\SmsSettingsInterface;

/**
 * The text message settings of every website, as the test sets them
 */
class SettingsFake implements SmsSettingsInterface
{
    /**
     * @param bool $enabled
     * @param int $lifetimeSeconds
     */
    public function __construct(public bool $enabled = true, public int $lifetimeSeconds = 300)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->enabled;
    }

    /**
     * @inheritDoc
     */
    public function codeLifetimeSeconds(int $websiteId): int
    {
        return $this->lifetimeSeconds;
    }
}
