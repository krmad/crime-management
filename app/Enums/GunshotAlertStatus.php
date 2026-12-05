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
}
