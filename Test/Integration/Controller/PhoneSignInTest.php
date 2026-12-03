<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Integration\Controller;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\CustomerSignInSms\Test\Integration\Fixture\RecordingTransport;
use Hryvinskyi\CustomerSignInSms\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Text message as a second step, through the storefront's pages:
 * - a customer who signed in recently adds a phone with the code texted to it; the page that asks for the code is
 *   never stored by the full-page cache, the phone is named by its masked number, and the verification-code table
 *   never holds the number;
 * - Sign-in & Security lists the phone by its masked number;
 * - the next password sign-in waits for its second step, and a code texted from the second-step page finishes it;
 * - a transport that cannot send tells the customer so, keeps no code that works and signs nobody in;
 * - the sixth text to one customer within an hour is refused and not sent;
 * - while the method is switched off for the website, no setup code is texted.
 *
 * Each test renders one page at most: every page of one test process is built on the same shared layout, which keeps
 * the HTML of each block it rendered, so a second page in the same test would show the first page's blocks.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PhoneSignInTest extends StorefrontTestCase
{
    private const SETUP_PURPOSE = 'customer_sign_in_sms_setup';
    private const SIGN_IN_PURPOSE = 'customer_sign_in_sms';

    #[
        Config('sms/general/transport', RecordingTransport::CODE, 'store', 'default'),
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testAPhoneIsAddedWithTheCodeTextedToIt(): void
    {
        $customerId = self::fixtureId('customer');
        $this->signInWithPassword(self::fixtureEmail('customer'));
        self::assertSame($customerId, $this->signedInCustomerId(), 'A customer with no second step is signed in');

        $this->nextRequest();
        $this->post('customersignin/sms/sendsetup', ['phone' => self::PHONE_TYPED]);

        self::assertCount(1, $this->transport->messages);
        self::assertSame(self::PHONE, $this->transport->messages[0]->getRecipient()->getE164());
        $setupCode = $this->transport->lastCode();
        self::assertSame([(string)$customerId], $this->codeSubjects(self::SETUP_PURPOSE));
        self::assertSame(
            [],
            array_filter($this->allCodeSubjects(), static fn (string $subject): bool => str_contains($subject, '5678')),
            'No verification code is kept under the number'
        );

        $this->nextRequest();
        $this->get('customersignin/sms/setup');

        $this->assertNotStoredByThePageCache();
        self::assertStringContainsString('Enter the code we sent to ' . self::PHONE_MASKED, $this->body());

        $this->nextRequest();
        $this->post('customersignin/sms/confirmsetup', ['code' => $setupCode]);

        self::assertSame([self::PHONE_MASKED], $this->phoneLabels($customerId));
        self::assertStringContainsString('customersignin/security', $this->location());
    }

    #[
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testSignInAndSecurityListsThePhoneByItsMaskedNumber(): void
    {
        $this->signInWithPassword(self::fixtureEmail('customer'));
        $this->addPhone(self::fixtureId('customer'));

        $this->nextRequest();
        $this->get('customersignin/security');

        self::assertStringContainsString('Text message', $this->body());
        self::assertStringContainsString(self::PHONE_MASKED, $this->body());
    }

    #[
        Config('sms/general/transport', RecordingTransport::CODE, 'store', 'default'),
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testACodeTextedFromTheSecondStepPageFinishesThePasswordSignIn(): void
    {
        $customerId = self::fixtureId('customer');
        $factorId = $this->addPhone($customerId);
        $this->signInWithPassword(self::fixtureEmail('customer'));

        self::assertNull($this->signedInCustomerId(), 'A phone makes the second step due');
        self::assertStringContainsString('customersignin/verify', $this->location());

        $this->nextRequest();
        $this->get('customersignin/verify');

        self::assertStringContainsString('Send a code to ' . self::PHONE_MASKED, $this->body());

        $this->nextRequest();
        $this->post('customersignin/sms/send', ['factor_id' => (string)$factorId]);

        self::assertCount(1, $this->transport->messages);
        self::assertSame(['We sent a code to ' . self::PHONE_MASKED . '.'], $this->messages('success'));

        $this->nextRequest();
        $this->post('customersignin/sms/verify', [
            'factor_id' => (string)$factorId,
            'code' => $this->transport->lastCode(),
        ]);

        self::assertSame($customerId, $this->signedInCustomerId());
    }

    #[
        Config('sms/general/transport', RecordingTransport::CODE, 'store', 'default'),
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testATransportThatCannotSendTellsTheCustomerAndKeepsNoCode(): void
    {
        $factorId = $this->addPhone(self::fixtureId('customer'));
        $this->signInWithPassword(self::fixtureEmail('customer'));
        $this->transport->unavailable = true;

        $this->nextRequest();
        $this->post('customersignin/sms/send', ['factor_id' => (string)$factorId]);

        self::assertSame(
            ['Text messages cannot be sent right now. Choose another way to sign in.'],
            $this->messages('error')
        );
        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertSame([], $this->codeSubjects(self::SIGN_IN_PURPOSE, true), 'No code that works is kept');
        self::assertNull($this->signedInCustomerId());
    }

    #[
        Config('sms/general/transport', RecordingTransport::CODE, 'store', 'default'),
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testTheSixthTextWithinAnHourIsRefusedAndNotSent(): void
    {
        $clock = FixedUtcTime::setTo('2031-05-14 10:30:00');
        $this->forgetTextingServices();
        try {
            $factorId = $this->addPhone(self::fixtureId('customer'));
            $this->signInWithPassword(self::fixtureEmail('customer'));
            for ($text = 1; $text <= 5; $text++) {
                $this->nextRequest();
                $this->post('customersignin/sms/send', ['factor_id' => (string)$factorId]);
            }
            self::assertCount(5, $this->transport->messages);

            $this->nextRequest();
            $this->post('customersignin/sms/send', ['factor_id' => (string)$factorId]);

            self::assertCount(5, $this->transport->messages, 'The sixth is not sent');
            self::assertSame(
                ['Too many text messages were requested. Try again later.'],
                $this->messages('error')
            );
        } finally {
            $clock->restore();
            $this->forgetTextingServices();
        }
    }

    #[
        Config('sms/general/transport', RecordingTransport::CODE, 'store', 'default'),
        Config('customer_sign_in/sms/enabled', '0', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testWhileTheMethodIsSwitchedOffNoSetupCodeIsTexted(): void
    {
        $this->signInWithPassword(self::fixtureEmail('customer'));

        $this->nextRequest();
        $this->post('customersignin/sms/sendsetup', ['phone' => self::PHONE_TYPED]);

        self::assertSame(['Text message sign-in is not available.'], $this->messages('error'));
        self::assertSame([], $this->transport->messages);
        self::assertSame([], $this->codeSubjects(self::SETUP_PURPOSE));
    }
}
