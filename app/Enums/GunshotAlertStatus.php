<?php

namespace App\Enums;

enum GunshotAlertStatus: string
{
    case New = 'new';
    case Acknowledged = 'acknowledged';
    case Dispatched = 'dispatched';
    case Resolved = 'resolved';
    case FalseAlarm = 'false_alarm';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Acknowledged => 'Acknowledged',
            self::Dispatched => 'Dispatched',
            self::Resolved => 'Resolved',
            self::FalseAlarm => 'False alarm',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Acknowledged, self::FalseAlarm],
            self::Acknowledged => [self::Dispatched, self::FalseAlarm],
            self::Dispatched => [self::Resolved, self::FalseAlarm],
            self::Resolved, self::FalseAlarm => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}
