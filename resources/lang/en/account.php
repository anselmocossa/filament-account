<?php

return [
    'cluster' => 'Account',
    'heading' => 'My account',
    'subheading' => 'Your details, how you sign in and what you receive. Only you see this page.',

    'or' => 'or',

    'groups' => [
        'personal' => 'Personal',
        'developers' => 'Developers',
        'log' => 'Log',
    ],

    'pages' => [
        'profile' => 'Profile',
        'security' => 'Security',
        'notifications' => 'Notifications',
        'preferences' => 'Preferences',
        'api_keys' => 'API keys',
        'webhooks' => 'Webhooks',
        'mcp' => 'MCP server',
        'activity' => 'Activity',
    ],

    'user_menu' => [
        'account' => 'My account',
        'security' => 'Security',
        'score' => ':done of :total',
        'notifications' => 'Notifications',
        'unread' => ':count unread',
    ],

    'device' => [
        'on' => ':browser on :platform',
        'unknown' => 'Unknown device',
        'this' => 'This device',
    ],

    'identity' => [
        'heading' => 'Confirm it is you',
        'description' => 'To change your account security. We will not ask again for :hours hours.',
        'password' => 'Password',
        'wrong' => 'The password is not right.',
        'forgot' => 'Forgot it',
        'submit' => 'Confirm',
        'confirmed_ago' => 'Confirmed :time',
        'code' => 'Authenticator app code',
        'use_app' => 'Use the authenticator app instead',
        'wrong_code' => 'The code is wrong or was already used.',
        'not_confirmed' => 'Not confirmed in this session',
    ],

    'alerts' => [
        'greeting' => 'Hello :name,',
        'new_device' => [
            'subject' => 'New sign-in to :brand',
            'line' => 'Someone signed in to your account on :device (:location).',
        ],
        'failed_logins' => [
            'subject' => ':count failed sign-in attempts on your :brand account',
            'line' => 'There were :count attempts to sign in to your account with the wrong password, the last one on :device (:location).',
        ],
        'if_you' => 'If this was you, there is nothing to do.',
        'not_me' => 'This was not me',
        'always_on' => 'This alert cannot be turned off: it protects your account.',
        'done_title' => 'We closed access to your account',
        'done_sessions' => 'Every session was ended and the trusted devices were forgotten.',
        'done_next' => 'Sign in again and change your password now. If you use an authenticator app, it keeps protecting the account.',
    ],

    'actions' => [
        'save' => 'Save changes',
        'cancel' => 'Cancel',
        'saved' => 'Saved',
        'copy' => 'Copy',
        'copied' => 'Copied',
        'done' => 'Done',
        'close' => 'Close',
        'back' => 'Back',
        'more' => 'More actions',
        'documentation' => 'Documentation',
    ],

    'time' => [
        'now' => 'now',
        'today_at' => 'today, :time',
        'yesterday_at' => 'yesterday, :time',
        'never' => 'never',
    ],
];
