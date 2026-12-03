# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
