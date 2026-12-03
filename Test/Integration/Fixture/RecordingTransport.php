<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Integration\Fixture;

use Hryvinskyi\Sms\Api\Data\SmsMessageInterface;
use Hryvinskyi\Sms\Api\SmsTransportInterface;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;

/**
 * A transport that keeps every message it is given instead of delivering it, or refuses every one as a transport
 * that cannot send right now
 */
class RecordingTransport implements SmsTransportInterface
{
    public const CODE = 'test_recording';

    /**
     * @var list<SmsMessageInterface>
     */
    public array $messages = [];

    /**
     * @var bool
     */
    public bool $unavailable = false;

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return 'Recording transport';
    }

    /**
     * @inheritDoc
     */
    public function send(SmsMessageInterface $message, int $storeId): void
    {
        if ($this->unavailable) {
            throw new SmsUnavailableException();
        }
        $this->messages[] = $message;
    }

    /**
     * The code of the last message, which reads "<code> is your <store> sign-in code."
     *
     * @return string
     */
    public function lastCode(): string
    {
        $last = $this->messages[array_key_last($this->messages) ?? -1] ?? null;
        if ($last === null || preg_match('/^(\d{6}) is your .+ sign-in code\.$/', $last->getText(), $match) !== 1) {
            throw new \LogicException('No message with a sign-in code was sent.');
        }

        return $match[1];
    }
}
