<?php

namespace BrilliantPackages\BetterUptimeLaravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PingBetterUptime extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'better-uptime:ping';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ping Better Uptime';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        if (! config('betteruptime-laravel.heartbeat.enabled')) {
            $this->error('BetterUptime heartbeat is disabled.');
            return self::SUCCESS;
        }

        if (empty(config('betteruptime-laravel.heartbeat.url'))) {
            $this->error('No uptime URL specified.');
            return self::FAILURE;
        }

        // Nothing below may print or log an exception message, a response body or the URL: the
        // URL is a secret, and Guzzle puts it in its messages.
        try {
            $response = Http::timeout((int) (config('betteruptime-laravel.heartbeat.timeout') ?: 10))
                ->retry(config('betteruptime-laravel.heartbeat.retry.count'), config('betteruptime-laravel.heartbeat.retry.delay'))
                ->head(config('betteruptime-laravel.heartbeat.url'));

            if ($response->successful()) {
                $this->info('Status ' . $response->status());

                return self::SUCCESS;
            }

            return $this->pingFailed('Error code ' . $response->status());
        } catch (RequestException $e) {
            return $this->pingFailed('Error code ' . $e->response->status());
        } catch (Throwable $e) {
            return $this->pingFailed('Request failed (' . get_class($e) . ')');
        }
    }

    private function pingFailed(string $reason): int
    {
        $this->error($reason);
        Log::warning('PingBetterUptime failed; ' . $reason);

        return self::FAILURE;
    }
}
