<?php

declare(strict_types=1);

namespace App\Enums;

enum UserType: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Tenant = 'tenant';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
