<?php

namespace App\Http\Middleware;

use App\Models\GunshotSensor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateGunshotSensor
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-Sensor-Key');

        if (! is_string($apiKey) || ! str_contains($apiKey, '.')) {
            return response()->json(['message' => __('Sensor API key is required.')], 401);
        }

        $sensor = GunshotSensor::query()
            ->where('api_key_prefix', Str::before($apiKey, '.'))
            ->first();

        if ($sensor === null || ! $sensor->verifyApiKey($apiKey)) {
            return response()->json(['message' => __('Invalid sensor API key.')], 401);
        }

        if (! $sensor->isActive()) {
            return response()->json(['message' => __('This sensor is not active.')], 403);
        }

        $sensor->forceFill(['last_heartbeat_at' => now()->utc()])->save();

        $request->attributes->set('gunshot_sensor', $sensor);

        return $next($request);
    }
}
