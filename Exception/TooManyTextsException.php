<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Exception;

use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Magento\Framework\Phrase;

/**
 * Too many codes were texted within the hour to the customer or from the client's address; nothing was sent
 *
 * A refusal the customer can act on: the default message is written for the customer.
 */
class TooManyTextsException extends SignInRefusedException
{
    /**
     * @param Phrase|null $phrase the message; null for the default one
     * @param \Exception|null $cause
     * @param int $code
     */
    public function __construct(?Phrase $phrase = null, ?\Exception $cause = null, $code = 0)
    {
        parent::__construct(
            $phrase ?? __('Too many text messages were requested. Try again later.'),
            $cause,
            $code
        );
    }
}
