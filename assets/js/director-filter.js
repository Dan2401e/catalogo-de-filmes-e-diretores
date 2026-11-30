const directorId = document.querySelector('#director-id');
const directorSearch = document.querySelector('#director-search');
const directorOptions = document.querySelector('#director-options');
const directorStatus = document.querySelector('#director-status');
const directorStrip = document.querySelector('#popular-directors');
const genreInput = document.querySelector('#genero');
const genreOptions = document.querySelector('#genre-options');
const genreSelect = genreInput?.closest('.field')?.querySelector('[data-custom-select]');
const filterForm = document.querySelector('#movie-filters');

if (directorId && directorSearch && directorOptions && directorStrip && genreInput && genreSelect && filterForm) {
    let directors = [];
    let activeOption = -1;

    const fetchJson = async (url) => {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Não foi possível carregar os dados.');
        return data;
    };

    const setExpanded = (expanded) => {
        directorSearch.setAttribute('aria-expanded', String(expanded));
        directorOptions.hidden = !expanded;
    };

    const profileUrl = (path) => path
        ? `https://image.tmdb.org/t/p/w185${path}`
        : '';

    const makeDirectorImage = (director, className) => {
        if (!director.profile_path) {
            const fallback = document.createElement('span');
            fallback.className = `${className} director-avatar-fallback`;
            fallback.setAttribute('aria-hidden', 'true');
            fallback.textContent = director.name.trim().charAt(0).toLocaleUpperCase('pt-BR');
            return fallback;
        }
        const image = document.createElement('img');
        image.className = className;
        image.src = profileUrl(director.profile_path);
        image.alt = '';
        image.loading = 'lazy';
        image.addEventListener('error', () => image.replaceWith(makeDirectorImage({ name: director.name }, className)), { once: true });
        return image;
    };

    const filteredDirectors = (query) => directors.filter((director) =>
        director.name.toLocaleLowerCase('pt-BR').includes(query.toLocaleLowerCase('pt-BR'))
    ).slice(0, 8);

    const renderOptions = (query = '') => {
        const matches = filteredDirectors(query);
        directorOptions.replaceChildren();
        activeOption = -1;
        matches.forEach((director, index) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'director-option';
            option.id = `director-option-${director.id}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.append(makeDirectorImage(director, 'director-option-photo'));
            const name = document.createElement('span');
            name.textContent = director.name;
            option.append(name);
            option.addEventListener('click', () => chooseDirector(director));
            directorOptions.append(option);
            option.dataset.index = String(index);
        });
        if (!matches.length) {
            const empty = document.createElement('p');
            empty.className = 'combobox-empty';
            empty.textContent = query ? 'Nenhum diretor encontrado.' : 'Nenhum diretor popular disponível.';
            directorOptions.append(empty);
        }
        setExpanded(true);
    };

    const updateOptionFocus = (index) => {
        const options = [...directorOptions.querySelectorAll('[role="option"]')];
        if (!options.length) return;
        activeOption = (index + options.length) % options.length;
        options.forEach((option, optionIndex) => {
            option.setAttribute('aria-selected', String(optionIndex === activeOption));
        });
        directorSearch.setAttribute('aria-activedescendant', options[activeOption].id);
        options[activeOption].scrollIntoView({ block: 'nearest' });
    };

    const updateGenreOptions = (genres, selected = '') => {
        const list = genreSelect.querySelector('.select-options');
        list.replaceChildren();
        const entries = [{ id: '', name: 'Todos' }, ...genres];
        for (const genre of entries) {
            const option = document.createElement('button');
            option.type = 'button';
            option.setAttribute('role', 'option');
            option.dataset.value = String(genre.id);
            option.setAttribute('aria-selected', String(String(genre.id) === selected));
            option.textContent = genre.name;
            list.append(option);
        }
        genreInput.value = selected;
        genreSelect.querySelector('#genre-selected').textContent =
            entries.find((genre) => String(genre.id) === selected)?.name || 'Todos';
    };

    const loadGenres = async (id, selected = genreInput.value) => {
        if (!id) {
            const selected = directorId.dataset.allGenres || '[]';
            updateGenreOptions(JSON.parse(selected), '');
            directorStatus.textContent = 'Busque ou escolha um diretor abaixo.';
            return;
        }
        directorStatus.textContent = 'Carregando gêneros do diretor...';
        const url = new URL(directorId.dataset.genresUrl, window.location.href);
        url.searchParams.set('diretor_id', id);
        try {
            const data = await fetchJson(url);
            const available = data.results || [];
            const selectedGenre = available.some((genre) => String(genre.id) === selected) ? selected : '';
            updateGenreOptions(available, selectedGenre);
            directorStatus.textContent = `${(data.results || []).length} gêneros disponíveis para este diretor.`;
        } catch (error) {
            directorStatus.textContent = error.message || 'Falha ao carregar os gêneros do diretor.';
            console.error(error);
        }
    };

    const chooseDirector = (director) => {
        directorId.value = String(director.id);
        directorSearch.value = director.name;
        directorSearch.removeAttribute('aria-activedescendant');
        setExpanded(false);
        loadGenres(director.id, '');
        filterForm.requestSubmit();
    };

    const renderRibbon = () => {
        directorStrip.replaceChildren();
        for (const director of directors) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'director-chip';
            button.setAttribute('aria-label', `Explorar filmes de ${director.name}`);
            button.append(makeDirectorImage(director, 'director-chip-photo'));
            const name = document.createElement('span');
            name.textContent = director.name;
            button.append(name);
            button.addEventListener('click', () => chooseDirector(director));
            directorStrip.append(button);
        }
    };

    directorSearch.addEventListener('input', () => {
        directorId.value = '';
        if (!directorSearch.value.trim()) {
            loadGenres('');
            setExpanded(false);
            directorSearch.removeAttribute('aria-activedescendant');
            return;
        }
        renderOptions(directorSearch.value.trim());
    });

    directorSearch.addEventListener('focus', () => renderOptions(directorSearch.value.trim()));
    directorSearch.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (directorOptions.hidden) renderOptions(directorSearch.value.trim());
            updateOptionFocus(activeOption + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            updateOptionFocus(activeOption - 1);
        } else if (event.key === 'Escape') {
            setExpanded(false);
            directorSearch.removeAttribute('aria-activedescendant');
        } else if (event.key === 'Enter' && !directorOptions.hidden) {
            const option = directorOptions.querySelectorAll('[role="option"]')[Math.max(activeOption, 0)];
            if (option) {
                event.preventDefault();
                option.click();
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.director-combobox')) setExpanded(false);
    });

    const allGenres = [...genreSelect.querySelectorAll('[role="option"]')]
        .map((option) => ({ id: option.dataset.value, name: option.textContent }));
    directorId.dataset.allGenres = JSON.stringify(allGenres.filter((genre) => genre.id));

    const popularUrl = directorId.dataset.popularUrl;
    if (popularUrl && !directorId.disabled) {
        fetchJson(popularUrl)
            .then((data) => {
                directors = Array.isArray(data.results) ? data.results : [];
                if (directorId.value && !directors.some((director) => String(director.id) === directorId.value)) {
                    directors.unshift({
                        id: Number(directorId.value),
                        name: directorId.dataset.selectedName,
                        profile_path: directorId.dataset.selectedPhoto || null,
                    });
                }
                renderRibbon();
                if (directorId.value) loadGenres(directorId.value);
                else directorStatus.textContent = `${directors.length} diretores populares disponíveis.`;
            })
            .catch((error) => {
                directorStatus.textContent = error.message || 'Não foi possível carregar os diretores populares.';
                console.error(error);
            });
    }
}
