<?php

namespace App\Http\Controllers\Api\V1;

use App\GunshotDeduplicator;
use App\Http\Controllers\Controller;
use App\Http\Requests\IngestGunshotRequest;
use App\Http\Resources\GunshotAlertResource;
use App\Models\GunshotSensor;
use Illuminate\Http\JsonResponse;

class GunshotIngestionController extends Controller
{
    public function __invoke(IngestGunshotRequest $request, GunshotDeduplicator $deduplicator): JsonResponse
    {
        $sensor = $request->attributes->get('gunshot_sensor');

        abort_unless($sensor instanceof GunshotSensor, 401);

        $alert = $deduplicator->ingest($sensor, $request->validated());

        return (new GunshotAlertResource($alert))
            ->response()
            ->setStatusCode(201);
    }
}
