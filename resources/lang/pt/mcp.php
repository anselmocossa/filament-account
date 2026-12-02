<?php

return [
    'title' => 'Servidor MCP',
    'description' => 'Ligue um assistente de IA à :app. Ele vê e faz só o que a sua função deixa, e pede-lhe autorização na primeira vez.',
    'on' => 'Ligado',
    'address' => 'Endereço do servidor',
    'address_help' => 'Transporte HTTP. Autorização por OAuth; os clientes sem OAuth usam uma chave de API.',
    'no_address' => 'Sem endereço configurado',
    'no_address_help' => 'A aplicação ainda não indicou o endereço do servidor MCP.',
    'copy' => 'Copiar',
    'copied' => 'Copiado',
    'documentation' => 'Documentação',

    'connect' => [
        'heading' => 'Ligar um assistente',
        'description' => 'Os que já conhecem o servidor instalam-se com um clique. Os outros recebem um ficheiro de configuração.',
        'manual' => 'Configurar à mão',
        'add' => 'Adicionar',
        'copy' => 'Copiar',
        'heading_for' => 'Adicionar o :client',
        'steps' => 'Passo a passo',
        'config' => 'Configuração',
        'open' => 'Abrir no :client',
        'oauth_note' => 'Na primeira ligação o assistente abre o navegador e pede-lhe autorização.',
    ],

    'clients' => [
        'claude' => [
            'name' => 'Claude',
            'hint' => 'Conector personalizado',
            'steps' => [
                'Abra as Definições do Claude e escolha Conectores.',
                'Carregue em «Adicionar conector personalizado».',
                'Dê-lhe o nome «:name» e cole o endereço do servidor.',
                'Carregue em Adicionar e autorize quando o navegador abrir.',
            ],
        ],
        'chatgpt' => [
            'name' => 'ChatGPT',
            'hint' => 'Modo de programador',
            'steps' => [
                'Nas Definições, abra Aplicações e depois Definições avançadas.',
                'Active o Modo de programador.',
                'Carregue em Criar, dê-lhe o nome «:name» e cole o endereço do servidor.',
                'Escolha OAuth como autenticação e autorize quando o navegador abrir.',
            ],
        ],
        'cursor' => [
            'name' => 'Cursor',
            'hint' => 'Instalar com um clique',
            'steps' => [
                'Carregue em «Abrir no Cursor» e confirme a instalação.',
                'Se preferir, junte o bloco abaixo ao ficheiro ~/.cursor/mcp.json.',
                'Carregue em Connect no Cursor e autorize quando o navegador abrir.',
            ],
        ],
        'vscode' => [
            'name' => 'VS Code',
            'hint' => 'Instalar com um clique',
            'steps' => [
                'Carregue em «Abrir no VS Code» e confirme a instalação.',
                'Se preferir, junte o bloco abaixo ao ficheiro .vscode/mcp.json do projecto.',
                'Inicie o servidor na lista de servidores MCP e autorize quando o navegador abrir.',
            ],
        ],
        'codex' => [
            'name' => 'Codex',
            'hint' => 'codex mcp add',
            'steps' => [
                'Corra o comando abaixo num terminal.',
                'Autorize quando o navegador abrir.',
            ],
        ],
        'gemini' => [
            'name' => 'Gemini CLI',
            'hint' => 'settings.json',
            'steps' => [
                'Junte o bloco abaixo ao ficheiro ~/.gemini/settings.json.',
                'Abra o Gemini CLI e escreva /mcp auth :slug para autorizar.',
            ],
        ],
    ],

    'manual' => [
        'heading' => 'Ligar um cliente à mão',
        'description' => 'Para clientes que lêem um ficheiro de configuração.',
        'tabs' => [
            'claude_desktop' => 'Claude Desktop',
            'cursor' => 'Cursor',
            'vscode' => 'VS Code',
            'other' => 'Outro',
        ],
        'note' => 'Na primeira ligação o cliente abre o navegador e pede-lhe autorização. Se o cliente não souber OAuth, acrescente o cabeçalho Authorization: Bearer com uma chave de API.',
        'other_hint' => 'Use este endereço num cliente que aceite servidores MCP por HTTP.',
        'done' => 'Concluir',
    ],

    'authorized' => [
        'heading' => 'Assistentes autorizados',
        'description' => 'Pode revogar quando quiser: o assistente perde o acesso no mesmo instante.',
        'oauth' => 'OAuth',
        'on' => 'Autorizado a :date',
        'last' => 'último pedido :time',
        'never' => 'ainda sem pedidos',
        'requests' => ':count pedidos este mês',
        'revoke' => 'Revogar',
        'revoke_heading' => 'Revogar o acesso do :name?',
        'revoke_description' => 'O assistente perde o acesso no mesmo instante. Para voltar a usá-lo, tem de o autorizar de novo.',
        'revoked' => 'Acesso revogado',
        'revoke_failed' => 'Não foi possível revogar o acesso. Tente outra vez.',
        'empty_heading' => 'Nenhum assistente ligado',
        'empty_description' => 'Quando ligar o Claude, o ChatGPT ou o Cursor ao servidor MCP, aparecem aqui.',
        'empty_action' => 'Ver como ligar',
    ],

    'can_do' => [
        'heading' => 'O que o assistente pode fazer',
        'read' => 'Ferramentas de leitura',
        'write' => 'Ferramentas de escrita',
        'role' => 'Segue a função',
        'note' => 'Se a sua função perder uma permissão, o assistente perde-a também.',
        'unknown' => 'A aplicação não indicou as ferramentas disponíveis. O assistente tem só o que a sua função deixa.',
    ],

    'recent' => [
        'heading' => 'Últimos pedidos',
        'empty' => 'Ainda sem pedidos.',
        'see' => 'Ver na actividade',
    ],

    'activity' => [
        'authorized' => 'Autorizou o :name no servidor MCP',
        'revoked' => 'Revogou o acesso do :name ao servidor MCP',
        'request' => 'Pedido ao servidor MCP: :tool',
    ],
];
