# Improvement Roadmap

This roadmap follows the audit findings and preserves the Flutter + Laravel architecture. Changes should remain small, retain existing API behavior where safe, and avoid destructive database changes.

## Phase 1 — Audit baseline and reproducible checks

**Status:** audit completed; these documents record the baseline.

- Keep the API route, model, migration, and client-integration maps current.
- Replace the starter Flutter counter test with a BitVest startup/widget test.
- Make Laravel feature tests runnable in a dedicated test image or test profile with an isolated database; keep dev dependencies out of the local runtime image.
- Correct `flutter_lints` placement and establish a reviewed analyzer baseline before fixing warnings.
- Update the README's Flutter SDK version and clearly separate verified runtime claims from provider-dependent features.

**Likely files:** `pubspec.yaml`, `analysis_options.yaml`, `test/`, `Crypto/Dockerfile`, `Crypto/phpunit.xml`, `README.md`, `docs/`.

## Phase 2 — Account security and ownership (highest priority)

**Status:** implemented in the working tree; the API test run includes 8 auth/ownership/challenge cases.

- User resource reads/updates require Sanctum and are restricted to the authenticated account; serialized user responses exclude password challenge state.
- Profile, favorites, banking, and user transaction reads enforce account ownership; favorites deletion now matches the Flutter client's route shape.
- Registration and password-reset OTPs enforce expiration and single use. Password updates require a recent verified challenge.
- Login, OTP, registration, and reset endpoints have request throttles; password reset responses no longer reveal whether an email is registered.
- Cross-account and password-challenge feature tests cover these rules.

**Follow-up:** throttling is IP-based Laravel throttling; account-based lockout and broader endpoint authorization remain to be reviewed.

**Likely files:** `Crypto/routes/api.php`, `Crypto/app/Http/Controllers/API/UserController.php`, `RegisterController.php`, `ResetPasswordController.php`, `BankingInformationController.php`, `FavouritesController.php`, and new Laravel feature tests.

## Phase 3 — Financial invariants and state machines

**Status:** implemented in the working tree; 7 financial/P2P tests pass against disposable MySQL (15 API feature tests total). The complete Laravel suite passes: 40 tests (116 assertions).

- Spot wallet/transaction precision is widened additively to 8 decimal places; spot trades save unit price, quote total, quote currency, and fee fields.
- Spot quote lookup happens before the database transaction. Balance checks and ledger writes use BCMath decimal strings and row locks.
- Futures transfers derive the owner from Sanctum and move funds atomically. Position open/close/PnL/liquidation operations lock the owned rows.
- The update-PnL path now uses the position ID sent by the Flutter client.
- P2P acceptance, proof submission, and cancellation lock the listing and enforce allowed actors/statuses.
- Tests cover insufficient spot balance, decimal snapshots, cross-account futures access, competing P2P acceptance, and invalid P2P actors/states.

**Follow-up:** tests do not simulate parallel database connections. P2P remains user-reported off-platform payment with no escrow/dispute state. Provider prices are normalized to the app's 8-place quote precision; fees are zero for this demo.

**Likely files:** `Crypto/app/Http/Controllers/API/CryptoController.php`, `FutureWalletSimController.php`, `P2PController.php`, wallet/future/P2P models, additive migrations where needed, and Laravel tests.

## Phase 4 — Flutter integration reliability

- Keep one API configuration source and add an injectable API client with timeouts and central error mapping.
- Avoid mutating shared Dio headers per request; use request options/interceptors and cancellation where useful.
- Store session credentials using platform-appropriate secure storage after testing sign-in/logout and migration behavior.
- Standardize loading, empty, error, retry, and form-validation states in the highest-use screens.
- Test connectivity behavior on Android and web; expand Arabic RTL and non-`en_US` English locale coverage.
- Keep GetX and GetIt lifecycle responsibilities explicit; consolidate only where it reduces real complexity.

**Likely files:** `lib/core/network/`, `lib/core/services/`, feature repositories/controllers, `lib/main.dart`, localization files, and Flutter unit/widget tests.

## Phase 5 — Presentation and delivery

- Publish only fresh screenshots captured from a verified build, label them as Android or web, and add them to the README.
- Add an API endpoint reference, environment-variable table, test commands, demo-mode/security disclaimer, and known limitations.
- Add a CI workflow for Flutter analysis/tests and Laravel tests against an isolated database.
- Review repository history and GitHub secret-scanning alerts before claiming a clean security history.

**Likely files:** `README.md`, `docs/`, screenshot assets, and `.github/workflows/`.

## Acceptance gates

1. Unauthenticated users cannot read or mutate another account's data; password recovery requires a valid, unexpired, one-time challenge.
2. Wallet/futures/P2P invariant tests cover rollback, insufficient funds, retry, competing requests, and decimal boundaries.
3. Flutter analysis exits successfully under the documented SDK; tests target actual BitVest behavior.
4. A clean checkout can start API + MySQL with documented local defaults; the Android app can build and authenticate against that API.
5. README claims match repeatable evidence, and provider-dependent features are labelled accurately.
