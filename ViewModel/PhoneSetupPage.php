<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\ViewModel;

use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\SignedInCustomer;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The page that adds a phone number: whether a texted code waits, and for which number
 */
class PhoneSetupPage implements ArgumentInterface
{
    /**
     * @param SignedInCustomer $customer
     * @param PhoneSetup $setup
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly PhoneSetup $setup
    ) {
    }

    /**
     * Get the number a code was texted to and that waits for it, masked
     *
     * @return string|null Null when no number of the signed-in customer waits
     */
    public function getWaitingNumber(): ?string
    {
        $customerId = $this->customer->getId();

        return $customerId === null ? null : $this->setup->pendingPhone($customerId)?->getMasked();
    }
}
