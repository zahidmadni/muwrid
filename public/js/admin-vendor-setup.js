{
    const form = document.querySelector('[data-vendor-create] form');
    const revealField = (field) => {
        const panel = field.closest('[data-intake-panel]');
        if (panel?.hidden) form.querySelector('[aria-controls="' + panel.id + '"]').click();
    };

    if (form) {
        const tabList = form.querySelector('[data-intake-tabs]');
        const tabs = [...tabList.querySelectorAll('[data-intake-tab]')];
        const panels = [...form.querySelectorAll('[data-intake-panel]')];

        const selectPanel = (id) => {
            panels.forEach((panel) => { panel.hidden = panel.id !== id; });
            tabs.forEach((tab) => tab.setAttribute('aria-pressed', String(tab.getAttribute('aria-controls') === id)));
        };

        tabs.forEach((tab) => tab.addEventListener('click', () => {
            selectPanel(tab.getAttribute('aria-pressed') === 'true' ? undefined : tab.getAttribute('aria-controls'));
        }));
        selectPanel(panels.find((panel) => panel.hasAttribute('data-intake-error'))?.id);
        tabList.hidden = false;

        const password = form.elements.password;
        const confirmation = form.elements.password_confirmation;
        const tools = form.querySelector('[data-password-tools]');
        const feedback = tools.querySelector('[data-password-feedback]');
        const toggle = tools.querySelector('[data-toggle-password]');
        const deferred = form.querySelector('[data-portal-deferred]');
        const passwordFields = form.querySelectorAll('[data-portal-password-field]');
        const copyFields = form.querySelector('[data-copy-fields]');

        const checkConfirmation = () => {
            const mismatch = confirmation.value && confirmation.value !== password.value;
            const message = mismatch ? feedback.dataset.mismatch : '';
            confirmation.setCustomValidity(message);
            feedback.textContent = message;
        };

        const updatePortalMode = () => {
            const enabled = form.elements.is_active.value === '1';
            for (const field of [password, confirmation]) {
                field.disabled = !enabled;
                field.required = enabled;
            }
            passwordFields.forEach((field) => { field.hidden = !enabled; });
            tools.hidden = !enabled;
            deferred.hidden = enabled;
            checkConfirmation();
        };

        form.querySelector('[data-generate-password]').addEventListener('click', () => {
            const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
            let generated;
            do {
                generated = Array.from(crypto.getRandomValues(new Uint8Array(24)), (byte) => alphabet[byte & 63]).join('');
            } while (!/[A-Z]/.test(generated) || !/[a-z]/.test(generated) || !/[0-9]/.test(generated));

            password.value = generated;
            confirmation.value = generated;
            checkConfirmation();
            feedback.textContent = feedback.dataset.generated;
        });
        toggle.addEventListener('click', () => {
            const reveal = password.type === 'password';
            password.type = confirmation.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(reveal));
            toggle.textContent = reveal ? toggle.dataset.hide : toggle.dataset.show;
        });
        password.addEventListener('input', checkConfirmation);
        confirmation.addEventListener('input', checkConfirmation);
        for (const option of form.elements.is_active) option.addEventListener('change', updatePortalMode);
        updatePortalMode();

        const paste = form.querySelector('[data-vendor-paste]');
        const pasteRow = paste.querySelector('[data-paste-row]');
        const pasteResult = paste.querySelector('[data-paste-result]');
        const launcher = form.querySelector('[data-vendor-launch]');
        const editor = form.querySelector('[data-vendor-editor]');
        const importManual = form.querySelector('[data-import-manual]');
        const importConfirmation = form.querySelector('[data-import-confirmation]');

        const showEditor = (field) => {
            launcher.hidden = true;
            paste.hidden = true;
            editor.hidden = false;
            field.focus();
        };

        form.querySelector('[data-start-manual]').addEventListener('click', () => showEditor(form.elements.name_en));
        importManual.addEventListener('click', () => showEditor(form.elements.name_en));
        form.querySelector('[data-start-import]').addEventListener('click', () => {
            launcher.hidden = true;
            importManual.hidden = false;
            paste.hidden = false;
            pasteRow.focus();
        });
        if (!editor.hasAttribute('data-resume')) {
            launcher.hidden = false;
            editor.hidden = true;
        }

        const targets = ['name_en', 'name_ar', 'contact_name', 'mobile', 'email'].map((name) => form.elements.namedItem(name));
        const numbers = new Intl.NumberFormat(document.documentElement.lang);

        paste.querySelector('[data-paste-apply]').addEventListener('click', () => {
            const rows = pasteRow.value.split(/\r?\n/).filter((row) => row.trim());
            const cells = rows[0]?.split('\t').map((cell) => cell.trim()) ?? [];
            if (rows.length !== 1 || cells.length !== targets.length) {
                pasteResult.textContent = pasteResult.dataset.invalid;
                pasteRow.focus();
                return;
            }

            const entries = targets.map((field, index) => ({field, value: cells[index]}))
                .filter(({field, value}) => value && !field.value.trim());
            if (entries.some(({field, value}) => field.maxLength >= 0 && value.length > field.maxLength)) {
                pasteResult.textContent = pasteResult.dataset.long;
                pasteRow.focus();
                return;
            }

            entries.forEach(({field, value}) => {
                field.value = value;
                field.dispatchEvent(new Event('input', {bubbles: true}));
            });
            const message = entries.length
                ? pasteResult.dataset.applied.replace(':count', numbers.format(entries.length))
                : pasteResult.dataset.noChange;
            if (!editor.hidden) {
                pasteResult.textContent = message;
                return;
            }
            if (!entries.length) {
                pasteResult.textContent = message;
                pasteRow.focus();
                return;
            }
            importConfirmation.textContent = message;
            showEditor(targets.find((field) => !field.value.trim() || !field.validity.valid) || form.elements.status);
        });
        const pasteShortcut = form.querySelector('[data-paste-jump]');
        pasteShortcut.hidden = false;
        pasteShortcut.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
            event.preventDefault();
            importManual.hidden = true;
            paste.hidden = false;
            pasteRow.focus({preventScroll: true});
            paste.scrollIntoView({block: 'center'});
        });

        copyFields.querySelectorAll('button').forEach((button) => {
            const source = form.elements.namedItem(button.dataset.copySource);
            const target = form.elements.namedItem(button.dataset.copyTarget);
            const update = () => { button.disabled = !source.value.trim(); };
            source.addEventListener('input', update);
            button.addEventListener('click', () => {
                target.value = source.value.trim();
                target.focus();
            });
            update();
        });
        copyFields.hidden = false;

        let reportingInvalid = false;
        form.addEventListener('invalid', (event) => {
            if (reportingInvalid) return;
            revealField(event.target);
            reportingInvalid = true;
            queueMicrotask(() => { reportingInvalid = false; });
        }, true);

        const nextRequired = form.querySelector('[data-next-required]');
        const readiness = form.querySelector('[data-vendor-readiness]');
        const edited = new WeakSet();
        let pending = [];

        const focusField = (field) => {
            revealField(field);
            field.focus({preventScroll: true});
            field.scrollIntoView({block: 'center'});
        };

        const refreshChecklist = (event) => {
            if (event?.type === 'input' || event?.type === 'change') edited.add(event.target);
            const required = [...form.querySelectorAll('[required]:enabled')];
            pending = required.filter((field) => !field.value.trim() || !field.validity.valid
                || (field.getAttribute('aria-invalid') === 'true' && !edited.has(field)));
            const complete = required.length - pending.length;
            readiness.textContent = readiness.dataset.template
                .replace(':complete', numbers.format(complete))
                .replace(':total', numbers.format(required.length));
            nextRequired.hidden = !pending.length;
        };

        nextRequired.addEventListener('click', () => {
            if (pending.length) focusField(pending[0]);
        });
        form.addEventListener('input', refreshChecklist);
        form.addEventListener('change', refreshChecklist);
        form.querySelector('[data-generate-password]').addEventListener('click', () => {
            edited.add(password);
            edited.add(confirmation);
            refreshChecklist();
        });
        refreshChecklist();
        readiness.hidden = false;
    }

    const finder = document.querySelector('[data-vendor-finder]');

    if (finder) {
        const form = finder.closest('form');
        const query = finder.querySelector('[data-finder-query]');
        const results = finder.querySelector('[data-finder-results]');
        const status = finder.querySelector('[data-finder-status]');
        const normalize = (value) => value.normalize('NFKD').replace(/\p{M}/gu, '').trim().toLocaleLowerCase();
        const fields = [...form.querySelectorAll('.vendor-folio-fields label[for], .vendor-location-label')]
            .map((label) => {
                const location = label.closest('[data-location]');
                const field = location?.querySelector('summary') ?? document.getElementById(label.htmlFor);
                return {
                    field,
                    label: label.textContent.replace(/\s*\*\s*$/, '').trim(),
                    section: label.closest('section').querySelector('h2').textContent.trim(),
                };
            })
            .filter(({field}) => field);
        let matches = [];
        let index = -1;

        const close = () => {
            results.hidden = true;
            status.textContent = '';
            query.setAttribute('aria-expanded', 'false');
            query.removeAttribute('aria-activedescendant');
            index = -1;
        };

        const select = (match) => {
            query.value = '';
            close();
            revealField(match.field);
            match.field.focus({preventScroll: true});
            match.field.scrollIntoView({block: 'center'});
        };

        const render = () => {
            const term = normalize(query.value);
            matches = term
                ? fields.filter(({field, label, section}) => !field.closest('[hidden]:not([data-intake-panel])') &&
                    normalize(`${label} ${section}`).includes(term)).slice(0, 9)
                : [];
            if (!matches.length) {
                close();
                status.textContent = term ? status.dataset.empty : '';
                return;
            }
            status.textContent = '';

            index = -1;
            query.removeAttribute('aria-activedescendant');
            results.replaceChildren(...matches.map((match, position) => {
                const item = document.createElement('li');
                const section = document.createElement('small');
                item.id = `vendor-field-result-${position}`;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', 'false');
                item.textContent = match.label;
                section.textContent = match.section;
                item.append(section);
                item.addEventListener('pointerdown', (event) => event.preventDefault());
                item.addEventListener('click', () => select(match));
                return item;
            }));
            results.hidden = false;
            query.setAttribute('aria-expanded', 'true');
        };

        query.addEventListener('input', render);
        query.addEventListener('focus', render);
        query.addEventListener('blur', close);
        query.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (!results.hidden) select(matches[Math.max(0, index)]);
            } else if (['ArrowDown', 'ArrowUp'].includes(event.key) && !results.hidden) {
                event.preventDefault();
                const direction = event.key === 'ArrowDown' ? 1 : -1;
                index = index < 0 && direction < 0 ? matches.length - 1 : (index + direction + matches.length) % matches.length;
                [...results.children].forEach((item, position) => item.setAttribute('aria-selected', String(index === position)));
                const active = results.children[index];
                query.setAttribute('aria-activedescendant', active.id);
                active.scrollIntoView({block: 'nearest'});
            }
        });
        document.addEventListener('keydown', (event) => {
            if (query.closest('[hidden]') || event.key !== '/' || event.altKey || event.ctrlKey || event.metaKey || event.defaultPrevented
                || (event.target instanceof Element && event.target.closest('input, textarea, select, [contenteditable], [role="combobox"]'))) return;
            event.preventDefault();
            query.focus();
        });
        finder.hidden = false;
    }
}
