<?php

namespace App\Enums;

enum ExpenseMode: string
{
    case Cash = 'cash';
    case UPI = 'upi';
    case Bank = 'bank';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash (नकद)',
            self::UPI => 'UPI',
            self::Bank => 'Bank',
            self::Credit => 'Credit (उधार)',
        };
    }
}
