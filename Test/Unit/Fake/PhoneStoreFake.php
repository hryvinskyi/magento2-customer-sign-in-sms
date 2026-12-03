<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\PhoneStoreInterface;

/**
 * The phone numbers of the factors, in memory
 */
class PhoneStoreFake implements PhoneStoreInterface
{
    /**
     * @var array<int, string> Numbers in E.164 by factor id
     */
    public array $phones = [];

    /**
     * @inheritDoc
     */
    public function save(int $factorId, string $e164): void
    {
        $this->phones[$factorId] = $e164;
    }

    /**
     * @inheritDoc
     */
    public function find(int $factorId): ?string
    {
        return $this->phones[$factorId] ?? null;
    }
}
