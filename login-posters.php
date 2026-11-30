<?php
require_once __DIR__ . '/config/funcoes.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$popular = tmdb_client()->get('movie/popular', ['page' => 1]);
if (!$popular) {
    http_response_code(502);
    echo json_encode(['error' => 'Não foi possível carregar os pôsteres do TMDB.']);
    exit;
}

$posters = [];
foreach ($popular['results'] ?? [] as $movie) {
    $path = $movie['poster_path'] ?? null;
    if (!is_string($path) || !preg_match('~\A/[A-Za-z0-9._-]+\z~', $path)) continue;
    $posters[] = TmdbClient::poster($path, 'w342');
    if (count($posters) === 6) break;
}

echo json_encode(['results' => $posters], JSON_UNESCAPED_SLASHES);
