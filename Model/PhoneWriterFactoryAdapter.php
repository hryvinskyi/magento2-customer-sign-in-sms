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
 * The typed writer factory, over the factory the platform generates for the writer
 */
class PhoneWriterFactoryAdapter implements PhoneWriterFactoryInterface
{
    /**
     * @param PhoneWriterFactory $generated
     */
    public function __construct(private readonly PhoneWriterFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $e164): FactorDataWriterInterface
    {
        return $this->generated->create(['e164' => $e164]);
    }
}
