<?php

return [
    'plugins' => [
        'Accounting'    => 'Contabilidade',
        'Account'       => 'Contas',
        'Analytic'      => 'Análises',
        'Barcode'       => 'Código de barras',
        'Blog'          => 'Blogs',
        'Chatter'       => 'Chatter',
        'Contact'       => 'Contatos',
        'Crm'           => 'CRM',
        'Employee'      => 'Colaboradores',
        'Field'         => 'Campos personalizados',
        'FullCalendar'  => 'Calendário',
        'Inventory'     => 'Estoque',
        'Invoice'       => 'Faturas',
        'Maintenance'   => 'Manutenção',
        'Manufacturing' => 'Produção',
        'Partner'       => 'Parceiros',
        'Payment'       => 'Pagamentos',
        'PluginManager' => 'Gerenciador de plugins',
        'PointOfSale'   => 'Ponto de venda',
        'Product'       => 'Produtos',
        'Project'       => 'Projetos',
        'Purchase'      => 'Compras',
        'Recruitment'   => 'Recrutamento',
        'Sale'          => 'Vendas',
        'Security'      => 'Segurança',
        'Support'       => 'Suporte',
        'TableViews'    => 'Visualizações de tabela',
        'TimeOff'       => 'Ausências',
        'Timesheet'     => 'Apontamentos de horas',
        'Website'       => 'Site',
        'Unknown'       => 'Outros',
    ],

    'permission-descriptions' => [
        'view_any'         => 'Listar e navegar por todos os registros.',
        'view'             => 'Ver um registro em detalhe.',
        'create'           => 'Criar novos registros.',
        'update'           => 'Editar e salvar registros existentes.',
        'delete'           => 'Excluir um registro.',
        'delete_any'       => 'Excluir vários registros de uma vez.',
        'force_delete'     => 'Excluir permanentemente um registro (sem lixeira).',
        'force_delete_any' => 'Excluir permanentemente vários registros.',
        'restore'          => 'Restaurar um registro arquivado.',
        'restore_any'      => 'Restaurar vários registros arquivados.',
        'reorder'          => 'Alterar a ordem de classificação dos registros.',
    ],

    'form' => [
        'fields' => [
            'web'     => 'Web',
            'sanctum' => 'Sanctum',
        ],
    ],

    'notification' => [
        'system-role-delete' => [
            'title' => 'Função do sistema não pode ser excluída',
            'body'  => 'Esta é uma função do sistema e não pode ser excluída.',
        ],
    ],

    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Função excluída',
                    'body'  => 'A função foi excluída com sucesso.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Funções excluídas',
                    'body'  => 'As funções selecionadas foram excluídas com sucesso.',
                ],
            ],
        ],
    ],
];
