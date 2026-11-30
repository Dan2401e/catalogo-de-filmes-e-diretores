<?php

function auth_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $localFile = __DIR__ . '/local.php';
    $local = is_file($localFile) ? require $localFile : [];
    if (!is_array($local)) $local = [];

    $host = getenv('CINECATALOG_DB_HOST') ?: ($local['host'] ?? '127.0.0.1');
    $database = getenv('CINECATALOG_DB_NAME') ?: ($local['banco'] ?? 'catalogo_filmes');
    $username = getenv('CINECATALOG_DB_USER') ?: ($local['usuario'] ?? 'root');
    $password = getenv('CINECATALOG_DB_PASSWORD');
    if ($password === false) $password = $local['senha'] ?? '';
    $configuredPort = getenv('CINECATALOG_DB_PORT');
    $port = (int) (($configuredPort !== false && $configuredPort !== '') ? $configuredPort : ($local['porta'] ?? 3306));
    if ($port < 1 || $port > 65535) throw new RuntimeException('A porta configurada para o MySQL é inválida.');

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
        (string) $username,
        (string) $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
