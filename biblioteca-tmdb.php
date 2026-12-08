<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$tmdb = tmdb_client();
$busca = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8') : '';
$genero = filter_input(INPUT_GET, 'genero', FILTER_VALIDATE_INT) ?: 0;
$anoInformado = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT);
$ano = is_int($anoInformado) && $anoInformado >= 1888 && $anoInformado <= ((int) date('Y') + 1) ? $anoInformado : 0;
$diretorId = $busca === '' ? (filter_input(INPUT_GET, 'diretor_id', FILTER_VALIDATE_INT) ?: 0) : 0;
$pagina = min(500, max(1, filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1));
$colecao = in_array($_GET['colecao'] ?? '', ['popular', 'now_playing', 'top_rated', 'upcoming'], true)
    ? $_GET['colecao']
    : 'popular';

$generosData = $tmdb->get('genre/movie/list');
$generos = is_array($generosData['genres'] ?? null) ? $generosData['genres'] : [];
$diretorSelecionado = null;
if ($diretorId) {
    $pessoa = $tmdb->get('person/' . $diretorId);
    if ($pessoa && isset($pessoa['name'])) {
        $diretorSelecionado = [
            'id' => $diretorId,
            'name' => (string) ($pessoa['name'] ?? ''),
            'profile_path' => is_string($pessoa['profile_path'] ?? null) ? $pessoa['profile_path'] : null,
        ];
    } else {
        $diretorId = 0;
    }
}
if ($busca !== '') {
    // A paginação da busca combinada é feita após unir filmes e filmografias.
    $filmesPorTitulo = $tmdb->get('search/movie', ['query' => $busca, 'page' => 1, 'primary_release_year' => $ano ?: null]);
    $pessoas = $tmdb->get('search/person', ['query' => $busca, 'page' => 1]);
    if (!$filmesPorTitulo && !$pessoas) {
        $resultado = null;
    } else {
        $filmesEncontrados = [];

        foreach ($filmesPorTitulo['results'] ?? [] as $filme) {
            $filmesEncontrados[(int) $filme['id']] = $filme;
        }

        foreach (array_slice($pessoas['results'] ?? [], 0, 3) as $pessoa) {
            $pessoaId = filter_var($pessoa['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$pessoaId) continue;

            $creditos = $tmdb->get('person/' . $pessoaId . '/movie_credits');
            $filmesDirigidos = array_values(array_filter(
                $creditos['crew'] ?? [],
                static fn(array $filme): bool => ($filme['job'] ?? '') === 'Director'
            ));
            usort($filmesDirigidos, static fn(array $a, array $b): int => ($b['popularity'] ?? 0) <=> ($a['popularity'] ?? 0));
            foreach (array_slice($filmesDirigidos, 0, 20) as $filme) {
                $filmesEncontrados[(int) $filme['id']] = $filme;
            }
        }

        $filmesEncontrados = array_values(array_filter(
            $filmesEncontrados,
            static function (array $filme) use ($genero, $ano): bool {
                if ($genero && !in_array($genero, $filme['genre_ids'] ?? [], true)) return false;
                if ($ano && (int) substr((string) ($filme['release_date'] ?? ''), 0, 4) !== $ano) return false;
                return true;
            }
        ));
        usort($filmesEncontrados, static fn(array $a, array $b): int => ($b['popularity'] ?? 0) <=> ($a['popularity'] ?? 0));

        $totalPaginasBusca = max(1, (int) ceil(count($filmesEncontrados) / 20));
        $resultado = [
            'results' => array_slice($filmesEncontrados, ($pagina - 1) * 20, 20),
            'total_pages' => $totalPaginasBusca,
        ];
    }
} elseif ($diretorId) {
    $creditos = $tmdb->get('person/' . $diretorId . '/movie_credits');
    if ($creditos) {
        $filmesDiretor = array_values(array_filter(
            $creditos['crew'] ?? [],
            static function (array $filme) use ($genero, $ano, $colecao): bool {
                if (($filme['job'] ?? '') !== 'Director') return false;
                if ($genero && !in_array($genero, $filme['genre_ids'] ?? [], true)) return false;

                $data = (string) ($filme['release_date'] ?? '');
                if ($ano && (int) substr($data, 0, 4) !== $ano) return false;
                $hoje = date('Y-m-d');
                if ($colecao === 'now_playing' && ($data < date('Y-m-d', strtotime('-45 days')) || $data > $hoje)) return false;
                if ($colecao === 'upcoming' && ($data < $hoje || $data === '')) return false;
                if ($colecao === 'top_rated' && (int) ($filme['vote_count'] ?? 0) < 200) return false;
                return true;
            }
        ));
        usort($filmesDiretor, static function (array $a, array $b) use ($colecao): int {
            if ($colecao === 'top_rated') return ($b['vote_average'] ?? 0) <=> ($a['vote_average'] ?? 0);
            if ($colecao === 'now_playing' || $colecao === 'upcoming') {
                if ($colecao === 'upcoming') return strcmp((string) ($a['release_date'] ?? ''), (string) ($b['release_date'] ?? ''));
                return strcmp((string) ($b['release_date'] ?? ''), (string) ($a['release_date'] ?? ''));
            }
            return ($b['popularity'] ?? 0) <=> ($a['popularity'] ?? 0);
        });
        $totalPaginasDiretor = max(1, (int) ceil(count($filmesDiretor) / 20));
        $resultado = [
            'results' => array_slice($filmesDiretor, ($pagina - 1) * 20, 20),
            'total_pages' => $totalPaginasDiretor,
        ];
    } else {
        $resultado = null;
    }
} else {
    $filtros = [
        'page' => $pagina,
        'with_genres' => $genero ?: null,
        'primary_release_year' => $ano ?: null,
        'sort_by' => 'popularity.desc',
        'region' => 'BR',
    ];
    if ($colecao === 'now_playing') {
        $filtros['primary_release_date.gte'] = date('Y-m-d', strtotime('-45 days'));
        $filtros['primary_release_date.lte'] = date('Y-m-d');
        $filtros['sort_by'] = 'primary_release_date.desc';
    } elseif ($colecao === 'top_rated') {
        $filtros['sort_by'] = 'vote_average.desc';
        $filtros['vote_count.gte'] = 200;
    } elseif ($colecao === 'upcoming') {
        $filtros['primary_release_date.gte'] = date('Y-m-d');
        $filtros['sort_by'] = 'primary_release_date.asc';
    }
    $resultado = $tmdb->get('discover/movie', $filtros);
}
$filmes = is_array($resultado['results'] ?? null) ? $resultado['results'] : [];
$totalPaginas = min(500, (int) ($resultado['total_pages'] ?? 1));
$paginaAtualizar = $pagina;
if ($totalPaginas > 1) {
    $paginaAtualizar = random_int(1, $totalPaginas);
    if ($paginaAtualizar === $pagina) {
        $paginaAtualizar = ($pagina % $totalPaginas) + 1;
    }
}
$generosPorId = [];
foreach ($generos as $itemGenero) {
    $generosPorId[(int) $itemGenero['id']] = (string) $itemGenero['name'];
}
$categorias = [
    'popular' => 'Populares',
    'now_playing' => 'Em cartaz',
    'top_rated' => 'Mais bem avaliados',
    'upcoming' => 'Próximos lançamentos',
];
$parametrosAtivos = [
    'q' => $busca ?: null,
    'genero' => $genero ?: null,
    'ano' => $ano ?: null,
    'diretor_id' => $diretorId ?: null,
    'colecao' => $colecao !== 'popular' ? $colecao : null,
];
$filtrosAtivos = [];
foreach ([
    'q' => ['Pesquisa: ' . $busca, 'Remover pesquisa'],
    'genero' => [$generosPorId[$genero] ?? '', 'Remover gênero'],
    'ano' => [$ano ? (string) $ano : '', 'Remover ano'],
    'diretor_id' => [$diretorSelecionado['name'] ?? '', 'Remover diretor'],
    'colecao' => [$categorias[$colecao] ?? '', 'Remover categoria'],
] as $chave => [$rotulo, $ariaLabel]) {
    if ($rotulo === '' || ($chave === 'q' && $busca === '') || ($chave === 'colecao' && $colecao === 'popular')) continue;
    $parametrosSemFiltro = $parametrosAtivos;
    unset($parametrosSemFiltro[$chave]);
    $parametrosSemFiltro['pagina'] = null;
    $filtrosAtivos[] = [
        'label' => $rotulo,
        'aria' => $ariaLabel,
        'url' => url('biblioteca-tmdb.php?' . http_build_query(array_filter($parametrosSemFiltro))),
    ];
}

$pageTitle = 'Descobrir filmes';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><p class="eyebrow">CATÁLOGO TMDB</p><h1>Explorar filmes</h1><p class="muted">Encontre sua próxima história favorita.</p></div>
</div>

<?php if (!$tmdb->configurado()): ?>
    <div class="alert alert-erro">Configure o token TMDB em <strong>config/local.php</strong> ou na variável de ambiente <strong>CINECATALOG_TMDB_TOKEN</strong>.</div>
<?php elseif (!$resultado): ?>
    <div class="alert alert-erro">Não foi possível carregar o catálogo do TMDB agora. Confira sua conexão e tente novamente.</div>
<?php endif; ?>

<section class="panel filter-panel">
    <form method="get" class="filter-form tmdb-filter-form" id="movie-filters">
        <div class="field search-field"><label for="q">Pesquisar filme ou diretor</label><input id="q" type="search" name="q" value="<?= e($busca) ?>" placeholder="Título ou nome do diretor"></div>
        <div class="field director-field">
            <label for="director-search">Diretor popular</label>
            <input id="director-id" type="hidden" name="diretor_id" value="<?= $busca === '' && $diretorId ? (int) $diretorId : '' ?>" data-popular-url="<?= e(url('diretores-populares.php')) ?>" data-genres-url="<?= e(url('generos-diretor.php')) ?>" data-selected-name="<?= e($diretorSelecionado['name'] ?? '') ?>" data-selected-photo="<?= e($diretorSelecionado['profile_path'] ?? '') ?>" <?= $busca !== '' ? 'disabled' : '' ?>>
            <div class="director-combobox">
                <input id="director-search" type="search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="director-options" aria-describedby="director-status" placeholder="Buscar diretor..." value="<?= $busca === '' ? e($diretorSelecionado['name'] ?? '') : '' ?>" <?= $busca !== '' ? 'disabled' : '' ?>>
                <div id="director-options" class="combobox-options" role="listbox" hidden></div>
            </div>
            <small id="director-status" class="filter-hint" aria-live="polite"><?= $diretorSelecionado ? 'Gêneros disponíveis para este diretor.' : 'Busque ou escolha um diretor abaixo.' ?></small>
        </div>
        <div class="field custom-field">
            <label id="genre-label">Gênero</label>
            <input type="hidden" id="genero" name="genero" value="<?= $genero ?: '' ?>">
            <div class="custom-select" data-custom-select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="genre-label genre-selected" <?= $busca !== '' ? 'disabled' : '' ?>>
                    <span id="genre-selected"><?= e($generosPorId[$genero] ?? 'Todos') ?></span><span class="select-chevron" aria-hidden="true"><svg viewBox="0 0 20 20" focusable="false"><path d="m5 7.5 5 5 5-5"/></svg></span>
                </button>
                <div class="select-options" role="listbox" hidden>
                    <button type="button" role="option" data-value="" aria-selected="<?= $genero ? 'false' : 'true' ?>">Todos</button>
                    <?php foreach ($generos as $g): ?><button type="button" role="option" data-value="<?= (int) $g['id'] ?>" aria-selected="<?= $genero === (int) $g['id'] ? 'true' : 'false' ?>"><?= e($g['name']) ?></button><?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="field custom-field">
            <label for="ano">Ano de lançamento</label>
            <div class="native-select">
                <select id="ano" name="ano">
                    <option value="">Todos os anos</option>
                    <?php for ($anoOpcao = (int) date('Y') + 1; $anoOpcao >= 1888; $anoOpcao--): ?>
                        <option value="<?= $anoOpcao ?>" <?= $ano === $anoOpcao ? 'selected' : '' ?>><?= $anoOpcao ?></option>
                    <?php endfor; ?>
                </select>
                <span class="select-chevron" aria-hidden="true"><svg viewBox="0 0 20 20" focusable="false"><path d="m5 7.5 5 5 5-5"/></svg></span>
            </div>
        </div>
        <div class="field custom-field">
            <label id="collection-label">Categoria</label>
            <input type="hidden" id="colecao" name="colecao" value="<?= e($colecao) ?>">
            <div class="custom-select" data-custom-select>
                <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="collection-label collection-selected" <?= $busca !== '' ? 'disabled' : '' ?>>
                    <span id="collection-selected"><?= e($categorias[$colecao]) ?></span><span class="select-chevron" aria-hidden="true"><svg viewBox="0 0 20 20" focusable="false"><path d="m5 7.5 5 5 5-5"/></svg></span>
                </button>
                <div class="select-options" role="listbox" hidden>
                    <?php foreach ($categorias as $valor => $rotulo): ?><button type="button" role="option" data-value="<?= e($valor) ?>" aria-selected="<?= $colecao === $valor ? 'true' : 'false' ?>"><?= e($rotulo) ?></button><?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit">Buscar</button><a class="btn btn-ghost" href="<?= e(url('biblioteca-tmdb.php')) ?>">Limpar</a></div>
    </form>
    <?php if ($filtrosAtivos): ?>
        <div class="active-filters" aria-label="Filtros aplicados">
            <?php foreach ($filtrosAtivos as $filtro): ?>
                <a class="filter-chip" href="<?= e($filtro['url']) ?>"><span><?= e($filtro['label']) ?></span><span class="sr-only"><?= e($filtro['aria']) ?></span><span aria-hidden="true">×</span></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="director-section" aria-labelledby="director-section-title">
    <div class="section-heading director-section-heading"><div><p class="eyebrow">EXPLORE POR AUTOR</p><h2 id="director-section-title">Diretores populares</h2></div></div>
    <div class="director-strip" id="popular-directors" aria-label="Escolher diretor popular" aria-live="polite"></div>
</section>

<?php if (!$tmdb->configurado()): ?>
    <div class="panel empty-state"><h2>Catálogo indisponível</h2><p>A busca ficará disponível após a configuração da API.</p></div>
<?php elseif (!$resultado): ?>
    <div class="panel empty-state"><h2>Não foi possível carregar os filmes</h2><p>Tente novamente em alguns instantes.</p></div>
<?php elseif (!$filmes): ?>
    <div class="panel empty-state"><span class="empty-state-icon" aria-hidden="true">⌕</span><h2>Nenhum filme encontrado</h2><p>Tente outro título ou remova alguns filtros.</p><a class="btn btn-primary" href="<?= e(url('biblioteca-tmdb.php')) ?>">Limpar filtros</a></div>
<?php else: ?>
    <div class="results-toolbar">
        <p class="results-label"><?= $totalPaginas > 1 ? 'Resultados do catálogo' : count($filmes) . ' filmes encontrados' ?><?= $busca !== '' ? ' para “' . e($busca) . '”' : '' ?></p>
        <?php if ($totalPaginas > 1): ?>
            <a class="btn btn-outline refresh-movies-button" href="<?= e(url('biblioteca-tmdb.php?' . http_build_query(['q' => $busca ?: null, 'genero' => $genero ?: null, 'ano' => $ano ?: null, 'diretor_id' => $diretorId ?: null, 'colecao' => $colecao, 'pagina' => $paginaAtualizar]))) ?>" aria-label="Atualizar filmes e mostrar outros resultados">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M16.5 8A6.5 6.5 0 0 0 5.2 4.7L3.5 6.5"/><path d="M3.5 3.5v3h3"/><path d="M3.5 12A6.5 6.5 0 0 0 14.8 15.3l1.7-1.8"/><path d="M16.5 16.5v-3h-3"/></svg>
                Atualizar filmes
            </a>
        <?php endif; ?>
    </div>
    <div class="tmdb-grid movie-results" id="movie-results" aria-live="polite">
    <?php foreach ($filmes as $filme): ?>
        <article class="tmdb-card">
            <div class="tmdb-poster-wrap">
                <a class="tmdb-poster-link" href="<?= e(url('filme-detalhes.php?id=' . (int) $filme['id'])) ?>" tabindex="-1" aria-hidden="true">
                    <img loading="lazy" src="<?= e(TmdbClient::poster($filme['poster_path'] ?? null)) ?>" alt="">
                </a>
                <form class="favorite-form" action="<?= e(url('favoritos.php')) ?>" method="post" data-favorite-form>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="acao" value="adicionar">
                    <input type="hidden" name="tmdb_id" value="<?= (int) $filme['id'] ?>">
                    <input type="hidden" name="titulo" value="<?= e($filme['title'] ?? '') ?>">
                    <input type="hidden" name="poster" value="<?= e(is_string($filme['poster_path'] ?? null) ? $filme['poster_path'] : '') ?>">
                    <input type="hidden" name="ano" value="<?= e(substr((string) ($filme['release_date'] ?? ''), 0, 4)) ?>">
                    <input type="hidden" name="nota" value="<?= e(number_format((float) ($filme['vote_average'] ?? 0), 1, '.', '')) ?>">
                    <?php
                    $nomesGeneros = [];
                    foreach ($filme['genre_ids'] ?? [] as $idGenero) {
                        if (isset($generosPorId[(int) $idGenero])) $nomesGeneros[] = $generosPorId[(int) $idGenero];
                    }
                    ?>
                    <input type="hidden" name="generos" value="<?= e(implode(', ', array_slice($nomesGeneros, 0, 3))) ?>">
                    <input type="hidden" name="retorno" value="<?= e('biblioteca-tmdb.php?' . http_build_query(['q' => $busca, 'genero' => $genero ?: null, 'ano' => $ano ?: null, 'diretor_id' => $diretorId ?: null, 'colecao' => $colecao, 'pagina' => $pagina])) ?>">
                    <button class="favorite-button" type="submit" aria-label="Adicionar <?= e($filme['title'] ?? 'filme') ?> aos favoritos" title="Adicionar aos favoritos">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                    </button>
                </form>
                <?php if (!empty($filme['overview'])): ?><div class="poster-synopsis"><span>Sinopse</span><p><?= e($filme['overview']) ?></p></div><?php endif; ?>
            </div>
            <div class="tmdb-card-body">
                <div class="movie-card-meta"><span class="tmdb-rating"><span aria-hidden="true">★</span> <?= e(number_format((float) ($filme['vote_average'] ?? 0), 1, ',', '.')) ?></span><span><?= e(substr((string) ($filme['release_date'] ?? ''), 0, 4) ?: 'Ano —') ?></span></div>
                <h3><a href="<?= e(url('filme-detalhes.php?id=' . (int) $filme['id'])) ?>"><?= e($filme['title'] ?? 'Sem título') ?></a></h3>
                <p class="movie-genres"><?= e(implode(' · ', array_slice($nomesGeneros, 0, 2)) ?: 'Gênero não informado') ?></p>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if ($totalPaginas > 1): ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?><a class="btn btn-outline" href="<?= e(url('biblioteca-tmdb.php?' . http_build_query(['q' => $busca, 'genero' => $genero ?: null, 'ano' => $ano ?: null, 'diretor_id' => $diretorId ?: null, 'colecao' => $colecao, 'pagina' => $pagina - 1]))) ?>">← Anterior</a><?php endif; ?>
            <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
            <?php if ($pagina < $totalPaginas): ?><a class="btn btn-outline" href="<?= e(url('biblioteca-tmdb.php?' . http_build_query(['q' => $busca, 'genero' => $genero ?: null, 'ano' => $ano ?: null, 'diretor_id' => $diretorId ?: null, 'colecao' => $colecao, 'pagina' => $pagina + 1]))) ?>">Próxima →</a><?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<script src="<?= e(url('assets/js/director-filter.js') . '?v=' . filemtime(__DIR__ . '/assets/js/director-filter.js')) ?>" defer></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
