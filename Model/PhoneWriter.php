<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;

/**
 * Stores the number of a phone being enrolled, inside the enrolment's transaction
 */
class PhoneWriter implements FactorDataWriterInterface
{
    /**
     * @param PhoneStoreInterface $phones
     * @param string $e164
     */
    public function __construct(
        private readonly PhoneStoreInterface $phones,
        private readonly string $e164
    ) {
    }

    /**
     * @inheritDoc
     */
    public function write(FactorInterface $factor): void
    {
        $this->phones->save($factor->getFactorId(), $this->e164);
    }
}
