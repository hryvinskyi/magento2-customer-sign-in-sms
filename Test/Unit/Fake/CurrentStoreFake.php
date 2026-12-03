<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\CurrentStoreInterface;

/**
 * The store view the request runs in, as the test sets it
 */
class CurrentStoreFake implements CurrentStoreInterface
{
    public const STORE_ID = 3;
    public const WEBSITE_ID = 2;
    public const NAME = 'Aurora Shop';

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return self::STORE_ID;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(): int
    {
        return self::WEBSITE_ID;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return self::NAME;
    }
}
