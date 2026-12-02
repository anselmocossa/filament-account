<?php

return [
    'channels' => [
        'heading' => 'Channels',
        'description' => 'Where you want to be told. A channel that is off receives nothing, except security alerts.',
        'database' => 'In the app',
        'database_hint' => 'In the bell at the top and in the notification history.',
        'mail' => 'E-mail',
        'sms' => 'SMS',
        'sms_cost' => 'each message costs the company money',
        'whatsapp' => 'WhatsApp',
        'no_phone' => 'Add and verify a phone in Profile to turn this channel on.',
        'no_email' => 'There is no e-mail address on the account.',
    ],

    'events' => [
        'heading' => 'Tell me when',
        'description' => 'The channel of each alert. Saved as you click.',
        'reset' => 'Reset to defaults',
        'notice' => 'Alert',
        'off' => 'off',
        'na' => 'n/a',
        'general' => 'General',
        'security_group' => 'Security · always on',
        'locked' => 'This alert cannot be turned off.',
        'empty_heading' => 'There are no alerts to choose yet',
        'empty_description' => 'When the application has alerts you can configure, they appear here. Security alerts are always on.',
        'security' => [
            'new_device' => [
                'label' => 'A sign-in on a new device',
                'description' => 'With "This was not me" to block the session.',
            ],
            'credentials_changed' => [
                'label' => 'The password or two-step sign-in changes',
                'description' => null,
            ],
        ],
    ],

    'digest' => [
        'heading' => 'E-mail digest',
        'description' => 'One e-mail with what changed, instead of an alert for each thing.',
        'frequency' => 'Frequency',
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'never' => 'Never',
        'day' => 'Day',
        'time' => 'Time',
        'days' => [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
        ],
        'mail_off' => 'The e-mail channel is off: the digest is not sent.',
        'subject' => 'What changed on :brand',
        'greeting' => 'Hello, :name',
        'intro' => 'You have :count unread since the last digest.',
        'more' => 'And :count more.',
        'open' => 'Open notifications',
        'outro' => 'You get this digest because you turned it on in Notifications, in your account.',
    ],

    'quiet' => [
        'heading' => 'Do not disturb',
        'description' => 'During these hours alerts stay in the app only. Security alerts always get through.',
        'from' => 'From',
        'to' => 'To',
        'weekends' => 'And the whole weekend',
    ],

    'inbox' => [
        'heading' => 'Inbox',
        'unread' => 'Unread',
        'week' => 'Received this week',
        'silenced' => 'Silenced by "Do not disturb"',
        'open' => 'Open the history',
    ],

    'test' => [
        'heading' => 'Try it',
        'description' => 'Sends a test alert to every channel that is on, to see how it arrives.',
        'button' => 'Send a test alert',
        'title' => 'Test alert',
        'body' => 'If you are reading this, this channel works.',
        'sent' => 'Test alert sent',
        'sent_to' => 'Sent to: :channels.',
        'none' => 'No channel is on',
        'none_body' => 'Turn on at least one channel to receive the test alert.',
    ],

    'saved' => 'Notifications saved',

    'activity' => [
        'updated' => 'Changed the notifications',
        'test_sent' => 'Sent a test alert',
    ],
];
