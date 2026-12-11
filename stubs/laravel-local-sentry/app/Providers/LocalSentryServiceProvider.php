<?php declare(strict_types=1);

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\ServiceProvider;

/**
 * Tags local Sentry events with the agent that caused them.
 *
 * A console process reads the agent's environment; a web request comes from the web server, so the
 * agent sends the `X-Agent-Peer` header instead. sentry-laravel sends all of Context as the event's
 * `laravel` context, and a queued job carries its dispatcher's Context.
 */
final class LocalSentryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (config('sentry.spotlight') !== true || ! $this->app->isLocal()) {
            return;
        }

        Context::add('workspace', basename($this->app->basePath()));

        $peer = $this->app->runningInConsole()
            ? $this->consolePeer()
            : $this->app->make(Request::class)->header('X-Agent-Peer');

        if (is_string($peer) && $peer !== '') {
            Context::add('agent_peer', $peer);
        }
    }

    private function consolePeer(): ?string
    {
        foreach (['AGENT_PEER', 'CLAUDE_CODE_SESSION_ID'] as $name) {
            $value = getenv($name);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
