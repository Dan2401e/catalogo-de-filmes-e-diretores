    </main>

    <footer class="footer">
        <div class="footer-brand"><strong>CineCatalog</strong><span>Projeto SENAI · Catálogo de Filmes e Diretores</span></div>
        <div class="tmdb-attribution">
            <a class="tmdb-logo" href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer" aria-label="TMDB, site oficial"><img src="https://upload.wikimedia.org/wikipedia/commons/8/89/Tmdb.new.logo.svg" alt="TMDB"></a>
            <p>Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.</p>
        </div>
        <nav class="footer-legal" aria-label="Informações legais">
            <a href="<?= e(url('termos.php')) ?>">Termos</a>
            <a href="<?= e(url('privacidade.php')) ?>">Privacidade</a>
        </nav>
    </footer>
    <script src="<?= e(url('assets/js/scroll-animations.js') . '?v=' . filemtime(dirname(__DIR__) . '/assets/js/scroll-animations.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/catalog-ui.js') . '?v=' . filemtime(dirname(__DIR__) . '/assets/js/catalog-ui.js')) ?>" defer></script>
    <script src="<?= e(url('assets/js/navigation.js')) ?>" defer></script>
</body>
</html>