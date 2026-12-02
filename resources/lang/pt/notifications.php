<?php

return [
    'channels' => [
        'heading' => 'Canais',
        'description' => 'Por onde quer ser avisado. Um canal desligado não recebe nada, a não ser os avisos de segurança.',
        'database' => 'Na aplicação',
        'database_hint' => 'No sino da barra de cima e no histórico de notificações.',
        'mail' => 'E-mail',
        'sms' => 'SMS',
        'sms_cost' => 'cada mensagem tem custo para a empresa',
        'whatsapp' => 'WhatsApp',
        'no_phone' => 'Junte e confirme um telefone no Perfil para ligar este canal.',
        'no_email' => 'Sem endereço de e-mail na conta.',
    ],

    'events' => [
        'heading' => 'Avisar-me quando',
        'description' => 'O canal de cada aviso. Grava-se ao clicar.',
        'reset' => 'Repor predefinições',
        'notice' => 'Aviso',
        'off' => 'desligado',
        'na' => 'n/a',
        'general' => 'Geral',
        'security_group' => 'Segurança · sempre ligados',
        'locked' => 'Este aviso não se desliga.',
        'empty_heading' => 'Ainda não há avisos para escolher',
        'empty_description' => 'Quando a aplicação tiver avisos configuráveis, aparecem aqui. Os de segurança estão sempre ligados.',
        'security' => [
            'new_device' => [
                'label' => 'Uma entrada num aparelho novo',
                'description' => 'Com «Não fui eu» para bloquear a sessão.',
            ],
            'credentials_changed' => [
                'label' => 'A palavra-passe ou os dois passos mudam',
                'description' => null,
            ],
        ],
    ],

    'digest' => [
        'heading' => 'Resumo por e-mail',
        'description' => 'Um e-mail com o que mudou, em vez de um aviso por cada coisa.',
        'frequency' => 'Frequência',
        'daily' => 'Diário',
        'weekly' => 'Semanal',
        'never' => 'Nunca',
        'day' => 'Dia',
        'time' => 'Hora',
        'days' => [
            1 => 'Segunda-feira',
            2 => 'Terça-feira',
            3 => 'Quarta-feira',
            4 => 'Quinta-feira',
            5 => 'Sexta-feira',
            6 => 'Sábado',
            7 => 'Domingo',
        ],
        'mail_off' => 'O canal de e-mail está desligado: o resumo não é enviado.',
        'subject' => 'O que mudou na :brand',
        'greeting' => 'Olá, :name',
        'intro' => 'Tem :count por ler desde o último resumo.',
        'more' => 'E mais :count.',
        'open' => 'Abrir as notificações',
        'outro' => 'Recebe este resumo porque o ligou em Notificações, na sua conta.',
    ],

    'quiet' => [
        'heading' => 'Não incomodar',
        'description' => 'Nestas horas os avisos ficam só na aplicação. Os de segurança passam sempre.',
        'from' => 'Das',
        'to' => 'Às',
        'weekends' => 'E o fim-de-semana inteiro',
    ],

    'inbox' => [
        'heading' => 'Caixa de entrada',
        'unread' => 'Por ler',
        'week' => 'Recebidas esta semana',
        'silenced' => 'Silenciadas pelo «Não incomodar»',
        'open' => 'Abrir o histórico',
    ],

    'test' => [
        'heading' => 'Experimentar',
        'description' => 'Envia um aviso de teste a todos os canais ligados, para ver como chega.',
        'button' => 'Enviar um aviso de teste',
        'title' => 'Aviso de teste',
        'body' => 'Se está a ler isto, este canal funciona.',
        'sent' => 'Aviso de teste enviado',
        'sent_to' => 'Enviado para: :channels.',
        'none' => 'Nenhum canal ligado',
        'none_body' => 'Ligue pelo menos um canal para receber o aviso de teste.',
    ],

    'saved' => 'Notificações gravadas',

    'activity' => [
        'updated' => 'Alterou as notificações',
        'test_sent' => 'Enviou um aviso de teste',
    ],
];
