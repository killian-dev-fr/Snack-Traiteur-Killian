<?php

namespace App\Enum;

enum ServiceEnum: string
{
    case MIDI = 'MIDI';
    case SOIR = 'SOIR';

    public function label(): string
    {
        return match ($this) {
            self::MIDI => 'Midi',
            self::SOIR => 'Soir',
        };
    }
}
