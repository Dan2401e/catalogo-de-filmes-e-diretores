<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexao.php';

// Escapa strings para evitar injeção em HTML.
function e(?string $valor): string {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

// Monta URLs internas da aplicação.
function url(string $caminho = ''): string {
    return BASE_URL . ltrim($caminho, '/');
}

// Redireciona para uma página interna do sistema.
function redirecionar(string $caminho): never {
    header('Location: ' . url($caminho));
    exit;
}

// Limita o processamento a requisições HTTP POST.
function exigir_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}

// Gera e reutiliza o token CSRF da sessão.
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Valida o token CSRF enviado no formulário.
function validar_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Solicitação inválida. Atualize a página e tente novamente.');
    }
}

// Armazena uma mensagem de feedback na sessão.
function mensagem(string $tipo, string $texto): void {
    $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
}

// Recupera e limpa a mensagem flash da sessão.
function obter_mensagem(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Cria o cliente TMDB usando somente configuração local ou variável de ambiente.
function tmdb_client(): TmdbClient {
    static $cliente = null;
    if ($cliente instanceof TmdbClient) return $cliente;

    $arquivoLocal = __DIR__ . '/local.php';
    $local = is_file($arquivoLocal) ? require $arquivoLocal : [];
    if (!is_array($local)) $local = [];
    $token = getenv('CINECATALOG_TMDB_TOKEN');
    if (!is_string($token) || trim($token) === '') {
        $token = (string) ($local['tmdb_token'] ?? '');
    }
    require_once __DIR__ . '/tmdb.php';
    $caBundle = getenv('CINECATALOG_CA_BUNDLE');
    if (!is_string($caBundle) || trim($caBundle) === '') {
        $caBundle = (string) ($local['ca_bundle'] ?? '');
    }
    $cliente = new TmdbClient((string) $token, (string) $caBundle);
    return $cliente;
}
