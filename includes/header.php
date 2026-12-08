<?php
require_once dirname(__DIR__) . '/config/funcoes.php';

$pageTitle = $pageTitle ?? 'Catálogo de Filmes';
$flash = obter_mensagem();
$caminhoAtual = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$paginaComAnimacoes = in_array(basename($caminhoAtual), [
    'biblioteca-tmdb.php',
    'meus-favoritos.php',
    'filme-detalhes.php',
    'diretor-detalhes.php',
], true);
$navAtiva = static function (string $trecho) use ($caminhoAtual): string {
    return str_contains($caminhoAtual, $trecho) ? 'active' : '';
};
$nomeUsuario = trim((string) ($_SESSION['usuario_nome'] ?? ''));
$nomeExibicao = mb_convert_case(
    preg_replace('/[_.-]+/u', ' ', $nomeUsuario) ?? $nomeUsuario,
    MB_CASE_TITLE,
    'UTF-8'
);
$primeiroNome = explode(' ', $nomeExibicao)[0] ?? $nomeExibicao;
$iniciais = mb_strtoupper(mb_substr($primeiroNome, 0, 2, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#070b14">
    <meta name="description" content="CineCatalog — organize filmes, diretores e descubra histórias do cinema.">
    <title><?= e($pageTitle) ?> | CineCatalog</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php if ($paginaComAnimacoes): ?>
        <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
        <link rel="preconnect" href="https://unpkg.com" crossorigin>
        <link rel="stylesheet" href="https://unpkg.com/lenis@1.3.30/dist/lenis.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(dirname(__DIR__) . '/assets/css/style.css')) ?>">
</head>
<body class="app-shell">
    <header class="topbar">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="CineCatalog — início">
            <span class="brand-mark" aria-hidden="true">▶</span>
            <span>CineCatalog</span>
        </a>

        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation">
            <span class="menu-toggle-icon" aria-hidden="true"></span>
            <span class="sr-only">Abrir menu</span>
        </button>

        <nav id="primary-navigation" aria-label="Navegação principal">
            <a class="<?= e($navAtiva('/biblioteca-tmdb.php')) ?>" href="<?= e(url('biblioteca-tmdb.php')) ?>">Explorar</a>
            <a class="<?= e($navAtiva('/meus-favoritos.php')) ?>" href="<?= e(url('meus-favoritos.php')) ?>">Favoritos</a>
        </nav>

        <div class="user-area">
            <details class="user-menu">
                <summary title="<?= e($nomeExibicao) ?>" aria-label="Menu da conta de <?= e($nomeExibicao) ?>">
                    <span class="user-avatar" aria-hidden="true"><?= e($iniciais) ?></span>
                    <span class="user-first-name"><?= e($primeiroNome) ?></span>
                    <span class="user-chevron" aria-hidden="true"><svg viewBox="0 0 20 20" focusable="false"><path d="m5 7.5 5 5 5-5"/></svg></span>
                </summary>
                <div class="user-menu-popover">
                    <a href="<?= e(url('perfil.php')) ?>">Perfil</a>
                    <a href="<?= e(url('meus-favoritos.php')) ?>">Favoritos</a>
                    <a href="<?= e(url('logout.php')) ?>">Sair</a>
                </div>
            </details>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['tipo']) ?>" role="status"><?= e($flash['texto']) ?></div>
        <?php endif; ?>
