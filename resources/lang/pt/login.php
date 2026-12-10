<?php

return [
    'email_first' => 'Escreva primeiro o e-mail.',
    'no_account' => 'Não há uma conta com este e-mail que possa entrar aqui.',

    'actions' => [
        'sign_in_with_code' => 'Entrar com código',
        'confirm_code' => 'Confirmar código',
        'use_password' => 'Usar a palavra-passe',
    ],

    'code' => [
        'label' => 'Código',
        'helper' => 'Seis dígitos, válidos por :minutes minutos.',
        'resend' => 'Enviar outro código',
        'sent' => 'Se esta conta puder entrar, o código foi para o e-mail.',
        'wait' => 'Aguarde :seconds segundos antes de pedir outro código.',
        'none' => 'Não há um código por confirmar para este e-mail. Peça outro.',
        'expired' => 'O código expirou. Peça outro.',
        'no_attempts_left' => 'Esgotou as tentativas. Peça outro código.',
        'wrong' => 'O código não está certo.',
        'not_sent' => 'Não foi possível enviar o código. Tente outra vez daqui a pouco.',
    ],

    'mail' => [
        'subject' => 'Código para entrar na :app',
        'greeting' => 'Olá,',
        'intro' => 'Use este código para entrar no painel:',
        'expires' => 'Expira em :minutes minutos.',
        'ignore' => 'Se não pediu este código, ignore este e-mail.',
    ],
];
