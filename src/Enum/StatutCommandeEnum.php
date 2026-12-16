<?php

namespace App\Enum;

enum StatutCommandeEnum: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case RETIREE = 'RETIREE';
    case NON_RETIREE = 'NON_RETIREE';
    case ANNULEE = 'ANNULEE';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::RETIREE => 'Retirée',
            self::NON_RETIREE => 'Non retirée',
            self::ANNULEE => 'Annulée',
        };
    }
}
