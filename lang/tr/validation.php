<?php

return [
    'required' => ':attribute zorunludur.',
    'string' => ':attribute metin olmalıdır.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'confirmed' => ':attribute tekrarı eşleşmiyor.',
    'unique' => ':attribute zaten kullanılıyor.',
    'max' => ['string' => ':attribute en çok :max karakter olabilir.'],
    'min' => ['string' => ':attribute en az :min karakter olmalıdır.'],
    'attributes' => [
        'name' => 'Ad',
        'email' => 'E-posta',
        'password' => 'Parola',
        'contact_email' => 'İletişim e-postası',
        'code' => 'Doğrulama kodu',
        'recovery_code' => 'Kurtarma kodu',
    ],
];
