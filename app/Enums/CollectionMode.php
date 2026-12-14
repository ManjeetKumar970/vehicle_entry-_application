<?php

namespace App\Enums;

enum CollectionMode: string
{
    case Cash = 'Cash';
    case UPI = 'UPI';
    case Bank = 'Bank';
    case Other = 'Other';
}
