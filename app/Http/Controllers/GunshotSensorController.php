<?php

namespace App\Http\Controllers;

use App\Enums\GunshotSensorStatus;
use App\Http\Requests\StoreGunshotSensorRequest;
use App\Http\Requests\UpdateGunshotSensorRequest;
use App\Models\GunshotSensor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GunshotSensorController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', GunshotSensor::class);

        $sensors = GunshotSensor::query()
            ->orderBy('name')
            ->paginate(20);

        return view('gunshot-sensors.index', compact('sensors'));
    }

    public function create(): View
    {
        Gate::authorize('create', GunshotSensor::class);

        return view('gunshot-sensors.create');
    }

    public function store(StoreGunshotSensorRequest $request): RedirectResponse
    {
        $sensor = GunshotSensor::query()->create($request->sensorAttributes());
        $plaintext = (string) $sensor->plainApiKey;

        return redirect()
            ->route('gunshot-sensors.index')
            ->with('status', 'gunshot-sensor-created')
            ->with('gunshot_sensor_api_key', $plaintext)
            ->with('gunshot_sensor_api_key_name', $sensor->name);
    }

    public function edit(GunshotSensor $gunshotSensor): View
    {
        Gate::authorize('update', $gunshotSensor);

        return view('gunshot-sensors.edit', ['sensor' => $gunshotSensor]);
    }

    public function update(UpdateGunshotSensorRequest $request, GunshotSensor $gunshotSensor): RedirectResponse
    {
        $attributes = $request->sensorAttributes();

        if ($gunshotSensor->status === GunshotSensorStatus::Revoked) {
            $attributes['status'] = GunshotSensorStatus::Revoked->value;
        }

        $gunshotSensor->update($attributes);

        return redirect()
            ->route('gunshot-sensors.index')
            ->with('status', 'gunshot-sensor-updated');
    }

    public function destroy(GunshotSensor $gunshotSensor): RedirectResponse
    {
        Gate::authorize('delete', $gunshotSensor);

        if ($gunshotSensor->alerts()->exists()) {
            return redirect()
                ->route('gunshot-sensors.index')
                ->with('error', 'gunshot-sensor-has-alerts');
        }

        $gunshotSensor->delete();

        return redirect()
            ->route('gunshot-sensors.index')
            ->with('status', 'gunshot-sensor-deleted');
    }

    public function rotateKey(GunshotSensor $gunshotSensor): RedirectResponse
    {
        Gate::authorize('rotateKey', $gunshotSensor);

        abort_if(
            $gunshotSensor->status === GunshotSensorStatus::Revoked,
            409,
            'A revoked sensor key cannot be rotated.',
        );

        $plaintext = $gunshotSensor->rotateApiKey();

        return redirect()
            ->route('gunshot-sensors.index')
            ->with('status', 'gunshot-sensor-key-rotated')
            ->with('gunshot_sensor_api_key', $plaintext)
            ->with('gunshot_sensor_api_key_name', $gunshotSensor->name);
    }

    public function revoke(GunshotSensor $gunshotSensor): RedirectResponse
    {
        Gate::authorize('revoke', $gunshotSensor);

        $gunshotSensor->revoke();

        return redirect()
            ->route('gunshot-sensors.index')
            ->with('status', 'gunshot-sensor-revoked');
    }
}
