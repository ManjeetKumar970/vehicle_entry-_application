<?php

namespace App\Enums;

enum PaymentMode: string
{
    case Cash = 'cash';
    case Online = 'online';
    case Split = 'split';
    case Credit = 'credit';
    case Prepaid = 'prepaid';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash (नकद)',
            self::Online => 'Online / UPI (ऑनलाइन)',
            self::Split => 'Split (Cash + Online / Credit)',
            self::Credit => 'Credit (उधार)',
            self::Prepaid => 'Prepaid Contract (प्रीपेड ट्रिप)',
        };
    }
}
