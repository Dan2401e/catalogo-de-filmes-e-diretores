<?php
require_once __DIR__ . '/config/funcoes.php';
require_once __DIR__ . '/config/autenticacao.php';
auth_restore_and_redirect_if_logged_in();

$usuario = '';
$email = '';
$errors = ['usuario' => '', 'email' => '', 'senha' => '', 'confirmar_senha' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $usuario = is_string($_POST['usuario'] ?? null) ? trim($_POST['usuario']) : '';
    $email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $confirmacao = is_string($_POST['confirmar_senha'] ?? null) ? $_POST['confirmar_senha'] : '';

    if (!preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/', $usuario)) {
        $errors['usuario'] = 'Use de 3 a 60 letras, números, ponto, hífen ou sublinhado.';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Informe um endereço de e-mail válido.';
    }
    if (!auth_password_is_strong($senha)) {
        $errors['senha'] = 'Use 10 a 72 caracteres e combine pelo menos 3 destes grupos: maiúsculas, minúsculas, números e símbolos.';
    }
    if ($senha !== $confirmacao) {
        $errors['confirmar_senha'] = 'As senhas não coincidem.';
    }

    if (!array_filter($errors)) {
        try {
            $pdo = auth_pdo();
            $statement = $pdo->prepare(
                'SELECT usuario, email FROM usuarios
                 WHERE usuario = :usuario OR email = :email LIMIT 1'
            );
            $statement->execute(['usuario' => $usuario, 'email' => $email]);
            $existing = $statement->fetch();
            if ($existing) {
                if (strcasecmp((string) $existing['usuario'], $usuario) === 0) {
                    $errors['usuario'] = 'Esse nome de usuário já está em uso.';
                } else {
                    $errors['email'] = 'Esse e-mail já está cadastrado.';
                }
            } else {
                $passwordHash = password_hash($senha, PASSWORD_DEFAULT);
                $statement = $pdo->prepare(
                    'INSERT INTO usuarios (usuario, email, senha) VALUES (?, ?, ?)'
                );
                $statement->execute([$usuario, $email, $passwordHash]);
                auth_login_user(['id' => (int) $pdo->lastInsertId(), 'usuario' => $usuario], false, $pdo);
                redirecionar('index.php');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['email'] = 'Esse usuário ou e-mail já está cadastrado.';
            } else {
                error_log('[CineCatalog] Falha no cadastro: ' . $e->getMessage());
                $errors['usuario'] = 'Não foi possível concluir o cadastro. Tente novamente.';
            }
        } catch (Throwable $e) {
            error_log('[CineCatalog] Falha no cadastro: ' . $e->getMessage());
            $errors['usuario'] = 'Não foi possível concluir o cadastro. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#070b14">
    <title>Criar conta | CineCatalog</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/assets/css/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand login-brand" href="<?= e(url('login.php')) ?>">
            <span class="brand-mark" aria-hidden="true">▶</span> CineCatalog
        </a>
        <p class="eyebrow">JUNTE-SE AO CATÁLOGO</p>
        <h1>Criar conta</h1>
        <p class="muted login-subtitle">Crie sua conta para explorar o catálogo.</p>

        <form method="post" autocomplete="on" data-auth-form="register" data-loading-label="Criando conta...">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="auth-field">
                <label for="usuario">Usuário</label>
                <input id="usuario" type="text" name="usuario" required minlength="3" maxlength="60"
                    pattern="[A-Za-z0-9_.-]{3,60}" autocomplete="username" value="<?= e($usuario) ?>"
                    aria-describedby="usuario-erro" <?= $errors['usuario'] !== '' ? 'aria-invalid="true"' : '' ?>>
                <small class="field-error" id="usuario-erro" aria-live="polite"><?= e($errors['usuario']) ?></small>
            </div>

            <div class="auth-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" required maxlength="254"
                    autocomplete="email" value="<?= e($email) ?>" aria-describedby="email-erro"
                    <?= $errors['email'] !== '' ? 'aria-invalid="true"' : '' ?>>
                <small class="field-error" id="email-erro" aria-live="polite"><?= e($errors['email']) ?></small>
            </div>

            <div class="auth-field">
                <label for="senha">Senha</label>
                <div class="password-field">
                    <input id="senha" type="password" name="senha" required minlength="10" maxlength="72"
                        autocomplete="new-password" aria-describedby="senha-ajuda senha-erro caps-lock-status"
                        <?= $errors['senha'] !== '' ? 'aria-invalid="true"' : '' ?>>
                    <button class="password-toggle" type="button" aria-label="Mostrar senha" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path class="password-eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                            <circle class="password-eye-pupil" cx="12" cy="12" r="3"/>
                            <path class="password-eye-slash" d="m3 3 18 18"/>
                        </svg>
                    </button>
                </div>
                <small id="senha-ajuda">10 a 72 caracteres; combine 3 grupos: maiúsculas, minúsculas, números e símbolos.</small>
                <small class="field-error" id="senha-erro" aria-live="polite"><?= e($errors['senha']) ?></small>
                <small class="caps-lock-status" id="caps-lock-status" aria-live="polite"></small>
            </div>

            <div class="auth-field">
                <label for="confirmar-senha">Confirmar senha</label>
                <div class="password-field">
                    <input id="confirmar-senha" type="password" name="confirmar_senha" required minlength="10"
                        maxlength="72" autocomplete="new-password" aria-describedby="confirmar_senha-erro"
                        <?= $errors['confirmar_senha'] !== '' ? 'aria-invalid="true"' : '' ?>>
                    <button class="password-toggle" type="button" aria-label="Mostrar senha" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path class="password-eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                            <circle class="password-eye-pupil" cx="12" cy="12" r="3"/>
                            <path class="password-eye-slash" d="m3 3 18 18"/>
                        </svg>
                    </button>
                </div>
                <small class="field-error" id="confirmar_senha-erro" aria-live="polite"><?= e($errors['confirmar_senha']) ?></small>
            </div>

            <button class="btn btn-primary btn-full auth-submit" type="submit">
                <span class="auth-submit-label">Criar conta</span>
                <span class="auth-spinner" aria-hidden="true"></span>
            </button>
        </form>

        <p class="login-help">Já tem uma conta? <a href="<?= e(url('login.php')) ?>">Entrar</a>.</p>
    </main>
    <footer class="auth-footer">
        <p>Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        <nav aria-label="Informações legais">
            <a href="<?= e(url('termos.php')) ?>">Termos</a>
            <a href="<?= e(url('privacidade.php')) ?>">Privacidade</a>
        </nav>
    </footer>
    <script src="<?= e(url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/auth-form.js') . '?v=' . filemtime(__DIR__ . '/assets/js/auth-form.js')) ?>" defer></script>
</body>
</html>
