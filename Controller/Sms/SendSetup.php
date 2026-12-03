<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Controller\Sms;

use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\Sms\Exception\InvalidPhoneNumberException;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Texts the code that confirms the number the customer typed (`phone`), after a recent sign-in
 *
 * Whatever happens, the customer goes back to the phone page, which shows the code form once a code was texted.
 */
class SendSetup implements HttpPostActionInterface
{
    /**
     * The route of the phone page
     */
    private const SETUP_PAGE = 'customersignin/sms/setup';

    /**
     * @param RequestInterface $request
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param PhoneSetup $setup
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SmsNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly PhoneSetup $setup,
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
        $phone = $this->request->getParam('phone');
        if ($customerId !== null) {
            $this->requestCode($customerId, is_string($phone) ? $phone : '');
        }

        return $this->redirects->create()->setPath(self::SETUP_PAGE);
    }

    /**
     * Text the code and tell the customer how it went
     *
     * @param int $customerId
     * @param string $typedNumber
     * @return void
     */
    private function requestCode(int $customerId, string $typedNumber): void
    {
        try {
            $phone = $this->setup->requestCode($customerId, $typedNumber);
            $this->messages->addSuccessMessage((string)$this->notices->codeSent($phone->getMasked()));
        } catch (SmsUnavailableException) {
            $this->messages->addErrorMessage((string)$this->notices->cannotTextForSetup());
        } catch (InvalidPhoneNumberException $invalid) {
            $this->messages->addErrorMessage($invalid->getMessage());
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);
        }
    }
}
