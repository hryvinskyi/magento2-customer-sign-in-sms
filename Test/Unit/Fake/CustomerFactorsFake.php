<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The factors of every customer, as the test gives them
 */
class CustomerFactorsFake implements CustomerFactorsInterface
{
    /**
     * @var list<FactorInterface>
     */
    public array $factors = [];

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return array_values(array_filter(
            $this->factors,
            static fn (FactorInterface $factor): bool => $factor->getCustomerId() === $customerId
        ));
    }

    /**
     * @inheritDoc
     */
    public function get(int $customerId, int $factorId): FactorInterface
    {
        foreach ($this->listFor($customerId) as $factor) {
            if ($factor->getFactorId() === $factorId) {
                return $factor;
            }
        }
        throw new NoSuchEntityException();
    }

    /**
     * @inheritDoc
     */
    public function requiresVerification(int $customerId): bool
    {
        throw new \LogicException('Not expected.');
    }
}
