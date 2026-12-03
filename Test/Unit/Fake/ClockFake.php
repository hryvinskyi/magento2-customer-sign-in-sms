<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Unit\Fake;

/**
 * A moment that moves only when the test moves it
 */
class ClockFake
{
    /**
     * @var int Unix time
     */
    private int $now = 1900000000;

    /**
     * The moment, as a Unix time
     *
     * @return int
     */
    public function now(): int
    {
        return $this->now;
    }

    /**
     * Move the moment on
     *
     * @param int $seconds
     * @return void
     */
    public function advance(int $seconds): void
    {
        $this->now += $seconds;
    }
}
