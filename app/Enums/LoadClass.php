<?php

namespace App\Enums;

enum LoadClass: string
{
    case First = 'first';
    case Second = 'second';

    public function label(): string
    {
        return match ($this) {
            self::First => 'First Load (पहला लोड)',
            self::Second => 'Second+ Load (दूसरा/बाद का लोड)',
        };
    }
}
