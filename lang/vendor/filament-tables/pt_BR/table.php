<?php

return [
    'column_manager' => [
        'position'                    => 'Posição :position de :count.',
        'position_in_group'           => 'Posição :position de :count em :group.',
        'reordered'                   => ':column movida para a posição :position de :count.',
        'reordered_deferred'          => ':column movida para a posição :position de :count. Aplique as colunas para salvar as alterações.',
        'reordered_in_group'          => ':column movida para a posição :position de :count em :group.',
        'reordered_in_group_deferred' => ':column movida para a posição :position de :count em :group. Aplique as colunas para salvar as alterações.',

        'actions' => [
            'move_up' => [
                'label' => 'Mover :column para cima',
            ],

            'move_down' => [
                'label' => 'Mover :column para baixo',
            ],
        ],
    ],

    'columns' => [
        'editable' => [
            'saving'      => 'Salvando alteração...',
            'saved'       => 'Alteração salva.',
            'failure'     => 'Não foi possível confirmar o salvamento. Atualize a página antes de tentar novamente.',
            'unavailable' => 'Este item não pode mais ser editado.',
        ],
    ],

    'actions' => [
        'move_record_up' => [
            'label' => 'Mover :label para cima',
        ],

        'move_record_down' => [
            'label' => 'Mover :label para baixo',
        ],
    ],

    'reordering' => [
        'position' => ':label, posição :position de :count.',
        'moved'    => ':label movido para a posição :position de :count.',
    ],
];
