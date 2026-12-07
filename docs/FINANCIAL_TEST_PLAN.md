# BitVest Financial and Security Regression Test Plan

**Status:** Test scenarios identified during read-only audit; no tests were added or run as part of this audit.  
**Code changes:** None. Preserve all existing local modifications.

## Existing coverage observed

- `Crypto/tests/Feature/Api/SpotTradeTest.php` covers one fixed-precision buy and insufficient buy balance.
- `Crypto/tests/Feature/Api/P2PTradeTest.php` covers one-winner ad acceptance, a limited unauthorized completion/cancel case, and owner edit/delete during an active trade.
- `Crypto/tests/Feature/Api/ApiAuthorizationTest.php` covers unauthenticated access and selected cross-user user/wallet/bank/favourite/transaction reads.
- No focused tests were found for payment/deposit settlement, withdrawals, concurrent spot requests, transaction replay, futures balance/PnL/liquidation, portfolio cost basis, Google account linking, or password-reset token revocation.

The current test suite is feature/API oriented. Run concurrency/locking scenarios against the same MySQL engine used in deployment (the project's disposable MySQL test compose setup), not only SQLite. SQLite's locking behavior does not prove MySQL row-lock correctness.

## Priority 0 — block unsafe settlement and auth paths

| ID | Scenario / setup | Expected assertion | Related findings |
| --- | --- | --- | --- |
| T-01 | Register a new account but do not verify OTP or set a password; attempt API login with `temporary_password`. | Login is rejected and no Sanctum token is issued. After verified set-password, valid login succeeds. | S-01 |
| T-02 | Submit a validly signed Paymob processed callback using the documented nested JSON payload and no Sanctum token. | Provider callback route accepts valid signatures; payment changes only after exact order/amount/currency match. | S-02 |
| T-03 | Submit invalid/missing HMAC, mutate each signed field, or submit a browser redirect with success query parameters. | No payment status or wallet balance changes. | S-02 |
| T-04 | Send the same successful provider event twice, including simultaneous duplicate deliveries. | One pending-to-paid transition, one provider-event row, one ledger credit, and one balance increase total. | S-03, F-01, F-03 |
| T-05 | Send provider failure with both JSON boolean `false` and string `"false"`. | Neither representation credits a wallet; payment transitions only to the defined failure state. | S-03 |
| T-06 | Submit an EGP deposit and inspect wallet/ledger currencies. Try amount values `1`, `1.01`, `1.001`, `0`, negative, and over configured bounds. | EGP is not silently posted as USDT; supported decimal scale matches provider cents; invalid amount cannot create an order or ledger entry. | F-01 |
| T-07 | Login, reset password via valid OTP, then reuse the old access token. | Old token is revoked; newly authenticated token works. | S-08 |
| T-08 | Attempt to use a verified test account's email with a valid test Google ID token whose `email_verified` claim is false; test mismatched `aud`. | Account is not linked/verified and no token is issued. Response contains only allowlisted user fields. | S-07 |
| T-09 | Submit a bounded number of wrong OTP guesses, then try the correct OTP; test concurrently at the attempt limit. | Challenge locks/invalidates atomically at the documented maximum and cannot be brute-forced/reused. | S-09 |

## Priority 1 — money movement, retries, and concurrency

| ID | Scenario / setup | Expected assertion | Related findings |
| --- | --- | --- | --- |
| T-10 | Two simultaneous withdrawals against a balance sufficient for only one. | **Currently unsupported:** route returns 404. If implemented, exactly one reserves/debits funds; the other fails with insufficient balance. No negative balance. | F-09 |
| T-11 | Two simultaneous buy requests whose combined quote cost exceeds USDT balance. | Exactly one commits; the other fails. Wallet and ledger remain consistent. Run with MySQL and verify no lock timeout/deadlock leaks a partial update. | F-02, F-03 |
| T-12 | Two simultaneous sell requests whose combined amount exceeds the asset balance. | Exactly one commits; no negative asset balance; no partial quote credit. | F-02, F-03 |
| T-13 | Repeat the same buy or sell idempotency key after a simulated timeout/retry; also send a different key. | Same key returns original result and changes balances once; distinct key is a new operation. | F-02 |
| T-14 | Insufficient balance for buy and sell. | HTTP error and no transaction/ledger rows or wallet mutations; wallet creation side effects follow an explicit policy. | Existing partial coverage; F-02/F-03 |
| T-15 | Force transaction insert/save failure after the first wallet update in spot, futures transfer, open, and close flows. | DB rollback restores all wallet/position fields; no partial ledger entry. | F-03/F-04 |
| T-16 | Insert or concurrently initialize the same `(user_id, currency)` wallet twice. | Database unique constraint rejects/merges duplicate and reads return one unambiguous balance. | F-08 |
| T-17 | Create a deposit payment, then test provider failure, cancellation, duplicate order callback, amount mismatch, currency mismatch, and unknown order. | Only valid pending payment can settle; failure/cancel cannot credit; all state transitions are auditable and retry-safe. | F-01, F-03, S-02/S-03 |
| T-18 | Failed and cancelled operations across spot, deposit, P2P, futures open/close/transfer. | Correct status transitions; no balance change or reservation leak; retry cannot settle twice. | F-03, S-03/S-05 |

## Priority 1 — P2P participant and state transitions

| ID | Scenario / setup | Expected assertion | Related findings |
| --- | --- | --- | --- |
| T-19 | Seller creates a sell ad larger than available asset inventory; another user accepts it. | If actual settlement is supported, ad creation/acceptance fails or atomically reserves enough inventory. Current simulation must clearly identify that no escrow occurs. | S-05 |
| T-20 | Accepted counterparty submits valid payment proof; seller has not confirmed receipt. | Trade remains awaiting seller confirmation; buyer proof alone cannot mark it completed or release/reserve assets. | S-05 |
| T-21 | Owner, unrelated user, counterparty, and seller each try start, complete, cancel, edit, and delete in each state. | Only the defined participant can perform the transition; each transition is allowed only from its expected prior state. | S-05 |
| T-22 | Complete/cancel/expire an ad concurrently and replay the same completion request. | One state transition only; no double amount decrement; reservations release once; a history record preserves both participants and settled amount. | S-05 |
| T-23 | Request public listings as an unrelated authenticated user, then as accepted counterparty. | Public listing omits `payment_details` and proof; details are returned only to authorized participants after acceptance. | S-06 |
| T-24 | Test partial fills whose fiat division rounds at 2 decimals, including a final remainder. | Original fiat amount equals the sum of completed fills plus remaining listing amount; no negative amount or lost cent. | F-03 |

## Priority 1 — futures simulation invariants

| ID | Scenario / setup | Expected assertion | Related findings |
| --- | --- | --- | --- |
| T-25 | Open long and short with known entry/current prices and explicit base quantity, quote notional, and collateral currency. | Margin and PnL use one documented unit system and reproduce hand-calculated expected values. | F-04 |
| T-26 | Open at leverage 1 and maximum leverage; try zero, negative, excessive leverage, unsupported currency, missing wallet, and amount at precision boundaries. | Invalid values rejected; required margin is correct and cannot be bypassed by manipulating `size`. | F-04 |
| T-27 | Two simultaneous opens/transfers consume the same futures collateral. | No overdraw; position and wallet margin totals reconcile. | F-04/F-08 |
| T-28 | Update PnL repeatedly, then race update/liquidate against close. | Position closes/liquidates once; collateral is released/consumed once; later operation gets a conflict; closed PnL is immutable. | F-04 |
| T-29 | Exercise profit, loss, price-gap liquidation, negative equity, and exact liquidation threshold. | Explicit simulator policy is followed with no negative balances or untracked realized PnL. | F-04 |
| T-30 | Transfer spot-to-futures and back concurrently for the same user/currency. | No double credit/debit, deadlock leak, or mismatch between spot and futures balances; balanced ledger rows are created. | F-03/F-04 |

## Priority 2 — precision, portfolio, and provider boundaries

| ID | Scenario / setup | Expected assertion | Related findings |
| --- | --- | --- | --- |
| T-31 | Submit zero, negative, minimum, maximum, 8-decimal, 9-decimal, scientific notation, and values near decimal rounding boundaries for all monetary endpoints. | Input contract is explicit and enforced; arithmetic and persisted values do not use binary floating-point for money. | F-01/F-02/F-04 |
| T-32 | Buy at $100, buy more at $120, partially sell, transfer, and price at $90/$130. | Holdings use canonical asset ID; cost basis, realized/unrealized PnL, negative PnL, and percentage match the documented accounting policy. | F-05/F-06 |
| T-33 | Cache a market quote, change provider price, then submit within and beyond quote validity. | Stale quote rejected or bounded by explicit slippage; response/history stores quote timestamp. | F-07 |
| T-34 | Place/cancel/query Binance operations as ordinary user with HTTP fake and configured testnet credentials. | Shared live account cannot be operated by a standard user; behavior matches an explicitly enabled environment mode. | S-04 |
| T-35 | Rebuild balances from transaction history after buy, sell, deposit, futures transfer/open/close/liquidation, and P2P settlement. | Per-currency ledger deltas exactly reconcile to wallet projections; every financial event has a unique operation/provider reference. | F-03 |

## Execution order

1. Add failing regression coverage for S-01 through S-05 and F-01 through F-04 before implementing those fixes.
2. Add MySQL-backed parallel-request tests for T-04, T-11 through T-13, T-16, T-22, T-27, and T-30.
3. Define the P2P and futures simulation unit/state contracts, then test all boundary transitions.
4. Add portfolio/precision/ledger reconciliation tests before changing calculations or data representation.
5. Keep API contract tests for existing response shapes; any required security change should document compatibility impact.

No tests were executed during this audit because the request was to identify gaps and present findings before making changes.
