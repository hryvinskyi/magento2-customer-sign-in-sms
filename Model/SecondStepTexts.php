<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Api\PhoneNumberParserInterface;
use Hryvinskyi\Sms\Exception\InvalidPhoneNumberException;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;

/**
 * A code texted to a phone as the second step of the sign-in that waits in the session
 *
 * A code is texted only to a phone of the waiting customer, whether the method is switched on or not: a customer who
 * has a phone keeps using it. The code is issued for the phone's factor, and the session keeps which code was texted
 * for it; the check passes only for that code.
 */
class SecondStepTexts
{
    public const PURPOSE = 'customer_sign_in_sms';

    /**
     * @param SignInFlowInterface $flow
     * @param PhoneStoreInterface $phones
     * @param PhoneNumberParserInterface $parser
     * @param CodeTexterInterface $texter
     * @param SignInChallengesInterface $challenges
     * @param VerificationCodesInterface $codes
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly PhoneStoreInterface $phones,
        private readonly PhoneNumberParserInterface $parser,
        private readonly CodeTexterInterface $texter,
        private readonly SignInChallengesInterface $challenges,
        private readonly VerificationCodesInterface $codes,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * Text a code to a phone of the waiting customer
     *
     * @param int $factorId
     * @return PhoneNumberInterface The number the code went to
     * @throws SignInRefusedException when no sign-in waits, the factor is not a phone of the waiting customer, or too
     *     many codes were texted within the hour
     * @throws SmsUnavailableException when the text cannot be sent
     */
    public function send(int $factorId): PhoneNumberInterface
    {
        $factor = $this->waitingPhone($factorId);
        $phone = $factor === null ? null : $this->numberOf($factorId);
        if ($factor === null || $phone === null) {
            throw new SignInRefusedException($this->notices->cannotTextForThisSignIn());
        }
        $challengeId = $this->texter->text(self::PURPOSE, (string)$factorId, $phone, $factor->getCustomerId());
        $this->challenges->keepSignIn($factorId, $challengeId);

        return $phone;
    }

    /**
     * The check the second step runs: whether a code is the one texted for the phone in this session
     *
     * Without a code texted for the phone nothing is compared. A wrong entry counts against the texted code.
     *
     * @param int $factorId
     * @param string $code
     * @return \Closure
     * @phpstan-return \Closure(): bool
     */
    public function check(int $factorId, string $code): \Closure
    {
        return function () use ($factorId, $code): bool {
            $challengeId = $this->challenges->signInChallengeId($factorId);
            if ($challengeId === null) {
                return false;
            }
            $result = $this->codes->verify($challengeId, $code);

            return $result->getStatus() === VerificationStatus::Verified
                && $result->getSubject() === (string)$factorId;
        };
    }

    /**
     * The phone among the factors that can answer the waiting sign-in
     *
     * @param int $factorId
     * @return FactorInterface|null
     */
    private function waitingPhone(int $factorId): ?FactorInterface
    {
        foreach ($this->flow->pending()?->getVerificationFactors() ?? [] as $factor) {
            if ($factor->getFactorId() === $factorId && $factor->getMethodCode() === SmsMethod::CODE) {
                return $factor;
            }
        }

        return null;
    }

    /**
     * The number stored for a phone
     *
     * @param int $factorId
     * @return PhoneNumberInterface|null Null when none is stored or it is no longer a valid number
     */
    private function numberOf(int $factorId): ?PhoneNumberInterface
    {
        $e164 = $this->phones->find($factorId);
        if ($e164 === null) {
            return null;
        }
        try {
            return $this->parser->parse($e164);
        } catch (InvalidPhoneNumberException) {
            return null;
        }
    }
}
