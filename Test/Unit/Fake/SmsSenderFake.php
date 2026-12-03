<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\Sms\Api\Data\SmsMessageInterface;
use Hryvinskyi\Sms\Api\SmsSenderInterface;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;

/**
 * Records each message it sends, or refuses every one as a transport that cannot send
 */
class SmsSenderFake implements SmsSenderInterface
{
    /**
     * @var list<array{string, string, int}> Number, text and store of each message sent
     */
    public array $sent = [];

    /**
     * @var bool
     */
    public bool $unavailable = false;

    /**
     * @inheritDoc
     */
    public function send(SmsMessageInterface $message, int $storeId): void
    {
        if ($this->unavailable) {
            throw new SmsUnavailableException();
        }
        $this->sent[] = [$message->getRecipient()->getE164(), $message->getText(), $storeId];
    }
}
