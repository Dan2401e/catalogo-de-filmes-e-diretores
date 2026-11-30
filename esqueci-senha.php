<?php
require_once __DIR__ . '/config/funcoes.php';
require_once __DIR__ . '/config/autenticacao.php';
auth_restore_and_redirect_if_logged_in();

$mensagemPagina = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';

    try {
        $pdo = auth_pdo();
        $requestKey = auth_login_key('password-reset');
        if (!auth_login_is_locked($pdo, $requestKey)) {
            auth_record_login_failure($pdo, $requestKey);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $statement = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
                $statement->execute([$email]);
                $userId = $statement->fetchColumn();
                if ($userId !== false) {
                    $selector = bin2hex(random_bytes(16));
                    $validator = bin2hex(random_bytes(32));
                    $expires = gmdate('Y-m-d H:i:s', time() + 1800);
                    $pdo->beginTransaction();
                    $pdo->prepare('DELETE FROM auth_password_resets WHERE user_id = ?')->execute([(int) $userId]);
                    $pdo->prepare(
                        'INSERT INTO auth_password_resets (selector, token_hash, user_id, expires_at)
                         VALUES (?, ?, ?, ?)'
                    )->execute([$selector, hash('sha256', $validator), (int) $userId, $expires]);
                    $pdo->commit();

                    try {
                        $resetUrl = auth_public_base_url() . 'redefinir-senha.php?'
                            . http_build_query(['selector' => $selector, 'token' => $validator]);
                        if (!auth_send_password_reset_email($email, $resetUrl)) {
                            $pdo->prepare('DELETE FROM auth_password_resets WHERE selector = ?')->execute([$selector]);
                            error_log('[CineCatalog] PHP mail() recusou o envio de uma redefinição de senha.');
                        }
                    } catch (Throwable $e) {
                        $pdo->prepare('DELETE FROM auth_password_resets WHERE selector = ?')->execute([$selector]);
                        error_log('[CineCatalog] E-mail de redefinição não enviado: ' . $e->getMessage());
                    }
                }
            }
        }
        $mensagemPagina = 'Se houver uma conta com esse e-mail, enviaremos instruções para redefinir a senha.';
    } catch (Throwable $e) {
        error_log('[CineCatalog] Falha no pedido de redefinição: ' . $e->getMessage());
        $mensagemPagina = 'Não foi possível processar o pedido agora. Tente novamente em instantes.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar senha | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark" aria-hidden="true">▶</span> CineCatalog</a>
        <p class="eyebrow">RECUPERAÇÃO DE ACESSO</p>
        <h1>Esqueceu sua senha?</h1>
        <p class="muted login-subtitle">Informe o e-mail cadastrado para receber um link seguro de redefinição.</p>
        <?php if ($mensagemPagina !== ''): ?>
            <p class="auth-feedback" role="status" aria-live="polite"><?= e($mensagemPagina) ?></p>
        <?php endif; ?>
        <form method="post" data-auth-form="reset-request" data-loading-label="Enviando...">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="auth-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" required maxlength="254" autocomplete="email" aria-describedby="email-erro">
                <small class="field-error" id="email-erro" aria-live="polite"></small>
            </div>
            <button class="btn btn-primary btn-full auth-submit" type="submit">
                <span class="auth-submit-label">Enviar link</span><span class="auth-spinner" aria-hidden="true"></span>
            </button>
        </form>
        <p class="login-help"><a href="<?= e(url('login.php')) ?>">Voltar para entrar</a></p>
    </main>
    <footer class="auth-footer">
        <p>Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        <nav aria-label="Informações legais"><a href="<?= e(url('termos.php')) ?>">Termos</a><a href="<?= e(url('privacidade.php')) ?>">Privacidade</a></nav>
    </footer>
    <script src="<?= e(url('assets/js/auth-form.js') . '?v=' . filemtime(__DIR__ . '/assets/js/auth-form.js')) ?>" defer></script>
</body>
</html>
