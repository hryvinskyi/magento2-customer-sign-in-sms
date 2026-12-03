<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\ClientAddressInterface;

/**
 * The address of the client the test plays
 */
class ClientAddressFake implements ClientAddressInterface
{
    /**
     * @param string $address
     */
    public function __construct(public string $address = '203.0.113.9')
    {
    }

    /**
     * @inheritDoc
     */
    public function get(): string
    {
        return $this->address;
    }
}
