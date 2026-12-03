<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\Sms\Api\PhoneNumberParserInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;

/**
 * The second half of adding a phone: the code texted to the number comes back, and the phone is enrolled
 *
 * Only the code texted for this customer's setup counts. The phone is named by its masked number, and its full number
 * is stored with the factor. A wrong code keeps the setup for another try; a code that no longer works ends it.
 */
class PhoneConfirmation
{
    /**
     * @param SetupChallengesInterface $challenges
     * @param VerificationCodesInterface $codes
     * @param PhoneNumberParserInterface $parser
     * @param FactorEnrolmentInterface $enrolment
     * @param PhoneWriterFactoryInterface $writers
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly SetupChallengesInterface $challenges,
        private readonly VerificationCodesInterface $codes,
        private readonly PhoneNumberParserInterface $parser,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly PhoneWriterFactoryInterface $writers,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * Enrol the waiting number when the code is the one texted to it
     *
     * @param int $customerId
     * @param string $code
     * @return EnrolmentResultInterface
     * @throws SignInRefusedException when the code is wrong or no longer works, or the enrolment is refused
     */
    public function confirm(int $customerId, string $code): EnrolmentResultInterface
    {
        $challengeId = $this->challenges->setupChallengeId($customerId);
        $e164 = $this->challenges->setupPhone($customerId);
        if ($challengeId === null || $e164 === null) {
            throw new SignInRefusedException($this->notices->codeNoLongerWorks());
        }
        $result = $this->codes->verify($challengeId, $code);
        if ($result->getStatus() === VerificationStatus::Wrong) {
            throw new SignInRefusedException($this->notices->wrongCode($result->getAttemptsLeft()));
        }
        if ($result->getStatus() !== VerificationStatus::Verified || $result->getSubject() !== (string)$customerId) {
            $this->challenges->forgetSetup();
            throw new SignInRefusedException($this->notices->codeNoLongerWorks());
        }
        $phone = $this->parser->parse($e164);
        $enrolled = $this->enrolment->enrol(
            $customerId,
            SmsMethod::CODE,
            $phone->getMasked(),
            $this->writers->create($phone->getE164())
        );
        $this->challenges->forgetSetup();

        return $enrolled;
    }
}
