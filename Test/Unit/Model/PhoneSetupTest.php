<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Model;

use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ChallengesFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\CodeTexterFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\CurrentStoreFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\FactorFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneNumberParserFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\Sms\Exception\InvalidPhoneNumberException;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Asking for the code that adds a phone number:
 * - the code is texted for the customer, so the verification-code table never holds the number; the number waits in
 *   the session until the code comes back;
 * - nothing is texted while the method is switched off for the website, to a customer who has a phone already, or to
 *   a number without its country code;
 * - a text that could not be sent leaves nothing waiting in the session.
 */
class PhoneSetupTest extends TestCase
{
    private const CUSTOMER_ID = 15;

    /**
     * @var SettingsFake
     */
    private SettingsFake $settings;

    /**
     * @var CustomerFactorsFake
     */
    private CustomerFactorsFake $factors;

    /**
     * @var CodeTexterFake
     */
    private CodeTexterFake $texter;

    /**
     * @var ChallengesFake
     */
    private ChallengesFake $challenges;

    /**
     * @var PhoneSetup
     */
    private PhoneSetup $setup;

    protected function setUp(): void
    {
        $this->settings = new SettingsFake();
        $this->factors = new CustomerFactorsFake();
        $this->texter = new CodeTexterFake();
        $this->challenges = new ChallengesFake();
        $this->setup = new PhoneSetup(
            $this->settings,
            new CurrentStoreFake(),
            $this->factors,
            new PhoneNumberParserFake(),
            $this->texter,
            $this->challenges,
            new SmsNotices()
        );
    }

    public function testTextsTheCodeForTheCustomerAndKeepsTheNumberOnlyInTheSession(): void
    {
        $phone = $this->setup->requestCode(self::CUSTOMER_ID, '+45 12 34 56 78');

        self::assertSame('+4512345678', $phone->getE164());
        self::assertSame(
            [['customer_sign_in_sms_setup', (string)self::CUSTOMER_ID, '+4512345678', self::CUSTOMER_ID]],
            $this->texter->texts
        );
        self::assertSame('challenge-1', $this->challenges->setupChallengeId(self::CUSTOMER_ID));
        self::assertSame('+4512345678', $this->setup->pendingPhone(self::CUSTOMER_ID)?->getE164());
    }

    public function testNothingIsTextedWhileTheMethodIsSwitchedOff(): void
    {
        $this->settings->enabled = false;

        $this->assertRefusedUntexted('Text message sign-in is not available.');
    }

    public function testACustomerWhoHasAPhoneIsNotTextedForASecond(): void
    {
        $this->factors->factors = [new FactorFake(31, self::CUSTOMER_ID, 'sms')];

        $this->assertRefusedUntexted(
            'You already sign in with a text message. Remove that phone number first to add another.'
        );
    }

    public function testANumberWithoutItsCountryCodeIsNotTexted(): void
    {
        try {
            $this->setup->requestCode(self::CUSTOMER_ID, '12 34 56 78');
            self::fail('The number is refused');
        } catch (InvalidPhoneNumberException) {
            self::assertSame([], $this->texter->texts);
        }
    }

    public function testATextThatCouldNotBeSentLeavesNothingWaiting(): void
    {
        $this->texter->refusal = new SmsUnavailableException();

        try {
            $this->setup->requestCode(self::CUSTOMER_ID, '+4512345678');
            self::fail('The refusal reaches the caller');
        } catch (SmsUnavailableException) {
            self::assertNull($this->challenges->setupChallengeId(self::CUSTOMER_ID));
            self::assertNull($this->setup->pendingPhone(self::CUSTOMER_ID));
        }
    }

    /**
     * @param string $message
     * @return void
     */
    private function assertRefusedUntexted(string $message): void
    {
        try {
            $this->setup->requestCode(self::CUSTOMER_ID, '+4512345678');
            self::fail('The request is refused');
        } catch (LocalizedException $refusal) {
            self::assertSame($message, $refusal->getMessage());
        }
        self::assertSame([], $this->texter->texts);
        self::assertNull($this->challenges->setupChallengeId(self::CUSTOMER_ID));
    }
}
