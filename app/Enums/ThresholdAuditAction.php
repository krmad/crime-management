<?php

namespace App\Enums;

enum ThresholdAuditAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Activated = 'activated';
    case Deactivated = 'deactivated';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::Updated => 'Updated',
            self::Activated => 'Activated',
            self::Deactivated => 'Deactivated',
            self::Deleted => 'Deleted',
        };
    }
}
