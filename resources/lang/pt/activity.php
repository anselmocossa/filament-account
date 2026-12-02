<?php

return [
    'title' => 'Actividade da conta',
    'description' => 'O que aconteceu com a sua conta nos últimos :days dias: entradas, alterações e uso das chaves. Só você e os administradores vêem este registo.',
    'export' => 'Exportar CSV',
    'search' => 'Pesquisar na actividade',
    'all_types' => 'Todos os tipos',

    'categories' => [
        'access' => 'Acesso',
        'security' => 'Segurança',
        'profile' => 'Perfil',
        'notifications' => 'Notificações',
        'preferences' => 'Preferências',
        'api_keys' => 'Chaves de API',
        'webhooks' => 'Webhooks',
        'mcp' => 'Servidor MCP',
    ],

    'periods' => [
        'today' => 'Hoje',
        '7' => 'Últimos 7 dias',
        '30' => 'Últimos 30 dias',
        'all' => 'Todo o registo',
    ],

    'days' => [
        'today' => 'Hoje',
        'yesterday' => 'Ontem',
    ],

    'attempts' => ':count tentativas',
    'me' => 'Fui eu',
    'not_me' => 'Não fui eu',
    'reviewed_me' => 'Foi você',
    'reviewed_not_me' => 'Não foi você',

    'not_me_heading' => 'Não foi você?',
    'not_me_description' => 'Vamos terminar todas as sessões e esquecer os aparelhos de confiança. Depois, entre outra vez e mude a palavra-passe.',
    'not_me_submit' => 'Terminar as sessões',
    'not_me_done' => 'Terminámos as sessões da conta',
    'me_done' => 'Marcada como sua',

    'showing' => 'A mostrar :count de :total · o registo guarda :days dias',
    'previous' => 'Anterior',
    'next' => 'Seguinte',

    'empty_heading' => 'Nada neste período',
    'empty_description' => 'Não há actividade com estes filtros. Experimente alargar as datas.',
    'clear' => 'Limpar filtros',

    'last_24h' => [
        'heading' => 'Últimas 24 horas',
        'sign_ins' => 'Entradas',
        'failed' => 'Entradas falhadas',
        'changes' => 'Alterações à conta',
        'api' => 'Pedidos à API',
    ],

    'where' => [
        'heading' => 'De onde entrou (:days dias)',
        'others' => 'Outros locais',
        'unknown' => 'Sem localização',
        'none' => 'Ainda sem entradas neste período.',
        'devices' => 'Ver os aparelhos',
    ],

    'alerts' => [
        'heading' => 'Avisos por e-mail',
        'text' => 'Avisamos sempre que alguém entrar num aparelho novo ou falhar a palavra-passe :count vezes. Não se desliga.',
    ],

    'csv' => [
        'when' => 'Data',
        'type' => 'Tipo',
        'activity' => 'Actividade',
        'device' => 'Aparelho',
        'location' => 'Local',
        'ip' => 'IP',
        'suspicious' => 'Suspeita',
        'review' => 'Revisão',
        'yes' => 'Sim',
        'no' => 'Não',
        'me' => 'Fui eu',
        'not_me' => 'Não fui eu',
        'file' => 'actividade',
    ],
];
