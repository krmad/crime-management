<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Enums\GunshotSensorStatus;
use Database\Factories\GunshotSensorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'area_key',
    'latitude',
    'longitude',
    'status',
    'last_heartbeat_at',
    'api_key_prefix',
    'api_key_hash',
])]
#[Hidden(['api_key_hash'])]
class GunshotSensor extends Model
{
    /** @use HasFactory<GunshotSensorFactory> */
    use HasFactory;

    public ?string $plainApiKey = null;

    protected $attributes = [
        'status' => GunshotSensorStatus::Active->value,
    ];

    protected static function booted(): void
    {
        static::creating(function (GunshotSensor $sensor): void {
            if (blank($sensor->api_key_prefix) || blank($sensor->api_key_hash)) {
                $sensor->applyGeneratedApiKey();
            }
        });
    }

    /**
     * @return array{prefix: string, plaintext: string, hash: string}
     */
    public static function generateApiKey(): array
    {
        $prefix = Str::lower(Str::random(12));
        $plaintext = $prefix.'.'.Str::random(40);

        return [
            'prefix' => $prefix,
            'plaintext' => $plaintext,
            'hash' => hash('sha256', $plaintext),
        ];
    }

    protected function casts(): array
    {
        return [
            'status' => GunshotSensorStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'last_heartbeat_at' => UtcDateTime::class,
        ];
    }

    public function rotateApiKey(): string
    {
        $this->applyGeneratedApiKey();
        $this->save();

        return (string) $this->plainApiKey;
    }

    public function revoke(): void
    {
        $this->forceFill(['status' => GunshotSensorStatus::Revoked])->save();
    }

    public function disable(): void
    {
        $this->forceFill(['status' => GunshotSensorStatus::Disabled])->save();
    }

    public function isActive(): bool
    {
        return $this->status === GunshotSensorStatus::Active;
    }

    public function isOffline(): bool
    {
        $window = (int) config('gunshot.sensor_offline_after_seconds');

        return $this->last_heartbeat_at === null
            || $this->last_heartbeat_at->lt(now()->utc()->subSeconds($window));
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', GunshotSensorStatus::Active->value);
    }

    public function verifyApiKey(string $plaintext): bool
    {
        return hash_equals($this->api_key_hash, hash('sha256', $plaintext));
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(GunshotAlert::class, 'sensor_id');
    }

    private function applyGeneratedApiKey(): void
    {
        $key = static::generateApiKey();

        $this->api_key_prefix = $key['prefix'];
        $this->api_key_hash = $key['hash'];
        $this->plainApiKey = $key['plaintext'];
    }
}
