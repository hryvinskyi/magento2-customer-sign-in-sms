<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\ViewModel;

use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\SmsMethod;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The text message section of Sign-in & Security
 *
 * A customer may add a phone only while the method is switched on for the website; one who has a phone sees and can
 * remove it either way.
 */
class PhoneSection implements ArgumentInterface
{
    /**
     * @param PhoneSetup $setup
     */
    public function __construct(private readonly PhoneSetup $setup)
    {
    }

    /**
     * Get the code of the text message method, which the section's factors carry
     *
     * @return string
     */
    public function getMethodCode(): string
    {
        return SmsMethod::CODE;
    }

    /**
     * Whether customers of the current website may add a phone
     *
     * @return bool
     */
    public function canAdd(): bool
    {
        return $this->setup->isAvailable();
    }
}
