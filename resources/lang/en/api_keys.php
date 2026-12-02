<?php

return [
    'heading' => 'API keys',
    'description' => 'A key lets a program work on your behalf. Whoever has it can do what its permissions allow: treat it like a password.',
    'create' => 'Create key',
    'create_short' => 'Create',

    'columns' => [
        'name' => 'Name',
        'permissions' => 'Permissions',
        'last_used' => 'Last used',
        'expires' => 'Expires',
        'actions' => 'Actions',
    ],

    'levels' => [
        'none' => 'None',
        'read' => 'Read',
        'write' => 'Read and write',
    ],

    'summary_levels' => [
        'read' => 'Read only',
        'write' => 'Read and write',
    ],

    'read_only' => 'read',
    'all_permissions' => 'All permissions',
    'never_used' => 'Never used',
    'no_expiry' => 'No expiry',
    'expired' => 'Expired',
    'expires_in_days' => 'in :count day|in :count days',
    'renew' => 'Renew',
    'renew_expiring' => 'Renew the expiring one',
    'revoke' => 'Revoke',
    'revoke_all' => 'Revoke all',
    'more' => 'More actions',
    'limit_reached' => 'You have reached the limit of :limit keys. Revoke one to create another.',

    'empty' => [
        'heading' => 'No keys yet',
        'description' => 'Create a key to connect a program to the store: the online shop, Power BI, the ERP.',
    ],

    'footer' => ':count of :limit keys. A key not used for :days days is revoked automatically.',
    'footer_no_revoke' => ':count of :limit keys.',

    'form' => [
        'heading' => 'Create API key',
        'description' => 'Give only the permissions the program needs.',
        'submit' => 'Create key',
        'name' => 'Name',
        'name_help' => 'So that, a year from now, you know which program uses it.',
        'validity' => 'Validity',
        'days_7' => '7 days',
        'days_n' => ':count days',
        'days_30' => '30 days',
        'days_90' => '90 days',
        'year_1' => '1 year',
        'custom' => 'Other date',
        'none' => 'No expiry',
        'date' => 'Expiry date',
        'expires_on' => 'Expires on :date. We warn you :days days before. «No expiry» only if the administrator allows it.',
        'expires_on_strict' => 'Expires on :date. We warn you :days days before.',
        'no_expiry_note' => 'This key never expires. Use it only if you really need to.',
        'permissions' => 'Permissions',
        'permissions_help' => 'They never go beyond those of your role.',
        'permissions_help_role' => 'They never go beyond those of your role (:role).',
        'at_least_one' => 'Choose at least one permission.',
        'above_limit' => 'The permission for :resource goes beyond those of your role.',
        'ips' => 'Only from these IPs',
        'optional' => '(optional)',
        'ips_placeholder' => '102.165.4.20, 41.220.0.0/16',
        'ips_help' => 'Separate with commas. Ranges such as 41.220.0.0/16 are accepted.',
        'ips_invalid' => 'These addresses are not valid: :ips.',
    ],

    'created' => [
        'heading' => 'Key created',
        'description' => 'Copy it now. For your safety, we will not show it again.',
        'warning' => 'Keep it in a password manager or in the program\'s environment variables. Never in the code or in an e-mail.',
        'name' => 'Name',
        'validity' => 'Validity',
        'permissions' => 'Permissions',
        'done' => 'I have copied it',
        'and' => ' and ',
        'with_level' => ':resources (:level)',
    ],

    'renew_modal' => [
        'heading' => 'Renew the key',
        'description' => 'The key :name will expire on :date. It does not change: the program keeps using it.',
        'submit' => 'Renew',
        'done' => 'Key renewed',
    ],

    'revoke_modal' => [
        'heading' => 'Revoke the key',
        'description' => 'The program that uses the key :name stops working right away. This cannot be undone.',
        'submit' => 'Revoke',
        'done' => 'Key revoked',
    ],

    'revoke_all_modal' => [
        'heading' => 'Revoke all keys',
        'description' => 'Every program connected by a key stops working right away. This cannot be undone.',
        'submit' => 'Revoke all',
        'done' => 'Keys revoked',
    ],

    'use' => [
        'heading' => 'Use the API',
        'description' => 'Send the key in the header of every request.',
        'base_url' => 'Base address',
        'copy' => 'Copy',
        'copied' => 'Copied',
        'path' => 'resource',
    ],

    'aside' => [
        'heading' => 'For developers',
        'active' => 'Active keys',
        'expiring' => 'Expiring in 30 days',
        'webhooks' => 'Webhooks',
        'mcp' => 'MCP server',
        'mcp_on' => 'On',
        'mcp_off' => 'Off',
        'practices' => 'Good practice',
        'practice_1' => 'One key per program: if one leaks, revoke only that one.',
        'practice_2' => 'Give only the permissions the program needs.',
        'practice_3' => 'Prefer short validity and renew in time. We warn you :days days before.',
    ],

    'mail' => [
        'subject' => 'The key ":name" expires soon',
        'line' => 'The API key ":name" of your :brand account expires on :date.',
        'line_after' => 'Renew it before then so the program that uses it does not stop.',
        'action' => 'Renew the key',
    ],

    'activity' => [
        'created' => 'Created the API key :name',
        'renewed' => 'Renewed the API key :name',
        'revoked' => 'Revoked the API key :name',
        'revoked_all' => 'Revoked all API keys (:count)',
        'revoked_unused' => 'The API key :name was revoked for lack of use',
    ],
];
