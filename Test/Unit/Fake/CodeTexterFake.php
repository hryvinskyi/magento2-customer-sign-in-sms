<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\CodeTexterInterface;
use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;

/**
 * Records each code it is asked to text, or refuses every one with the refusal the test gives
 */
class CodeTexterFake implements CodeTexterInterface
{
    /**
     * @var list<array{string, string, string, int}> Purpose, subject, number and customer of each text
     */
    public array $texts = [];

    /**
     * @var \Exception|null
     */
    public ?\Exception $refusal = null;

    /**
     * @inheritDoc
     */
    public function text(string $purpose, string $subject, PhoneNumberInterface $phone, int $customerId): string
    {
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
        $this->texts[] = [$purpose, $subject, $phone->getE164(), $customerId];

        return VerificationCodesFake::CHALLENGE_ID;
    }
}
