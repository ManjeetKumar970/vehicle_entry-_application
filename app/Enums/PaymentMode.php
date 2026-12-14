<?php

namespace App\Enums;

enum PaymentMode: string
{
    case Cash = 'cash';
    case Credit = 'credit';
    case Prepaid = 'prepaid';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash (नकद)',
            self::Credit => 'Credit (उधार)',
            self::Prepaid => 'Prepaid Contract (प्रीपेड ट्रिप)',
        };
    }
}
