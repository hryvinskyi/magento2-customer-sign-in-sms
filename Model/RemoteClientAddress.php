<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;

/**
 * The client address the platform reads from the request, its configured proxy headers included
 */
class RemoteClientAddress implements ClientAddressInterface
{
    /**
     * @param RemoteAddress $remoteAddress
     */
    public function __construct(private readonly RemoteAddress $remoteAddress)
    {
    }

    /**
     * @inheritDoc
     */
    public function get(): string
    {
        // The platform answers false, not a string, for a request that carries no address
        return (string)$this->remoteAddress->getRemoteAddress();
    }
}
