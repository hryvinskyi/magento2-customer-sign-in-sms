<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Model;

use Hryvinskyi\CustomerSignInSms\Model\SecondStepTexts;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\ChallengesFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\CodeTexterFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\FactorFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneNumberParserFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\PhoneStoreFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\SignInFlowFake;
use Hryvinskyi\CustomerSignInSms\Test\Unit\Fake\VerificationCodesFake;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A texted code as the second step of a sign-in:
 * - a code is texted only for a phone of the customer whose sign-in waits, issued for that phone's factor, and the
 *   session keeps which code was texted for it;
 * - the check passes only for the code texted for that factor; without a texted code it compares nothing.
 */
class SecondStepTextsTest extends TestCase
{
    private const CUSTOMER_ID = 15;
    private const PHONE_FACTOR = 31;
    private const APP_FACTOR = 32;

    /**
     * @var SignInFlowFake
     */
    private SignInFlowFake $flow;

    /**
     * @var PhoneStoreFake
     */
    private PhoneStoreFake $phones;

    /**
     * @var CodeTexterFake
     */
    private CodeTexterFake $texter;

    /**
     * @var ChallengesFake
     */
    private ChallengesFake $challenges;

    /**
     * @var VerificationCodesFake
     */
    private VerificationCodesFake $codes;

    /**
     * @var SecondStepTexts
     */
    private SecondStepTexts $texts;

    protected function setUp(): void
    {
        $this->flow = new SignInFlowFake();
        $this->flow->wait(self::CUSTOMER_ID, [
            new FactorFake(self::PHONE_FACTOR, self::CUSTOMER_ID, 'sms'),
            new FactorFake(self::APP_FACTOR, self::CUSTOMER_ID, 'another_method'),
        ]);
        $this->phones = new PhoneStoreFake();
        $this->phones->phones = [self::PHONE_FACTOR => '+4512345678'];
        $this->texter = new CodeTexterFake();
        $this->challenges = new ChallengesFake();
        $this->codes = new VerificationCodesFake();
        $this->texts = new SecondStepTexts(
            $this->flow,
            $this->phones,
            new PhoneNumberParserFake(),
            $this->texter,
            $this->challenges,
            $this->codes,
            new SmsNotices()
        );
    }

    public function testTextsACodeIssuedForThePhonesFactorToItsNumber(): void
    {
        $phone = $this->texts->send(self::PHONE_FACTOR);

        self::assertSame('+45 •••• 5678', $phone->getMasked());
        self::assertSame(
            [['customer_sign_in_sms', (string)self::PHONE_FACTOR, '+4512345678', self::CUSTOMER_ID]],
            $this->texter->texts
        );
        self::assertSame('challenge-1', $this->challenges->signInChallengeId(self::PHONE_FACTOR));
    }

    /**
     * @return array<string, array{int, bool, bool}>
     */
    public static function factorsThatTakeNoText(): array
    {
        return [
            'no sign-in waits' => [self::PHONE_FACTOR, false, true],
            'a factor of another method' => [self::APP_FACTOR, true, true],
            'a factor that is not the waiting customer\'s' => [99, true, true],
            'no number kept for the phone' => [self::PHONE_FACTOR, true, false],
        ];
    }

    #[DataProvider('factorsThatTakeNoText')]
    public function testNoCodeIsTextedForAFactorThatCannotTakeOne(int $factorId, bool $waits, bool $numberKept): void
    {
        if (!$waits) {
            $this->flow->cancelPending();
        }
        if (!$numberKept) {
            $this->phones->phones = [];
        }

        try {
            $this->texts->send($factorId);
            self::fail('The text is refused');
        } catch (LocalizedException $refusal) {
            self::assertSame('A code cannot be texted for this sign-in.', $refusal->getMessage());
        }

        self::assertSame([], $this->texter->texts);
        self::assertNull($this->challenges->signInChallengeId($factorId));
    }

    public function testTheCheckPassesForTheCodeTextedForTheFactor(): void
    {
        $this->challenges->keepSignIn(self::PHONE_FACTOR, 'challenge-1');
        $this->codes->answerVerified((string)self::PHONE_FACTOR);

        self::assertTrue(($this->texts->check(self::PHONE_FACTOR, '042917'))());
        self::assertSame([['challenge-1', '042917']], $this->codes->verified);
    }

    public function testWithoutATextedCodeTheCheckComparesNothing(): void
    {
        $this->codes->answerVerified((string)self::PHONE_FACTOR);

        self::assertFalse(($this->texts->check(self::PHONE_FACTOR, '042917'))());
        self::assertSame([], $this->codes->verified);
    }

    public function testTheCheckFailsForAWrongCode(): void
    {
        $this->challenges->keepSignIn(self::PHONE_FACTOR, 'challenge-1');
        $this->codes->answer(VerificationStatus::Wrong, 4);

        self::assertFalse(($this->texts->check(self::PHONE_FACTOR, '000000'))());
    }

    public function testTheCheckFailsForACodeIssuedForAnotherFactor(): void
    {
        $this->challenges->keepSignIn(self::PHONE_FACTOR, 'challenge-1');
        $this->codes->answerVerified('33');

        self::assertFalse(($this->texts->check(self::PHONE_FACTOR, '042917'))());
    }
}
