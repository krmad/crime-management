<?php

namespace App;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use App\Models\GunshotAlertAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GunshotAlertLifecycle
{
    public function transition(
        GunshotAlert $alert,
        GunshotAlertStatus $expectedFrom,
        GunshotAlertStatus $to,
        User $actor,
        ?string $note = null,
    ): GunshotAlert {
        return DB::transaction(function () use ($alert, $expectedFrom, $to, $actor, $note): GunshotAlert {
            $locked = GunshotAlert::query()
                ->whereKey($alert->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $locked->status === $expectedFrom,
                409,
                'The alert status changed. Refresh the alert and try again.',
            );

            abort_unless(
                $expectedFrom->canTransitionTo($to),
                409,
                'This alert status transition is not allowed.',
            );

            $locked->forceFill(['status' => $to])->save();

            $audit = new GunshotAlertAudit;
            $audit->alert_id = $locked->getKey();
            $audit->user_id = $actor->getKey();
            $audit->from_status = $expectedFrom;
            $audit->to_status = $to;
            $audit->note = filled($note) ? trim($note) : null;
            $audit->created_at = now()->utc();
            $audit->save();

            return $locked->refresh();
        });
    }
}
