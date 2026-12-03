<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Controller\Sms;

use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInSms\Model\SecondStepTexts;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Hryvinskyi\Sms\Exception\SmsUnavailableException;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Texts a code to a phone (`factor_id`) of the customer whose sign-in waits for its second step
 *
 * The visitor goes back to the second-step page, told where the code went or why none was sent; that page sends a
 * visitor whose sign-in no longer waits to the sign-in page.
 */
class Send implements HttpPostActionInterface
{
    /**
     * The route of the second-step page
     */
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * @param RequestInterface $request
     * @param SecondStepTexts $texts
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SmsNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly SecondStepTexts $texts,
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
        $factorId = $this->request->getParam('factor_id');
        try {
            $phone = $this->texts->send(is_numeric($factorId) ? (int)$factorId : 0);
            $this->messages->addSuccessMessage((string)$this->notices->codeSent($phone->getMasked()));
        } catch (SmsUnavailableException) {
            $this->messages->addErrorMessage((string)$this->notices->cannotTextAtSecondStep());
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);
        }

        return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
    }
}
