<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Bounds the codes texted within an hour: five to one customer, twenty from one client address
 *
 * Both are counted over a sliding hour, so the allowance cannot be spent at the end of one clock hour and again at the
 * start of the next. The customer's allowance is asked first; a text it refuses does not count against the client
 * address. The counts are approximate, as the rate limiter's are: it fails open when its counters cannot be used.
 */
class TextThrottle
{
    private const CUSTOMER_BUCKET = 'customer_sign_in_sms_customer';
    private const CUSTOMER_LIMIT = 5;
    private const CLIENT_BUCKET = 'customer_sign_in_sms_client';
    private const CLIENT_LIMIT = 20;
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param ClientAddressKeyInterface $addressKeys
     * @param ClientAddressInterface $clientAddress
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly ClientAddressKeyInterface $addressKeys,
        private readonly ClientAddressInterface $clientAddress
    ) {
    }

    /**
     * Count one text to the customer from the current client, when both allowances leave one
     *
     * @param int $customerId
     * @return bool Whether the text may be sent
     */
    public function allow(int $customerId): bool
    {
        return $this->take(self::CUSTOMER_BUCKET, self::CUSTOMER_LIMIT, (string)$customerId)
            && $this->take(
                self::CLIENT_BUCKET,
                self::CLIENT_LIMIT,
                $this->addressKeys->of($this->clientAddress->current())
            );
    }

    /**
     * Take one from a subject's allowance in a bucket
     *
     * @param string $bucket
     * @param int $limit
     * @param string $subject
     * @return bool Whether one was granted
     */
    private function take(string $bucket, int $limit, string $subject): bool
    {
        $rule = $this->rules->create(RateLimitRuleInterface::SLIDING_WINDOW, $bucket, $limit, self::WINDOW_SECONDS);

        return $this->limiter->consume($rule, $subject)->getGranted() > 0;
    }
}
