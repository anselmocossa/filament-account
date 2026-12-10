<?php

return [
    'email_first' => 'Type your e-mail first.',
    'no_account' => 'There is no account with this e-mail that can sign in here.',

    'actions' => [
        'sign_in_with_code' => 'Sign in with a code',
        'confirm_code' => 'Confirm code',
        'use_password' => 'Use the password',
    ],

    'code' => [
        'label' => 'Code',
        'helper' => 'Six digits, valid for :minutes minutes.',
        'resend' => 'Send another code',
        'sent' => 'If this account can sign in, the code went to the e-mail.',
        'wait' => 'Wait :seconds seconds before asking for another code.',
        'none' => 'There is no code to confirm for this e-mail. Ask for another one.',
        'expired' => 'The code expired. Ask for another one.',
        'no_attempts_left' => 'You used up the attempts. Ask for another code.',
        'wrong' => 'The code is not right.',
        'not_sent' => 'The code could not be sent. Try again in a moment.',
    ],

    'mail' => [
        'subject' => 'Code to sign in to :app',
        'greeting' => 'Hello,',
        'intro' => 'Use this code to sign in to the panel:',
        'expires' => 'It expires in :minutes minutes.',
        'ignore' => 'If you did not ask for this code, ignore this e-mail.',
    ],
];
