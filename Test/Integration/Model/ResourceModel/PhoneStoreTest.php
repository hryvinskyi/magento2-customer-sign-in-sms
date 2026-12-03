<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Integration\Model\ResourceModel;

use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInSms\Model\PhoneStoreInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneWriterFactoryInterface;
use Hryvinskyi\CustomerSignInSms\Model\SmsMethod;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The phone number of a factor is stored with the factor's enrolment, in the database, and goes with the factor:
 * removing the phone leaves no number behind
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PhoneStoreTest extends TestCase
{
    #[
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testTheNumberIsStoredWithTheEnrolmentAndRemovedWithTheFactor(): void
    {
        $customerId = $this->customerId();
        $phones = $this->service(PhoneStoreInterface::class);
        $enrolment = $this->service(FactorEnrolmentInterface::class);

        $factorId = $enrolment->enrol(
            $customerId,
            SmsMethod::CODE,
            '+45 •••• 5678',
            $this->service(PhoneWriterFactoryInterface::class)->create('+4512345678')
        )->getFactor()->getFactorId();

        self::assertSame('+4512345678', $phones->find($factorId));

        $enrolment->remove($customerId, $factorId, RemovalActor::Customer);

        self::assertNull($phones->find($factorId));
    }

    /**
     * @return int
     */
    private function customerId(): int
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $id = $customer instanceof AbstractModel ? $customer->getId() : null;
        if (!is_numeric($id)) {
            throw new \LogicException('The customer data fixture made no customer.');
        }

        return (int)$id;
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $service;
    }
}
