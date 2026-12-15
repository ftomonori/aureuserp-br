<?php

return [
    'cpf'  => 'CPF',
    'cnpj' => 'CNPJ',
    'cep'  => 'CEP',

    'foreign-contact' => 'Contact hors du Brésil',

    'validation' => [
        'invalid-cpf'    => 'Le CPF saisi n’est pas valide.',
        'invalid-cnpj'   => 'Le CNPJ saisi n’est pas valide.',
        'duplicate-cpf'  => 'Un contact avec ce CPF existe déjà : :name.',
        'duplicate-cnpj' => 'Un contact avec ce CNPJ existe déjà : :name.',
    ],

    'lookup' => [
        'action'                 => 'Rechercher sur la Receita Federal',
        'cnpj-filled-title'      => 'Données du CNPJ remplies',
        'cnpj-filled-body'       => 'Le nom, l’adresse, le téléphone et l’e-mail ont été remplis avec les données publiques de la Receita Federal.',
        'cnpj-inactive-title'    => 'Statut du CNPJ : :status',
        'cnpj-inactive-body'     => 'Vérifiez avant d’enregistrer : la Receita Federal indique le statut « :status » pour ce CNPJ.',
        'cnpj-not-found-title'   => 'CNPJ introuvable',
        'cnpj-not-found-body'    => 'Impossible de consulter ce CNPJ pour le moment. Vérifiez le numéro ou saisissez les données manuellement.',
        'cep-filled-title'       => 'Adresse remplie à partir du CEP',
        'cep-not-found-title'    => 'CEP introuvable',
    ],
];
