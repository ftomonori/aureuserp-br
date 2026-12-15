<?php

return [
    'cpf'  => 'CPF',
    'cnpj' => 'CNPJ',
    'cep'  => 'CEP',

    'foreign-contact' => 'Contato fora do Brasil',

    'validation' => [
        'invalid-cpf'    => 'O CPF informado não é válido.',
        'invalid-cnpj'   => 'O CNPJ informado não é válido.',
        'duplicate-cpf'  => 'Já existe um contato com este CPF: :name.',
        'duplicate-cnpj' => 'Já existe um contato com este CNPJ: :name.',
    ],

    'lookup' => [
        'action'                 => 'Buscar dados na Receita Federal',
        'cnpj-filled-title'      => 'Dados do CNPJ preenchidos',
        'cnpj-filled-body'       => 'Nome, endereço, telefone e e-mail foram preenchidos com os dados públicos da Receita Federal.',
        'cnpj-inactive-title'    => 'CNPJ com situação cadastral :status',
        'cnpj-inactive-body'     => 'Confira antes de cadastrar: a Receita Federal informa a situação ":status" para este CNPJ.',
        'cnpj-not-found-title'   => 'CNPJ não encontrado',
        'cnpj-not-found-body'    => 'Não foi possível consultar este CNPJ agora. Confira o número ou preencha os dados manualmente.',
        'cep-filled-title'       => 'Endereço preenchido pelo CEP',
        'cep-not-found-title'    => 'CEP não encontrado',
    ],
];
