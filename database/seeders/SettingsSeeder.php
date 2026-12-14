<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company_name' => 'M/s P.K. CONSTRUCTION',
            'company_address' => 'Mauza-Pirmohammadpur (Fatuha), Ganga Ghat, Ghaat No.-24F, Vaishali, Bihar',
            'company_gstin' => '',
            'company_pan' => '',
            'company_phone' => '',
            'do_prefix' => 'DO',
            'pay_prefix' => 'PAY',
            'exp_prefix' => 'EXP',
            'vehicle_prefix' => 'PK',
            'receipt_footer' => 'Thank you for your business! / धन्यवाद!',
            'default_loading_place' => 'Ganga Ghat No.-24F, Fatuha',
            'default_material' => 'Sand (बालू)',
            'currency_symbol' => '₹',
            'default_locale' => 'hi',
            'future_do_days_limit' => '1',
            'do_rotation_hours' => '24',
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::query()->where('key', $key)->doesntExist()) {
                Setting::setValue($key, $value);
            }
        }
    }
}
