<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * Text message: a code texted to the customer's phone answers the second step of a sign-in, and a phone makes that
 * second step due
 *
 * It never signs in alone: a phone number is not a second way to name an account.
 */
class SmsMethod implements SignInMethodInterface
{
    public const CODE = 'sms';

    /**
     * @param SmsSettingsInterface $settings
     */
    public function __construct(private readonly SmsSettingsInterface $settings)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Text message');
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return [SignInRole::Verification, SignInRole::Enforcement];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->settings->isEnabled($websiteId);
    }
}
