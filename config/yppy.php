<?php

/*
 * Configurações próprias do site da Yppy Productions.
 * Endereços aceitam vários e-mails separados por vírgula. Vazio = só fica no painel.
 */
return [

    // Mensagens do formulário de contato.
    'contact_email' => env('CONTACT_EMAIL'),

    // Avisos para a equipe.
    'notify' => [
        // Obra, capítulo ou alteração enviados para a curadoria.
        'curation' => env('NOTIFY_CURATION_EMAIL'),
        // Comentários denunciados por leitores.
        'reports' => env('NOTIFY_REPORTS_EMAIL'),
        // Pedidos para ser autor.
        'author_applications' => env('NOTIFY_AUTHOR_APPLICATIONS_EMAIL'),
    ],

];
