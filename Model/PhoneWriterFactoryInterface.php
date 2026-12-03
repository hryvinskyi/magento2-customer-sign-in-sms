<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;

/**
 * Creates the writer that stores a phone's number when the phone is enrolled
 */
interface PhoneWriterFactoryInterface
{
    /**
     * Create the writer of one number
     *
     * @param string $e164
     * @return FactorDataWriterInterface
     */
    public function create(string $e164): FactorDataWriterInterface;
}
