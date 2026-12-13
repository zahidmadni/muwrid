// Warehouse receiving (GRN): barcode/SKU scanning, live line tallies, warehouse-filtered locations.
(() => {
    const form = document.querySelector('[data-grn-form]');
    if (!form) return;
    const scan = form.querySelector('[data-grn-scan]');
    const plusOne = form.querySelector('[data-grn-plus-one]');
    const message = form.querySelector('[data-grn-message]');
    const warehouse = form.querySelector('[data-grn-warehouse]');
    const lines = Array.from(form.querySelectorAll('[data-grn-line]'));

    const tally = line => {
        const value = name => Number(line.querySelector(`[data-grn-count="${name}"]`).value || 0);
        const counted = value('accepted') + value('damaged') + value('incorrect') + value('missing');
        const expected = Number(line.dataset.expected);
        const out = line.querySelector('[data-grn-tally]');
        out.textContent = `${out.dataset.label}: ${counted} / ${expected}`;
        line.classList.toggle('is-off', counted !== expected);
    };
    lines.forEach(line => {
        tally(line);
        line.addEventListener('input', event => event.target.matches('[data-grn-count]') && tally(line));
    });

    const syncLocations = () => {
        const chosen = warehouse?.value || '';
        form.querySelectorAll('[data-grn-location]').forEach(select => {
            select.querySelectorAll('option[data-warehouse]').forEach(option => {
                option.hidden = option.disabled = option.dataset.warehouse !== chosen;
            });
            if (select.selectedOptions[0]?.disabled) select.value = '';
        });
    };
    warehouse?.addEventListener('change', syncLocations);
    syncLocations();

    const say = (text, bad) => {
        message.textContent = text;
        message.classList.toggle('is-error', !!bad);
    };
    scan?.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const code = scan.value.trim().toLowerCase();
        scan.value = '';
        if (!code) return;
        const line = lines.find(candidate => candidate.dataset.codes.split('|').includes(code));
        lines.forEach(candidate => candidate.classList.remove('is-scanned'));
        if (!line) {
            say(scan.dataset.unknown.replace(':code', code), true);
            return;
        }
        const accepted = line.querySelector('[data-grn-count="accepted"]');
        line.classList.add('is-scanned');
        line.scrollIntoView({block: 'center', behavior: 'smooth'});
        say(scan.dataset.found.replace(':product', line.querySelector('strong').textContent));
        if (plusOne?.checked) {
            accepted.value = Number(accepted.value || 0) + 1;
            tally(line);
            scan.focus();
        } else {
            accepted.focus();
            accepted.select();
        }
    });

    form.addEventListener('submit', event => {
        const button = event.submitter;
        if (button?.dataset.confirm && !window.confirm(button.dataset.confirm)) event.preventDefault();
    });
})();
