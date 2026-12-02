<?php

return [
    'title' => 'MCP server',
    'description' => 'Connect an AI assistant to :app. It sees and does only what your role allows, and asks you for permission the first time.',
    'on' => 'On',
    'address' => 'Server address',
    'address_help' => 'HTTP transport. Authorization by OAuth; clients without OAuth use an API key.',
    'no_address' => 'No address set',
    'no_address_help' => 'The application has not set the address of the MCP server yet.',
    'copy' => 'Copy',
    'copied' => 'Copied',
    'documentation' => 'Documentation',

    'connect' => [
        'heading' => 'Connect an assistant',
        'description' => 'The ones that already know the server install with one click. The others get a configuration file.',
        'manual' => 'Set up by hand',
        'add' => 'Add',
        'copy' => 'Copy',
        'heading_for' => 'Add :client',
        'steps' => 'Step by step',
        'config' => 'Configuration',
        'open' => 'Open in :client',
        'oauth_note' => 'The first time, the assistant opens the browser and asks you for permission.',
    ],

    'clients' => [
        'claude' => [
            'name' => 'Claude',
            'hint' => 'Custom connector',
            'steps' => [
                'Open Claude settings and choose Connectors.',
                'Click "Add custom connector".',
                'Name it ":name" and paste the server address.',
                'Click Add and authorize when the browser opens.',
            ],
        ],
        'chatgpt' => [
            'name' => 'ChatGPT',
            'hint' => 'Developer mode',
            'steps' => [
                'In Settings, open Apps and then Advanced settings.',
                'Turn on Developer mode.',
                'Click Create, name it ":name" and paste the server address.',
                'Choose OAuth as the authentication and authorize when the browser opens.',
            ],
        ],
        'cursor' => [
            'name' => 'Cursor',
            'hint' => 'One-click install',
            'steps' => [
                'Click "Open in Cursor" and confirm the install.',
                'If you prefer, add the block below to the ~/.cursor/mcp.json file.',
                'Click Connect in Cursor and authorize when the browser opens.',
            ],
        ],
        'vscode' => [
            'name' => 'VS Code',
            'hint' => 'One-click install',
            'steps' => [
                'Click "Open in VS Code" and confirm the install.',
                'If you prefer, add the block below to the project\'s .vscode/mcp.json file.',
                'Start the server in the list of MCP servers and authorize when the browser opens.',
            ],
        ],
        'codex' => [
            'name' => 'Codex',
            'hint' => 'codex mcp add',
            'steps' => [
                'Run the command below in a terminal.',
                'Authorize when the browser opens.',
            ],
        ],
        'gemini' => [
            'name' => 'Gemini CLI',
            'hint' => 'settings.json',
            'steps' => [
                'Add the block below to the ~/.gemini/settings.json file.',
                'Open Gemini CLI and type /mcp auth :slug to authorize.',
            ],
        ],
    ],

    'manual' => [
        'heading' => 'Connect a client by hand',
        'description' => 'For clients that read a configuration file.',
        'tabs' => [
            'claude_desktop' => 'Claude Desktop',
            'cursor' => 'Cursor',
            'vscode' => 'VS Code',
            'other' => 'Other',
        ],
        'note' => 'The first time, the client opens the browser and asks you for permission. If the client does not know OAuth, add the Authorization: Bearer header with an API key.',
        'other_hint' => 'Use this address in a client that accepts MCP servers over HTTP.',
        'done' => 'Done',
    ],

    'authorized' => [
        'heading' => 'Authorized assistants',
        'description' => 'You can revoke whenever you want: the assistant loses access at once.',
        'oauth' => 'OAuth',
        'on' => 'Authorized on :date',
        'last' => 'last request :time',
        'never' => 'no requests yet',
        'requests' => ':count requests this month',
        'revoke' => 'Revoke',
        'revoke_heading' => 'Revoke access for :name?',
        'revoke_description' => 'The assistant loses access at once. To use it again, you have to authorize it again.',
        'revoked' => 'Access revoked',
        'revoke_failed' => 'Could not revoke the access. Try again.',
        'empty_heading' => 'No assistant connected',
        'empty_description' => 'When you connect Claude, ChatGPT or Cursor to the MCP server, they show up here.',
        'empty_action' => 'See how to connect',
    ],

    'can_do' => [
        'heading' => 'What the assistant can do',
        'read' => 'Read tools',
        'write' => 'Write tools',
        'role' => 'Follows the role',
        'note' => 'If your role loses a permission, the assistant loses it too.',
        'unknown' => 'The application did not say which tools are available. The assistant has only what your role allows.',
    ],

    'recent' => [
        'heading' => 'Latest requests',
        'empty' => 'No requests yet.',
        'see' => 'See in the activity',
    ],

    'activity' => [
        'authorized' => 'Authorized :name on the MCP server',
        'revoked' => 'Revoked the access of :name to the MCP server',
        'request' => 'MCP server request: :tool',
    ],
];
