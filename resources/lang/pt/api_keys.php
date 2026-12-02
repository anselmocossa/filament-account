<?php

return [
    'heading' => 'Chaves de API',
    'description' => 'Uma chave deixa um programa trabalhar em seu nome. Quem a tiver faz o que as permissões deixam: trate-a como uma palavra-passe.',
    'create' => 'Criar chave',
    'create_short' => 'Criar',

    'columns' => [
        'name' => 'Nome',
        'permissions' => 'Permissões',
        'last_used' => 'Último uso',
        'expires' => 'Expira',
        'actions' => 'Acções',
    ],

    'levels' => [
        'none' => 'Nenhum',
        'read' => 'Ler',
        'write' => 'Ler e escrever',
    ],

    'summary_levels' => [
        'read' => 'Só ler',
        'write' => 'Ler e escrever',
    ],

    'read_only' => 'ler',
    'all_permissions' => 'Todas as permissões',
    'never_used' => 'Nunca usada',
    'no_expiry' => 'Sem validade',
    'expired' => 'Expirada',
    'expires_in_days' => 'em :count dia|em :count dias',
    'renew' => 'Renovar',
    'renew_expiring' => 'Renovar a que expira',
    'revoke' => 'Revogar',
    'revoke_all' => 'Revogar todas',
    'more' => 'Mais acções',
    'limit_reached' => 'Chegou ao limite de :limit chaves. Revogue uma para criar outra.',

    'empty' => [
        'heading' => 'Ainda não tem chaves',
        'description' => 'Crie uma chave para ligar um programa à loja: a loja online, o Power BI, o ERP.',
    ],

    'footer' => ':count de :limit chaves. Uma chave sem uso há :days dias é revogada sozinha.',
    'footer_no_revoke' => ':count de :limit chaves.',

    'form' => [
        'heading' => 'Criar chave de API',
        'description' => 'Dê só as permissões de que o programa precisa.',
        'submit' => 'Criar chave',
        'name' => 'Nome',
        'name_help' => 'Para saber, daqui a um ano, que programa a usa.',
        'validity' => 'Validade',
        'days_7' => '7 dias',
        'days_n' => ':count dias',
        'days_30' => '30 dias',
        'days_90' => '90 dias',
        'year_1' => '1 ano',
        'custom' => 'Outra data',
        'none' => 'Sem validade',
        'date' => 'Data de validade',
        'expires_on' => 'Expira a :date. Avisamos :days dias antes. «Sem validade» só se o administrador deixar.',
        'expires_on_strict' => 'Expira a :date. Avisamos :days dias antes.',
        'no_expiry_note' => 'Esta chave nunca expira. Use-a só se for mesmo preciso.',
        'permissions' => 'Permissões',
        'permissions_help' => 'Nunca passam das da sua função.',
        'permissions_help_role' => 'Nunca passam das da sua função (:role).',
        'at_least_one' => 'Escolha pelo menos uma permissão.',
        'above_limit' => 'A permissão de :resource passa das da sua função.',
        'ips' => 'Só a partir destes IP',
        'optional' => '(opcional)',
        'ips_placeholder' => '102.165.4.20, 41.220.0.0/16',
        'ips_help' => 'Separe por vírgulas. Aceita intervalos, como 41.220.0.0/16.',
        'ips_invalid' => 'Estes endereços não são válidos: :ips.',
    ],

    'created' => [
        'heading' => 'Chave criada',
        'description' => 'Copie-a agora. Por segurança, não a voltamos a mostrar.',
        'warning' => 'Guarde-a num gestor de palavras-passe ou nas variáveis de ambiente do programa. Nunca no código nem num e-mail.',
        'name' => 'Nome',
        'validity' => 'Validade',
        'permissions' => 'Permissões',
        'done' => 'Já copiei',
        'and' => ' e ',
        'with_level' => ':resources (:level)',
    ],

    'renew_modal' => [
        'heading' => 'Renovar a chave',
        'description' => 'A chave :name passa a expirar a :date. Não muda: o programa continua a usá-la.',
        'submit' => 'Renovar',
        'done' => 'Chave renovada',
    ],

    'revoke_modal' => [
        'heading' => 'Revogar a chave',
        'description' => 'O programa que usa a chave :name deixa de funcionar já. Isto não se desfaz.',
        'submit' => 'Revogar',
        'done' => 'Chave revogada',
    ],

    'revoke_all_modal' => [
        'heading' => 'Revogar todas as chaves',
        'description' => 'Todos os programas ligados por chave deixam de funcionar já. Isto não se desfaz.',
        'submit' => 'Revogar todas',
        'done' => 'Chaves revogadas',
    ],

    'use' => [
        'heading' => 'Usar a API',
        'description' => 'Envie a chave no cabeçalho de cada pedido.',
        'base_url' => 'Endereço base',
        'copy' => 'Copiar',
        'copied' => 'Copiado',
        'path' => 'recurso',
    ],

    'aside' => [
        'heading' => 'Para programadores',
        'active' => 'Chaves activas',
        'expiring' => 'A expirar em 30 dias',
        'webhooks' => 'Webhooks',
        'mcp' => 'Servidor MCP',
        'mcp_on' => 'Ligado',
        'mcp_off' => 'Desligado',
        'practices' => 'Boas práticas',
        'practice_1' => 'Uma chave por programa: se um falhar, revoga só essa.',
        'practice_2' => 'Dê só as permissões de que o programa precisa.',
        'practice_3' => 'Prefira validades curtas e renove a tempo. Avisamos :days dias antes.',
    ],

    'mail' => [
        'subject' => 'A chave ":name" expira em breve',
        'line' => 'A chave de API ":name" da sua conta na :brand expira a :date.',
        'line_after' => 'Renove-a antes dessa data para o programa que a usa não parar.',
        'action' => 'Renovar a chave',
    ],

    'activity' => [
        'created' => 'Criou a chave de API :name',
        'renewed' => 'Renovou a chave de API :name',
        'revoked' => 'Revogou a chave de API :name',
        'revoked_all' => 'Revogou todas as chaves de API (:count)',
        'revoked_unused' => 'A chave de API :name foi revogada por falta de uso',
    ],
];
