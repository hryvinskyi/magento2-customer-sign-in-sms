<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;

/**
 * The sign-in that waits in the session, as the test sets it
 */
class SignInFlowFake implements SignInFlowInterface
{
    /**
     * @var PendingSignInInterface|null
     */
    private ?PendingSignInInterface $pending = null;

    /**
     * Let a sign-in of a customer wait for its second step, answerable by these factors
     *
     * @param int $customerId
     * @param list<FactorInterface> $factors
     * @return void
     */
    public function wait(int $customerId, array $factors): void
    {
        $this->pending = new class ($customerId, $factors) implements PendingSignInInterface {
            /**
             * @param int $customerId
             * @param list<FactorInterface> $factors
             */
            public function __construct(private readonly int $customerId, private readonly array $factors)
            {
            }

            /**
             * @inheritDoc
             */
            public function getCustomerId(): int
            {
                return $this->customerId;
            }

            /**
             * @inheritDoc
             */
            public function getWebsiteId(): int
            {
                return CurrentStoreFake::WEBSITE_ID;
            }

            /**
             * @inheritDoc
             */
            public function getFirstMethodCode(): string
            {
                return 'password';
            }

            /**
             * @inheritDoc
             */
            public function getStartedAt(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2030-01-01 00:00:00');
            }

            /**
             * @inheritDoc
             */
            public function getAttemptsLeft(): int
            {
                return 5;
            }

            /**
             * @inheritDoc
             */
            public function getFailedAttempts(): int
            {
                return 0;
            }

            /**
             * @inheritDoc
             */
            public function getVerificationFactors(): array
            {
                return $this->factors;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function completeFirstStep(int $customerId, string $methodCode): SignInOutcomeInterface
    {
        throw new \LogicException('Not expected.');
    }

    /**
     * @inheritDoc
     */
    public function pending(): ?PendingSignInInterface
    {
        return $this->pending;
    }

    /**
     * @inheritDoc
     */
    public function pendingEndedBy(): ?RefusalReason
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function cancelPending(): void
    {
        $this->pending = null;
    }
}
