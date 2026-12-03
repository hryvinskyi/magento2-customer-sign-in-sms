<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Model;

use Hryvinskyi\CustomerSignInSms\Model\PhoneConfirmation;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ChallengesFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\FactorEnrolmentFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneNumberParserFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneStoreFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneWriterFactoryFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\VerificationCodesFake;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Confirming a phone number with the code texted to it:
 * - the code verified for the customer adds the phone, named by its masked number, and stores the number with the
 *   factor; the number leaves the session;
 * - a wrong code says how many attempts are left and keeps the setup;
 * - a code that no longer works, no setup in the session, or a code verified for someone else adds nothing.
 */
class PhoneConfirmationTest extends TestCase
{
    private const CUSTOMER_ID = 15;
    private const NO_LONGER_WORKS = 'This code no longer works. Request a new code.';

    /**
     * @var ChallengesFake
     */
    private ChallengesFake $challenges;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var FactorEnrolmentFake
     */
    private FactorEnrolmentFake $enrolment;

    /**
     * @var PhoneStoreFake
     */
    private PhoneStoreFake $phones;

    /**
     * @var PhoneConfirmation
     */
    private PhoneConfirmation $confirmation;

    protected function setUp(): void
    {
        $this->challenges = new ChallengesFake();
        $this->codes = new VerificationCodesFake();
        $this->enrolment = new FactorEnrolmentFake();
        $this->phones = new PhoneStoreFake();
        $this->confirmation = new PhoneConfirmation(
            $this->challenges,
            $this->codes,
            new PhoneNumberParserFake(),
            $this->enrolment,
            new PhoneWriterFactoryFake($this->phones),
            new SmsNotices()
        );
        $this->challenges->keepSetup(self::CUSTOMER_ID, 'challenge-1', '+4512345678');
    }

    public function testTheTextedCodeAddsThePhoneNamedByItsMaskedNumber(): void
    {
        $this->codes->answerVerified((string)self::CUSTOMER_ID);

        $result = $this->confirmation->confirm(self::CUSTOMER_ID, '042917');

        self::assertSame([['challenge-1', '042917']], $this->codes->verified);
        self::assertSame([[self::CUSTOMER_ID, 'sms', '+45 •••• 5678']], $this->enrolment->enrolled);
        self::assertSame([FactorEnrolmentFake::NEW_FACTOR_ID => '+4512345678'], $this->phones->phones);
        self::assertSame(FactorEnrolmentFake::RECOVERY_CODES, $result->getRecoveryCodes());
        self::assertNull($this->challenges->setupPhone(self::CUSTOMER_ID), 'The number leaves the session');
    }

    public function testAWrongCodeTellsTheAttemptsLeftAndKeepsTheSetup(): void
    {
        $this->codes->answer(VerificationStatus::Wrong, 3);

        $this->assertRefused('That code is not right. You have 3 attempts left.');

        self::assertSame('challenge-1', $this->challenges->setupChallengeId(self::CUSTOMER_ID));
    }

    /**
     * @return array<string, array{VerificationStatus}>
     */
    public static function deadCodes(): array
    {
        return [
            'expired' => [VerificationStatus::Expired],
            'no entries left' => [VerificationStatus::Exhausted],
            'unknown or used' => [VerificationStatus::Unknown],
        ];
    }

    #[DataProvider('deadCodes')]
    public function testACodeThatNoLongerWorksEndsTheSetup(VerificationStatus $status): void
    {
        $this->codes->answer($status);

        $this->assertRefused(self::NO_LONGER_WORKS);

        self::assertNull($this->challenges->setupChallengeId(self::CUSTOMER_ID));
    }

    public function testWithoutASetupInTheSessionNoCodeIsVerified(): void
    {
        $this->challenges->forgetSetup();
        $this->codes->answerVerified((string)self::CUSTOMER_ID);

        $this->assertRefused(self::NO_LONGER_WORKS);

        self::assertSame([], $this->codes->verified);
    }

    public function testACodeVerifiedForAnotherCustomerAddsNothing(): void
    {
        $this->codes->answerVerified('16');

        $this->assertRefused(self::NO_LONGER_WORKS);
    }

    /**
     * @param string $message
     * @return void
     */
    private function assertRefused(string $message): void
    {
        try {
            $this->confirmation->confirm(self::CUSTOMER_ID, '042917');
            self::fail('The code is refused');
        } catch (LocalizedException $refusal) {
            self::assertSame($message, $refusal->getMessage());
        }
        self::assertSame([], $this->enrolment->enrolled);
        self::assertSame([], $this->phones->phones);
    }
}
