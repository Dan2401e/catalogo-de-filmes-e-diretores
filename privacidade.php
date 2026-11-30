<?php
require_once __DIR__ . '/config/funcoes.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacidade | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card legal-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark" aria-hidden="true">▶</span> CineCatalog</a>
        <p class="eyebrow">INFORMAÇÕES LEGAIS</p>
        <h1>Privacidade</h1>
        <p class="muted">O CineCatalog armazena o nome de usuário, o e-mail fornecido no cadastro e uma versão criptográfica da senha. Nunca armazenamos senhas em texto puro.</p>
        <p class="muted">Dados de autenticação são usados para manter sua conta e proteger o acesso. Tokens de sessão persistente e redefinição de senha são armazenados apenas como hashes e expiram. Informações de filmes podem ser consultadas à API do TMDB.</p>
        <p class="login-help"><a href="<?= e(url('login.php')) ?>">Voltar ao login</a> · <a href="<?= e(url('termos.php')) ?>">Termos de uso</a></p>
    </main>
</body>
</html>
