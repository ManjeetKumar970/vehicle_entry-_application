<?php

return [
    'required' => ':attribute आवश्यक है।',
    'string' => ':attribute टेक्स्ट होना चाहिए।',
    'email' => ':attribute एक मान्य ईमेल पता होना चाहिए।',
    'unique' => 'यह :attribute पहले से मौजूद है।',
    'confirmed' => ':attribute की पुष्टि मेल नहीं खाती।',
    'different' => ':attribute और :other अलग-अलग होने चाहिए।',
    'current_password' => 'वर्तमान पासवर्ड गलत है।',
    'alpha_dash' => ':attribute में केवल अक्षर, अंक, डैश और अंडरस्कोर हो सकते हैं।',
    'min' => [
        'string' => ':attribute कम से कम :min अक्षरों का होना चाहिए।',
    ],
    'max' => [
        'string' => ':attribute :max अक्षरों से अधिक नहीं हो सकता।',
    ],
    'exists' => 'चयनित :attribute अमान्य है।',
    'attributes' => [
        'login' => 'यूज़रनेम या ईमेल',
        'username' => 'यूज़रनेम',
        'name' => 'नाम',
        'email' => 'ईमेल',
        'password' => 'पासवर्ड',
        'current_password' => 'वर्तमान पासवर्ड',
        'role' => 'रोल',
    ],
];
