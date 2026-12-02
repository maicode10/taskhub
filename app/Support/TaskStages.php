<?php

namespace App\Support;

class TaskStages
{
    // key saved in the database => name shown to the user
    public const STAGES = [
        'not_started'      => 'Not started',
        'design_done'      => 'Design or layout done',
        'printing'         => 'Printing',
        'finishing'        => 'Finishing or binding',
        'ready_for_pickup' => 'Ready for pickup',
        'other'            => 'Other',
    ];

    // allowed keys, used by the validation rule
    public static function keys(): array
    {
        return array_keys(self::STAGES);
    }

    // key -> display name (falls back to "Not started")
    public static function label(?string $key): string
    {
        return self::STAGES[$key] ?? self::STAGES['not_started'];
    }
}