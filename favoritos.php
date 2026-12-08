<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/app/Repositories/FavoriteRepository.php';

exigir_post();
validar_csrf();
$id = filter_input(INPUT_POST, 'tmdb_id', FILTER_VALIDATE_INT);
$acao = $_POST['acao'] ?? '';
$titulo = is_string($_POST['titulo'] ?? null) ? mb_substr(trim($_POST['titulo']), 0, 150, 'UTF-8') : '';
$posterInformado = is_string($_POST['poster'] ?? null) ? trim($_POST['poster']) : '';
$poster = preg_match('~\A/[A-Za-z0-9._-]{1,254}\z~', $posterInformado) === 1 ? $posterInformado : '';
$anoInformado = filter_input(INPUT_POST, 'ano', FILTER_VALIDATE_INT);
$ano = is_int($anoInformado) && $anoInformado >= 1888 && $anoInformado <= ((int) date('Y') + 5) ? $anoInformado : null;
$nota = is_string($_POST['nota'] ?? null) ? (float) $_POST['nota'] : 0.0;
$nota = max(0, min(10, $nota));
$generos = is_string($_POST['generos'] ?? null)
    ? mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $_POST['generos']) ?? ''), 0, 500, 'UTF-8')
    : '';
$retorno = is_string($_POST['retorno'] ?? null) ? $_POST['retorno'] : 'biblioteca-tmdb.php';
$retornoValido = preg_match('~\A[A-Za-z0-9/_?.=&%-]+\z~', $retorno) === 1 && !str_starts_with($retorno, '//');
if (!$retornoValido) $retorno = 'biblioteca-tmdb.php';
$responderJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

if (!$id || $id < 1 || !in_array($acao, ['adicionar', 'remover'], true)) {
    mensagem('erro', 'Não foi possível atualizar os favoritos.');
    redirecionar($retorno);
}

$usuarioId = (int) $_SESSION['usuario_id'];
$favoritos = new CineCatalog\Repositories\FavoriteRepository($conexao);
if ($acao === 'adicionar') {
    $adicionado = $favoritos->add($usuarioId, $id, $titulo, $poster, $ano, $nota, $generos);
    $mensagem = $adicionado ? 'Adicionado aos favoritos.' : 'Este filme já está nos favoritos.';
} else {
    $favoritos->remove($usuarioId, $id);
    $adicionado = false;
    $mensagem = 'Removido dos favoritos.';
}

if ($responderJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'added' => $adicionado,
        'message' => $mensagem,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mensagem('sucesso', $mensagem);
redirecionar($retorno);
