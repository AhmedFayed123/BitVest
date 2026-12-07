# BitVest Financial Logic Audit

**Scope:** Read-only audit of the Laravel financial API, its persistence schema, the relevant Flutter request flows, and existing API tests.  
**Audit date:** 2026-12-07  
**Code changes:** None. Existing working-tree changes were preserved.

This project includes simulated spot/futures features, but Paymob deposit creation and an optional Binance Futures service are external integrations. Findings below distinguish the local simulation from those provider operations. No finding assumes that a configured provider account is live.

## Executive summary

The spot buy/sell service uses fixed-scale BCMath operations and row locks inside a database transaction, so a single request is reasonably protected against overspending and partial balance writes. That does not make retries idempotent, and the wallet schema does not enforce one row per user/currency. Deposits currently have unsafe settlement semantics and cannot be reconciled to a transaction ledger. P2P is a listing/proof workflow rather than an escrow or asset settlement system. The futures simulator mixes asset and USD units. Portfolio cost basis is not persisted, so reported PnL is incorrect.

There is no withdrawal API implementation in the audited API routes/controllers. The `withdrawal` Flutter enum is not a backend withdrawal implementation.

## Findings

### F-01 — Deposit credits EGP directly into a USDT wallet

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/PaymentController.php::deposit`, `::paymobCallback`; `Crypto/database/migrations/2025_04_03_145031_create_payments_table.php`
- **Actual behavior:** Payment rows are created with currency `EGP`. If the callback reaches its paid branch, the amount is added directly to a wallet found/created by `user_id` alone. Registration normally creates a USDT wallet, so an EGP amount is credited numerically as USDT at an implicit 1:1 rate. There is no recorded exchange rate, quote, or currency conversion. If the user has no wallet row, the fallback omits the required `currency` field. The provider callback currently does not match the handler contract; see S-02.
- **Reproduction:** In a controller test, arrange for the callback's paid branch to run for a user with 100 USDT after initiating a 100 EGP deposit. The code adds 100 to the selected wallet balance, producing 200 USDT without applying an exchange rate.
- **Recommended fix:** Specify the wallet currency and business meaning of a deposit. If it is an EGP cash balance, use a distinct EGP wallet/ledger. If conversion to USDT is intentional, obtain and persist an explicit approved conversion quote and use decimal-string arithmetic. Convert cents with integer/string arithmetic; validate scale and bounds before calling Paymob.
- **Required regression test:** Assert that an EGP payment cannot change USDT balance unless a persisted conversion is applied; test exact cents and reject unsupported scales, zero, negative, and excessive amounts.

### F-02 — Spot trades can execute twice after a client retry

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/CryptoController.php::executeSpotTrade`; `Crypto/app/Services/SpotTradeService.php::execute`
- **Actual behavior:** Balance updates and the transaction insert are atomic and row-locked, but requests have no client idempotency key or unique request identity. Repeating the same valid POST is treated as a second intentional trade. A timeout after commit can cause a client retry to debit/credit a second time.
- **Reproduction:** With enough USDT, submit the same buy request twice with the same payload (or have the first response time out and retry). Two transactions and two balance mutations are committed.
- **Recommended fix:** Accept a stable request idempotency key, persist it with a unique constraint scoped to user and operation, and return the original result for retries. Keep the current transaction and row locks.
- **Required regression test:** Submit one idempotency key twice and assert exactly one trade/ledger effect; submit a distinct key and assert the second operation is allowed.

### F-03 — Transaction records cannot reconcile all wallet movements

- **Severity:** High
- **Affected file/method:** `Crypto/app/Services/SpotTradeService.php::execute`; `Crypto/app/Http/Controllers/API/PaymentController.php::paymobCallback`; `Crypto/app/Http/Controllers/API/FutureWalletSimController.php::transferToFutures`, `::transferToSpot`, `::openPosition`, `::closePosition`; `Crypto/database/migrations/2025_01_16_133036_create_transactions_table.php`
- **Actual behavior:** Only spot trades insert a `Transaction`. Deposits, spot/futures transfers, futures margin changes, realized PnL, liquidation, and P2P actions do not produce corresponding financial ledger entries. A spot buy row is attached to the USDT source wallet while its `amount/currency` describe the base asset; a sell row is attached to the base asset wallet while its quote proceeds go to USDT. The model has no destination wallet or balanced debit/credit representation. Therefore transaction history cannot be used to independently reconstruct balances or prove reconciliation.
- **Reproduction:** Compare a user's initial balance with transaction history after a deposit, transfer to futures, open/close a position, or P2P completion. The balance changes without a corresponding transaction row. For a spot buy, inspect `wallet_id`, `amount`, and `currency`: they refer to different assets.
- **Recommended fix:** Use an append-only, balanced ledger with explicit asset/currency, debit/credit direction, source/destination, operation ID, and unique provider/request reference. Update wallet projections and ledger entries in the same DB transaction. Preserve the existing API response by deriving history from the ledger or adding a compatible layer.
- **Required regression test:** For each supported operation, assert the ledger entries balance by currency and that wallet balances equal the initial balances plus ledger deltas. Include rollback assertions.

### F-04 — Simulated futures margin and PnL use incompatible units

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/FutureWalletSimController.php::openPosition`, `::updatePnL`, `::closePosition`; `Crypto/database/migrations/2025_06_18_113620_create_positions_table.php`; `lib/features/future/presentation/views/position_screen.dart`
- **Actual behavior:** The client submits a bare `size`. The service treats it like a base quantity for PnL (`price difference × size`) but calculates margin as `size / leverage`, without multiplying by entry price. `FutureWallet` is keyed by the selected coin, while fetched prices and PnL are USD. The position and wallet records do not identify a quote/collateral currency. This mixes coin and USD units and can materially understate required collateral. Close/liquidation then add/remove these mixed-unit amounts from a coin-denominated wallet. On liquidation, the service removes the position's full margin from aggregate margin but does not credit the residual equity or record its disposition.
- **Reproduction:** Open a position with `size=1`, `leverage=100`, and a coin price of $60,000. The code reserves `0.01` wallet units, while `size` is also used as one coin for PnL against a $60,000/coin price. No consistent collateral denomination explains the result.
- **Recommended fix:** Define the simulator contract precisely (base quantity or quote notional), set and persist a quote/collateral currency, and make entry notional, initial margin, PnL, liquidation, and settlement use consistent units and decimal strings. Reject unsupported leverage/size/price combinations server-side. Keep this a simulation; no exchange integration is needed.
- **Required regression test:** Cover long and short positions at known prices, leverage boundaries, price gains/losses, full close, liquidation, and decimal edge cases. Assert conservation of quote and collateral balances.

### F-05 — Portfolio PnL has no cost basis and loss values are hidden

- **Severity:** High
- **Affected file/method:** `Crypto/app/Http/Controllers/API/CryptoController.php::liveWallet`; `Crypto/app/Services/SpotTradeService.php::execute`; `Crypto/database/migrations/2025_01_16_132936_create_wallets_table.php`
- **Actual behavior:** `liveWallet` reads `$wallet->avg_buy_price`, but no wallet migration defines that column and spot trades never write it. The null fallback is zero, so a held coin's entire current value is reported as profit. The percentage is calculated against current portfolio value instead of cost basis, and negative total PnL is explicitly returned as zero by the `totalProfitLoss > 0` conditional.
- **Reproduction:** Buy one coin at $100 and query at $120: the response uses zero cost basis and reports approximately $120 profit instead of $20. Query after a price drop to $90: it reports positive approximately $90 asset PnL and total PnL percentage zero rather than a loss.
- **Recommended fix:** Persist a reliable cost-basis/lot ledger on every buy, sell, fee, transfer, and adjustment. Derive realized and unrealized PnL from that ledger. Preserve negative values and define the percentage denominator as cost basis, with an explicit zero-cost-basis rule.
- **Required regression test:** Test buy at $100/current $120, partial sell, multiple buy prices, fee treatment, transfer, and current price below cost; assert signed dollar and percentage PnL.

### F-06 — Wallet currency identifiers do not match price-provider identifiers

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Services/SpotTradeService.php::execute`; `Crypto/app/Http/Controllers/API/CryptoController.php::walltes`, `::liveWallet`; `Crypto/app/Services/CoinGeckoService.php::getLivePrices`
- **Actual behavior:** Spot writes the submitted CoinGecko ID uppercased into `wallets.currency` (for example `BITCOIN`). Portfolio lookups compare wallet currency against lowercase CoinGecko IDs (for example `bitcoin`) or send it as a case-sensitive CoinGecko `ids` value. This can omit purchased assets from wallet listings and live portfolio totals. The comparison also uses different identifier conventions if the UI supplies symbols rather than provider IDs.
- **Reproduction:** Buy using the UI's `bitcoin` ID, then request `/users/{user}/wallets` or `/users/{user}/live-wallet`. The persisted currency becomes `BITCOIN`; the provider data uses `bitcoin`, so the asset lookup/price can fail.
- **Recommended fix:** Store a canonical asset identifier and display symbol separately. Normalize provider IDs consistently at request validation, persistence, and portfolio lookup. Add a migration/compatibility mapping for existing rows.
- **Required regression test:** Buy a coin using the exact client payload and assert that both wallet endpoints return it with a live price and include it once in totals.

### F-07 — Cached market price can be up to one minute stale at trade time

- **Severity:** Medium
- **Affected file/method:** `Crypto/app/Services/CoinGeckoService.php::getSingleCoinData`; `Crypto/app/Http/Controllers/API/CryptoController.php::executeSpotTrade`
- **Actual behavior:** The service caches the full coin response, including `current_price`, for 60 seconds. Spot execution obtains this value before entering its wallet transaction and applies no quote expiry or price tolerance. A buy or sell can therefore settle at a stale cached price.
- **Reproduction:** Cache a price, change the market price materially, and submit a trade before the 60-second cache expires. The accepted trade uses the old quote.
- **Recommended fix:** For simulation, expose a timestamped server quote and require a short validity window or explicit slippage bound; reject/refresh expired quotes. Persist the exact quote timestamp used. Do not claim exchange execution.
- **Required regression test:** Use a controllable clock/cache to verify fresh-quote acceptance and stale-quote rejection or an explicitly documented tolerance.

### F-08 — Wallet user/currency uniqueness is not enforced by the database

- **Severity:** Medium
- **Affected file/method:** `Crypto/database/migrations/2025_01_16_132936_create_wallets_table.php`; `Crypto/app/Services/SpotTradeService.php::execute`; `Crypto/app/Http/Controllers/API/FutureWalletSimController.php::transferToFutures`, `::transferToSpot`
- **Actual behavior:** Wallet lookup and creation assume there is exactly one wallet per `(user_id, currency)`, but the schema has no unique constraint. Current service flows often serialize creation by locking a source row first; that does not establish a database invariant for all paths, legacy rows, or future callers. Reads that return the first matching duplicate can make displayed and spendable balances ambiguous.
- **Reproduction:** Insert two wallet rows with the same user/currency (or run concurrent initializations where no source row exists), then execute a trade. Different reads can select different rows and aggregate/list views can count both.
- **Recommended fix:** Reconcile existing duplicate rows, then add a unique `(user_id, currency)` constraint. Use database upsert/insert-ignore semantics and consistent lock ordering for creation and transfer.
- **Required regression test:** Assert the schema rejects a duplicate pair and run parallel first-wallet creation against the production database engine, verifying one row and one balance.

### F-09 — No withdrawal operation exists in the API

- **Severity:** Low (scope/feature gap)
- **Affected file/method:** `Crypto/routes/api.php` and `Crypto/app/Http/Controllers/API/PaymentController.php` (no withdrawal route/method)
- **Actual behavior:** The backend supports deposit initiation/callback only. No withdrawal request, authorization, balance reservation, approval, payout state, failure rollback, or withdrawal history exists. The Flutter `TransactionType.withdrawal` enum does not provide server functionality.
- **Reproduction:** Search API routes for a withdrawal endpoint; there is none. A client cannot safely debit a wallet through a supported withdrawal flow.
- **Recommended fix:** Treat withdrawals as a separate explicitly scoped feature. If added, use a pending/reserved/paid/failed state machine, ownership checks, idempotency, approvals, and atomic ledger entries. Do not add a payout provider without a separate product decision.
- **Required regression test:** When implemented, test concurrent withdrawals, insufficient funds, duplicate requests, cancellation/failure release, and owner-only history.

## Verified controls

- Spot buy/sell calculations use BCMath scale 8, update both wallet rows and insert the trade transaction in one DB transaction, and lock balances before spending. Existing spot tests cover a buy precision example and insufficient buy funds.
- Simulated futures transfers and open/close/update operations use DB transactions and row locks, with ownership-scoped position reads. Test coverage does not currently exercise their balance invariants or races.
- P2P start/cancel/completion use row locks and status/participant checks; existing tests cover one-winner ad acceptance and limited unauthorized actions. Completion settlement correctness remains an issue described in the security report.
- API wallet/profile/bank reads inspected in this audit enforce the authenticated user or scope queries to `Auth::id()`. Existing authorization tests cover several user-owned endpoints.

## Test gaps

See [FINANCIAL_TEST_PLAN.md](FINANCIAL_TEST_PLAN.md) for the prioritized regression matrix, including simultaneous withdrawals/buys, duplicate requests, negative/zero/precision values, failed rollback, P2P transitions, and futures manipulation boundaries.
