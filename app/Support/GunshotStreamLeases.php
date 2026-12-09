<?php

namespace App\Support;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GunshotStreamLeases
{
    public function acquire(int $userId, int $maxStreams, int $leaseTtlSeconds): ?string
    {
        try {
            return Cache::lock($this->lockKey($userId), 5)->block(3, function () use ($userId, $maxStreams, $leaseTtlSeconds): ?string {
                $leases = $this->prunedLeases($userId);

                if (count($leases) >= $maxStreams) {
                    $this->store($userId, $leases, $leaseTtlSeconds);

                    return null;
                }

                $leaseId = (string) Str::uuid();
                $leases[$leaseId] = $this->expiresAt($leaseTtlSeconds);
                $this->store($userId, $leases, $leaseTtlSeconds);

                return $leaseId;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    public function refresh(int $userId, string $leaseId, int $leaseTtlSeconds): bool
    {
        try {
            return (bool) Cache::lock($this->lockKey($userId), 5)->block(3, function () use ($userId, $leaseId, $leaseTtlSeconds): bool {
                $leases = $this->prunedLeases($userId);

                if (! array_key_exists($leaseId, $leases)) {
                    $this->storeOrForget($userId, $leases, $leaseTtlSeconds);

                    return false;
                }

                $leases[$leaseId] = $this->expiresAt($leaseTtlSeconds);
                $this->store($userId, $leases, $leaseTtlSeconds);

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    public function release(int $userId, string $leaseId): void
    {
        try {
            Cache::lock($this->lockKey($userId), 5)->block(3, function () use ($userId, $leaseId): void {
                $leases = $this->prunedLeases($userId);
                unset($leases[$leaseId]);
                $this->storeOrForget($userId, $leases);
            });
        } catch (LockTimeoutException) {
            // Best-effort release; an abandoned lease expires automatically.
        }
    }

    public function activeCount(int $userId): int
    {
        try {
            return (int) Cache::lock($this->lockKey($userId), 5)->block(3, function () use ($userId): int {
                $leases = $this->prunedLeases($userId);
                $this->storeOrForget($userId, $leases);

                return count($leases);
            });
        } catch (LockTimeoutException) {
            $leases = Cache::get($this->registryKey($userId), []);

            return is_array($leases) ? count($this->pruneLeaseArray($leases)) : 0;
        }
    }

    /**
     * @return array<string, int>
     */
    private function prunedLeases(int $userId): array
    {
        $leases = Cache::get($this->registryKey($userId), []);

        if (! is_array($leases)) {
            return [];
        }

        return $this->pruneLeaseArray($leases);
    }

    /**
     * @param  array<mixed, mixed>  $leases
     * @return array<string, int>
     */
    private function pruneLeaseArray(array $leases): array
    {
        $now = now()->getTimestamp();
        $active = [];

        foreach ($leases as $leaseId => $expiresAt) {
            if (! is_string($leaseId) || (! is_int($expiresAt) && ! is_numeric($expiresAt))) {
                continue;
            }

            $expiresAt = (int) $expiresAt;

            if ($expiresAt > $now) {
                $active[$leaseId] = $expiresAt;
            }
        }

        return $active;
    }

    /**
     * @param  array<string, int>  $leases
     */
    private function store(int $userId, array $leases, ?int $leaseTtlSeconds = null): void
    {
        Cache::put(
            $this->registryKey($userId),
            $leases,
            now()->addSeconds($this->registryTtlSeconds($leases, $leaseTtlSeconds)),
        );
    }

    /**
     * @param  array<string, int>  $leases
     */
    private function storeOrForget(int $userId, array $leases, ?int $leaseTtlSeconds = null): void
    {
        if ($leases === []) {
            Cache::forget($this->registryKey($userId));

            return;
        }

        $this->store($userId, $leases, $leaseTtlSeconds);
    }

    /**
     * @param  array<string, int>  $leases
     */
    private function registryTtlSeconds(array $leases, ?int $leaseTtlSeconds = null): int
    {
        $maxExpiry = now()->getTimestamp();

        foreach ($leases as $expiresAt) {
            $maxExpiry = max($maxExpiry, (int) $expiresAt);
        }

        $remaining = max(1, $maxExpiry - now()->getTimestamp());
        $buffer = $leaseTtlSeconds !== null ? max(1, $leaseTtlSeconds) : 60;

        return max($remaining, $buffer, 60);
    }

    private function expiresAt(int $leaseTtlSeconds): int
    {
        return now()->addSeconds(max(1, $leaseTtlSeconds))->getTimestamp();
    }

    private function registryKey(int $userId): string
    {
        return "gunshot-streams:{$userId}:leases";
    }

    private function lockKey(int $userId): string
    {
        return "gunshot-streams:{$userId}:lock";
    }
}
