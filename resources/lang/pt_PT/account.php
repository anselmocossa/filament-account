<?php

return [
    'cluster' => 'Conta',
    'heading' => 'A minha conta',
    'subheading' => 'Os seus dados, a forma como entra e o que recebe. Só você vê esta página.',

    'or' => 'ou',

    'groups' => [
        'personal' => 'Pessoal',
        'developers' => 'Programadores',
        'log' => 'Registo',
    ],

    'pages' => [
        'profile' => 'Perfil',
        'security' => 'Segurança',
        'notifications' => 'Notificações',
        'preferences' => 'Preferências',
        'api_keys' => 'Chaves de API',
        'webhooks' => 'Webhooks',
        'mcp' => 'Servidor MCP',
        'activity' => 'Actividade',
    ],

    'user_menu' => [
        'account' => 'A minha conta',
        'security' => 'Segurança',
        'score' => ':done de :total',
        'notifications' => 'Notificações',
        'unread' => ':count por ler',
    ],

    'device' => [
        'on' => ':browser no :platform',
        'unknown' => 'Aparelho desconhecido',
        'this' => 'Este aparelho',
    ],

    'identity' => [
        'heading' => 'Confirme que é você',
        'description' => 'Para mexer na segurança da conta. Não voltamos a pedir durante :hours horas.',
        'password' => 'Palavra-passe',
        'wrong' => 'A palavra-passe não está certa.',
        'forgot' => 'Esqueci-me',
        'submit' => 'Confirmar',
        'confirmed_ago' => 'Confirmada :time',
        'code' => 'Código da aplicação',
        'use_app' => 'Usar antes a aplicação de autenticação',
        'wrong_code' => 'O código não está certo ou já foi usado.',
        'not_confirmed' => 'Ainda não confirmada nesta sessão',
    ],

    'alerts' => [
        'greeting' => 'Olá, :name',
        'new_device' => [
            'subject' => 'Entrada num aparelho novo na :brand',
            'line' => 'Alguém entrou na sua conta no :device (:location).',
        ],
        'failed_logins' => [
            'subject' => ':count tentativas falhadas na sua conta da :brand',
            'line' => 'Houve :count tentativas de entrar na sua conta com a palavra-passe errada, a última no :device (:location).',
        ],
        'if_you' => 'Se foi você, não precisa de fazer nada.',
        'not_me' => 'Não fui eu',
        'always_on' => 'Este aviso não se desliga: protege a sua conta.',
        'done_title' => 'Fechámos o acesso à sua conta',
        'done_sessions' => 'Terminámos todas as sessões e esquecemos os aparelhos de confiança.',
        'done_next' => 'Entre outra vez e mude a palavra-passe já. Se tiver a aplicação de autenticação, ela continua a proteger a conta.',
    ],

    'actions' => [
        'save' => 'Guardar alterações',
        'cancel' => 'Cancelar',
        'saved' => 'Gravado',
        'copy' => 'Copiar',
        'copied' => 'Copiado',
        'done' => 'Concluir',
        'close' => 'Fechar',
        'back' => 'Voltar',
        'more' => 'Mais acções',
        'documentation' => 'Documentação',
    ],

    'time' => [
        'now' => 'agora',
        'today_at' => 'hoje, :time',
        'yesterday_at' => 'ontem, :time',
        'never' => 'nunca',
    ],
];
