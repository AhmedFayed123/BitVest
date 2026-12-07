# BitVest Codebase Audit

> **Audit follow-up:** Account security, user/profile/favorites/banking ownership, spot/futures accounting, P2P transition locking, Flutter request-scoped networking, and secure token migration have since been updated in the working tree. Current verification: the full Laravel suite passes (40 tests, 116 assertions, including 15 API feature tests), one Flutter networking test passes, and a Flutter Web release build passes. Flutter analysis has 529 lint/info findings and no analyzer errors. Findings below are the original audit baseline; use `FEATURE_STATUS.md` and `IMPROVEMENT_ROADMAP.md` for current status and remaining limitations.

**Audit date:** 2026-12-06  
**Repository:** [AhmedFayed123/BitVest](https://github.com/AhmedFayed123/BitVest)  
**Scope:** Flutter client, Laravel API, database migrations/models, API-to-client integration, authentication, financial workflows, external services, Docker Compose, tests, and repository presentation.

## Executive summary

BitVest is a real Flutter + Laravel codebase with a working local Docker stack, a MySQL schema, and client repositories connected to many API routes. The current local API health endpoint and demo login both returned HTTP 200. All 22 Laravel migration files are applied in the local database. The Flutter web target built from the current source after updating incompatible dependencies, and its onboarding UI rendered in a mobile-sized browser viewport.

The codebase is not ready to describe its financial or account-security flows as reliable. The audit found public user endpoints, weak password-reset authorization, user-ID trust in futures operations, incomplete P2P state controls, and money paths without consistent locking or decimal-safe calculations. Existing tests do not cover these flows. No feature is classified as fully verified end-to-end in this audit.

## Findings by priority

### Critical: account and resource authorization

1. `Route::apiResource('users', ...)` is declared outside the Sanctum groups. This exposes user listing, lookup, and update routes without authentication. `UserController::index()` returns all users, `show()` returns a user record, and `update()` accepts an arbitrary route-bound user. Resource `store` and `destroy` routes are registered although the controller does not implement those actions. See `Crypto/routes/api.php` and `Crypto/app/Http/Controllers/API/UserController.php`.
2. The authenticated `bank-accounts/{userId}` endpoint reads bank details by a caller-supplied user ID without checking that it matches the authenticated user. This is an IDOR risk for sensitive banking data. See `Crypto/app/Http/Controllers/API/BankingInformationController.php`.
3. Profile and favourites endpoints also accept user IDs. Ownership checks are inconsistent across their controllers and need a route-by-route authorization audit.

### Critical: password and OTP flows

1. `ResetPasswordController::reset()` checks that the email is verified but does not require a successful reset-OTP challenge. `verifyResetPasswordOtp()` clears the OTP, but no separate one-time verified-reset state is checked by `reset()`.
2. `RegisterController::setPassword()` similarly allows a password change based on a verified email without proving the caller completed a current OTP challenge.
3. OTP verification compares the value but does not enforce the stored expiration time. OTP generation uses `rand()`, and the public auth/OTP endpoints have no visible API throttles in `routes/api.php`.

### Critical: wallet and futures integrity

1. Futures transfer endpoints accept `user_id` from request data instead of deriving ownership from the Sanctum user. Authenticated users can target another user's wallets.
2. `updatePnL($userId)` acts on positions by a supplied user ID. The Flutter repository appends a `positionId` to this endpoint, while the API interprets the path parameter as a user ID.
3. Spot buy/sell wrap writes in a database transaction, but wallet rows are not locked before balance checks and updates. A concurrent request can pass the same balance check twice. External price lookup also occurs while the transaction is open.
4. Futures transfers, position opening, PnL updates, and P2P state transitions are not consistently atomic or protected by row locks.
5. Spot wallets and transaction amounts use `DECIMAL(15,2)`, even though crypto inputs allow amounts as small as `0.0001`. PHP calculations use ordinary numeric values and multiplication/division, so financial precision and rounding rules are not explicit.

### High: P2P state machine

`startTrade()` performs availability checks and writes without a transaction or lock, permitting concurrent acceptance. `completeTrade()` does not consistently authorize the party that completes a trade; the seller-only check applies to one trade type. It records proof and updates the listing but does not implement escrow settlement. `cancelTrade()` rejects `success` and `cancelled`, while completion writes `completed`, so a completed trade can pass the cancellation status check. Status handling is split between controller conditionals and a database enum.

### High: test and static-analysis baseline

- Flutter has one test: the generated “Counter increments” smoke test. It fails because the BitVest app has no counter widget.
- Laravel has 25 test methods, mostly generated Breeze web-auth tests and an example test; no API authorization or wallet/P2P/futures tests are present.
- `php artisan test` is unavailable in the running API image because the Dockerfile installs Composer dependencies with `--no-dev`.
- `flutter analyze` reports 199 issues on the supplied Flutter 3.50.2 SDK. It cannot resolve `package:flutter_lints/flutter.yaml` because `flutter_lints` is indented under the `flutter_icons` configuration instead of `dev_dependencies`. Other findings include unused imports, deprecated APIs, dead null-aware expressions, and style warnings.

### Medium: API/client reliability and maintainability

- Flutter uses both GetX and GetIt for state and dependency management. Feature folders use repository/controller separation inconsistently; there is no consistent domain/use-case layer, and this audit recommends focused cleanup rather than a broad architecture rewrite.
- `DioHelper` is a static shared client whose request methods replace global headers. It has no configured timeout/cancellation policy or central response/error mapping. `putData()` force-unwraps its token.
- API responses vary between raw models, arrays, and differently shaped JSON maps. Several controllers return exception text in responses or log request/provider data.
- Laravel controllers contain provider calls, validation, financial calculations, persistence, and response formatting in the same methods. Explicit API resources/services are not used consistently.
- Several external integrations are configured by environment variables but are not available in the fresh local stack: Google sign-in, email delivery, Paymob, CoinAPI, and Binance credentials.
- `Crypto/config/cors.php` is absent, so the intended browser-origin policy is not documented explicitly.

### Medium: repository and demo presentation

- `README.md` still says Flutter 3.29.2, while the SDK supplied for this audit is 3.50.2 and the current resolved lockfile requires Flutter >=3.44.
- README has no verified screenshot gallery, demo video, feature-status table, or API route reference. One current onboarding screenshot is from the source-built Flutter web app; the other untracked images are not yet a curated gallery.
- Android build was not verified: Android SDK 36 is missing, Android licenses have not been accepted, and no AVD is present. The web target did build.
- `android/app/google-services.json` contains a Firebase client API key. This is normally a client identifier rather than a server secret; verify package/API restrictions and quotas. The local scan did not find a private key or AWS/Stripe-style server secret in tracked working-tree files. Git history was not exhaustively secret-scanned.

## Feature status

| Feature | Audit status | Evidence and limitation |
| --- | --- | --- |
| Local API + MySQL startup | **Fully implemented for local demo** | Compose build/start succeeded; migrations ran; `/up` returned 200. This does not establish production readiness. |
| Demo email/password login | **Partially implemented** | Demo login returned 200 and a Sanctum token. No rate limit or auth feature tests. |
| Registration and email OTP | **Broken** | Client/API flow exists, but OTP expiry is not enforced and password setting is not bound to a verified challenge. Email provider config is required. |
| Password recovery | **Broken** | Reset endpoint does not require proof that the OTP was verified. |
| Google sign-in | **Requires external credentials** | Client and API integration points exist; Google client configuration is not present in the local Compose environment. |
| Profile and banking information | **Partially implemented** | CRUD code exists, but ownership checks are incomplete and banking reads can target another user. |
| Market browsing and search | **Partially implemented** | Flutter repositories and Laravel provider services/routes exist; provider coverage, caching, and error paths were not verified end-to-end. |
| Favorites | **Partially implemented** | Client and API methods exist; ownership and response behavior need endpoint tests. |
| Spot wallet and buy/sell | **Broken for reliable financial use** | Simulated path exists, but concurrency, decimal precision, transaction records, and settlement need correction and tests. |
| Transaction history | **Partially implemented** | Models/routes/client exist; current transaction records do not retain a complete price/fee/total snapshot. |
| P2P ads and trades | **Broken for reliable settlement** | Ads and state changes exist, but completion authorization, concurrency, status consistency, and escrow settlement are incomplete. |
| Futures simulation | **Broken for reliable financial use** | Position endpoints exist, but identity handling, update-PnL identifier mismatch, atomicity, and liquidation calculations need verification. |
| Paymob/payment flow | **Requires external credentials** | Controller/service integration uses Paymob settings absent from local defaults; no payment workflow test was found. |
| Push notifications | **Requires external configuration** | Integration points exist, but delivery was not verified in the local stack. |
| Arabic/English UI | **Partially implemented** | Locale and translations exist; RTL behavior and English locale detection need widget/device verification. |

## Verification performed

- `docker compose up -d --build`: succeeded from the consolidated repository.
- `GET /up`: HTTP 200.
- Demo `POST /api/auth`: HTTP 200.
- Laravel route registry: 66 API routes.
- Database: all 22 migration files reported as applied.
- Flutter `pub get`: succeeded after current SDK compatibility updates.
- Flutter web release build: succeeded; the Wasm compatibility dry run reports legacy `dart:html` use, but the standard web build completed.
- Flutter analyzer: 199 issues; non-zero result.
- Flutter tests: the only widget test failed because it asserts a starter counter absent from BitVest.
- Laravel test command: unavailable in the production-style image because dev dependencies are omitted.
- Android: not built due to missing Android SDK 36/licenses and no emulator.

## Audit limits

This is a source review plus local runtime checks, not a penetration test or an audit of a live exchange. Market-provider behavior and credential-backed integrations were not exercised. No schema changes or financial operations against user balances were performed during this audit.

## Working-tree note

The repository already had local, uncommitted changes before this audit report was written: Flutter dependency updates made while diagnosing the supplied SDK, Flutter's generated `analysis_options.yaml` adjustment, and generated screenshots. These are not included in the pushed commit and need review before any commit.
