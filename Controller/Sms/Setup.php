<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Controller\Sms;

use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The page that adds a phone number: the number form, or the code form once a code was texted
 *
 * Only a customer who signed in recently sees it; anyone else is signed out and asked to sign in. A customer who has
 * a phone already, or whose website has the method switched off, goes back to Sign-in & Security with a notice.
 */
class Setup implements HttpGetActionInterface
{
    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param PhoneSetup $setup
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly PhoneSetup $setup,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $stepUp = $this->stepUp->respond();
        if ($stepUp !== null) {
            return $stepUp;
        }
        $customerId = $this->customer->getId();
        if ($customerId === null || !$this->setup->isAvailable()) {
            $this->messages->addNoticeMessage((string)$this->notices->notAvailable());
            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }
        if ($this->setup->hasPhone($customerId)) {
            $this->messages->addNoticeMessage((string)$this->notices->alreadyHasPhone());
            return $this->redirects->create()->setPath(self::SECURITY_PAGE);
        }

        return $this->pages->create();
    }
}
