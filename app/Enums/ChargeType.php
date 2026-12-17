<?php

declare(strict_types=1);

namespace App\Enums;

enum ChargeType: string
{
    case Rent = 'rent';
    case Deposit = 'deposit';
    case Water = 'water';
    case Sanitation = 'sanitation';

    public function label(): string
    {
        return match ($this) {
            self::Rent => 'Rent',
            self::Deposit => 'Rent deposit',
            self::Water => 'Water',
            self::Sanitation => 'Sanitation / garbage',
        };
    }
}
