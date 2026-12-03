<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\Data\RateLimitDecisionInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;
use Hryvinskyi\RateLimit\Model\Data\RateLimitDecision;

/**
 * An exact sliding window: what was granted in the last `windowSeconds` seconds of the clock counts against the limit
 *
 * Only the sliding window policy is answered, so a rule that names another policy fails the test.
 */
class RateLimiterFake implements RuleRateLimiterInterface
{
    /**
     * @var array<string, list<int>> Moments of each grant, by bucket and subject
     */
    private array $grants = [];

    /**
     * @param ClockFake $clock
     */
    public function __construct(private readonly ClockFake $clock)
    {
    }

    /**
     * Count grants a subject got at the current moment
     *
     * @param string $bucket
     * @param string $subject
     * @param int $count
     * @return void
     */
    public function spend(string $bucket, string $subject, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->grants[$bucket . '|' . $subject][] = $this->clock->now();
        }
    }

    /**
     * @inheritDoc
     */
    public function consume(
        RateLimitRuleInterface $rule,
        string $subject,
        int $requested = 1
    ): RateLimitDecisionInterface {
        if ($rule->getPolicy() !== RateLimitRuleInterface::SLIDING_WINDOW) {
            throw new \LogicException('Only the sliding window is expected.');
        }
        $key = $rule->getBucket() . '|' . $subject;
        $now = $this->clock->now();
        $inWindow = array_filter(
            $this->grants[$key] ?? [],
            static fn (int $moment): bool => $moment > $now - $rule->getWindowSeconds()
        );
        $left = max(0, $rule->getLimit() - count($inWindow));
        $granted = min($requested, $left);
        for ($i = 0; $i < $granted; $i++) {
            $this->grants[$key][] = $now;
        }

        return new RateLimitDecision($granted, $left - $granted, 0);
    }
}
