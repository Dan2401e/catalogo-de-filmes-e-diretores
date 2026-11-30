<?php
require_once __DIR__ . '/pdo.php';

const AUTH_REMEMBER_COOKIE = 'cinecatalog_remember';
const AUTH_REMEMBER_SECONDS = 2592000;
const AUTH_LOGIN_MAX_ATTEMPTS = 5;
const AUTH_LOGIN_LOCK_SECONDS = 900;

function auth_set_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => BASE_URL,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function auth_forget_remember_cookie(?PDO $pdo = null): void
{
    $cookie = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
    if (is_string($cookie) && preg_match('/\A[a-f0-9]{32}\.[a-f0-9]{64}\z/i', $cookie)) {
        $pdo ??= auth_pdo();
        $statement = $pdo->prepare('DELETE FROM auth_remember_tokens WHERE selector = ?');
        $statement->execute([substr($cookie, 0, 32)]);
    }

    auth_set_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
    unset($_COOKIE[AUTH_REMEMBER_COOKIE]);
}

function auth_issue_remember_token(PDO $pdo, int $userId): void
{
    auth_forget_remember_cookie($pdo);

    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + AUTH_REMEMBER_SECONDS;
    $statement = $pdo->prepare(
        'INSERT INTO auth_remember_tokens (selector, validator_hash, user_id, expires_at)
         VALUES (?, ?, ?, ?)'
    );
    $statement->execute([
        $selector,
        hash('sha256', $validator),
        $userId,
        gmdate('Y-m-d H:i:s', $expires),
    ]);
    auth_set_cookie(AUTH_REMEMBER_COOKIE, $selector . '.' . $validator, $expires);
}

function auth_login_user(array $user, bool $remember = false, ?PDO $pdo = null): void
{
    $pdo ??= auth_pdo();
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $user['id'];
    $_SESSION['usuario_nome'] = (string) $user['usuario'];

    if ($remember) {
        auth_issue_remember_token($pdo, (int) $user['id']);
    } else {
        auth_forget_remember_cookie($pdo);
    }
}

function auth_restore_remembered_session(): void
{
    if (!empty($_SESSION['usuario_id'])) return;

    $cookie = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/\A([a-f0-9]{32})\.([a-f0-9]{64})\z/i', $cookie, $matches)) return;

    $pdo = auth_pdo();
    $statement = $pdo->prepare(
        'SELECT t.validator_hash, t.user_id, u.usuario
         FROM auth_remember_tokens t
         INNER JOIN usuarios u ON u.id = t.user_id
         WHERE t.selector = ? AND t.expires_at > UTC_TIMESTAMP()
         LIMIT 1'
    );
    $statement->execute([$matches[1]]);
    $token = $statement->fetch();

    if (!$token || !hash_equals((string) $token['validator_hash'], hash('sha256', $matches[2]))) {
        auth_forget_remember_cookie($pdo);
        return;
    }

    auth_login_user($token, true, $pdo);
}

function auth_login_key(string $identifier): string
{
    $ipAddress = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    return hash('sha256', strtolower(trim($identifier)) . "\0" . $ipAddress);
}

function auth_login_is_locked(PDO $pdo, string $key): bool
{
    $statement = $pdo->prepare(
        'SELECT locked_until FROM auth_login_attempts
         WHERE identity_hash = ? AND locked_until > UTC_TIMESTAMP() LIMIT 1'
    );
    $statement->execute([$key]);
    return $statement->fetchColumn() !== false;
}

function auth_record_login_failure(PDO $pdo, string $key): void
{
    $statement = $pdo->prepare(
        'INSERT INTO auth_login_attempts (identity_hash, attempts, locked_until)
         VALUES (?, 1, NULL)
         ON DUPLICATE KEY UPDATE
           attempts = IF(locked_until IS NOT NULL AND locked_until <= UTC_TIMESTAMP(), 1, attempts + 1),
           locked_until = IF(
             locked_until IS NOT NULL AND locked_until > UTC_TIMESTAMP(),
             locked_until,
             IF(attempts >= ' . AUTH_LOGIN_MAX_ATTEMPTS . ',
                DATE_ADD(UTC_TIMESTAMP(), INTERVAL ' . (int) (AUTH_LOGIN_LOCK_SECONDS / 60) . ' MINUTE),
                NULL)
           )'
    );
    $statement->execute([$key]);
}

function auth_clear_login_failures(PDO $pdo, string $key): void
{
    $statement = $pdo->prepare('DELETE FROM auth_login_attempts WHERE identity_hash = ?');
    $statement->execute([$key]);
}

function auth_password_is_strong(string $password): bool
{
    if (strlen($password) < 10 || strlen($password) > 72) return false;
    $characterClasses = 0;
    foreach (['/[a-z]/', '/[A-Z]/', '/[0-9]/', '/[^a-zA-Z0-9]/'] as $pattern) {
        if (preg_match($pattern, $password)) $characterClasses++;
    }
    return $characterClasses >= 3;
}

function auth_restore_and_redirect_if_logged_in(): void
{
    auth_restore_remembered_session();
    if (!empty($_SESSION['usuario_id'])) redirecionar('index.php');
}

function auth_public_base_url(): string
{
    $localFile = __DIR__ . '/local.php';
    $local = is_file($localFile) ? require $localFile : [];
    $baseUrl = getenv('CINECATALOG_BASE_URL') ?: (is_array($local) ? ($local['base_url'] ?? '') : '');
    if (!is_string($baseUrl) || !filter_var($baseUrl, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Configure a URL pública da aplicação para enviar links de recuperação.');
    }

    $parts = parse_url($baseUrl);
    if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        throw new RuntimeException('A URL pública configurada para a aplicação é inválida.');
    }
    if (strtolower((string) $parts['scheme']) !== 'https'
        && !in_array(strtolower((string) $parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)) {
        throw new RuntimeException('Links de redefinição de senha exigem HTTPS fora do ambiente local.');
    }
    return rtrim($baseUrl, '/') . '/';
}

function auth_send_password_reset_email(string $email, string $resetUrl): bool
{
    $localFile = __DIR__ . '/local.php';
    $local = is_file($localFile) ? require $localFile : [];
    $sender = getenv('CINECATALOG_MAIL_FROM')
        ?: (is_array($local) ? ($local['email_from'] ?? '') : '');
    if (!is_string($sender) || !filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Configure um remetente de e-mail válido em config/local.php.');
    }

    $subject = 'Redefinição da senha do CineCatalog';
    $message = "Recebemos um pedido para redefinir sua senha.\n\n"
        . "Use este link nos próximos 30 minutos:\n{$resetUrl}\n\n"
        . "Se você não pediu a redefinição, ignore esta mensagem.";
    $headers = [
        'From' => $sender,
        'Content-Type' => 'text/plain; charset=UTF-8',
        'X-Mailer' => 'CineCatalog',
    ];
    return mail($email, $subject, $message, $headers);
}
