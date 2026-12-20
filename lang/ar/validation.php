<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'حقل :attribute يجب أن يكون نصاً.',
    'integer' => 'حقل :attribute يجب أن يكون عدداً صحيحاً.',
    'numeric' => 'حقل :attribute يجب أن يكون رقماً.',
    'unique' => 'قيمة :attribute مستخدمة مسبقاً.',
    'exists' => 'القيمة المحددة في :attribute غير موجودة.',
    'regex' => 'صيغة حقل :attribute غير صحيحة.',
    'min' => [
        'numeric' => 'يجب ألا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min أحرف.',
    ],
    'max' => [
        'numeric' => 'يجب ألا تزيد قيمة :attribute عن :max.',
        'string' => 'يجب ألا يزيد طول :attribute عن :max حرفاً.',
    ],

    'attributes' => [
        'name' => 'الاسم',
        'phone' => 'رقم الهاتف',
        'password' => 'كلمة المرور',
        'title' => 'عنوان الكتاب',
        'author' => 'اسم المؤلف',
        'quantity' => 'الكمية',
        'price' => 'السعر',
        'description' => 'الوصف',
        'category_id' => 'التصنيف',
        'search' => 'كلمة البحث',
    ],
];
