# Configuration Notes

## Root Docker Compose variables

Copy `.env.example` to `.env` in the repository root to override local development values.

| Variable | Used by | Description |
| --- | --- | --- |
| `APP_KEY` | Laravel API | Encryption key. The container entrypoint generates a local key if empty. |
| `DB_PASSWORD` | MySQL and Laravel | Application database user password. |
| `DB_ROOT_PASSWORD` | MySQL | Local database root password. |
| `BITVEST_DEMO_EMAIL` | Seeder | Demo account email. |
| `BITVEST_DEMO_PASSWORD` | Seeder | Demo account password. |

These defaults are intentionally convenient for a local demo. They must be replaced before any shared or production deployment. Never commit a real `.env` file.

## Flutter API URL

`API_BASE_URL` is a Dart compile-time define read by `AppConstant`. Include `/api/` and the trailing slash. Android emulators use `http://10.0.2.2:18080/api/` by default. Android devices use the development computer's LAN address; web on the same computer can use `http://localhost:18080/api/`.

## Optional Laravel provider configuration

The integration points read provider settings from `Crypto/config/services.php`. Configure only the integration being used:

- Google sign-in: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- CoinAPI and Binance: `COINAPI_KEY`, `BINANCE_API_KEY`, `BINANCE_API_SECRET`, `BINANCE_BASE_URL`
- Email: standard `MAIL_*` variables or the configured Postmark/Resend keys
- Paymob: inspect `Crypto/config/services.php` and `Crypto/app/Services/` for the exact keys expected by the payment adapter

The local API defaults to Laravel's log mailer and does not send email to external inboxes. Do not paste real credentials into source files, issue reports, screenshots, or the README.
