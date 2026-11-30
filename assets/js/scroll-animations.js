(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) return;

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const element = entry.target;
            const clearRevealStyles = (event) => {
                if (event.propertyName !== 'opacity') return;
                element.classList.remove('scroll-reveal', 'is-visible');
                element.style.removeProperty('--scroll-stagger');
                element.removeEventListener('transitionend', clearRevealStyles);
            };
            element.addEventListener('transitionend', clearRevealStyles);
            element.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -6% 0px',
    });

    const reveal = (element, delay = 0) => {
        if (!(element instanceof HTMLElement) || element.dataset.scrollReveal) return;
        element.dataset.scrollReveal = 'true';
        element.classList.add('scroll-reveal');
        if (delay > 0) element.style.setProperty('--scroll-stagger', `${delay}ms`);
        revealObserver.observe(element);
    };

    document.querySelectorAll([
        'main.container > .page-heading',
        'main.container > .panel',
        'main.container > .director-section',
        'main.container > .results-label',
        'main.container > .pagination',
    ].join(',')).forEach((element) => reveal(element));

    document.querySelectorAll('main.container .tmdb-grid').forEach((grid) => {
        grid.querySelectorAll(':scope > .tmdb-card').forEach((card, index) => {
            reveal(card, Math.min(index, 7) * 55);
        });
    });

    const directorStrip = document.querySelector('#popular-directors');
    const revealDirectorCards = (root) => {
        if (!(root instanceof HTMLElement)) return;
        if (root.matches('.director-chip')) reveal(root);
        root.querySelectorAll('.director-chip').forEach((card, index) => {
            reveal(card, Math.min(index, 7) * 55);
        });
    };

    if (directorStrip) {
        new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach(revealDirectorCards);
            });
        }).observe(directorStrip, { childList: true, subtree: true });
    }
})();
