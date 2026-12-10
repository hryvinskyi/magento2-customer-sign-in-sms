<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignInSms\Model\SmsSettings;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The code lifetime is read by the suite's rule for number settings: at least a minute, and a value below a minute
 * or mistyped gives the shipped five minutes
 */
class SmsSettingsTest extends TestCase
{
    /**
     * @param string $stored Minutes
     * @param int $seconds
     * @return void
     */
    #[DataProvider('storedLifetimes')]
    public function testALifetimeBelowAMinuteOrMistypedGivesFiveMinutes(string $stored, int $seconds): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);

        self::assertSame($seconds, (new SmsSettings($config, new SettingNumber()))->codeLifetimeSeconds(1));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function storedLifetimes(): array
    {
        return [
            'a minute, the least value, is kept' => ['1', 60],
            'zero, below a minute, gives five minutes' => ['0', 300],
            'a mistyped lifetime gives five minutes' => ['5x', 300],
        ];
    }
}
