<?php

return [
    'cpf'  => 'CPF',
    'cnpj' => 'CNPJ',
    'cep'  => 'CEP',

    'foreign-contact' => 'Contact outside Brazil',

    'validation' => [
        'invalid-cpf'    => 'The CPF entered is not valid.',
        'invalid-cnpj'   => 'The CNPJ entered is not valid.',
        'duplicate-cpf'  => 'A contact with this CPF already exists: :name.',
        'duplicate-cnpj' => 'A contact with this CNPJ already exists: :name.',
    ],

    'lookup' => [
        'action'                 => 'Fetch data from Receita Federal',
        'cnpj-filled-title'      => 'CNPJ data filled in',
        'cnpj-filled-body'       => 'Name, address, phone and e-mail were filled in with public data from Receita Federal.',
        'cnpj-inactive-title'    => 'CNPJ registration status is :status',
        'cnpj-inactive-body'     => 'Check before saving: Receita Federal reports the status ":status" for this CNPJ.',
        'cnpj-not-found-title'   => 'CNPJ not found',
        'cnpj-not-found-body'    => 'This CNPJ could not be looked up right now. Check the number or fill in the data manually.',
        'cep-filled-title'       => 'Address filled in from the CEP',
        'cep-not-found-title'    => 'CEP not found',
    ],
];
