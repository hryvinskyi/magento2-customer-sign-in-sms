<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;

/**
 * Keys an address so that a subject taken from the address itself, unkeyed, would not match
 */
class ClientAddressKeyFake implements ClientAddressKeyInterface
{
    /**
     * @inheritDoc
     */
    public function of(string $address): string
    {
        return 'net:' . $address;
    }
}
