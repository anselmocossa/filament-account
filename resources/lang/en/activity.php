<?php

return [
    'title' => 'Account activity',
    'description' => 'What happened with your account in the last :days days: sign-ins, changes and use of keys. Only you and the administrators see this log.',
    'export' => 'Export CSV',
    'search' => 'Search the activity',
    'all_types' => 'All types',

    'categories' => [
        'access' => 'Access',
        'security' => 'Security',
        'profile' => 'Profile',
        'notifications' => 'Notifications',
        'preferences' => 'Preferences',
        'api_keys' => 'API keys',
        'webhooks' => 'Webhooks',
        'mcp' => 'MCP server',
    ],

    'periods' => [
        'today' => 'Today',
        '7' => 'Last 7 days',
        '30' => 'Last 30 days',
        'all' => 'Whole log',
    ],

    'days' => [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
    ],

    'attempts' => ':count attempts',
    'me' => 'It was me',
    'not_me' => 'It was not me',
    'reviewed_me' => 'It was you',
    'reviewed_not_me' => 'It was not you',

    'not_me_heading' => 'Was it not you?',
    'not_me_description' => 'We will end every session and forget the trusted devices. Then sign in again and change your password.',
    'not_me_submit' => 'End the sessions',
    'not_me_done' => 'We ended the sessions of the account',
    'me_done' => 'Marked as yours',

    'showing' => 'Showing :count of :total · the log keeps :days days',
    'previous' => 'Previous',
    'next' => 'Next',

    'empty_heading' => 'Nothing in this period',
    'empty_description' => 'There is no activity with these filters. Try widening the dates.',
    'clear' => 'Clear filters',

    'last_24h' => [
        'heading' => 'Last 24 hours',
        'sign_ins' => 'Sign-ins',
        'failed' => 'Failed sign-ins',
        'changes' => 'Account changes',
        'api' => 'API requests',
    ],

    'where' => [
        'heading' => 'Where you signed in from (:days days)',
        'others' => 'Other places',
        'unknown' => 'No location',
        'none' => 'No sign-ins in this period yet.',
        'devices' => 'See the devices',
    ],

    'alerts' => [
        'heading' => 'E-mail alerts',
        'text' => 'We always tell you when someone signs in on a new device or gets the password wrong :count times. It cannot be turned off.',
    ],

    'csv' => [
        'when' => 'Date',
        'type' => 'Type',
        'activity' => 'Activity',
        'device' => 'Device',
        'location' => 'Place',
        'ip' => 'IP',
        'suspicious' => 'Suspicious',
        'review' => 'Review',
        'yes' => 'Yes',
        'no' => 'No',
        'me' => 'It was me',
        'not_me' => 'It was not me',
        'file' => 'activity',
    ],
];
