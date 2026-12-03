<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Api\PhoneNumberParserInterface;
use Hryvinskyi\Sms\Model\PhoneNumber;

/**
 * Drops spaces and leaves the rest to the text message package's phone number, which refuses anything but E.164
 */
class PhoneNumberParserFake implements PhoneNumberParserInterface
{
    /**
     * @inheritDoc
     */
    public function parse(string $input): PhoneNumberInterface
    {
        return new PhoneNumber(str_replace(' ', '', $input));
    }
}
