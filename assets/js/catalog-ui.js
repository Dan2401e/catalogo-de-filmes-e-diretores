const closeSelect = (select) => {
    select.querySelector('.select-trigger')?.setAttribute('aria-expanded', 'false');
    select.querySelector('.select-options').hidden = true;
};

document.querySelectorAll('[data-custom-select]').forEach((select) => {
    const trigger = select.querySelector('.select-trigger');
    const list = select.querySelector('.select-options');
    const valueInput = select.parentElement.querySelector('input[type="hidden"]');
    const valueLabel = trigger.querySelector('span');

    trigger.addEventListener('click', () => {
        const opening = trigger.getAttribute('aria-expanded') !== 'true';
        document.querySelectorAll('[data-custom-select]').forEach(closeSelect);
        trigger.setAttribute('aria-expanded', String(opening));
        list.hidden = !opening;
        if (opening) list.querySelector('[aria-selected="true"]')?.focus();
    });

    list.addEventListener('click', (event) => {
        const option = event.target.closest('[role="option"]');
        if (!option) return;
        valueInput.value = option.dataset.value;
        valueLabel.textContent = option.textContent.trim();
        list.querySelectorAll('[role="option"]').forEach((item) => item.setAttribute('aria-selected', String(item === option)));
        closeSelect(select);
        trigger.focus();
        if (select.closest('.favorites-toolbar')) select.closest('form').requestSubmit();
    });

    list.addEventListener('keydown', (event) => {
        const options = [...list.querySelectorAll('[role="option"]')];
        const index = options.indexOf(document.activeElement);
        if (event.key === 'Escape') {
            closeSelect(select);
            trigger.focus();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            options[(index + direction + options.length) % options.length]?.focus();
        }
    });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-custom-select]')) {
        document.querySelectorAll('[data-custom-select]').forEach(closeSelect);
    }
});

const toastRegion = document.createElement('div');
toastRegion.className = 'toast-region';
toastRegion.setAttribute('role', 'status');
toastRegion.setAttribute('aria-live', 'polite');
toastRegion.setAttribute('aria-atomic', 'true');
toastRegion.setAttribute('aria-hidden', 'true');
toastRegion.inert = true;
document.body.append(toastRegion);
let toastTimer;

const showToast = (message, actionLabel, action) => {
    window.clearTimeout(toastTimer);
    toastRegion.replaceChildren();
    toastRegion.inert = false;
    toastRegion.setAttribute('aria-hidden', 'false');
    const text = document.createElement('span');
    text.textContent = message;
    toastRegion.append(text);
    if (actionLabel && action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'toast-action';
        button.textContent = actionLabel;
        button.addEventListener('click', action, { once: true });
        toastRegion.append(button);
    }
    toastRegion.classList.add('is-visible');
    toastTimer = window.setTimeout(() => {
        toastRegion.classList.remove('is-visible');
        toastRegion.inert = true;
        toastRegion.setAttribute('aria-hidden', 'true');
        toastRegion.replaceChildren();
    }, 6000);
};

const postFavorite = async (form) => {
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Não foi possível atualizar seus favoritos.');
    return data;
};

const undoRemoval = (form, card, originalParent, originalNextSibling) => {
    const undoForm = form.cloneNode(true);
    undoForm.querySelector('[name="acao"]').value = 'adicionar';
    undoForm.removeAttribute('data-remove-card');
    postFavorite(undoForm)
        .then(() => {
            if (card && originalParent) {
                originalParent.hidden = false;
                originalParent.parentElement.querySelector('.favorites-empty-inline')?.remove();
                if (!document.querySelector('#favorites-query')?.value) {
                    document.querySelector('.favorites-tools')?.removeAttribute('hidden');
                }
                originalParent.insertBefore(card, originalNextSibling);
                const count = document.querySelector('#favorites-count');
                if (count) {
                    const total = document.querySelectorAll('[data-favorite-card]').length;
                    count.textContent = `${total} ${total === 1 ? 'filme' : 'filmes'}`;
                }
            }
            showToast('Filme restaurado aos favoritos.');
        })
        .catch((error) => showToast(error.message));
};

document.querySelectorAll('[data-favorite-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return;
        const action = form.querySelector('[name="acao"]');
        const removing = action.value === 'remover';
        const card = form.closest('[data-favorite-card]');
        const originalParent = card?.parentElement;
        const originalNextSibling = card?.nextSibling;
        button.disabled = true;
        try {
            const result = await postFavorite(form);
            if (removing && card) {
                await window.CineAnimations?.removeCard(card);
                card.remove();
                const count = document.querySelector('#favorites-count');
                if (count) {
                    const total = document.querySelectorAll('[data-favorite-card]').length;
                    count.textContent = `${total} ${total === 1 ? 'filme' : 'filmes'}`;
                    if (total === 0) {
                        const grid = document.querySelector('#favorites-grid');
                        const empty = document.createElement('section');
                        empty.className = 'panel empty-state favorites-empty-inline';
                        const searchQuery = document.querySelector('#favorites-query')?.value || '';
                        if (!searchQuery) {
                            document.querySelector('.favorites-tools')?.setAttribute('hidden', '');
                            const icon = document.createElement('span');
                            icon.className = 'empty-state-icon heart-empty-icon';
                            icon.setAttribute('aria-hidden', 'true');
                            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                            svg.setAttribute('viewBox', '0 0 48 48');
                            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                            path.setAttribute('d', 'M40.5 9.8a11 11 0 0 0-15.6 0L24 10.7l-.9-.9a11 11 0 0 0-15.6 15.6L24 42l16.5-16.6a11 11 0 0 0 0-15.6Z');
                            svg.append(path);
                            icon.append(svg);
                            empty.append(icon);
                        }
                        const title = document.createElement('h2');
                        const message = document.createElement('p');
                        title.textContent = searchQuery
                            ? 'Nenhum favorito encontrado'
                            : 'Sua lista está vazia';
                        message.textContent = searchQuery
                            ? 'Limpe sua busca para ver os outros favoritos.'
                            : 'Explore o catálogo e salve os filmes que quer assistir depois.';
                        empty.append(title, message);
                        if (searchQuery) {
                            const link = document.createElement('a');
                            link.className = 'btn btn-outline';
                            link.href = window.location.pathname;
                            link.textContent = 'Limpar busca';
                            empty.append(link);
                        } else {
                            const link = document.createElement('a');
                            link.className = 'btn btn-primary';
                            link.href = document.querySelector('.brand').href.replace(/index\.php$/, 'biblioteca-tmdb.php');
                            link.textContent = 'Explorar filmes';
                            empty.append(link);
                        }
                        grid.after(empty);
                        grid.hidden = true;
                    }
                }
                showToast(result.message, 'Desfazer', () => undoRemoval(form, card, originalParent, originalNextSibling));
                return;
            }
            if (removing) {
                action.value = 'adicionar';
                button.classList.remove('is-saved');
                button.setAttribute('aria-label', `Adicionar ${form.querySelector('[name="titulo"]').value} aos favoritos`);
                button.title = 'Adicionar aos favoritos';
                showToast(result.message, 'Desfazer', () => {
                    const undoForm = form.cloneNode(true);
                    undoForm.querySelector('[name="acao"]').value = 'adicionar';
                    postFavorite(undoForm)
                        .then(() => {
                            action.value = 'remover';
                            button.classList.add('is-saved');
                            button.setAttribute('aria-label', `Remover ${form.querySelector('[name="titulo"]').value} dos favoritos`);
                            showToast('Filme restaurado aos favoritos.');
                        })
                        .catch((error) => showToast(error.message));
                });
            } else {
                action.value = 'remover';
                button.classList.add('is-saved');
                button.setAttribute('aria-label', `Remover ${form.querySelector('[name="titulo"]').value} dos favoritos`);
                button.title = 'Remover dos favoritos';
                button.classList.remove('is-pop');
                requestAnimationFrame(() => button.classList.add('is-pop'));
                showToast(result.message);
            }
        } catch (error) {
            showToast(error.message || 'Não foi possível atualizar seus favoritos.');
        } finally {
            button.disabled = false;
        }
    });
});

document.querySelector('#movie-filters')?.addEventListener('submit', () => {
    const results = document.querySelector('#movie-results');
    if (!results) return;
    results.setAttribute('aria-busy', 'true');
    results.replaceChildren(...Array.from({ length: 10 }, () => {
        const skeleton = document.createElement('div');
        skeleton.className = 'tmdb-skeleton';
        skeleton.setAttribute('aria-hidden', 'true');
        return skeleton;
    }));
});
