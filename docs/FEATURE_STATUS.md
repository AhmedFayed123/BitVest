# Feature Status

Statuses reflect evidence available on 2026-12-07. A screen, model, or route existing in source is not treated as proof of a complete workflow.

| Feature | Status | Current evidence / gap |
| --- | --- | --- |
| Docker API + MySQL setup | **Fully implemented for local demo** | Stack builds and starts; health endpoint and seeded demo login work locally. Production deployment is outside this status. |
| Email/password login | **Partially implemented** | Local demo login succeeds and IP-based route throttling is configured; account lockout is not implemented. |
| Registration with email OTP | **Partially implemented** | OTP expiry and one-time verification are enforced and covered by feature tests. Live email delivery needs provider configuration. |
| Password recovery | **Partially implemented** | Reset requires a current, one-time verified OTP challenge and uses a generic request response; live email delivery needs provider configuration. |
| Google sign-in | **Requires external credentials** | Flutter and API code exists; `GOOGLE_CLIENT_ID` is not set in the local Compose environment. |
| Profile management | **Partially implemented** | Profile and user-resource reads/updates enforce self-ownership; cross-account denials are covered by feature tests. Broader route review remains. |
| Banking information | **Partially implemented** | Reads and writes are scoped to the signed-in account; cross-account reads are covered by API tests. |
| Market overview / coin details | **Partially implemented** | API services, routes, repositories, and screens exist. External provider behavior and error states have not been verified end-to-end. |
| Search and market filters | **Partially implemented** | Client and API integrations exist; response, pagination, and provider failure behavior need tests. |
| Favorites | **Partially implemented** | Read/delete routes enforce ownership and the delete route matches the client path; add/empty-state behavior still needs broader coverage. |
| Market charts | **Partially implemented** | Chart UI and data/service code exist; complete live-data behavior was not verified. |
| Spot portfolio and wallet display | **Partially implemented** | Wallet balances now store eight decimal places; market valuation and historical screens still depend on provider data and need broader tests. |
| Buy and sell | **Partially implemented** | Simulated trades use fixed-precision arithmetic, row locks, atomic balance updates, and a saved price/quote snapshot. Fee is currently zero; this is not a real exchange ledger. |
| Transaction history | **Partially implemented** | New trades save quantity, unit price, quote amount/currency, and fee; older rows have no backfilled quote snapshot. |
| P2P advertisements | **Partially implemented** | Trade acceptance/completion/cancellation use row locks and participant checks. The ad row is reused as a listing, so per-trade history is limited. |
| P2P settlement | **Broken for real settlement** | Only the accepted counterparty can submit proof and the listing updates atomically, but there is no escrow, dispute workflow, or server-controlled asset transfer. |
| Futures wallet transfers | **Partially implemented** | Actor identity comes from Sanctum; both directions lock wallets and transfer atomically. Inputs from the client no longer choose the target user. |
| Futures positions and PnL | **Partially implemented** | Client/API now agree on position ID; open, close, and liquidation updates lock position/wallet rows and use decimal-string arithmetic. The simplified liquidation model needs deeper domain review. |
| Paymob payments | **Requires external credentials** | A payment controller exists but local configuration lacks provider credentials and the flow has no feature test. |
| Email delivery | **Requires external credentials** | OTP code exists; default local mail driver logs instead of sending real email. |
| Push notifications | **Requires external configuration** | Integration code exists; local delivery was not verified. |
| Arabic / English localization | **Partially implemented** | Translation and locale code exists; locale detection has a narrow `en_US` check and RTL widget behavior needs tests. |
| Android packaging | **Partially implemented** | Android project files exist. Build was not verified because Android SDK 36 and emulator setup are missing in the current environment. |
| Flutter web build | **Fully implemented for local preview** | Release web build succeeds with the local API URL. This does not verify Android plugins or every API workflow. |

The current automated evidence is 40 Laravel tests (116 assertions), including 15 API feature tests, and one Flutter Dio test. Flutter analysis reports 529 repository-wide lint/info findings and no analyzer errors; Android packaging has not been verified.

No real exchange settlement or real-money workflow was verified. Trading, wallet, P2P, and futures features should be presented as academic simulations until their invariants are tested and reviewed.
