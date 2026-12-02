<?php

return [
    'checkup' => [
        'heading' => 'Verificação de segurança',
        'description' => ':done de :total recomendações cumpridas.',
        'quick' => 'O que falta resolve-se em dois minutos.',
        'badge_tooltip' => 'Recomendações de segurança por cumprir',

        'app' => [
            'todo' => 'Configure uma aplicação de autenticação',
            'todo_description' => 'É o segundo passo mais seguro. Um código por SMS pode ser desviado com uma troca de cartão.',
            'done' => 'Aplicação de autenticação configurada',
            'done_description' => 'É o segundo passo mais seguro e funciona sem rede.',
            'short' => 'a aplicação de autenticação',
            'action' => 'Configurar',
        ],

        'sessions' => [
            'todo' => 'Uma sessão sem uso há :days dias',
            'todo_description' => ':device, em :location. Se já não usa esse aparelho, termine a sessão.',
            'done' => 'Nenhuma sessão esquecida',
            'done_description' => 'Todas as sessões abertas foram usadas nos últimos :days dias.',
            'short' => 'rever uma sessão antiga',
            'action' => 'Rever',
        ],

        'password' => [
            'todo' => 'Mude a palavra-passe',
            'todo_description' => 'A última mudança foi :ago. Uma palavra-passe antiga pode já ter aparecido numa fuga de dados.',
            'done' => 'Palavra-passe em dia',
            'done_description' => 'Alterada :ago.',
            'done_description_unknown' => 'Mude-a se a usar noutro sítio.',
            'short' => 'mudar a palavra-passe',
            'action' => 'Alterar',
        ],

        'recovery_contact' => [
            'todo' => 'Adicione um telefone ou e-mail de recuperação',
            'todo_description' => 'Se perder o acesso, recupera a conta por um deles.',
            'done' => 'Telefone e e-mail de recuperação verificados',
            'done_description' => 'Se perder o acesso, recupera a conta por um deles.',
            'short' => 'um contacto de recuperação',
            'action' => 'Adicionar',
        ],

        'recovery_codes' => [
            'todo' => 'Guarde os códigos de recuperação',
            'todo_description' => 'Restam :left de :total. Servem quando não tem o telemóvel à mão.',
            'todo_description_no_app' => 'Vêm com a aplicação de autenticação. Servem quando não tem o telemóvel à mão.',
            'done' => 'Códigos de recuperação guardados',
            'done_description' => 'Restam :left de :total.',
            'short' => 'os códigos de recuperação',
            'action' => 'Gerar novos',
        ],
    ],

    'ways' => [
        'heading' => 'Formas de entrar',
        'description' => 'O que usa para abrir a conta, além do e-mail.',
    ],

    'password' => [
        'label' => 'Palavra-passe',
        'changed_on' => 'Alterada a :date.',
        'never_changed' => 'Ainda não a mudou nesta conta.',
        'change' => 'Alterar',
        'heading' => 'Alterar a palavra-passe',
        'description' => 'Use uma que não use noutro sítio.',
        'current' => 'Palavra-passe actual',
        'new' => 'Nova palavra-passe',
        'repeat' => 'Repita a nova palavra-passe',
        'end_others' => 'Terminar a sessão nos outros aparelhos',
        'submit' => 'Alterar palavra-passe',
        'changed' => 'Palavra-passe alterada',
        'rule_length' => ':count caracteres (mínimo :min)',
        'rule_mix' => 'Letras e números',
        'rule_leaks' => 'Não aparece em fugas de dados conhecidas',
    ],

    'passkeys' => [
        'label' => 'Chaves de acesso',
        'description' => 'Entre com a impressão digital, o rosto ou o PIN do telemóvel, sem palavra-passe.',
        'count' => '{0} Nenhuma|{1} 1 chave|[2,*] :count chaves',
        'add' => 'Adicionar',
        'manage' => 'Gerir',
        'heading' => 'Chaves de acesso',
    ],

    'two_steps' => [
        'heading' => 'Verificação em dois passos',
        'description' => 'Depois da palavra-passe pedimos um código. Os métodos vão do mais seguro para o menos seguro.',
        'app' => 'Aplicação de autenticação',
        'app_description' => 'Google Authenticator, Microsoft Authenticator ou outra. Funciona sem rede.',
        'email' => 'Código por e-mail',
        'email_description' => 'Para :email. Vale :minutes minutos.',
        'sms' => 'Código por :channels',
        'sms_description' => 'Para :phone. Chega mesmo sem dados móveis, mas é o menos seguro.',
        'sms_no_phone' => 'Precisa de um telefone verificado no perfil. Chega mesmo sem dados móveis, mas é o menos seguro.',
        'recommended' => 'Recomendado',
        'active' => 'Activo',
        'main' => 'Principal',
        'set_up' => 'Configurar',
        'disable' => 'Desactivar',
    ],

    'recovery' => [
        'label' => 'Códigos de recuperação',
        'description' => 'Restam :left de :total. Servem quando não tem o telemóvel à mão.',
        'regenerate' => 'Gerar novos',
    ],

    'devices' => [
        'heading' => 'Aparelhos com sessão iniciada',
        'description' => 'Onde a conta está aberta agora. Termine o que não reconhecer.',
        'empty' => 'Nenhuma sessão aberta',
        'active_now' => 'activo agora',
        'no_second_step' => 'não pede os 2 passos',
        'idle' => 'Sem uso há :days dias',
        'trusted_until' => 'De confiança até :date',
        'end' => 'Terminar',
        'end_heading' => 'Terminar a sessão em :device?',
        'end_description' => 'Quem estiver a usar esse aparelho sai da conta e volta a precisar da palavra-passe.',
        'end_others' => 'Terminar as outras sessões',
        'end_others_description' => 'Sai da conta em :devices. Este aparelho continua com a sessão aberta.',
        'end_others_submit' => 'Terminar as sessões',
        'ended' => '{0} Não havia outras sessões|{1} Terminámos 1 sessão|[2,*] Terminámos :count sessões',
        'footer_idle' => 'Uma sessão fecha sozinha depois de :days dias sem uso.',
        'footer_trusted' => 'Um aparelho de confiança só volta a pedir os 2 passos ao fim de :days dias.',
    ],

    'recent' => [
        'heading' => 'Actividade recente',
        'empty' => 'Ainda sem actividade.',
        'all' => 'Ver toda a actividade',
        'yesterday' => 'ontem',
        'signed_in' => 'Entrou no :browser',
        'failed' => 'Entrada falhada, :location',
    ],

    'identity' => [
        'heading' => 'Confirmação de identidade',
        'description' => 'Antes de mudar o e-mail, a segurança ou as chaves, pedimos a palavra-passe outra vez. A confirmação vale :hours horas.',
        'confirmed' => 'Confirmada',
    ],

    'alerts' => [
        'heading' => 'Avisos por e-mail',
        'description' => 'Avisamos sempre que alguém entrar num aparelho novo ou falhar a palavra-passe :count vezes. Não se desliga.',
    ],

    'sms' => [
        'login_label' => 'Código por SMS ou WhatsApp',
        'code_label' => 'Código de 6 dígitos',
        'sent_to' => 'Enviámos o código para :phone.',
        'resend' => 'Enviar outro código',
        'resent' => 'Enviámos outro código.',
        'throttled' => 'Pediu códigos demais. Espere uns minutos.',
        'invalid' => 'O código não está certo ou já expirou.',
        'message' => ':code é o seu código da :brand. Vale :minutes minutos. Não o partilhe com ninguém.',
        'change_number' => 'Mudar o número',
        'disable_heading' => 'Desactivar o código por SMS?',
        'disable_description' => 'Deixamos de enviar o código para o telefone ao entrar.',
    ],

    'trusted' => [
        'checkbox' => 'Não pedir o código de novo neste aparelho durante :days dias',
    ],

    'activity' => [
        'password_changed' => 'Alterou a palavra-passe',
        'password_reset' => 'Repôs a palavra-passe',
        'device_trusted' => 'Marcou um aparelho como de confiança',
        'app_enabled' => 'Activou a aplicação de autenticação',
        'app_disabled' => 'Desactivou a aplicação de autenticação',
        'email_enabled' => 'Activou o código por e-mail',
        'email_disabled' => 'Desactivou o código por e-mail',
        'sms_enabled' => 'Activou o código por SMS',
        'sms_disabled' => 'Desactivou o código por SMS',
        'recovery_codes_regenerated' => 'Gerou novos códigos de recuperação',
        'trusted_devices_on' => 'Ligou os aparelhos de confiança',
        'trusted_devices_off' => 'Desligou os aparelhos de confiança',
        'session_ended' => 'Terminou a sessão em :device',
        'other_sessions_ended' => 'Terminou as outras sessões',
        'reported_not_me' => 'Assinalou uma entrada que não reconheceu',
        'unknown' => 'Segurança',
    ],
];
