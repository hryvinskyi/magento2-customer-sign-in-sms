<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Controller\Sms;

use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneConfirmation;
use Hryvinskyi\CustomerSignInSms\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Adds the phone whose texted code the customer entered (`code`), after a recent sign-in
 *
 * The phone goes to Sign-in & Security, which shows once the recovery codes its enrolment created. A code that is not
 * right sends the customer back to the phone page with the reason.
 */
class ConfirmSetup implements HttpPostActionInterface
{
    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * The route of the phone page
     */
    private const SETUP_PAGE = 'customersignin/sms/setup';

    /**
     * @param RequestInterface $request
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param PhoneConfirmation $confirmation
     * @param NewRecoveryCodesFlashInterface $newCodes
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SmsNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly PhoneConfirmation $confirmation,
        private readonly NewRecoveryCodesFlashInterface $newCodes,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects,
        private readonly SmsNotices $notices,
        private readonly RefusalMessagesInterface $refusals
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
        $code = $this->request->getParam('code');
        $code = is_string($code) ? trim($code) : '';
        if ($customerId === null || $code === '') {
            $this->messages->addErrorMessage((string)$this->notices->enterCode());
            return $this->redirects->create()->setPath(self::SETUP_PAGE);
        }
        try {
            $recoveryCodes = $this->confirmation->confirm($customerId, $code)->getRecoveryCodes();
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);
            return $this->redirects->create()->setPath(self::SETUP_PAGE);
        }
        if ($recoveryCodes !== null) {
            $this->newCodes->put($recoveryCodes);
        }
        $this->messages->addSuccessMessage((string)$this->notices->phoneAdded());

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }
}
