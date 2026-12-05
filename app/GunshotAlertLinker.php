<?php

namespace App;

use App\Models\CrimeCase;
use App\Models\GunshotAlert;
use App\Models\GunshotAlertAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GunshotAlertLinker
{
    public function linkExisting(GunshotAlert $alert, CrimeCase $case, User $actor): GunshotAlert
    {
        return DB::transaction(function () use ($alert, $case, $actor): GunshotAlert {
            $locked = $this->lockAlert($alert);

            $this->link($locked, $case, $actor, sprintf(
                'Linked to case #%d — %s',
                $case->getKey(),
                $case->title,
            ));

            return $locked->refresh();
        });
    }

    public function createCase(GunshotAlert $alert, User $actor): CrimeCase
    {
        return DB::transaction(function () use ($alert, $actor): CrimeCase {
            $locked = $this->lockAlert($alert);
            $locked->loadMissing('sensor');

            $sensor = $locked->sensor;
            $detectedAt = $locked->detected_at?->copy()->timezone(config('app.timezone'));
            $area = Str::headline((string) $sensor?->area_key);

            $case = $actor->createdCases()->create([
                'title' => sprintf('Gunshot incident — %s', $sensor?->name ?? 'Unknown sensor'),
                'crime_type' => 'Gunshot',
                'location' => $area !== '' ? $area : 'Unknown location',
                'area_key' => $sensor?->area_key,
                'latitude' => $locked->latitude,
                'longitude' => $locked->longitude,
                'incident_date' => $detectedAt,
                'description' => sprintf(
                    'Gunshot detected by sensor "%s" at %s with confidence %s.%s',
                    $sensor?->name ?? 'Unknown sensor',
                    $detectedAt?->format('M d, Y H:i') ?? 'an unknown time',
                    number_format((float) $locked->confidence, 3),
                    $locked->is_test ? ' This is a test alert.' : '',
                ),
            ]);

            $this->link($locked, $case, $actor, sprintf(
                'Created case #%d from alert.',
                $case->getKey(),
            ));

            return $case;
        });
    }

    private function lockAlert(GunshotAlert $alert): GunshotAlert
    {
        $locked = GunshotAlert::query()
            ->whereKey($alert->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        abort_if(
            $locked->linked_case_id !== null,
            409,
            'This alert is already linked to a case.',
        );

        return $locked;
    }

    private function link(GunshotAlert $alert, CrimeCase $case, User $actor, string $note): void
    {
        $alert->forceFill(['linked_case_id' => $case->getKey()])->save();

        $audit = new GunshotAlertAudit;
        $audit->alert_id = $alert->getKey();
        $audit->user_id = $actor->getKey();
        $audit->from_status = $alert->status;
        $audit->to_status = $alert->status;
        $audit->note = $note;
        $audit->created_at = now()->utc();
        $audit->save();
    }
}
