<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    /** Convert a user-entered major-unit amount (e.g. "1250.50") to minor units (125050). */
    public static function toMinor(mixed $value): int
    {
        return (int) round(((float) $value) * 100);
    }
}
