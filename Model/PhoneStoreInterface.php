<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * The phone number of each text message factor
 *
 * A number is personal data: it is kept with its factor and goes when the factor goes, which it does when the
 * customer is deleted.
 */
interface PhoneStoreInterface
{
    /**
     * Keep the number of a factor
     *
     * @param int $factorId
     * @param string $e164
     * @return void
     */
    public function save(int $factorId, string $e164): void;

    /**
     * Get the number of a factor
     *
     * @param int $factorId
     * @return string|null In E.164; null when the factor has none
     */
    public function find(int $factorId): ?string;
}
