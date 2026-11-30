<?php
require_once __DIR__ . '/includes/auth.php';

$busca = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$ordenacoes = [
    'recentes' => 'f.criado_em DESC',
    'nota' => 'f.nota DESC, f.criado_em DESC',
    'ano' => 'f.ano DESC, f.criado_em DESC',
    'titulo' => 'f.titulo ASC',
];
$ordenacao = is_string($_GET['ordem'] ?? null) && isset($ordenacoes[$_GET['ordem']])
    ? $_GET['ordem']
    : 'recentes';
$termo = '%' . $busca . '%';
$sql = 'SELECT f.tmdb_movie_id, f.titulo, f.poster_path, f.ano, f.nota, f.generos
        FROM favoritos f
        WHERE f.usuario_id = ? AND f.titulo LIKE ?
        ORDER BY ' . $ordenacoes[$ordenacao];
$stmt = $conexao->prepare($sql);
$stmt->bind_param('is', $_SESSION['usuario_id'], $termo);
$stmt->execute();
$favoritos = $stmt->get_result();
$totalFavoritos = $favoritos->num_rows;
$pageTitle = 'Meus favoritos';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-heading favorites-heading">
    <div><p class="eyebrow">MINHA LISTA</p><h1>Filmes favoritos</h1><p class="muted">Sua seleção pessoal do TMDB.</p></div>
    <span class="counter favorites-counter" id="favorites-count" aria-live="polite"><?= $totalFavoritos ?> <?= $totalFavoritos === 1 ? 'filme' : 'filmes' ?></span>
</div>

<?php if ($favoritos->num_rows === 0 && $busca === ''): ?>
    <section class="panel empty-state favorites-empty" aria-labelledby="favorites-empty-title">
        <span class="empty-state-icon heart-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48"><path d="M40.5 9.8a11 11 0 0 0-15.6 0L24 10.7l-.9-.9a11 11 0 0 0-15.6 15.6L24 42l16.5-16.6a11 11 0 0 0 0-15.6Z"/></svg>
        </span>
        <h2 id="favorites-empty-title">Sua lista está vazia</h2>
        <p>Explore o catálogo e salve os filmes que quer assistir depois.</p>
        <a class="btn btn-primary" href="<?= e(url('biblioteca-tmdb.php')) ?>">Explorar filmes</a>
    </section>
<?php else: ?>
    <section class="panel favorites-tools" aria-label="Buscar e ordenar favoritos">
        <form class="favorites-toolbar" method="get" action="<?= e(url('meus-favoritos.php')) ?>">
            <div class="field favorites-search">
                <label for="favorites-query">Buscar na lista</label>
                <input id="favorites-query" type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por título">
            </div>
            <div class="field favorites-sort">
                <label id="favorites-sort-label">Ordenar por</label>
                <input type="hidden" name="ordem" id="favorites-sort" value="<?= e($ordenacao) ?>">
                <div class="custom-select" data-custom-select>
                    <button class="select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="favorites-sort-label favorites-sort-selected">
                        <span id="favorites-sort-selected"><?= e(['recentes' => 'Mais recentes', 'nota' => 'Maior nota', 'ano' => 'Ano', 'titulo' => 'Título'][ $ordenacao ]) ?></span><span class="select-chevron" aria-hidden="true"><svg viewBox="0 0 20 20" focusable="false"><path d="m5 7.5 5 5 5-5"/></svg></span>
                    </button>
                    <div class="select-options" role="listbox" hidden>
                        <?php foreach (['recentes' => 'Mais recentes', 'nota' => 'Maior nota', 'ano' => 'Ano', 'titulo' => 'Título'] as $valor => $rotulo): ?>
                            <button type="button" role="option" data-value="<?= e($valor) ?>" aria-selected="<?= $ordenacao === $valor ? 'true' : 'false' ?>"><?= e($rotulo) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit">Aplicar</button><?php if ($busca !== '' || $ordenacao !== 'recentes'): ?><a class="btn btn-ghost" href="<?= e(url('meus-favoritos.php')) ?>">Limpar</a><?php endif; ?></div>
        </form>
    </section>

    <?php if ($favoritos->num_rows === 0): ?>
        <div class="panel empty-state favorites-no-results">
            <h2>Nenhum favorito encontrado</h2>
            <p>Tente outro título ou limpe a busca.</p>
            <a class="btn btn-outline" href="<?= e(url('meus-favoritos.php')) ?>">Limpar busca</a>
        </div>
    <?php else: ?>
        <div class="tmdb-grid favorites-grid" id="favorites-grid" aria-live="polite">
        <?php while ($f = $favoritos->fetch_assoc()):
            $path = is_string($f['poster_path']) ? $f['poster_path'] : null;
            $poster = $path && preg_match('~\A/[A-Za-z0-9._-]+\z~', $path) ? 'https://image.tmdb.org/t/p/w500' . $path : url('assets/img/sem-imagem.svg');
            $nota = (float) ($f['nota'] ?? 0);
            $generos = is_string($f['generos'] ?? null) ? $f['generos'] : '';
        ?>
            <article class="tmdb-card" data-favorite-card>
                <div class="tmdb-poster-wrap">
                    <a class="tmdb-poster-link" href="<?= e(url('filme-detalhes.php?id=' . (int) $f['tmdb_movie_id'])) ?>" tabindex="-1" aria-hidden="true">
                        <img loading="lazy" src="<?= e($poster) ?>" alt="">
                    </a>
                    <form class="favorite-form" action="<?= e(url('favoritos.php')) ?>" method="post" data-favorite-form data-remove-card>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="remover">
                        <input type="hidden" name="tmdb_id" value="<?= (int) $f['tmdb_movie_id'] ?>">
                        <input type="hidden" name="titulo" value="<?= e($f['titulo']) ?>">
                        <input type="hidden" name="poster" value="<?= e($path ?? '') ?>">
                        <input type="hidden" name="ano" value="<?= (int) ($f['ano'] ?? 0) ?>">
                        <input type="hidden" name="nota" value="<?= e(number_format($nota, 1, '.', '')) ?>">
                        <input type="hidden" name="generos" value="<?= e($generos) ?>">
                        <input type="hidden" name="retorno" value="meus-favoritos.php">
                        <button class="favorite-button is-saved" type="submit" aria-label="Remover <?= e($f['titulo']) ?> dos favoritos" title="Remover dos favoritos">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                        </button>
                    </form>
                </div>
                <div class="tmdb-card-body">
                    <div class="movie-card-meta"><span class="tmdb-rating"><span aria-hidden="true">★</span> <?= e(number_format($nota, 1, ',', '.')) ?></span><span><?= e((string) ($f['ano'] ?: 'Ano —')) ?></span></div>
                    <h3><a href="<?= e(url('filme-detalhes.php?id=' . (int) $f['tmdb_movie_id'])) ?>"><?= e($f['titulo']) ?></a></h3>
                    <p class="movie-genres"><?= e($generos ?: 'Gênero não informado') ?></p>
                </div>
            </article>
        <?php endwhile; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
