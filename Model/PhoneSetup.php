<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Api\PhoneNumberParserInterface;
use Hryvinskyi\Sms\Exception\InvalidPhoneNumberException;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;

/**
 * The first half of adding a phone: the code texted to the number the customer typed
 *
 * A customer has one phone at most, and adds it only while the method is switched on for the website. The code is
 * issued for the customer, so the verification-code table, which is not cleaned up with the customer, never holds the
 * number; the number waits in the session until the code comes back.
 */
class PhoneSetup
{
    public const PURPOSE = 'customer_sign_in_sms_setup';

    /**
     * @param SmsSettingsInterface $settings
     * @param CurrentStoreInterface $store
     * @param CustomerFactorsInterface $factors
     * @param PhoneNumberParserInterface $parser
     * @param CodeTexterInterface $texter
     * @param SetupChallengesInterface $challenges
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly SmsSettingsInterface $settings,
        private readonly CurrentStoreInterface $store,
        private readonly CustomerFactorsInterface $factors,
        private readonly PhoneNumberParserInterface $parser,
        private readonly CodeTexterInterface $texter,
        private readonly SetupChallengesInterface $challenges,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * Whether the method is switched on for the current website
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->settings->isEnabled($this->store->getWebsiteId());
    }

    /**
     * Whether the customer has a phone already
     *
     * @param int $customerId
     * @return bool
     */
    public function hasPhone(int $customerId): bool
    {
        foreach ($this->factors->listFor($customerId) as $factor) {
            if ($this->isPhone($factor)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Text the code that confirms a number to it, and keep the number waiting in the session
     *
     * @param int $customerId
     * @param string $typedNumber The number as the customer typed it, with its country code
     * @return PhoneNumberInterface The number the code went to
     * @throws InvalidPhoneNumberException when the number lacks its country code or is not a phone number
     * @throws SignInRefusedException when the method is switched off, the customer has a phone already, or too many
     *     codes were texted within the hour
     * @throws SmsUnavailableException when the text cannot be sent
     */
    public function requestCode(int $customerId, string $typedNumber): PhoneNumberInterface
    {
        if (!$this->isAvailable()) {
            throw new SignInRefusedException($this->notices->notAvailable());
        }
        if ($this->hasPhone($customerId)) {
            throw new SignInRefusedException($this->notices->alreadyHasPhone());
        }
        $phone = $this->parser->parse($typedNumber);
        $challengeId = $this->texter->text(self::PURPOSE, (string)$customerId, $phone, $customerId);
        $this->challenges->keepSetup($customerId, $challengeId, $phone->getE164());

        return $phone;
    }

    /**
     * Get the number waiting for its code
     *
     * @param int $customerId
     * @return PhoneNumberInterface|null Null when no number of the customer waits
     */
    public function pendingPhone(int $customerId): ?PhoneNumberInterface
    {
        $e164 = $this->challenges->setupPhone($customerId);
        if ($e164 === null) {
            return null;
        }
        try {
            return $this->parser->parse($e164);
        } catch (InvalidPhoneNumberException) {
            return null;
        }
    }

    /**
     * Whether a factor is a phone
     *
     * @param FactorInterface $factor
     * @return bool
     */
    private function isPhone(FactorInterface $factor): bool
    {
        return $factor->getMethodCode() === SmsMethod::CODE;
    }
}
