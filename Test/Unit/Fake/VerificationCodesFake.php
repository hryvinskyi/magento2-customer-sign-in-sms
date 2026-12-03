<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Hryvinskyi\VerificationCode\Api\Data\VerificationResultInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Hryvinskyi\VerificationCode\Model\Data\IssuedCode;
use Hryvinskyi\VerificationCode\Model\Data\VerificationResult;

/**
 * Issues a known code, answers verifications with the answer the test gives, and records every call
 */
class VerificationCodesFake implements VerificationCodesInterface
{
    public const CHALLENGE_ID = 'challenge-1';
    public const CODE = '042917';

    /**
     * @var list<array{string, string, int, int, int, bool}>
     */
    public array $issued = [];

    /**
     * @var list<array{string, string}> Challenge id and code of each verification
     */
    public array $verified = [];

    /**
     * @var list<array{string, string}> Purpose and subject of each invalidation
     */
    public array $invalidated = [];

    /**
     * @var VerificationResultInterface The answer to the next verification
     */
    public VerificationResultInterface $answer;

    public function __construct()
    {
        $this->answer = new VerificationResult(VerificationStatus::Unknown);
    }

    /**
     * Answer the next verification as Verified, for a subject
     *
     * @param string $subject
     * @return void
     */
    public function answerVerified(string $subject): void
    {
        $this->answer = new VerificationResult(VerificationStatus::Verified, $subject);
    }

    /**
     * Answer the next verification with a status that carries no subject
     *
     * @param VerificationStatus $status
     * @param int $attemptsLeft
     * @return void
     */
    public function answer(VerificationStatus $status, int $attemptsLeft = 0): void
    {
        $this->answer = new VerificationResult($status, null, $attemptsLeft);
    }

    /**
     * @inheritDoc
     */
    public function issue(
        string $purpose,
        string $subject,
        int $digits,
        int $lifetimeSeconds,
        int $maxAttempts,
        bool $withLinkToken
    ): IssuedCodeInterface {
        $this->issued[] = [$purpose, $subject, $digits, $lifetimeSeconds, $maxAttempts, $withLinkToken];

        return new IssuedCode(self::CHALLENGE_ID, self::CODE, null, new \DateTimeImmutable('2030-01-01 00:05:00'));
    }

    /**
     * @inheritDoc
     */
    public function verify(string $challengeId, string $code): VerificationResultInterface
    {
        $this->verified[] = [$challengeId, $code];

        return $this->answer;
    }

    /**
     * @inheritDoc
     */
    public function checkLinkToken(string $purpose, string $token): VerificationResultInterface
    {
        throw new \LogicException('No link token is expected.');
    }

    /**
     * @inheritDoc
     */
    public function verifyLinkToken(string $purpose, string $token): VerificationResultInterface
    {
        throw new \LogicException('No link token is expected.');
    }

    /**
     * @inheritDoc
     */
    public function invalidate(string $purpose, string $subject): void
    {
        $this->invalidated[] = [$purpose, $subject];
    }
}
