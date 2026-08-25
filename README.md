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

## Simulated pricing

There's no paid market-data subscription here, so `App\Services\PriceSimulator`
generates a plausible price via a mean-reverting random walk per metal
(different base price and volatility per metal). Swapping this for a real
market-data API later only means changing what feeds `prices:stream` — the
persistence, broadcasting, and API layers don't change.

## Related repositories

- [`bulliondesk`](https://github.com/muniza-sultan/bulliondesk) — the main application (auth, orders, savings plans, portfolios, notifications, Filament admin)
- [`bulliondesk-infra`](https://github.com/muniza-sultan/bulliondesk-infra) — shared local infrastructure (Redis via Docker Compose)
