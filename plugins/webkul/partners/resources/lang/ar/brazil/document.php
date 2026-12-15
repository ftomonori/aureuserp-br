<?php

return [
    'cpf'  => 'CPF',
    'cnpj' => 'CNPJ',
    'cep'  => 'CEP',

    'foreign-contact' => 'جهة اتصال خارج البرازيل',

    'validation' => [
        'invalid-cpf'    => 'رقم CPF المُدخل غير صالح.',
        'invalid-cnpj'   => 'رقم CNPJ المُدخل غير صالح.',
        'duplicate-cpf'  => 'يوجد بالفعل جهة اتصال بهذا الرقم CPF: :name.',
        'duplicate-cnpj' => 'يوجد بالفعل جهة اتصال بهذا الرقم CNPJ: :name.',
    ],

    'lookup' => [
        'action'                 => 'جلب البيانات من Receita Federal',
        'cnpj-filled-title'      => 'تم ملء بيانات CNPJ',
        'cnpj-filled-body'       => 'تم ملء الاسم والعنوان والهاتف والبريد الإلكتروني من البيانات العامة لـ Receita Federal.',
        'cnpj-inactive-title'    => 'حالة تسجيل CNPJ هي :status',
        'cnpj-inactive-body'     => 'تحقق قبل الحفظ: تُفيد Receita Federal بأن حالة هذا الرقم CNPJ هي ":status".',
        'cnpj-not-found-title'   => 'لم يتم العثور على CNPJ',
        'cnpj-not-found-body'    => 'تعذر الاستعلام عن هذا الرقم CNPJ الآن. تحقق من الرقم أو أدخل البيانات يدويًا.',
        'cep-filled-title'       => 'تم ملء العنوان من الرمز البريدي CEP',
        'cep-not-found-title'    => 'لم يتم العثور على CEP',
    ],
];
