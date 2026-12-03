<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Controller\Sms;

use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Hryvinskyi\CustomerSignInSms\Model\SecondStepTexts;
use Hryvinskyi\CustomerSignInSms\Model\SmsNotices;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Answers the waiting sign-in's second step with the code texted to a phone (`factor_id`, `code`)
 *
 * The verification gate decides and the storefront's outcome answer follows; a form sent without a code uses no
 * entry.
 */
class Verify implements HttpPostActionInterface
{
    /**
     * The route of the second-step page
     */
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * @param RequestInterface $request
     * @param VerificationGateInterface $gate
     * @param SecondStepTexts $texts
     * @param OutcomeResponderInterface $responder
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SmsNotices $notices
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly VerificationGateInterface $gate,
        private readonly SecondStepTexts $texts,
        private readonly OutcomeResponderInterface $responder,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects,
        private readonly SmsNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $factorId = $this->request->getParam('factor_id');
        $factorId = is_numeric($factorId) ? (int)$factorId : 0;
        $code = $this->request->getParam('code');
        $code = is_string($code) ? trim($code) : '';
        if ($code === '') {
            $this->messages->addErrorMessage((string)$this->notices->enterCode());
            return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
        }

        return $this->responder->respond($this->gate->verify($factorId, $this->texts->check($factorId, $code)));
    }
}
