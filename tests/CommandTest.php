<?php

namespace BrilliantPackages\BetterUptimeLaravel\Tests;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Command\Command;

class CommandTest extends TestCase
{
    /** @test */
    public function artisan_command_fails_if_disabled()
    {
        config([
            'betteruptime-laravel.heartbeat.enabled' => false,
        ]);

        Http::fake();

        $this
            ->artisan('better-uptime:ping')
            ->expectsOutput('BetterUptime heartbeat is disabled.')
            ->assertExitCode(Command::SUCCESS);

        Http::assertNothingSent();
    }

    /** @test */
    public function artisan_command_fails_if_url_is_missing()
    {
        Http::fake();

        $this
            ->artisan('better-uptime:ping')
            ->expectsOutput('No uptime URL specified.')
            ->assertExitCode(Command::FAILURE);

        Http::assertNothingSent();
    }

    /** @test */
    public function artisan_command_sends_request()
    {
        config([
            'betteruptime-laravel.heartbeat.enabled' => true,
            'betteruptime-laravel.heartbeat.url' => 'example.com',
        ]);

        Http::fake();

        $this
            ->artisan('better-uptime:ping')
            ->assertExitCode(Command::SUCCESS);

        Http::assertSent(function (Request $request) {
            return $request->url() === config('betteruptime-laravel.heartbeat.url');
        });
    }

    /** @test */
    public function artisan_command_retries()
    {
        config([
            'betteruptime-laravel.heartbeat.enabled' => true,
            'betteruptime-laravel.heartbeat.url' => 'example.com',
        ]);

        Http::fake([
            'example.com' => Http::sequence()
                                  ->push(['error' => true], 400)
                                  ->push(['error' => true], 500)
                                  ->push(['error' => false], 200)
                                  ->push(['error' => false], 200)
                                  ->push(['error' => false], 200),
        ]);

        $this
            ->artisan('better-uptime:ping')
            ->assertExitCode(Command::SUCCESS);

        Http::assertSentCount(3);

        Http::assertSent(function (Request $request) {
            return $request->url() === config('betteruptime-laravel.heartbeat.url');
        });
    }

    /** @test */
    public function heartbeat_http_success()
    {
        config([
            'betteruptime-laravel.heartbeat.url' => 'example.com/better-uptime-test',
        ]);

        Http::fake([
            'example.com/better-uptime-test' => Http::response(),
        ]);

        $this->artisan('better-uptime:ping')
            ->expectsOutput('Status 200')
            ->assertExitCode(Command::SUCCESS);
    }

    /** @test */
    public function heartbeat_http_fail_without_message()
    {
        config([
            'betteruptime-laravel.heartbeat.url' => 'example.com/better-uptime-test',
        ]);

        Http::fake([
            'example.com/better-uptime-test' => Http::sequence()
                                                    ->push('', 503)
                                                    ->push('', 503)
                                                    ->push('', 503)
                                                    ->push('', 503)
                                                    ->push('', 503),
        ]);

        $this->artisan('better-uptime:ping')
            ->expectsOutput('Error code 503')
            ->assertExitCode(Command::FAILURE);
    }

    /** @test */
    public function heartbeat_http_fail_with_message()
    {
        config([
            'betteruptime-laravel.heartbeat.url' => 'example.com/better-uptime-test',
        ]);

        Http::fake([
            'example.com/better-uptime-test' => Http::sequence()
                                                    ->push('Down for maintenance', 503)
                                                    ->push('Down for maintenance', 503)
                                                    ->push('Down for maintenance', 503)
                                                    ->push('Down for maintenance', 503)
                                                    ->push('Down for maintenance', 503),
        ]);

        $this->artisan('better-uptime:ping')
            ->expectsOutput('Error code 503')
            ->doesntExpectOutputToContain('Down for maintenance')
            ->assertExitCode(Command::FAILURE);
    }

    /** @test */
    public function connection_failure_is_caught_and_never_shows_the_url()
    {
        config([
            'betteruptime-laravel.heartbeat.url' => 'https://example.com/heartbeat/SECRET-PART',
            'betteruptime-laravel.heartbeat.retry.delay' => 0,
        ]);

        Http::fake(function (Request $request) {
            throw new ConnectionException('cURL error 28: timed out for ' . $request->url());
        });
        Log::spy();

        $this->artisan('better-uptime:ping')
            ->expectsOutput('Request failed (' . ConnectionException::class . ')')
            ->doesntExpectOutputToContain('SECRET-PART')
            ->assertExitCode(Command::FAILURE);

        Log::shouldHaveReceived('warning')->once()
            ->with('PingBetterUptime failed; Request failed (' . ConnectionException::class . ')');
    }

    /** @test */
    public function error_status_log_holds_only_the_status()
    {
        config([
            'betteruptime-laravel.heartbeat.url' => 'https://example.com/heartbeat/SECRET-PART',
            'betteruptime-laravel.heartbeat.retry.delay' => 0,
        ]);

        Http::fake(['*' => Http::response('no heartbeat at /heartbeat/SECRET-PART', 404)]);
        Log::spy();

        $this->artisan('better-uptime:ping')
            ->expectsOutput('Error code 404')
            ->assertExitCode(Command::FAILURE);

        Log::shouldHaveReceived('warning')->once()->with('PingBetterUptime failed; Error code 404');
    }

    /** @test */
    public function each_try_has_a_short_timeout()
    {
        config(['betteruptime-laravel.heartbeat.url' => 'https://example.com/heartbeat']);
        $timeouts = [];

        Http::fake(function (Request $request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return Http::response();
        });

        $this->artisan('better-uptime:ping')->assertExitCode(Command::SUCCESS);

        // A config published before this setting existed has no value.
        config(['betteruptime-laravel.heartbeat.timeout' => null]);
        $this->artisan('better-uptime:ping')->assertExitCode(Command::SUCCESS);

        $this->assertSame([10, 10], $timeouts);
    }
}
