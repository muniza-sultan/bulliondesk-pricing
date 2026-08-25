# BullionDesk Pricing Service

Owns everything related to precious-metal pricing for the BullionDesk platform:
generating a live price feed, persisting price history, and publishing every
tick in real time so other services can react without polling.

## Why this is a separate service

BullionDesk started as a single Laravel app, but pricing was pulled out into
its own service deliberately, mirroring how a high-traffic trading platform
(the kind this project is modeled after) would isolate its most
latency-sensitive, highest-write-volume component:

- **Independent scaling.** Price ticks are generated and read far more
  often than orders are placed. Splitting it out means this service can be
  scaled (or optimized, or moved to a faster datastore) without touching the
  order/trading codebase.
- **Clear ownership boundary.** This service owns the `metals` and
  `price_ticks` tables outright. Nothing else writes to them directly —
  consumers either call the read API below or subscribe to the broadcast.
- **Event-driven consumption.** Rather than BullionDesk polling this service
  for prices, this service pushes ticks to Redis pub/sub the moment they're
  generated. Any number of consumers (BullionDesk's live ticker, a future
  WebSocket bridge, another internal service) can subscribe independently.

## Architecture

```
┌─────────────────────────┐         Redis pub/sub          ┌──────────────────┐
│  prices:stream (Artisan)│  channels: prices.{CODE},      │   BullionDesk       │
│  - random-walk simulator│  prices.all                    │   (main app)      │
│  - writes price_ticks   │ ───────────────────────────▶   │   - live ticker   │
│  - publishes each tick  │                                 │   - order pricing │
└───────────┬─────────────┘                                └────────┬─────────┘
            │ persists                                               │ reads
            ▼                                                        ▼
     ┌─────────────┐                                     GET /api/metals
     │  price_ticks │                                    GET /api/prices/{code}/latest
     │  metals      │  (this service's own DB)            GET /api/prices/{code}/history
     └─────────────┘
```

## Requirements

- PHP 8.2+
- Composer
- Redis (see `bulliondesk-infra`'s `docker-compose.yml` — run `docker compose up -d` there first)

## Setup

```bash
composer install
cp .env.example .env   # already done if you followed the original setup
php artisan key:generate
php artisan migrate:fresh --seed   # creates metals + backfills 30 days of hourly history
```

## Running

Two long-running processes, in separate terminals:

```bash
# Terminal 1 — the live price feed (writes DB + publishes to Redis)
php artisan prices:stream --interval=5

# Terminal 2 — the HTTP API
php artisan serve --port=8001
```

## API

Full interactive docs (Swagger UI): **http://127.0.0.1:8001/docs**
Machine-readable spec: [`openapi.yaml`](./openapi.yaml)

| Method | Endpoint                        | Description                          |
|--------|----------------------------------|---------------------------------------|
| GET    | `/api/metals`                   | All metals with their latest price   |
| GET    | `/api/prices/{code}/latest`     | Latest tick for one metal            |
| GET    | `/api/prices/{code}/history`    | Historical ticks (`?hours=1-720`)    |

## Data model

- **metals** — reference data (code, name, unit, purity). Codes: `XAU` (Gold), `XAG` (Silver), `XPT` (Platinum), `XPD` (Palladium).
- **price_ticks** — every generated price point, timestamped (`ticked_at`), tied to a metal.

## Pluggable pricing engine

`prices:stream` doesn't depend on any concrete price generator — it depends
on `App\Contracts\PriceSourceInterface`, and `PricingServiceProvider` binds
that interface to whichever driver `PRICING_DRIVER` in `.env` names. Which
driver is active is a config change, not a code change:

| Driver | `PRICING_DRIVER=` | Behavior |
|---|---|---|
| **Simulator** (default) | `simulator` | `App\Services\PriceSimulator` — a mean-reverting random walk per metal (different base price and volatility per metal), so ticks look like a real, moving market without needing a paid data subscription. |
| **Static** | `static` | `App\Services\StaticPriceProvider` — fixed prices from `config/pricing.php`. No randomness, no external calls — useful for a deterministic demo or as a test double. |
| **Live** | `live` | `App\Services\MetalPriceApiProvider` — a real quote from [MetalpriceAPI](https://metalpriceapi.com). Requires a free `METALPRICEAPI_KEY` in `.env` (see below). |

All three implement the same two-method contract:

```php
interface PriceSourceInterface
{
    public function next(string $code, float $currentPrice): float;
    public function seedPrice(Metal $metal): float;
}
```

`tests/Feature/PricingServiceProviderTest.php` and the "switching to the
static driver changes behavior with no code change" case in
`StreamPricesCommandTest.php` prove the swap actually works end-to-end, not
just that the interface exists.

### Using the live driver

1. Sign up for a free API key at [metalpriceapi.com](https://metalpriceapi.com) (no credit card required; 100 requests/month on the free tier).
2. Set in `.env`:
   ```
   PRICING_DRIVER=live
   METALPRICEAPI_KEY=your-key-here
   ```
3. Run `php artisan prices:stream` as usual — it now calls out to real market data instead of simulating it.

Because the free tier is rate-limited, `MetalPriceApiProvider` caches a
successful fetch for `PRICING_LIVE_CACHE_MINUTES` (12 hours by default) and
reuses it for every metal and every call inside that window, rather than
calling out on every tick — so this driver is meant to demonstrate a real
integration works, not to replace the simulator for a fast-moving demo
feed.

## Related repositories

- [`bulliondesk`](https://github.com/muniza-sultan/bulliondesk) — the main application (auth, orders, savings plans, portfolios, notifications, Filament admin)
- [`bulliondesk-infra`](https://github.com/muniza-sultan/bulliondesk-infra) — shared local infrastructure (Redis via Docker Compose)
