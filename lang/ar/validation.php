<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'حقل :attribute يجب أن يكون نصاً.',
    'integer' => 'حقل :attribute يجب أن يكون عدداً صحيحاً.',
    'numeric' => 'حقل :attribute يجب أن يكون رقماً.',
    'array' => 'حقل :attribute يجب أن يكون مصفوفة.',
    'unique' => 'قيمة :attribute مستخدمة مسبقاً.',
    'exists' => 'القيمة المحددة في :attribute غير موجودة.',
    'regex' => 'صيغة حقل :attribute غير صحيحة.',
    'not_regex' => 'صيغة حقل :attribute غير صحيحة.',
    'distinct' => 'حقل :attribute يحتوي على قيمة مكررة.',
    'date_format' => 'صيغة حقل :attribute يجب أن تكون :format.',
    'after' => 'يجب أن يكون تاريخ :attribute بعد :date.',
    'after_or_equal' => 'يجب أن يكون تاريخ :attribute بعد أو يساوي :date.',
    'in' => 'القيمة المحددة في :attribute غير صحيحة.',
    'enum' => 'القيمة المحددة في :attribute غير صحيحة.',
    'min' => [
        'array' => 'يجب أن يحتوي حقل :attribute على الأقل على :min عناصر.',
        'numeric' => 'يجب ألا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min أحرف.',
    ],
    'max' => [
        'array' => 'يجب ألا يحتوي حقل :attribute على أكثر من :max عناصر.',
        'numeric' => 'يجب ألا تزيد قيمة :attribute عن :max.',
        'string' => 'يجب ألا يزيد طول :attribute عن :max حرفاً.',
    ],

    'custom' => [
        'items.*.return_date' => [
            'after' => 'يجب أن يكون تاريخ الإرجاع في المستقبل.',
        ],
        'to' => [
            'after_or_equal' => 'يجب أن يكون تاريخ النهاية بعد أو يساوي تاريخ البداية.',
        ],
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
        'location' => 'موقع التوصيل',
        'payment_info' => 'معلومات الدفع',
        'items' => 'الكتب',
        'items.*.book_id' => 'الكتاب',
        'items.*.quantity' => 'الكمية',
        'items.*.return_date' => 'تاريخ الإرجاع',
        'from' => 'تاريخ البداية',
        'to' => 'تاريخ النهاية',
        'status' => 'حالة الطلب',
        'payment_status' => 'حالة الدفع',
    ],
];
