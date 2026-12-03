<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSms\Model\SetupChallengesInterface;
use Hryvinskyi\CustomerSignInSms\Model\SignInChallengesInterface;

/**
 * The texted codes one browser session keeps, in memory
 */
class ChallengesFake implements SetupChallengesInterface, SignInChallengesInterface
{
    /**
     * @var array{int, string, string}|null Customer, challenge id and number of the phone being added
     */
    private ?array $setup = null;

    /**
     * @var array<int, string> Challenge ids by factor id
     */
    private array $signIn = [];

    /**
     * @inheritDoc
     */
    public function keepSetup(int $customerId, string $challengeId, string $e164): void
    {
        $this->setup = [$customerId, $challengeId, $e164];
    }

    /**
     * @inheritDoc
     */
    public function setupChallengeId(int $customerId): ?string
    {
        return $this->setup !== null && $this->setup[0] === $customerId ? $this->setup[1] : null;
    }

    /**
     * @inheritDoc
     */
    public function setupPhone(int $customerId): ?string
    {
        return $this->setup !== null && $this->setup[0] === $customerId ? $this->setup[2] : null;
    }

    /**
     * @inheritDoc
     */
    public function forgetSetup(): void
    {
        $this->setup = null;
    }

    /**
     * @inheritDoc
     */
    public function keepSignIn(int $factorId, string $challengeId): void
    {
        $this->signIn[$factorId] = $challengeId;
    }

    /**
     * @inheritDoc
     */
    public function signInChallengeId(int $factorId): ?string
    {
        return $this->signIn[$factorId] ?? null;
    }
}
