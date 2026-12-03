<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneWriter;
use Hryvinskyi\CustomerSignInSms\Model\PhoneWriterFactoryInterface;

/**
 * Builds this module's own writer over the in-memory phone store
 */
class PhoneWriterFactoryFake implements PhoneWriterFactoryInterface
{
    /**
     * @param PhoneStoreFake $phones
     */
    public function __construct(private readonly PhoneStoreFake $phones)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $e164): FactorDataWriterInterface
    {
        return new PhoneWriter($this->phones, $e164);
    }
}
