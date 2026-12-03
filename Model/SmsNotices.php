<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Model;

use Magento\Framework\Phrase;

/**
 * The sentences of the text message method, each translated in the language of the current store
 */
class SmsNotices
{
    /**
     * The text message that carries a code
     *
     * @param string $code
     * @param string $storeName
     * @return Phrase
     */
    public function codeMessage(string $code, string $storeName): Phrase
    {
        return __('%1 is your %2 sign-in code.', $code, $storeName);
    }

    /**
     * That a code was texted to a number
     *
     * @param string $maskedNumber
     * @return Phrase
     */
    public function codeSent(string $maskedNumber): Phrase
    {
        return __('We sent a code to %1.', $maskedNumber);
    }

    /**
     * That no code can be texted at the second step right now
     *
     * @return Phrase
     */
    public function cannotTextAtSecondStep(): Phrase
    {
        return __('Text messages cannot be sent right now. Choose another way to sign in.');
    }

    /**
     * That no code can be texted to add a phone right now
     *
     * @return Phrase
     */
    public function cannotTextForSetup(): Phrase
    {
        return __('Text messages cannot be sent right now. Try again later.');
    }

    /**
     * That a factor of the waiting sign-in cannot take a texted code
     *
     * @return Phrase
     */
    public function cannotTextForThisSignIn(): Phrase
    {
        return __('A code cannot be texted for this sign-in.');
    }

    /**
     * That the method is switched off for the website
     *
     * @return Phrase
     */
    public function notAvailable(): Phrase
    {
        return __('Text message sign-in is not available.');
    }

    /**
     * That the customer has a phone already
     *
     * @return Phrase
     */
    public function alreadyHasPhone(): Phrase
    {
        return __('You already sign in with a text message. Remove that phone number first to add another.');
    }

    /**
     * That the phone was added
     *
     * @return Phrase
     */
    public function phoneAdded(): Phrase
    {
        return __('Text message sign-in is on.');
    }

    /**
     * That the code form was sent empty
     *
     * @return Phrase
     */
    public function enterCode(): Phrase
    {
        return __('Enter the code from the text message.');
    }

    /**
     * That a typed code is wrong, and how many entries the code still allows
     *
     * @param int $attemptsLeft
     * @return Phrase
     */
    public function wrongCode(int $attemptsLeft): Phrase
    {
        return __('That code is not right. You have %1 attempts left.', $attemptsLeft);
    }

    /**
     * That a code expired, has no entries left, or is unknown
     *
     * @return Phrase
     */
    public function codeNoLongerWorks(): Phrase
    {
        return __('This code no longer works. Request a new code.');
    }
}
