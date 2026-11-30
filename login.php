<?php
require_once __DIR__ . '/config/funcoes.php';
require_once __DIR__ . '/config/autenticacao.php';
require_once __DIR__ . '/config/oauth.php';

auth_restore_and_redirect_if_logged_in();

$identificador = '';
$erroLogin = '';
$erroIdentificador = '';
$erroSenha = '';
$provedoresOAuth = ['google' => 'Google', 'github' => 'GitHub'];
$provedoresDisponiveis = array_filter(
    $provedoresOAuth,
    static fn (string $nome, string $provedor): bool => oauth_provider_ready($provedor),
    ARRAY_FILTER_USE_BOTH
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $identificador = is_string($_POST['identificador'] ?? null) ? trim($_POST['identificador']) : '';
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $lembrar = ($_POST['lembrar'] ?? '') === '1';

    if ($identificador === '') $erroIdentificador = 'Informe seu e-mail ou usuário.';
    if ($senha === '') $erroSenha = 'Informe sua senha.';

    if ($erroIdentificador === '' && $erroSenha === '') {
        try {
            $pdo = auth_pdo();
            $loginKey = auth_login_key($identificador);
            if (auth_login_is_locked($pdo, $loginKey)) {
                $erroLogin = 'Usuário ou senha inválidos.';
            } else {
                $statement = $pdo->prepare(
                    'SELECT id, usuario, senha FROM usuarios
                     WHERE usuario = :usuario OR email = :email LIMIT 1'
                );
                $statement->execute([
                    'usuario' => $identificador,
                    'email' => mb_strtolower($identificador),
                ]);
                $user = $statement->fetch();
                $hashDummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
                $passwordMatches = password_verify($senha, $user['senha'] ?? $hashDummy);

                if ($user && $passwordMatches) {
                    auth_clear_login_failures($pdo, $loginKey);
                    auth_login_user($user, $lembrar, $pdo);
                    redirecionar('index.php');
                }

                auth_record_login_failure($pdo, $loginKey);
                $erroLogin = 'Usuário ou senha inválidos.';
            }
        } catch (Throwable $e) {
            error_log('[CineCatalog] Falha no login: ' . $e->getMessage());
            $erroLogin = 'Não foi possível entrar agora. Tente novamente em instantes.';
        }
    }

    if ($erroLogin !== '') $erroIdentificador = $erroLogin;
}

$flash = obter_mensagem();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#070b14">
    <title>Entrar | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <div class="login-poster-wall" data-poster-url="<?= e(url('login-posters.php')) ?>" aria-hidden="true"></div>
    <main class="login-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>">
            <span class="brand-mark" aria-hidden="true">▶</span> CineCatalog
        </a>

        <p class="eyebrow">SUA BIBLIOTECA DE CINEMA</p>
        <h1>Bem-vindo de volta</h1>
        <p class="muted login-subtitle">Entre para explorar filmes e diretores.</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['tipo']) ?>" role="status" aria-live="polite"><?= e($flash['texto']) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="on" data-auth-form="login" data-loading-label="Entrando..." class="<?= $erroLogin !== '' ? 'has-login-error' : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="auth-field">
                <label for="identificador">E-mail ou usuário</label>
                <input
                    id="identificador"
                    type="text"
                    name="identificador"
                    required
                    maxlength="254"
                    autocomplete="username"
                    value="<?= e($identificador) ?>"
                    placeholder="seu@email.com"
                    aria-describedby="identificador-erro"
                    <?= $erroIdentificador !== '' ? 'aria-invalid="true"' : '' ?>
                >
                <small class="field-error" id="identificador-erro" aria-live="polite"><?php if ($erroIdentificador !== ''): ?><span aria-hidden="true">!</span> <?= e($erroIdentificador) ?><?php endif; ?></small>
            </div>

            <div class="auth-field">
                <label for="senha">Senha</label>
                <div class="password-field">
                    <input
                        id="senha"
                        type="password"
                        name="senha"
                        required
                        maxlength="72"
                        autocomplete="current-password"
                        placeholder="Sua senha"
                        aria-describedby="senha-erro caps-lock-status"
                        <?= $erroSenha !== '' ? 'aria-invalid="true"' : '' ?>
                    >
                    <button class="password-toggle" type="button" aria-label="Mostrar senha" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path class="password-eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                            <circle class="password-eye-pupil" cx="12" cy="12" r="3"/>
                            <path class="password-eye-slash" d="m3 3 18 18"/>
                        </svg>
                    </button>
                </div>
                <small class="field-error" id="senha-erro" aria-live="polite"><?php if ($erroSenha !== ''): ?><span aria-hidden="true">!</span> <?= e($erroSenha) ?><?php endif; ?></small>
                <small class="caps-lock-status" id="caps-lock-status" aria-live="polite"></small>
            </div>

            <div class="login-options">
                <label class="remember-option" for="lembrar">
                    <input id="lembrar" type="checkbox" name="lembrar" value="1">
                    <span class="remember-box" aria-hidden="true"></span>
                    <span>Lembrar de mim</span>
                </label>
                <a class="text-link" href="<?= e(url('esqueci-senha.php')) ?>">Esqueci minha senha</a>
            </div>

            <button class="btn btn-primary btn-full auth-submit" type="submit">
                <span class="auth-submit-label">Entrar</span>
                <span class="auth-spinner" aria-hidden="true"></span>
            </button>
        </form>

        <?php if ($provedoresDisponiveis): ?>
            <div class="oauth-divider"><span>ou entre com</span></div>
            <div class="oauth-buttons">
                <?php foreach ($provedoresDisponiveis as $provedor => $nome): ?>
                    <a class="oauth-button" href="<?= e(url('oauth-start.php?provider=' . $provedor)) ?>">
                        <?php if ($provedor === 'google'): ?>
                            <svg class="oauth-logo" viewBox="0 0 48 48" aria-hidden="true">
                                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)"/>
                                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.74 7.18l7.65 5.93c4.46-4.12 7.13-10.2 7.13-17.58Z"/>
                                <path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a23.9 23.9 0 0 0 0 21.56l7.98-6.19Z" transform="translate(0 4)"/>
                                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.8l-7.65-5.93c-2.13 1.43-4.85 2.28-8.25 2.28-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z" transform="translate(0 -4)"/>
                            </svg>
                        <?php else: ?>
                            <svg class="oauth-logo oauth-logo-github" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="currentColor" d="M12 .8a11.2 11.2 0 0 0-3.54 21.83c.56.1.76-.24.76-.54v-2.1c-3.1.68-3.76-1.32-3.76-1.32-.5-1.3-1.24-1.65-1.24-1.65-1.02-.7.08-.69.08-.69 1.13.08 1.73 1.16 1.73 1.16 1 .1.75 2.23 3.78 1.57.1-.73.39-1.23.7-1.52-2.48-.28-5.09-1.24-5.09-5.53 0-1.22.44-2.21 1.16-2.99-.12-.28-.5-1.42.11-2.96 0 0 .95-.3 3.08 1.14a10.7 10.7 0 0 1 5.6 0c2.13-1.44 3.08-1.14 3.08-1.14.61 1.54.23 2.68.11 2.96.72.78 1.16 1.77 1.16 2.99 0 4.3-2.62 5.24-5.11 5.52.4.35.75 1.03.75 2.08v3.08c0 .3.2.65.77.54A11.2 11.2 0 0 0 12 .8Z"/>
                            </svg>
                        <?php endif; ?>
                        Continuar com <?= e($nome) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="login-help">Não tem conta? <a href="<?= e(url('cadastro.php')) ?>">Cadastre-se</a>.</p>
    </main>
    <footer class="auth-footer">
        <div class="tmdb-attribution">
            <a class="tmdb-logo" href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer" aria-label="TMDB, site oficial"><img src="https://upload.wikimedia.org/wikipedia/commons/8/89/Tmdb.new.logo.svg" alt="TMDB"></a>
            <p>Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        </div>
        <nav aria-label="Informações legais">
            <a href="<?= e(url('termos.php')) ?>">Termos</a>
            <a href="<?= e(url('privacidade.php')) ?>">Privacidade</a>
        </nav>
    </footer>
    <script src="<?= e(url('assets/js/login-posters.js') . '?v=' . filemtime(__DIR__ . '/assets/js/login-posters.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/auth-form.js') . '?v=' . filemtime(__DIR__ . '/assets/js/auth-form.js')) ?>" defer></script>
</body>
</html>
