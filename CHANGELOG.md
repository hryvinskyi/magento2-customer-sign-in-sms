# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-18

### Changed
- The text message's part of the second-step page is a panel of **Two-step verification**, after a passkey and an authenticator app (`sort_order` 30) (with
  `hryvinskyi/magento2-customer-sign-in-frontend` 1.2, now required), with the heading **Two-step verification** and
  `Send a code to your phone by text message, then enter it to sign in.` above the phone. Under it,
  **Didn't get the text message?**; from another panel, **Use a text message instead** opens it. A customer without a
  phone gets no panel.

## [1.1.0] - 2026-12-10

### Changed
- **Code Lifetime (minutes)** is read by the sign-in engine's rule for number settings
  (`Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface`), at least 1: a value that is not a whole number of 1 or
  more written with digits alone (`5m`, ` 5 `, `0`, an empty value), which was read as one minute, is read as the
  default of 5 minutes. The admin and `bin/magento config:set` refuse such a value on save.
- Requires `hryvinskyi/magento2-customer-sign-in` ^1.1.
- The 20 texts a client address may have in an hour are counted by the visitor's address from
  `hryvinskyi/magento2-client-address` ^1.1: the header the store names under **Stores > Configuration > General >
  Web > Visitor Address**, or Magento's own resolution when none is named. A visitor who writes a new
  `X-Forwarded-For` header on each request no longer gets a new allowance each time, on a store that names its
  proxy's header.

### Removed
- `Model\ClientAddressInterface` and its implementation `Model\RemoteClientAddress`. The text throttle takes the
  visitor's address from `Hryvinskyi\ClientAddress\Api\ClientAddressInterface` directly; a module that set a
  `<preference>` for the removed interface sets it for that one instead.

## [1.0.0] - 2026-12-02

### Added
- Sign-in method `sms` (**Text message**): a phone makes the second step of a sign-in due, and a code texted to it
  answers that step. It never signs in alone.
- **Text message** section on **Sign-in & Security**: a customer who signed in recently adds one phone number, with
  its country code, and confirms it with a texted code. The phone is listed by its masked number
  (`+45 •••• 5678`) and is removed like any other sign-in method.
- On **Finish signing in**, **Send a code to …** texts a code to the customer's phone, and the code finishes the
  sign-in. A customer who has a phone keeps using it when the method is switched off.
- Settings under **Stores > Configuration > Customers > Sign-in Methods > Text Message**: **Enabled** (off by
  default, since no transport that reaches phones ships with the module) and **Code Lifetime (minutes)** (5).
- Codes are six digits, allow five entries and are texted at most five times an hour to one customer and twenty
  times an hour from one client address. A text the store's transport cannot send keeps no code that works, and the
  customer reads that text messages cannot be sent right now.
- Table `hryvinskyi_customer_sign_in_sms`: the number of each phone in E.164, deleted with its sign-in method and so
  with the customer.
