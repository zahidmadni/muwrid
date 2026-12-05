const locations = document.querySelector('[data-vendor-locations]');

if (locations) {
    const pickers = [...locations.querySelectorAll('[data-location]')].map((root) => ({
        field: root.dataset.location,
        details: root.querySelector('details'),
        summary: root.querySelector('summary'),
        value: root.querySelector('[data-location-value]'),
        label: root.querySelector('[data-location-selection]'),
        search: root.querySelector('[data-location-search]'),
        clear: root.querySelector('[data-location-clear]'),
        results: root.querySelector('[data-location-results]'),
        feedback: root.querySelector('[data-location-feedback]'),
    }));
    const [country, city] = pickers;

    const setSelection = (picker, option) => {
        picker.value.value = option?.id ?? '';
        picker.label.textContent = option?.label ?? picker.label.dataset.placeholder;
        picker.clear.hidden = !picker.value.value;
    };

    const select = (picker, option) => {
        if (picker === country && country.value.value !== String(option?.id ?? '')) {
            city.details.open = false;
            setSelection(city, null);
            city.summary.setAttribute('aria-disabled', String(!option));
        }
        setSelection(picker, option);
        picker.details.open = false;
        picker.summary.focus();
    };

    const load = async (picker, controller) => {
        const url = new URL(locations.dataset.url, window.location.href);
        url.searchParams.set('search', picker.search.value.trim());
        if (picker === city) url.searchParams.set('country_id', country.value.value);

        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: controller.signal});
            if (!response.ok) throw new Error('Location lookup failed');
            const options = await response.json();
            if (controller.signal.aborted) return;

            picker.feedback.textContent = options.length ? '' : locations.dataset.empty;
            picker.results.replaceChildren(...options.map((option) => {
                const item = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = option.label;
                if (option.region) {
                    const region = document.createElement('small');
                    region.textContent = option.region;
                    button.append(region);
                }
                button.addEventListener('click', () => select(picker, option));
                item.append(button);
                return item;
            }));
        } catch {
            if (!controller.signal.aborted) picker.feedback.textContent = locations.dataset.failed;
        }
    };

    pickers.forEach((picker) => {
        let timer;
        let controller;
        const cancel = () => {
            clearTimeout(timer);
            controller?.abort();
        };
        const schedule = (delay) => {
            cancel();
            const request = new AbortController();
            controller = request;
            picker.feedback.textContent = locations.dataset.loading;
            picker.results.replaceChildren();
            timer = setTimeout(() => load(picker, request), delay);
        };

        picker.summary.addEventListener('click', (event) => {
            if (picker === city && !country.value.value) event.preventDefault();
        });
        picker.details.addEventListener('toggle', () => {
            if (!picker.details.open) {
                cancel();
                return;
            }
            if (picker === city && !country.value.value) {
                picker.details.open = false;
                return;
            }

            pickers.filter((other) => other !== picker).forEach((other) => { other.details.open = false; });
            picker.search.value = '';
            picker.clear.hidden = !picker.value.value;
            picker.search.focus();
            schedule(0);
        });
        picker.search.addEventListener('input', () => schedule(180));
        picker.clear.addEventListener('click', () => select(picker, null));
        picker.details.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && picker.details.open) {
                picker.details.open = false;
                picker.summary.focus();
                event.preventDefault();
            } else if (event.target === picker.search && event.key === 'Enter') {
                event.preventDefault();
                picker.results.querySelector('button')?.focus();
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const results = [...picker.results.querySelectorAll('button')];
                const index = results.indexOf(event.target);
                if (index < 0 && event.target !== picker.search) return;

                const next = event.key === 'ArrowDown'
                    ? results[index + 1]
                    : (index > 0 ? results[index - 1] : picker.search);
                if (next) {
                    next.focus();
                    event.preventDefault();
                }
            }
        });
    });

    document.addEventListener('click', (event) => {
        pickers.forEach(({details}) => {
            if (!details.contains(event.target)) details.open = false;
        });
    });
}
