<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInSms\Exception\TooManyTextsException;
use Hryvinskyi\Sms\Api\Data\PhoneNumberInterface;
use Hryvinskyi\Sms\Api\SmsMessageFactoryInterface;
use Hryvinskyi\Sms\Api\SmsSenderInterface;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;

/**
 * Texts a six-digit code that allows five entries, lives as long as the website's setting says and has no link
 *
 * The allowance of texts is counted before the code is issued, so a refused text issues nothing. The message names
 * the code and the store, in the store's language, and goes out through the transport the store's configuration
 * names.
 */
class CodeTexter implements CodeTexterInterface
{
    private const DIGITS = 6;
    private const MAX_ATTEMPTS = 5;

    /**
     * @param TextThrottle $throttle
     * @param VerificationCodesInterface $codes
     * @param SmsMessageFactoryInterface $messages
     * @param SmsSenderInterface $sender
     * @param SmsSettingsInterface $settings
     * @param CurrentStoreInterface $store
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly TextThrottle $throttle,
        private readonly VerificationCodesInterface $codes,
        private readonly SmsMessageFactoryInterface $messages,
        private readonly SmsSenderInterface $sender,
        private readonly SmsSettingsInterface $settings,
        private readonly CurrentStoreInterface $store,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function text(string $purpose, string $subject, PhoneNumberInterface $phone, int $customerId): string
    {
        if (!$this->throttle->allow($customerId)) {
            throw new TooManyTextsException();
        }
        $issued = $this->codes->issue(
            $purpose,
            $subject,
            self::DIGITS,
            $this->settings->codeLifetimeSeconds($this->store->getWebsiteId()),
            self::MAX_ATTEMPTS,
            false
        );
        $text = (string)$this->notices->codeMessage($issued->getCode(), $this->store->getName());
        try {
            $this->sender->send($this->messages->create($phone, $text), $this->store->getId());
        } catch (SmsUnavailableException $unavailable) {
            $this->codes->invalidate($purpose, $subject);
            throw $unavailable;
        }

        return $issued->getChallengeId();
    }
}
