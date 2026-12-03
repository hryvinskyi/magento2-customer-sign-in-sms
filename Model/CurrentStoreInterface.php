<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * The store view the request runs in
 */
interface CurrentStoreInterface
{
    /**
     * Get the store view's id
     *
     * @return int
     */
    public function getId(): int;

    /**
     * Get the id of the store view's website
     *
     * @return int
     */
    public function getWebsiteId(): int;

    /**
     * Get the name a customer knows the store by
     *
     * @return string
     */
    public function getName(): string;
}
