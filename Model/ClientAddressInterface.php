<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * The network address of the client that sent the request
 */
interface ClientAddressInterface
{
    /**
     * Get the client's address
     *
     * @return string Empty when the request carries none
     */
    public function get(): string;
}
