<?php
// Copie para config/local.php e preencha apenas com credenciais novas.
// Nunca envie config/local.php ao GitHub ou compartilhe esse arquivo.
return [
    // URL pública usada nos callbacks OAuth. Ajuste para a pasta real do Apache.
    'base_url' => 'http://localhost/catalogo-de-filmes-e-diretores/',
    'host' => '127.0.0.1',
    'usuario' => 'root',
    'senha' => '',
    'banco' => 'catalogo_filmes',
    'porta' => 3306,
    // Opcional: caminho do certificado CA para cURL.
    'ca_bundle' => '',
    // TMDB: Read Access Token (Bearer), nunca a chave v3.
    'tmdb_token' => '',
    // Remetente válido para redefinições; configure o transporte de e-mail no PHP (mail()).
    'email_from' => '',
    // OAuth: preencha somente depois de gerar novas credenciais nos provedores.
    'oauth' => [
        'google' => ['client_id' => '', 'client_secret' => ''],
        'github' => ['client_id' => '', 'client_secret' => ''],
    ],
];
