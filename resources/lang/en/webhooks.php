<?php

return [
    'heading' => 'Webhooks',
    'description' => 'We notify an address of yours whenever something happens at :brand. Every request is signed, to prove it comes from us.',
    'add' => 'Add webhook',
    'add_short' => 'Add',
    'blocked_address' => 'Not sent: the address points to a private network or does not exist.',

    'status' => [
        'active' => 'Active',
        'paused' => 'Paused',
    ],

    'last_delivery' => 'last delivery :time',
    'no_delivery' => 'no deliveries yet',
    'and_more' => 'and :count more',
    'all_events' => 'All events',
    'no_response' => 'no response',
    'paused_failures' => 'stopped by itself after :count failures in a row',
    'paused_manual' => 'paused by you',
    'limit_reached' => 'You have reached the limit of :limit webhooks. Delete one to add another.',

    'actions' => [
        'deliveries' => 'Deliveries',
        'resume' => 'Resume',
        'edit' => 'Edit',
        'secret' => 'View the secret',
        'regenerate' => 'Generate another secret',
        'test' => 'Send test',
        'pause' => 'Pause',
        'delete' => 'Delete',
        'more' => 'More actions',
    ],

    'empty' => [
        'heading' => 'No webhooks',
        'description' => 'Notify your system when there is a sale, stock runs low or an invoice falls due.',
    ],

    'footer' => 'A failed delivery is retried up to :retries times in 24 hours. After :pause failures in a row the webhook stops and we e-mail you.',

    'form' => [
        'heading_add' => 'Add webhook',
        'heading_edit' => 'Edit webhook',
        'description' => 'We send a POST with JSON to this address for every event.',
        'submit_add' => 'Add webhook',
        'submit_edit' => 'Save changes',
        'url' => 'Address',
        'url_help' => 'HTTPS only.',
        'url_help_local' => 'HTTPS only (http://localhost only in this development environment).',
        'url_invalid' => 'The address must start with https:// and point to a public server.',
        'description_label' => 'Description',
        'description_placeholder' => 'E.g. Accounting ERP',
        'events' => 'Events',
        'events_all' => 'All',
        'events_pick' => 'Choose',
        'events_none' => 'Choose at least one event.',
        'secret' => 'Signing secret',
        'regenerate' => 'Generate another',
        'active' => 'Active',
        'test' => 'Send test',
    ],

    'test' => [
        'ok' => 'Test delivered: :status',
        'failed' => 'The test failed: :status',
        'no_response' => 'no response from the server',
    ],

    'secret_modal' => [
        'heading' => 'Signing secret',
        'description' => 'Use it on your server to check that every request comes from us. Do not share it.',
        'new_description' => 'Copy it now and update your server: the previous one no longer works.',
        'done' => 'Done',
        'copy' => 'Copy',
    ],

    'regenerate_modal' => [
        'heading' => 'Generate another secret',
        'description' => 'The current secret stops working right away. Update your server, or requests will fail verification.',
        'submit' => 'Generate another',
    ],

    'delete_modal' => [
        'heading' => 'Delete the webhook',
        'description' => 'We stop sending events to :url and delete its deliveries. This cannot be undone.',
        'submit' => 'Delete',
        'done' => 'Webhook deleted',
    ],

    'saved' => 'Webhook saved',
    'resumed' => 'Webhook resumed',
    'paused' => 'Webhook paused',

    'deliveries' => [
        'heading' => 'Deliveries',
        'all' => 'All',
        'failed' => 'Failed',
        'attempts' => ':count attempts',
        'attempt_one' => '1 attempt',
        'request' => 'Request',
        'response' => 'Response',
        'next' => 'Next attempt at :time (:attempt of :total).',
        'failed_final' => 'Failed after :total attempts.',
        'resend' => 'Resend now',
        'resent' => 'Delivery resent',
        'test' => 'Send test',
        'pending' => 'sending',
        'test_tag' => 'test',
        'empty_heading' => 'No deliveries yet',
        'empty_description' => 'The first one appears when there is an event. You can send a test now.',
        'empty_failed' => 'No failed deliveries. Everything is arriving.',
        'seconds' => ':value s',
    ],

    'events' => [
        'heading' => 'Available events',
        'description' => 'Choose the events in each webhook. You only receive what your permissions let you see.',
        'empty' => 'This account has no events to receive yet.',
    ],

    'verify' => [
        'heading' => 'Verify the signature',
        'description' => 'Every request carries the :header header. Compare it with the HMAC SHA-256 of the body, made with the webhook\'s secret.',
        'documentation' => 'Documentation',
        'path' => '/your-address',
    ],

    'aside' => [
        'heading' => 'Last 24 hours',
        'deliveries' => 'Deliveries',
        'success' => 'Successful',
        'failed' => 'Failed',
        'average' => 'Average time',
        'no_data' => 'no data',
        'firewall' => 'Firewall',
        'firewall_text' => 'Requests always come from this address. Allow it, if your server filters incoming traffic.|Requests always come from these addresses. Allow them, if your server filters incoming traffic.',
    ],

    'mail' => [
        'subject' => 'The webhook :host stopped',
        'line' => 'The webhook :url of your :brand account stopped by itself after :count failures in a row.',
        'line_after' => 'Fix your server and resume the webhook on the Webhooks page of your account.',
        'action' => 'Open the webhooks',
    ],

    'activity' => [
        'created' => 'Added the webhook :host',
        'updated' => 'Changed the webhook :host',
        'deleted' => 'Deleted the webhook :host',
        'resumed' => 'Resumed the webhook :host',
        'paused' => 'Paused the webhook :host',
        'paused_failures' => 'The webhook :host stopped by itself after :count failures in a row',
        'secret_viewed' => 'Viewed the secret of the webhook :host',
        'secret_regenerated' => 'Generated another secret for the webhook :host',
        'tested' => 'Sent a test to the webhook :host',
    ],
];
