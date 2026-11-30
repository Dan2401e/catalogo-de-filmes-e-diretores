<?php
require_once __DIR__ . '/includes/auth.php';

exigir_post();
validar_csrf();
$id = filter_input(INPUT_POST, 'tmdb_id', FILTER_VALIDATE_INT);
$acao = $_POST['acao'] ?? '';
$titulo = is_string($_POST['titulo'] ?? null) ? trim($_POST['titulo']) : '';
$poster = is_string($_POST['poster'] ?? null) ? trim($_POST['poster']) : '';
$ano = filter_input(INPUT_POST, 'ano', FILTER_VALIDATE_INT) ?: null;
$nota = is_string($_POST['nota'] ?? null) ? (float) $_POST['nota'] : 0.0;
$nota = max(0, min(10, $nota));
$generos = is_string($_POST['generos'] ?? null)
    ? mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $_POST['generos']) ?? ''), 0, 500, 'UTF-8')
    : '';
$retorno = is_string($_POST['retorno'] ?? null) ? $_POST['retorno'] : 'biblioteca-tmdb.php';
$responderJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

if (!$id || !in_array($acao, ['adicionar', 'remover'], true)) {
    mensagem('erro', 'Não foi possível atualizar os favoritos.');
    redirecionar($retorno);
}

$usuarioId = (int) $_SESSION['usuario_id'];
if ($acao === 'adicionar') {
    $stmt = $conexao->prepare(
        'INSERT IGNORE INTO favoritos (usuario_id, tmdb_movie_id, titulo, poster_path, ano, nota, generos)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iissids', $usuarioId, $id, $titulo, $poster, $ano, $nota, $generos);
    $stmt->execute();
    $adicionado = $stmt->affected_rows > 0;
    $mensagem = $adicionado ? 'Adicionado aos favoritos.' : 'Este filme já está nos favoritos.';
} else {
    $stmt = $conexao->prepare('DELETE FROM favoritos WHERE usuario_id = ? AND tmdb_movie_id = ?');
    $stmt->bind_param('ii', $usuarioId, $id);
    $stmt->execute();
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
if (!preg_match('~\A[A-Za-z0-9/_?.=&%-]+\z~', $retorno)) $retorno = 'biblioteca-tmdb.php';
redirecionar($retorno);
