<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Api\Data\SmsMessageInterface;
use Hryvinskyi\Sms\Api\SmsMessageFactoryInterface;
use Hryvinskyi\Sms\Model\SmsMessage;

/**
 * Builds the text message package's own message
 */
class SmsMessageFactoryFake implements SmsMessageFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(PhoneNumberInterface $recipient, string $text): SmsMessageInterface
    {
        return new SmsMessage($recipient, $text);
    }
}
