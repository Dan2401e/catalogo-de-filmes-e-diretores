const posterWall = document.querySelector('.login-poster-wall');
if (posterWall?.dataset.posterUrl) {
    fetch(posterWall.dataset.posterUrl, { headers: { Accept: 'application/json' } })
        .then(async (response) => {
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Não foi possível carregar o fundo do catálogo.');
            return data.results;
        })
        .then((posters) => {
            for (const [index, poster] of posters.entries()) {
                if (typeof poster !== 'string' || !poster.startsWith('https://image.tmdb.org/t/p/')) continue;
                const image = document.createElement('img');
                image.src = poster;
                image.alt = '';
                image.className = `login-poster poster-${index + 1}`;
                image.loading = 'lazy';
                posterWall.append(image);
            }
        })
        .catch((error) => console.error(error));
}
