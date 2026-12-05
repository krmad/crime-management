<?php

namespace App\Enums;

enum TipStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Actioned = 'actioned';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewing => 'Reviewing',
            self::Actioned => 'Actioned',
            self::Closed => 'Closed',
        };
    }
}
