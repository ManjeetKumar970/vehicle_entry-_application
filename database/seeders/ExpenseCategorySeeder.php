<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public const DEFAULTS = [
        'मजदूरी',
        'डीजल / पेट्रोल',
        'गाड़ी किराया / ट्रांसपोर्ट',
        'मशीन / गाड़ी मरम्मत',
        'खाना / चाय-पानी',
        'सामान / खरीदारी',
        'बिजली / पानी',
        'किराया',
        'ऑफिस खर्च',
        'अन्य',
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $name) {
            ExpenseCategory::firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }
}
