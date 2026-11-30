<?php
require_once __DIR__ . '/config/funcoes.php';
require_once __DIR__ . '/config/autenticacao.php';
auth_restore_and_redirect_if_logged_in();

$requestData = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$selector = is_string($requestData['selector'] ?? null) ? $requestData['selector'] : '';
$validator = is_string($requestData['token'] ?? null) ? $requestData['token'] : '';
$erroSenha = '';
$erroConfirmacao = '';
$erroToken = '';
$tokenValido = false;

if (preg_match('/\A[a-f0-9]{32}\z/i', $selector) && preg_match('/\A[a-f0-9]{64}\z/i', $validator)) {
    try {
        $statement = auth_pdo()->prepare(
            'SELECT token_hash FROM auth_password_resets
             WHERE selector = ? AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $statement->execute([$selector]);
        $tokenHash = $statement->fetchColumn();
        $tokenValido = is_string($tokenHash) && hash_equals($tokenHash, hash('sha256', $validator));
    } catch (Throwable $e) {
        error_log('[CineCatalog] Falha ao validar token de redefinição: ' . $e->getMessage());
        $erroToken = 'Não foi possível validar o link agora.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $confirmacao = is_string($_POST['confirmar_senha'] ?? null) ? $_POST['confirmar_senha'] : '';
    if (!$tokenValido) {
        $erroToken = 'Este link expirou ou já foi usado. Solicite outro link de redefinição.';
    } elseif (!auth_password_is_strong($senha)) {
        $erroSenha = 'Use 10 a 72 caracteres e combine pelo menos 3 grupos: maiúsculas, minúsculas, números e símbolos.';
    } elseif ($senha !== $confirmacao) {
        $erroConfirmacao = 'As senhas não coincidem.';
    } else {
        try {
            $pdo = auth_pdo();
            $pdo->beginTransaction();
            $statement = $pdo->prepare(
                'SELECT user_id FROM auth_password_resets
                 WHERE selector = ? AND expires_at > UTC_TIMESTAMP() LIMIT 1 FOR UPDATE'
            );
            $statement->execute([$selector]);
            $reset = $statement->fetch();
            if (!$reset || !hash_equals((string) $reset['token_hash'], hash('sha256', $validator))) {
                throw new RuntimeException('Este link expirou ou já foi usado.');
            }
            $pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')
                ->execute([password_hash($senha, PASSWORD_DEFAULT), (int) $reset['user_id']]);
            $pdo->prepare('DELETE FROM auth_password_resets WHERE user_id = ?')->execute([(int) $reset['user_id']]);
            $pdo->prepare('DELETE FROM auth_remember_tokens WHERE user_id = ?')->execute([(int) $reset['user_id']]);
            $pdo->commit();
            mensagem('sucesso', 'Senha redefinida. Entre com sua nova senha.');
            redirecionar('login.php');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            error_log('[CineCatalog] Falha ao redefinir senha: ' . $e->getMessage());
            $erroToken = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível atualizar a senha. Solicite um novo link.';
            $tokenValido = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark" aria-hidden="true">▶</span> CineCatalog</a>
        <p class="eyebrow">SEGURANÇA DA CONTA</p>
        <h1>Redefinir senha</h1>
        <?php if (!$tokenValido): ?>
            <p class="auth-feedback" role="status" aria-live="polite"><?= e($erroToken !== '' ? $erroToken : 'Este link expirou ou é inválido. Solicite outro link de redefinição.') ?></p>
            <p class="login-help"><a href="<?= e(url('esqueci-senha.php')) ?>">Solicitar outro link</a></p>
        <?php else: ?>
            <p class="muted login-subtitle">Escolha uma senha nova para sua conta.</p>
            <form method="post" data-auth-form="register" data-loading-label="Salvando...">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="selector" value="<?= e($selector) ?>">
                <input type="hidden" name="token" value="<?= e($validator) ?>">
                <div class="auth-field">
                    <label for="senha">Nova senha</label>
                    <div class="password-field">
                        <input id="senha" type="password" name="senha" required minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="senha-ajuda senha-erro caps-lock-status">
                        <button class="password-toggle" type="button" aria-label="Mostrar senha" aria-pressed="false" hidden>
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="password-eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle class="password-eye-pupil" cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m3 3 18 18"/></svg>
                        </button>
                    </div>
                    <small id="senha-ajuda">Use 10 a 72 caracteres e combine pelo menos 3 grupos: maiúsculas, minúsculas, números e símbolos.</small>
                    <small class="field-error" id="senha-erro" aria-live="polite"><?= e($erroSenha) ?></small>
                    <small class="caps-lock-status" id="caps-lock-status" aria-live="polite"></small>
                </div>
                <div class="auth-field">
                    <label for="confirmar-senha">Confirmar senha</label>
                    <div class="password-field">
                        <input id="confirmar-senha" type="password" name="confirmar_senha" required minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="confirmar_senha-erro">
                        <button class="password-toggle" type="button" aria-label="Mostrar senha" aria-pressed="false" hidden>
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="password-eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle class="password-eye-pupil" cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m3 3 18 18"/></svg>
                        </button>
                    </div>
                    <small class="field-error" id="confirmar_senha-erro" aria-live="polite"><?= e($erroConfirmacao) ?></small>
                </div>
                <button class="btn btn-primary btn-full auth-submit" type="submit">
                    <span class="auth-submit-label">Salvar nova senha</span><span class="auth-spinner" aria-hidden="true"></span>
                </button>
            </form>
            <script src="<?= e(url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>" defer></script>
        <?php endif; ?>
    </main>
    <footer class="auth-footer">
        <p>Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        <nav aria-label="Informações legais"><a href="<?= e(url('termos.php')) ?>">Termos</a><a href="<?= e(url('privacidade.php')) ?>">Privacidade</a></nav>
    </footer>
    <script src="<?= e(url('assets/js/auth-form.js') . '?v=' . filemtime(__DIR__ . '/assets/js/auth-form.js')) ?>" defer></script>
</body>
</html>
