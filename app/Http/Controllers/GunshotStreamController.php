<?php

namespace App\Http\Controllers;

use App\GunshotAlertPresenter;
use App\Models\GunshotAlert;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GunshotStreamController extends Controller
{
    public function __invoke(Request $request, GunshotAlertPresenter $presenter): StreamedResponse
    {
        Gate::authorize('viewAny', GunshotAlert::class);

        $user = $request->user();
        $userId = (int) $user->getKey();
        $lifetime = max(0, (int) config('gunshot.stream_lifetime_seconds'));
        $pollSeconds = max(1, (int) config('gunshot.stream_poll_seconds'));
        $heartbeatSeconds = max(1, (int) config('gunshot.stream_heartbeat_seconds'));
        $roleCheckSeconds = max(1, (int) config('gunshot.stream_role_check_seconds'));
        $maxStreams = max(1, (int) config('gunshot.stream_max_per_user'));
        $retryMs = max(0, (int) config('gunshot.stream_retry_ms'));
        $cacheKey = sprintf('gunshot-streams:%d', $userId);
        $counterTtlSeconds = max(60, $lifetime + 60);

        if (! $this->acquireStreamSlot($cacheKey, $maxStreams, $counterTtlSeconds)) {
            abort(429, 'Too many concurrent gunshot alert streams.');
        }

        if ($request->hasSession()) {
            $request->session()->save();
        }

        $lastEventId = (int) $request->header('Last-Event-ID', '0');

        return response()->stream(
            function () use (
                $presenter,
                $userId,
                $lastEventId,
                $lifetime,
                $pollSeconds,
                $heartbeatSeconds,
                $roleCheckSeconds,
                $retryMs,
                $cacheKey,
                $counterTtlSeconds,
            ): void {
                try {
                    ignore_user_abort(false);
                    set_time_limit(0);
                    $this->disableDefaultOutputBuffering();

                    if ($retryMs > 0) {
                        echo "retry: {$retryMs}\n\n";
                    }

                    $cursor = $lastEventId > 0
                        ? $lastEventId
                        : (int) GunshotAlert::query()->max('id');
                    $lastUpdatedAt = now();

                    if ($lastEventId > 0) {
                        $replayed = $this->streamQuery()
                            ->where('id', '>', $lastEventId)
                            ->orderBy('id')
                            ->limit(100)
                            ->get();

                        foreach ($replayed as $alert) {
                            $cursor = max($cursor, (int) $alert->getKey());
                            $this->emit($alert, $presenter);
                        }
                    }

                    echo ": connected\n\n";
                    $this->flush();

                    $startedAt = microtime(true);
                    $lastHeartbeatAt = microtime(true);
                    $lastRoleCheckAt = microtime(true);

                    while (true) {
                        if ($lifetime > 0 && (microtime(true) - $startedAt) >= $lifetime) {
                            break;
                        }

                        if (connection_aborted()) {
                            break;
                        }

                        if ((microtime(true) - $lastHeartbeatAt) >= $heartbeatSeconds) {
                            echo ": heartbeat\n\n";
                            $this->flush();
                            $lastHeartbeatAt = microtime(true);
                        }

                        if ((microtime(true) - $lastRoleCheckAt) >= $roleCheckSeconds) {
                            $freshUser = User::query()->find($userId);

                            if ($freshUser === null
                                || Gate::forUser($freshUser)->denies('viewAny', GunshotAlert::class)) {
                                break;
                            }

                            $lastRoleCheckAt = microtime(true);
                        }

                        $lastUpdatedAtString = $lastUpdatedAt->toDateTimeString();

                        $updates = $this->streamQuery()
                            ->where(function (Builder $query) use ($cursor, $lastUpdatedAtString): void {
                                $query->where('id', '>', $cursor)
                                    ->orWhere(function (Builder $query) use ($cursor, $lastUpdatedAtString): void {
                                        $query->where('id', '<=', $cursor)
                                            ->where('updated_at', '>', $lastUpdatedAtString);
                                    });
                            })
                            ->orderBy('id')
                            ->get();

                        foreach ($updates as $alert) {
                            $cursor = max($cursor, (int) $alert->getKey());
                            $this->emit($alert, $presenter);
                        }

                        if ($updates->isNotEmpty()) {
                            $lastUpdatedAt = now()->subSecond();
                            $this->flush();
                        }

                        usleep($pollSeconds * 1_000_000);
                    }
                } finally {
                    $this->releaseStreamSlot($cacheKey, $counterTtlSeconds);
                }
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache, no-store',
                'X-Accel-Buffering' => 'no',
                'Connection' => 'keep-alive',
            ],
        );
    }

    private function acquireStreamSlot(string $cacheKey, int $maxStreams, int $ttlSeconds): bool
    {
        try {
            return (bool) Cache::lock($cacheKey.':lock', 5)->block(3, function () use ($cacheKey, $maxStreams, $ttlSeconds): bool {
                $activeStreams = (int) Cache::get($cacheKey, 0);

                if ($activeStreams >= $maxStreams) {
                    return false;
                }

                Cache::put($cacheKey, $activeStreams + 1, now()->addSeconds($ttlSeconds));

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    private function releaseStreamSlot(string $cacheKey, int $ttlSeconds): void
    {
        try {
            Cache::lock($cacheKey.':lock', 5)->block(3, function () use ($cacheKey, $ttlSeconds): void {
                $activeStreams = (int) Cache::get($cacheKey, 0);

                if ($activeStreams <= 0) {
                    return;
                }

                Cache::put($cacheKey, $activeStreams - 1, now()->addSeconds($ttlSeconds));
            });
        } catch (LockTimeoutException) {
            return;
        }
    }

    private function streamQuery(): Builder
    {
        return GunshotAlert::query()
            ->where('is_primary', true)
            ->where('low_confidence', false)
            ->with('sensor:id,name,area_key');
    }

    private function emit(GunshotAlert $alert, GunshotAlertPresenter $presenter): void
    {
        $payload = json_encode(
            $presenter->present($alert),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        echo sprintf(
            "id: %d\nevent: gunshot-alert\ndata: %s\n\n",
            (int) $alert->getKey(),
            $payload,
        );

        $this->flush();
    }

    private function disableDefaultOutputBuffering(): void
    {
        while (ob_get_level() > 0) {
            $status = ob_get_status();

            if (($status['type'] ?? 1) !== 0) {
                return;
            }

            ob_end_flush();
        }
    }

    private function flush(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }
}
