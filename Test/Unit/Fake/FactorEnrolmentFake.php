<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;

/**
 * Enrols as the engine does as far as a method sees it: the factor gets its id, then the method's writer runs for it
 */
class FactorEnrolmentFake implements FactorEnrolmentInterface
{
    public const NEW_FACTOR_ID = 70;
    public const RECOVERY_CODES = ['AAAAA-BBBBB', 'CCCCC-DDDDD'];

    /**
     * @var list<array{int, string, string}> Customer, method and label of each enrolment
     */
    public array $enrolled = [];

    /**
     * @inheritDoc
     */
    public function enrol(
        int $customerId,
        string $methodCode,
        string $label,
        FactorDataWriterInterface $writer
    ): EnrolmentResultInterface {
        $this->enrolled[] = [$customerId, $methodCode, $label];
        $factor = new FactorFake(self::NEW_FACTOR_ID, $customerId, $methodCode, $label);
        $writer->write($factor);

        return new class ($factor) implements EnrolmentResultInterface {
            /**
             * @param FactorInterface $factor
             */
            public function __construct(private readonly FactorInterface $factor)
            {
            }

            /**
             * @inheritDoc
             */
            public function getFactor(): FactorInterface
            {
                return $this->factor;
            }

            /**
             * @inheritDoc
             */
            public function getRecoveryCodes(): array
            {
                return FactorEnrolmentFake::RECOVERY_CODES;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function remove(int $customerId, int $factorId, RemovalActor $actor): void
    {
        throw new \LogicException('Not expected.');
    }

    /**
     * @inheritDoc
     */
    public function removeAll(int $customerId, RemovalActor $actor): void
    {
        throw new \LogicException('Not expected.');
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $factorId): void
    {
        throw new \LogicException('Not expected.');
    }
}
