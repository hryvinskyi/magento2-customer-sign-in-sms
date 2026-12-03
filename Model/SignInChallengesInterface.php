<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

/**
 * Which code was texted for a phone at the second step of the sign-in that waits in the browser's session
 */
interface SignInChallengesInterface
{
    /**
     * Keep the challenge of the code texted for a phone, replacing the one texted before
     *
     * @param int $factorId
     * @param string $challengeId
     * @return void
     */
    public function keepSignIn(int $factorId, string $challengeId): void;

    /**
     * Get the challenge of the code texted for a phone
     *
     * @param int $factorId
     * @return string|null Null when no code was texted for that phone in this session
     */
    public function signInChallengeId(int $factorId): ?string;
}
