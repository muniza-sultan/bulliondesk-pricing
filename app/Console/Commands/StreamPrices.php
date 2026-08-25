<?php

namespace App\Console\Commands;

use App\Models\Metal;
use App\Models\PriceTick;
use App\Services\PriceSimulator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

/**
 * Long-running "market feed" process: on each tick it advances every metal's
 * price via a random walk, persists it, and publishes it to Redis pub/sub so
 * any number of consumers (BullionDesk's live ticker, a future WebSocket
 * bridge, another service) can react without polling this service's API.
 *
 * Run with: php artisan prices:stream --interval=5
 * Stop with Ctrl+C. In production this would run under a process
 * supervisor (systemd/supervisor) rather than a manually-started terminal.
 */
class StreamPrices extends Command
{
    protected $signature = 'prices:stream {--interval=5 : seconds between ticks} {--once : emit a single round of ticks and exit}';

    protected $description = 'Continuously generate and broadcast simulated live metal prices';

    public function handle(PriceSimulator $simulator): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $once = (bool) $this->option('once');

        $metals = Metal::all();

        if ($metals->isEmpty()) {
            $this->error('No metals found. Run `php artisan db:seed` first.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Streaming prices for %d metal(s) every %d second(s). Press Ctrl+C to stop.',
            $metals->count(),
            $interval
        ));

        // Track last known price per metal in memory so the walk is smooth
        // between ticks without a DB round-trip just to read the last price.
        $lastPrices = $metals->mapWithKeys(function (Metal $metal) {
            $latest = $metal->latestPrice();

            return [$metal->id => $latest ? (float) $latest->price : $metal->code];
        });

        // Resolve any string placeholders (metal had no history yet) to a seed price.
        foreach ($metals as $metal) {
            if (is_string($lastPrices[$metal->id])) {
                $lastPrices[$metal->id] = $simulator->seedPrice($metal);
            }
        }

        do {
            $tickedAt = now();

            foreach ($metals as $metal) {
                $nextPrice = $simulator->next($metal->code, $lastPrices[$metal->id]);
                $lastPrices[$metal->id] = $nextPrice;

                $tick = PriceTick::create([
                    'metal_id' => $metal->id,
                    'price' => $nextPrice,
                    'currency' => 'EUR',
                    'source' => 'simulated',
                    'ticked_at' => $tickedAt,
                ]);

                $this->publish($metal, $tick);

                $this->line(sprintf('[%s] %s: %.4f EUR', $tickedAt->toTimeString(), $metal->code, $nextPrice));
            }

            if (! $once) {
                sleep($interval);
            }
        } while (! $once);

        return self::SUCCESS;
    }

    private function publish(Metal $metal, PriceTick $tick): void
    {
        $payload = json_encode([
            'code' => $metal->code,
            'name' => $metal->name,
            'price' => (float) $tick->price,
            'currency' => $tick->currency,
            'ticked_at' => $tick->ticked_at->toIso8601String(),
        ]);

        // Per-metal channel so consumers can subscribe to just what they need,
        // plus a combined channel for anything that wants the full feed.
        Redis::publish("prices.{$metal->code}", $payload);
        Redis::publish('prices.all', $payload);
    }
}
