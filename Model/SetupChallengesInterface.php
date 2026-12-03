<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * The phone number a signed-in customer is adding, and the code texted to confirm it, kept by the browser's session
 *
 * The number stays here until the code comes back, never in the verification-code table, which outlives the customer.
 * One setup at a time: a new one replaces the one before.
 */
interface SetupChallengesInterface
{
    /**
     * Keep the setup of a customer's phone number
     *
     * @param int $customerId
     * @param string $challengeId
     * @param string $e164
     * @return void
     */
    public function keepSetup(int $customerId, string $challengeId, string $e164): void;

    /**
     * Get the challenge of the code texted to the number the customer is adding
     *
     * @param int $customerId
     * @return string|null Null when the session holds no setup of that customer
     */
    public function setupChallengeId(int $customerId): ?string;

    /**
     * Get the number the customer is adding
     *
     * @param int $customerId
     * @return string|null In E.164; null when the session holds no setup of that customer
     */
    public function setupPhone(int $customerId): ?string;

    /**
     * Forget the setup
     *
     * @return void
     */
    public function forgetSetup(): void;
}
