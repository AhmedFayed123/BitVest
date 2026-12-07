# BitVest Architecture

## System view

```mermaid
flowchart LR
    Mobile[Flutter mobile client]
    Web[Flutter web build]
    API[Laravel 11 REST API]
    DB[(MySQL 8)]
    Market[CoinGecko / CoinAPI / Binance]
    Mail[Email provider]
    Payment[Paymob]
    Google[Google Identity]

    Mobile -->|JSON + Sanctum bearer token| API
    Web -->|JSON + Sanctum bearer token| API
    API --> DB
    API --> Market
    API -. optional configuration .-> Mail
    API -. optional configuration .-> Payment
    Mobile -. optional sign-in .-> Google
```

The repository root contains the Flutter application. `Crypto/` contains the Laravel API. Root `docker-compose.yml` runs the API and MySQL; it does not containerize Flutter. The Flutter app is run separately against the API.

## Flutter client

The code is organized primarily by feature (`auth`, `home`, `market`, `trade`, `wallet`, `p2p`, `future`, `profile`, and supporting features). A common flow is:

```text
View -> GetX controller -> repository implementation -> DioHelper -> Laravel endpoint
```

Repository interfaces and implementations exist in some features, but the pattern is not uniform. GetX manages controllers/routes/reactive state. GetIt is also used as a service locator for services, so lifecycle ownership is split between two containers.

`DioHelper` owns a static Dio instance and attaches language, content-type, and bearer-token headers. `AppConstant.baseUrl` reads the `API_BASE_URL` Dart define; the Android emulator default is `http://10.0.2.2:18080/api/`. `StorageService` persists profile/session values and the Sanctum token with shared preferences. The token is not stored using a platform secure-storage facility.

## Laravel API

```text
routes/api.php -> API controllers -> Eloquent models / provider services -> MySQL or external HTTP APIs
```

The route file registers 66 API routes. Sanctum middleware protects the main market, wallet, P2P, and futures groups, while the user resource is outside those groups. Controllers commonly handle request validation, authorization, calculations, persistence, and JSON serialization directly.

Provider integrations are in `Crypto/app/Services/` (CoinGecko, CoinAPI, Binance Futures, news, and Paymob). Configuration reads credentials from Laravel environment variables in `Crypto/config/services.php`. The default local Compose setup does not provide provider credentials.

## Data model overview

The 22 migrations create the Laravel support tables plus application tables for users, spot wallets, transactions, trades, market data, orders, security logs, sessions, notifications, Sanctum tokens, media, favorites, payments, P2P ads, banking information, futures wallets, and positions.

Important relationships in the current models:

- A user has many spot wallets, trades, orders, security logs, sessions, notifications, and banking-information records.
- A spot wallet belongs to a user and has many transactions.
- A futures wallet belongs to a user; a position belongs to a user and futures wallet.
- A P2P ad belongs to its creator and can reference a counterparty.
- Orders refer to market data by currency pair.

Spot balances are currently `DECIMAL(15,2)` while futures position values use `DECIMAL(20,8)`. Several spot operations still perform arithmetic in application-level numeric values, so the database column type alone does not guarantee correct financial precision.

## Local runtime

```text
docker compose up --build
  ├── db: MySQL 8, host port 3307, persistent named volume
  └── api: PHP 8.3/Laravel, host port 18080
       ├── waits for healthy MySQL
       ├── applies migrations
       ├── seeds a local demo account
       └── starts `php artisan serve`
```

The API health route is `/up`. Local Compose defaults enable debug mode and seed demo credentials; these values are for local development only. External service credentials are optional and are not a production secret-management strategy.

## Integration map

| Client area | API route group | Main backend responsibilities |
| --- | --- | --- |
| Sign-in, registration, password reset, Google sign-in | `/api/auth`, `/api/register`, `/api/verify-otp`, `/api/set-password`, `/api/forget-password`, `/api/verify-password-otp`, `/api/reset-password`, `/api/google/token-login` | `UserController`, `RegisterController`, `ResetPasswordController` |
| Market, news, search, filters | `/api/crypto/*` | `CryptoDataController`, `FilterController`, `NewsController`, provider services |
| Favorites | `/api/put-favourites`, `/api/users/{user}/favourites` | `FavouritesController` |
| Spot wallets and trades | `/api/buy-crypto`, `/api/sell-crypto`, `/api/user-transaction`, `/api/users/{user}/*` | `CryptoController`, `Wallet`, `Transaction` |
| P2P | `/api/p2p/*` | `P2PController`, `P2P` model |
| Banking details | `/api/bank-accounts*` | `BankingInformationController` |
| Futures simulation | `/api/futures/*` | `FutureWalletSimController`, `BinanceFuturesController`, future models |
| Payments | `/api/payments*` | `PaymentController`, Paymob service/configuration |

This map describes registered code paths, not verified feature completeness. See `FEATURE_STATUS.md` for audit classification.
