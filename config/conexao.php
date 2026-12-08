<?php
declare(strict_types=1);

require_once __DIR__ . '/pdo.php';

try {
    // Alias temporário para manter compatibilidade com páginas legadas durante a migração.
    $conexao = auth_pdo();
} catch (Throwable $e) {
    error_log('[CineCatalog] Falha na conexão MySQL: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao MySQL. Verifique o serviço, o banco e as configurações locais.');
}
