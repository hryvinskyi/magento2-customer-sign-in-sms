<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Model;

use Hryvinskyi\CustomerSignInSms\Exception\TooManyTextsException;
use Hryvinskyi\CustomerSignInSms\Model\CodeTexter;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\CustomerSignInSms\Model\TextThrottle;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ClientAddressFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ClientAddressKeyFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\CurrentStoreFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\SmsMessageFactoryFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\SmsSenderFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\VerificationCodesFake;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Hryvinskyi\Sms\Model\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Texting a one-time code:
 * - the code is six digits, lives as long as the website's setting says, allows five entries and has no link;
 * - the message names the code and the store, and goes to the number through the store's transport;
 * - a customer gets at most five texts an hour and a client address twenty, over a sliding hour: past either, nothing
 *   is issued and nothing is sent;
 * - a text the transport cannot send leaves no code that works.
 */
class CodeTexterTest extends TestCase
{
    private const CUSTOMER_ID = 15;

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $limiter;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var SmsSenderFake
     */
    private SmsSenderFake $sender;

    /**
     * @var CodeTexter
     */
    private CodeTexter $texter;

    protected function setUp(): void
    {
        $this->clock = new ClockFake();
        $this->limiter = new RateLimiterFake($this->clock);
        $this->codes = new VerificationCodesFake();
        $this->sender = new SmsSenderFake();
        $this->texter = new CodeTexter(
            new TextThrottle(
                $this->limiter,
                new RuleFactoryFake(),
                new ClientAddressKeyFake(),
                new ClientAddressFake()
            ),
            $this->codes,
            new SmsMessageFactoryFake(),
            $this->sender,
            new SettingsFake(true, 300),
            new CurrentStoreFake(),
            new SmsNotices()
        );
    }

    public function testTextsAFreshCodeNamingTheStoreToTheNumber(): void
    {
        $challengeId = $this->texter->text('a_purpose', '77', new PhoneNumber('+4512345678'), self::CUSTOMER_ID);

        self::assertSame(VerificationCodesFake::CHALLENGE_ID, $challengeId);
        self::assertSame([['a_purpose', '77', 6, 300, 5, false]], $this->codes->issued);
        self::assertSame(
            [['+4512345678', '042917 is your Aurora Shop sign-in code.', CurrentStoreFake::STORE_ID]],
            $this->sender->sent
        );
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function spentAllowances(): array
    {
        return [
            'the customer had five texts' => ['customer_sign_in_sms_customer', (string)self::CUSTOMER_ID, 5],
            'the client address had twenty texts' => ['customer_sign_in_sms_client', 'net:203.0.113.9', 20],
        ];
    }

    #[DataProvider('spentAllowances')]
    public function testNothingIsIssuedOrSentWithinTheHourOfASpentAllowance(
        string $bucket,
        string $subject,
        int $spent
    ): void {
        $this->limiter->spend($bucket, $subject, $spent);
        $this->clock->advance(3599);

        try {
            $this->texter->text('a_purpose', '77', new PhoneNumber('+4512345678'), self::CUSTOMER_ID);
            self::fail('The text is refused');
        } catch (TooManyTextsException $refusal) {
            self::assertSame('Too many text messages were requested. Try again later.', $refusal->getMessage());
        }

        self::assertSame([], $this->codes->issued);
        self::assertSame([], $this->sender->sent);
    }

    #[DataProvider('spentAllowances')]
    public function testASpentAllowanceTextsAgainOnceTheHourHasPassed(string $bucket, string $subject, int $spent): void
    {
        $this->limiter->spend($bucket, $subject, $spent);
        $this->clock->advance(3600);

        $this->texter->text('a_purpose', '77', new PhoneNumber('+4512345678'), self::CUSTOMER_ID);

        self::assertCount(1, $this->sender->sent);
    }

    public function testATextTheTransportCannotSendLeavesNoCodeThatWorks(): void
    {
        $this->sender->unavailable = true;

        try {
            $this->texter->text('a_purpose', '77', new PhoneNumber('+4512345678'), self::CUSTOMER_ID);
            self::fail('The refusal of the transport reaches the caller');
        } catch (SmsUnavailableException) {
            self::assertSame([['a_purpose', '77']], $this->codes->invalidated);
        }
    }
}
