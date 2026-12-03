<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInSms\Exception\TooManyTextsException;
use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;

/**
 * Texts a new one-time code to a phone number
 */
interface CodeTexterInterface
{
    /**
     * Issue a code for a purpose and a subject and text it to the number
     *
     * The code replaces every unused code of the same purpose and subject. When it cannot be texted, no code of the
     * purpose and subject works afterwards.
     *
     * @param string $purpose What the code is for
     * @param string $subject Whom the code is for; never the number, which the code table would keep
     * @param PhoneNumberInterface $phone
     * @param int $customerId The customer whose allowance of texts the text counts against
     * @return string The id of the challenge the code is verified against
     * @throws TooManyTextsException when the customer or the client address had their texts for the hour
     * @throws SmsUnavailableException when the store's transport cannot send the text
     */
    public function text(string $purpose, string $subject, PhoneNumberInterface $phone, int $customerId): string;
}
