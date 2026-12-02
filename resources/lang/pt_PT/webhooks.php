<?php

return [
    'heading' => 'Webhooks',
    'description' => 'Avisamos um endereço seu sempre que algo acontece na :brand. Cada pedido vem assinado, para provar que vem de nós.',
    'add' => 'Adicionar webhook',
    'add_short' => 'Adicionar',
    'blocked_address' => 'Não enviado: o endereço aponta para uma rede privada ou não existe.',

    'status' => [
        'active' => 'Activo',
        'paused' => 'Em pausa',
    ],

    'last_delivery' => 'última entrega :time',
    'no_delivery' => 'ainda sem entregas',
    'and_more' => 'e mais :count',
    'all_events' => 'Todos os eventos',
    'no_response' => 'sem resposta',
    'paused_failures' => 'parou sozinho depois de :count falhas seguidas',
    'paused_manual' => 'em pausa por si',
    'limit_reached' => 'Chegou ao limite de :limit webhooks. Apague um para adicionar outro.',

    'actions' => [
        'deliveries' => 'Entregas',
        'resume' => 'Retomar',
        'edit' => 'Editar',
        'secret' => 'Ver o segredo',
        'regenerate' => 'Gerar outro segredo',
        'test' => 'Enviar teste',
        'pause' => 'Pôr em pausa',
        'delete' => 'Apagar',
        'more' => 'Mais acções',
    ],

    'empty' => [
        'heading' => 'Nenhum webhook',
        'description' => 'Avise o seu sistema quando há uma venda, falta stock ou vence uma factura.',
    ],

    'footer' => 'Uma entrega falhada é repetida até :retries vezes em 24 horas. Ao fim de :pause falhas seguidas o webhook pára e avisamos por e-mail.',

    'form' => [
        'heading_add' => 'Adicionar webhook',
        'heading_edit' => 'Editar webhook',
        'description' => 'Enviamos um POST com JSON para este endereço a cada evento.',
        'submit_add' => 'Adicionar webhook',
        'submit_edit' => 'Guardar alterações',
        'url' => 'Endereço',
        'url_help' => 'Só HTTPS.',
        'url_help_local' => 'Só HTTPS (http://localhost só neste ambiente de desenvolvimento).',
        'url_invalid' => 'O endereço tem de começar por https:// e apontar para um servidor público.',
        'description_label' => 'Descrição',
        'description_placeholder' => 'Ex.: ERP da contabilidade',
        'events' => 'Eventos',
        'events_all' => 'Todos',
        'events_pick' => 'Escolher',
        'events_none' => 'Escolha pelo menos um evento.',
        'secret' => 'Segredo de assinatura',
        'regenerate' => 'Gerar outro',
        'active' => 'Activo',
        'test' => 'Enviar teste',
    ],

    'test' => [
        'ok' => 'Teste entregue: :status',
        'failed' => 'O teste falhou: :status',
        'no_response' => 'sem resposta do servidor',
    ],

    'secret_modal' => [
        'heading' => 'Segredo de assinatura',
        'description' => 'Use-o no seu servidor para verificar que cada pedido vem de nós. Não o partilhe.',
        'new_description' => 'Copie-o agora e actualize o seu servidor: o anterior deixou de valer.',
        'done' => 'Concluir',
        'copy' => 'Copiar',
    ],

    'regenerate_modal' => [
        'heading' => 'Gerar outro segredo',
        'description' => 'O segredo actual deixa de valer já. Actualize o seu servidor, ou os pedidos vão falhar na verificação.',
        'submit' => 'Gerar outro',
    ],

    'delete_modal' => [
        'heading' => 'Apagar o webhook',
        'description' => 'Deixamos de enviar eventos para :url e apagamos as entregas. Isto não se desfaz.',
        'submit' => 'Apagar',
        'done' => 'Webhook apagado',
    ],

    'saved' => 'Webhook gravado',
    'resumed' => 'Webhook retomado',
    'paused' => 'Webhook em pausa',

    'deliveries' => [
        'heading' => 'Entregas',
        'all' => 'Todas',
        'failed' => 'Falhadas',
        'attempts' => ':count tentativas',
        'attempt_one' => '1 tentativa',
        'request' => 'Pedido',
        'response' => 'Resposta',
        'next' => 'Próxima tentativa às :time (:attempt de :total).',
        'failed_final' => 'Falhou depois de :total tentativas.',
        'resend' => 'Reenviar agora',
        'resent' => 'Entrega reenviada',
        'test' => 'Enviar teste',
        'pending' => 'a enviar',
        'test_tag' => 'teste',
        'empty_heading' => 'Ainda sem entregas',
        'empty_description' => 'A primeira aparece quando houver um evento. Pode enviar já um teste.',
        'empty_failed' => 'Nenhuma entrega falhada. Está tudo a chegar.',
        'seconds' => ':value s',
    ],

    'events' => [
        'heading' => 'Eventos disponíveis',
        'description' => 'Escolha os eventos em cada webhook. Só recebe o que as suas permissões deixam ver.',
        'empty' => 'Esta conta ainda não tem eventos para receber.',
    ],

    'verify' => [
        'heading' => 'Verificar a assinatura',
        'description' => 'Cada pedido traz o cabeçalho :header. Compare-o com o HMAC SHA-256 do corpo, feito com o segredo do webhook.',
        'documentation' => 'Documentação',
        'path' => '/o-seu-endereco',
    ],

    'aside' => [
        'heading' => 'Últimas 24 horas',
        'deliveries' => 'Entregas',
        'success' => 'Com sucesso',
        'failed' => 'Falhadas',
        'average' => 'Tempo médio',
        'no_data' => 'sem dados',
        'firewall' => 'Firewall',
        'firewall_text' => 'Os pedidos saem sempre deste endereço. Autorize-o, se o seu servidor filtrar entradas.|Os pedidos saem sempre destes endereços. Autorize-os, se o seu servidor filtrar entradas.',
    ],

    'mail' => [
        'subject' => 'O webhook :host parou',
        'line' => 'O webhook :url da sua conta na :brand parou sozinho depois de :count falhas seguidas.',
        'line_after' => 'Corrija o seu servidor e retome o webhook na página Webhooks da sua conta.',
        'action' => 'Abrir os webhooks',
    ],

    'activity' => [
        'created' => 'Adicionou o webhook :host',
        'updated' => 'Alterou o webhook :host',
        'deleted' => 'Apagou o webhook :host',
        'resumed' => 'Retomou o webhook :host',
        'paused' => 'Pôs em pausa o webhook :host',
        'paused_failures' => 'O webhook :host parou sozinho depois de :count falhas seguidas',
        'secret_viewed' => 'Viu o segredo do webhook :host',
        'secret_regenerated' => 'Gerou outro segredo para o webhook :host',
        'tested' => 'Enviou um teste ao webhook :host',
    ],
];
