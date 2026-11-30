<?php
require_once __DIR__ . '/config/funcoes.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Termos de uso | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card legal-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark" aria-hidden="true">▶</span> CineCatalog</a>
        <p class="eyebrow">INFORMAÇÕES LEGAIS</p>
        <h1>Termos de uso</h1>
        <p class="muted">O CineCatalog é um projeto acadêmico para explorar informações de filmes e diretores. Use a plataforma de forma lícita e não envie conteúdo que você não tenha autorização para armazenar.</p>
        <p class="muted">As informações cinematográficas são obtidas por meio da API do TMDB. Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        <p class="login-help"><a href="<?= e(url('login.php')) ?>">Voltar ao login</a> · <a href="<?= e(url('privacidade.php')) ?>">Privacidade</a></p>
    </main>
</body>
</html>
