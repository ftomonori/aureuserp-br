<?php

return [
    'cpf'  => 'CPF',
    'cnpj' => 'CNPJ',
    'cep'  => 'CEP',

    'foreign-contact' => 'Contacto fuera de Brasil',

    'validation' => [
        'invalid-cpf'    => 'El CPF ingresado no es válido.',
        'invalid-cnpj'   => 'El CNPJ ingresado no es válido.',
        'duplicate-cpf'  => 'Ya existe un contacto con este CPF: :name.',
        'duplicate-cnpj' => 'Ya existe un contacto con este CNPJ: :name.',
    ],

    'lookup' => [
        'action'                 => 'Buscar datos en la Receita Federal',
        'cnpj-filled-title'      => 'Datos del CNPJ completados',
        'cnpj-filled-body'       => 'Nombre, dirección, teléfono y correo se completaron con datos públicos de la Receita Federal.',
        'cnpj-inactive-title'    => 'CNPJ con situación catastral :status',
        'cnpj-inactive-body'     => 'Verifique antes de guardar: la Receita Federal informa la situación ":status" para este CNPJ.',
        'cnpj-not-found-title'   => 'CNPJ no encontrado',
        'cnpj-not-found-body'    => 'No fue posible consultar este CNPJ ahora. Verifique el número o complete los datos manualmente.',
        'cep-filled-title'       => 'Dirección completada por el CEP',
        'cep-not-found-title'    => 'CEP no encontrado',
    ],
];
