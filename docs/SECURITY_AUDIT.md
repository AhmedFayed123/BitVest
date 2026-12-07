# BitVest Security Audit

**Scope:** Read-only review of API authentication/authorization, wallet and payment flows, spot/P2P/futures operations, provider credentials, user-controlled input, and available feature tests.  
**Audit date:** 2026-12-07  
**Code changes:** None. Existing working-tree changes were preserved.

## Executive summary

Most self-service endpoints in scope require Sanctum and the inspected wallet/profile/bank-account reads are scoped to the authenticated user. Existing authorization tests cover these checks. Significant gaps remain in the registration/login boundary, Paymob settlement path, external Binance account isolation, and P2P settlement/privacy. Spot and simulated futures use locks, but operation retries are not idempotent and important invariants are not enforced by unique keys or ledger entries.

### S-01 — Unverified users can log in with a known temporary password

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/RegisterController.php::register`; `Crypto/app/Http/Controllers/API/UserController.php::auth`
- **Actual behavior:** New users are created with the literal password `temporary_password`. API login calls `Auth::attempt` and creates a Sanctum token without requiring `email_verified_at` or a completed password setup. An existing unverified account can therefore authenticate using this known password; every unverified account created by this flow has the same credential.
- **Reproduction:** Create/register an account and do not complete OTP verification. POST its email and `temporary_password` to `/api/auth`. If login succeeds, use the returned bearer token against an authenticated wallet/profile route.
- **Recommended fix:** Do not create an account with a usable shared password. Use a nullable password or a cryptographically random unusable credential until set-password completes. Reject API login unless email verification and password setup are complete. Do not issue tokens before that state transition.
- **Required regression test:** Assert that an unverified account cannot log in or obtain a Sanctum token even with the temporary value; verify a completed OTP/password flow can log in.

### S-02 — Paymob callback route and payload do not match the provider callback contract

- **Severity:** High
- **Affected file/method:** `Crypto/routes/api.php` Paymob callback route (inside the `auth:sanctum` group); `Crypto/app/Http/Controllers/API/PaymentController.php::paymobCallback`
- **Actual behavior:** Paymob must call the server without a user's Sanctum bearer token, but `/paymob/callback` is protected by Sanctum. The handler reads top-level `success` and `order_id` and calculates HMAC by sorting top-level request fields and joining their values. Paymob documents a server-to-server POST JSON transaction callback containing nested `obj` fields and an HMAC, while its browser response callback is a separate redirect intended to display status. This handler does not parse the documented nested object and depends on client request fields to drive settlement. The Flutter client currently posts only `success` and `hmac` to this endpoint; it sends neither an order ID nor the provider's signed transaction payload.
- **Reproduction:** Send the documented processed-callback JSON without an Authorization header: middleware rejects it. Authenticate and send the same payload: top-level `success` and `order_id` do not match `obj.success` and `obj.order.id`, and the HMAC input is not the provider's documented field selection/order. The Flutter request with only `success` and `hmac` cannot identify a `Payment` by `order_id`. A browser redirect is not a safe substitute for the processed callback.
- **Recommended fix:** Give the provider webhook a dedicated route outside Sanctum but protected by provider HMAC verification. Parse only the documented payload shape and verify the provider's exact callback fields/order with a timing-safe comparison. Treat the customer redirect as display-only. Fail closed if the HMAC secret is missing. [Paymob callback documentation](https://developers.paymob.com/paymob-docs/developers/webhook-callbacks-and-hmac/transaction-callbacks) says the processed callback is server-to-server and warns not to use the response redirect to update order status.
- **Required regression test:** Submit a valid signed processed callback without Sanctum and assert successful handling; mutate each signed field and assert rejection; assert that an unsigned redirect cannot change payment or wallet state.

### S-03 — Callback settlement accepts replay and unsafe status truthiness

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/PaymentController.php::paymobCallback`
- **Actual behavior:** After finding a payment, every request that passes HMAC and enters its success branch updates it to `paid` and increments the wallet. It does not require the prior state to be `pending`, uniquely record the provider transaction ID, or lock the payment/wallet. Replayed callbacks can credit repeatedly. The condition `if ($request->success)` also treats the nonempty string `"false"` as true if a flat callback reaches the handler. Because S-02 currently prevents a documented Paymob callback from reaching this branch, replay/status flaws are latent until the callback path is made compatible or invoked with an accepted flat request.
- **Reproduction:** In a controller test using the handler's configured HMAC input, deliver the same accepted success request twice and compare the wallet: both executions add the amount. To verify status parsing, pass `success=false` as a string in a request shape whose HMAC passes; PHP truthiness enters the success branch.
- **Recommended fix:** In one DB transaction, lock the payment, verify exact amount/currency/order/provider transaction identity, compare-and-set `pending` to `paid`, insert a uniquely keyed provider event and ledger credit, and do nothing on duplicate events. Parse success as a strict boolean. Add a unique provider transaction ID and enforce allowed state transitions.
- **Required regression test:** Replaying one event credits once; distinct transaction IDs for one order follow an explicit partial-payment/refund policy; string and boolean false never credit; concurrent duplicate callbacks yield one ledger credit.

### S-04 — Any authenticated user can operate the server's shared Binance account

- **Severity:** High if the configured key has trading permissions; otherwise Medium
- **Affected file/method:** `Crypto/routes/api.php` Binance Futures routes; `Crypto/app/Http/Controllers/API/BinanceFuturesController.php::placeOrder`, `::cancelOrder`, `::openOrders`, `::orderHistory`; `Crypto/app/Services/BinanceFuturesService.php`
- **Actual behavior:** The controller sends user-selected symbols, sides, quantities, and order IDs to Binance using one server-configured API key. The controller does not associate provider orders with a local user or debit/reserve a user's local balance. Any authenticated BitVest user can place or cancel orders in the account represented by `BINANCE_API_KEY`/`BINANCE_API_SECRET`, and can query that account's open orders/history/balance.
- **Reproduction:** With a Binance key configured, authenticate as an ordinary user and submit `/api/futures/order` or `/api/futures/cancel-order` for a valid symbol/order ID. The provider request uses the shared key, not user-specific credentials.
- **Recommended fix:** If the product is a simulation, disable/remove these live routes or isolate them behind an explicit administrator-only environment feature flag with testnet credentials. If live trading is intended, define per-user authorization, credential custody, order ownership, risk limits, validation, and provider response/error handling before exposing it. Never let ordinary users control a shared merchant account.
- **Required regression test:** With HTTP fakes, assert normal users cannot reach live trading calls; if explicitly enabled, prove a user's order/cancel cannot access another user's provider account/order and invalid symbol/quantity is rejected locally.

### S-05 — P2P buyer/counterparty can unilaterally mark an exchange complete

- **Severity:** High for any real value; Medium for a clearly isolated demo
- **Affected file/method:** `Crypto/app/Http/Controllers/API/P2PController.php::completeTrade`, `::createSellAd`, `::startTrade`
- **Actual behavior:** The accepted counterparty uploads an image and the method immediately decrements/completes the ad. The ad owner/seller does not confirm receipt of fiat, there is no dispute/approval transition, no seller asset is reserved, and no wallet transfer or escrow occurs. `createSellAd` accepts any positive amount regardless of the user's holdings. The workflow therefore records an unverified assertion as completion and can advertise unowned assets.
- **Reproduction:** Create a sell ad for more than the seller's wallet balance. Accept it as another user, upload any valid image, and call complete. The ad is consumed/completed without seller confirmation or a balance settlement. A buyer can also submit misleading proof and cause a completion state.
- **Recommended fix:** Keep the feature explicitly simulated unless escrow and counterparty settlement are designed. For real value, reserve seller inventory atomically at ad creation/acceptance, use explicit `pending_payment → proof_submitted → confirmed/disputed/cancelled` transitions, require the correct party to confirm, preserve a completed trade record, and settle both sides with ledger entries. Protect proof access by participant authorization.
- **Required regression test:** Seller cannot oversell; only the expected participant can submit proof/confirm; proof alone cannot settle; cancellation/expiry releases reservations once; disputes freeze settlement; replayed completion has no second effect.

### S-06 — P2P listing responses expose payment details to every authenticated viewer

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Http/Controllers/API/P2PController.php::getBuyAds`, `::getSellAds`; `Crypto/app/Models/P2P.php`
- **Actual behavior:** Both methods return full serialized `P2P` models for every other user's pending ads. The model includes `payment_details`, which can contain bank-account/payment identifiers, so any authenticated user can enumerate details without accepting an ad.
- **Reproduction:** Store payment details on a pending ad, authenticate as an unrelated user, and request the buy/sell listing. Inspect the returned object for `payment_details`.
- **Recommended fix:** Return an explicit public listing resource containing only market fields. Release sensitive payment instructions only to the accepted counterparty and owner after a successful state transition. Limit proof and banking detail visibility by participant.
- **Required regression test:** Unrelated users never receive payment details; the accepted counterparty receives only the details needed after acceptance; nonparticipants cannot retrieve uploaded proof.

### S-07 — Google login links accounts by email without checking the verified-email claim

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Http/Controllers/API/RegisterController.php::googleTokenLogin`
- **Actual behavior:** The ID token signature/audience is verified, then account lookup falls back to matching the token's email. The flow does not require the Google `email_verified` claim before attaching `google_id` to an existing account or marking that account verified. The success response also serializes the full `User` model rather than an allowlist.
- **Reproduction:** In a controlled test, provide a validly signed token payload with an unverified email matching an existing unverified local account. The lookup/link path does not inspect `email_verified` before setting `email_verified_at` and issuing a token.
- **Recommended fix:** Require an explicitly true verified-email claim before email-based account linking, compare normalized email, and otherwise require the existing OTP flow. Return only an allowlisted profile payload. Keep `sub` as the stable Google account identity.
- **Required regression test:** Reject or do not link an unverified Google email; allow verified same-email linking; reject a mismatched audience; assert sensitive model attributes are absent.

### S-08 — Password reset leaves previously issued API tokens usable

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Http/Controllers/API/ResetPasswordController.php::reset`; `Crypto/app/Http/Controllers/API/RegisterController.php::setPassword`; `Crypto/app/Http/Controllers/API/UserController.php::auth`
- **Actual behavior:** Password reset/set-password changes the password but does not revoke existing Sanctum personal access tokens. A stolen token remains valid after the account owner resets the password.
- **Reproduction:** Login to obtain a token, reset the account password through the OTP flow, then reuse the old token against an authenticated endpoint. There is no revocation in the reset/set-password transaction.
- **Recommended fix:** Revoke all existing access tokens after a successful password reset, or implement an explicit token-version/revocation policy. Revoke the current session where appropriate and notify the owner.
- **Required regression test:** An old token receives 401 after password reset; a newly authenticated token works with the new password.

### S-09 — OTP verification has no per-challenge attempt budget

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Http/Controllers/API/RegisterController.php::verifyOtp`; `Crypto/app/Http/Controllers/API/ResetPasswordController.php::verifyResetPasswordOtp`; `Crypto/routes/api.php`
- **Actual behavior:** OTPs are six digits and expire after five minutes. Endpoints have a general IP throttle, but the user/challenge has no failed-attempt counter or lockout. Distributed attempts or requests from multiple IPs can continue guessing the same active OTP.
- **Reproduction:** Request a reset OTP and submit repeated guesses from multiple source IPs during its five-minute validity. No per-user challenge attempt count invalidates the OTP after a bounded number of failures.
- **Recommended fix:** Track attempts against the challenge, atomically invalidate/lock after a small limit, hash OTPs at rest, and retain IP/email throttles. Avoid revealing whether an email exists.
- **Required regression test:** Wrong OTP attempts increment atomically and invalidate after the configured maximum; correct OTP works before the limit; expired/consumed OTPs cannot be reused.

## Areas with no confirmed IDOR in this pass

- `CryptoController::balance`, `walltes`, and `liveWallet` compare the route user to `Auth::id()`.
- `userTransactions` compares the supplied user ID with the authenticated user before querying that user's wallet IDs.
- `BankingInformationController` scopes list/create to the authenticated user and checks record ownership for show/update/delete.
- `FutureWalletSimController` scopes position/wallet operations to `auth()->id()` and locks/rechecks position state for close/update.
- `FavouritesController` checks user ownership on show/delete.

These controls should remain covered by tests; this section does not imply that other endpoints or future changes are automatically safe.

## Cross-reference

Financial correctness and portfolio findings are detailed in [FINANCIAL_LOGIC_AUDIT.md](FINANCIAL_LOGIC_AUDIT.md). Prioritized regression cases are in [FINANCIAL_TEST_PLAN.md](FINANCIAL_TEST_PLAN.md).
