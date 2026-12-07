 # API Reference

The Laravel API is served under `/api`. In local Docker Compose, the base URL is `http://localhost:18080/api/`. Protected routes require a Laravel Sanctum personal access token:

```http
Authorization: Bearer <token>
Accept: application/json
```

The Flutter client sends `lang: ar` or `lang: en` as a request header. Validation errors are normally returned as JSON with HTTP 422. Response formats are not yet uniform across all legacy endpoints.

## Authentication and account

| Method | Path | Authentication | Notes |
| --- | --- | --- | --- |
| POST | `/auth` | Public, throttled | Email/password sign-in; response includes a Sanctum token |
| POST | `/register` | Public, throttled | Starts email OTP registration |
| POST | `/verify-otp` | Public, throttled | Verifies an unexpired registration OTP |
| POST | `/set-password` | Public, throttled | Requires a recently verified registration challenge |
| POST | `/forget-password` | Public, throttled | Generic response; sends a reset OTP if the email exists |
| POST | `/verify-password-otp` | Public, throttled | Verifies a current, one-time reset OTP |
| POST | `/reset-password` | Public, throttled | Requires a recent one-time reset challenge |
| POST | `/google/token-login` | Public, throttled | Requires Google client configuration |
| GET | `/users` | Sanctum | Returns only the authenticated account's safe fields |
| GET | `/users/{user}` | Sanctum | Self only |
| PUT/PATCH | `/users/{user}` | Sanctum | Self only |
| GET | `/users/{user}/profile` | Sanctum | Self only |
| POST | `/users/{user}/update` | Sanctum | Profile image/name update, self only |

## Market and favourites

Authenticated routes include `GET /crypto/all`, `GET /crypto/{symbol}`, `GET /crypto/news`, `GET /crypto/search`, the `/crypto/filter/*` routes, and `GET /crypto/ads`. Market-data endpoints depend on the configured providers. Favorites use `POST /put-favourites`, `GET /users/{user}/favourites`, and `DELETE /users/{user}/favourites/{favourite}`; user IDs are restricted to the current account.

## Wallet and simulated spot trades

| Method | Path | Authentication | Notes |
| --- | --- | --- | --- |
| GET | `/users/{user}/balance` | Sanctum | Self only |
| GET | `/users/{user}/wallets` | Sanctum | Self only |
| GET | `/users/{user}/live-wallet` | Sanctum | Self only; requires market data |
| POST | `/buy-crypto` | Sanctum | Body: `currency`, `amount`; demo simulation, 8 decimal places |
| POST | `/sell-crypto` | Sanctum | Body: `currency`, `amount`; demo simulation, 8 decimal places |
| POST | `/user-transaction` | Sanctum | Body includes `user_id`; must match the signed-in user |
| POST | `/deposit` | Sanctum | Payment provider integration; credentials required |

New spot transactions record quantity, unit price, quote total/currency, and fee. The fee is currently zero. Existing transaction rows are not backfilled with historical price data.

## P2P

Authenticated routes are grouped under `/p2p`: `create-buy-ad`, `get-buy-ad`, `create-sell-ad`, `get-sell-ad`, `edit-buy-ad/{id}`, `delete-buy-ad/{id}`, `edit-sell-ad/{id}`, `delete-sell-ad/{id}`, `start/{id}`, `complete/{id}`, `cancel/{id}`, and `user_ads`.

The accepted counterparty submits `payment_proof` to `/p2p/complete/{id}`. This records user-provided proof and updates the remaining listing amount. It does not verify an external payment or transfer assets through escrow.

## Futures simulation

Authenticated endpoints include:

- `POST /futures/transfer` and `POST /futures/transfer-spot` with `currency` and `amount`; ownership is derived from Sanctum.
- `POST /futures/positions/open` with `currency`, `size`, `leverage`, and `direction` (`long` or `short`).
- `POST /futures/positions/close/{positionId}` and `POST /futures/positions/update-pnl/{positionId}`; both operate only on the current user's position.
- `GET /futures/wallet`, `/futures/positions`, and `/futures/available-coins`.

The simulator uses an educational isolated-margin model. It is not equivalent to an exchange engine.

## More endpoints

Bank-account CRUD uses `/bank-accounts`. Binance-backed futures order endpoints use `/futures/order`, `/futures/balance`, `/futures/open-orders`, `/futures/cancel-order`, and `/futures/order-history`; they require external credentials. See `Crypto/routes/api.php` for the complete registered route list.
