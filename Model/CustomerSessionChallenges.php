<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the texted codes of the browser's session in the customer session, under keys of this module
 */
class CustomerSessionChallenges implements SetupChallengesInterface, SignInChallengesInterface
{
    private const SETUP_KEY = 'hryvinskyi_customer_sign_in_sms_setup';
    private const SIGN_IN_KEY = 'hryvinskyi_customer_sign_in_sms_sign_in';

    /**
     * @param Session $session Started here, which binds its storage
     * @param Storage $storage The customer session's data: the session writes only through magic methods
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keepSetup(int $customerId, string $challengeId, string $e164): void
    {
        $this->session->start();
        $this->storage->setData(self::SETUP_KEY, [
            'customer_id' => $customerId,
            'challenge_id' => $challengeId,
            'phone' => $e164,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function setupChallengeId(int $customerId): ?string
    {
        return $this->setup($customerId)['challenge_id'] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function setupPhone(int $customerId): ?string
    {
        return $this->setup($customerId)['phone'] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function forgetSetup(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::SETUP_KEY);
    }

    /**
     * @inheritDoc
     */
    public function keepSignIn(int $factorId, string $challengeId): void
    {
        $this->session->start();
        $this->storage->setData(self::SIGN_IN_KEY, ['factor_id' => $factorId, 'challenge_id' => $challengeId]);
    }

    /**
     * @inheritDoc
     */
    public function signInChallengeId(int $factorId): ?string
    {
        $this->session->start();
        $kept = $this->storage->getData(self::SIGN_IN_KEY);
        if (!is_array($kept) || ($kept['factor_id'] ?? null) !== $factorId) {
            return null;
        }
        $challengeId = $kept['challenge_id'] ?? null;

        return is_string($challengeId) ? $challengeId : null;
    }

    /**
     * The setup the session holds for the customer, when it is well formed
     *
     * @param int $customerId
     * @return array{challenge_id: string, phone: string}|array{}
     */
    private function setup(int $customerId): array
    {
        $this->session->start();
        $kept = $this->storage->getData(self::SETUP_KEY);
        if (!is_array($kept) || ($kept['customer_id'] ?? null) !== $customerId) {
            return [];
        }
        $challengeId = $kept['challenge_id'] ?? null;
        $phone = $kept['phone'] ?? null;

        return is_string($challengeId) && is_string($phone) ? ['challenge_id' => $challengeId, 'phone' => $phone] : [];
    }
}
