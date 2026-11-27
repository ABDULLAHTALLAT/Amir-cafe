<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'حقل :attribute لازم يكون نص.',
    'numeric' => 'حقل :attribute لازم يكون رقم.',
    'integer' => 'حقل :attribute لازم يكون رقم صحيح.',
    'min' => ['numeric' => ':attribute لازم يكون :min على الأقل.', 'string' => ':attribute لازم يكون :min حروف على الأقل.', 'array' => 'لازم :min عنصر على الأقل.'],
    'max' => ['numeric' => ':attribute أكبر من :max.', 'string' => ':attribute أطول من :max حرف.', 'array' => 'أقصى عدد :max.', 'file' => 'حجم الملف أكبر من :max كيلوبايت.'],
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'unique' => ':attribute مستخدم قبل كده.',
    'alpha_dash' => ':attribute يقبل حروف وأرقام و - و _ فقط.',
    'exists' => ':attribute غير صحيح.',
    'in' => ':attribute غير صحيح.',
    'mimes' => ':attribute لازم يكون من نوع: :values.',
    'uuid' => ':attribute غير صحيح.',
    'date' => ':attribute مش تاريخ صحيح.',
    'array' => ':attribute غير صحيح.',
    'file' => ':attribute لازم يكون ملف.',
    'uploaded' => 'فشل رفع :attribute.',
    'boolean' => ':attribute غير صحيح.',
    'attributes' => [
        'name' => 'الاسم', 'username' => 'اسم المستخدم', 'password' => 'كلمة السر', 'name_ar' => 'الاسم بالعربي', 'name_en' => 'الاسم بالإنجليزي',
        'price' => 'السعر', 'cost' => 'التكلفة', 'quantity' => 'الكمية', 'reason' => 'السبب', 'logo' => 'اللوجو', 'tax_rate' => 'الضريبة',
        'items' => 'الأصناف', 'discount' => 'الخصم', 'paid' => 'المدفوع', 'category_id' => 'القسم',
    ],
];
