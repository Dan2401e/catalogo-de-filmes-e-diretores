document.querySelectorAll('form[data-auth-form]').forEach((form) => {
    const fields = [...form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"])')];
    const errorFor = (field) => document.getElementById(`${field.name.replaceAll('-', '_')}-erro`);

    const setError = (field, message) => {
        const error = errorFor(field);
        if (error) error.textContent = message;
        if (message) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
    };

    const validate = (field) => {
        let message = '';
        if (field.required && !field.value.trim()) {
            message = 'Este campo é obrigatório.';
        } else if (field.type === 'email' && field.value && !field.validity.valid) {
            message = 'Informe um endereço de e-mail válido.';
        } else if (field.name === 'usuario' && field.value && !/^[A-Za-z0-9_.-]{3,60}$/.test(field.value)) {
            message = 'Use de 3 a 60 letras, números, ponto, hífen ou sublinhado.';
        } else if (field.name === 'senha' && form.dataset.authForm === 'register' && field.value) {
            const groups = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^a-zA-Z0-9]/].filter((pattern) => pattern.test(field.value)).length;
            if (field.value.length < 10 || new TextEncoder().encode(field.value).length > 72 || groups < 3) {
                message = 'Use 10 a 72 caracteres e combine pelo menos 3 grupos: maiúsculas, minúsculas, números e símbolos.';
            }
        } else if (field.name === 'confirmar_senha' && field.value !== form.elements.senha?.value) {
            message = 'As senhas não coincidem.';
        }

        setError(field, message);
        return message === '';
    };

    fields.forEach((field) => {
        field.addEventListener('input', () => validate(field));
        field.addEventListener('blur', () => validate(field));
    });

    const password = form.querySelector('input[type="password"]');
    const capsLockStatus = password ? document.getElementById('caps-lock-status') : null;
    if (password && capsLockStatus) {
        ['keydown', 'keyup'].forEach((eventName) => {
            password.addEventListener(eventName, (event) => {
                capsLockStatus.textContent = event.getModifierState('CapsLock') ? 'Caps Lock está ativado.' : '';
            });
        });
        password.addEventListener('blur', () => {
            capsLockStatus.textContent = '';
        });
    }

    form.addEventListener('submit', (event) => {
        const valid = fields.map(validate).every(Boolean) && form.checkValidity();
        if (!valid) {
            event.preventDefault();
            fields.find((field) => field.getAttribute('aria-invalid') === 'true')?.focus();
            return;
        }

        const submit = form.querySelector('.auth-submit');
        if (!submit) return;
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.querySelector('.auth-submit-label').textContent = form.dataset.loadingLabel || 'Enviando...';
    });
});
