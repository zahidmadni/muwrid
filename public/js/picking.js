// Picking: scan a SKU or barcode to confirm one unit of the matching line (same pattern as receiving.js).
(() => {
    const form = document.querySelector('[data-pick-form]');
    if (!form) return;
    const scan = form.querySelector('[data-pick-scan]');
    const message = form.querySelector('[data-pick-message]');
    const lines = Array.from(form.querySelectorAll('[data-pick-line]'));
    const say = (text, bad) => {
        if (!message) return;
        message.textContent = text;
        message.classList.toggle('is-error', !!bad);
    };
    const mark = line => {
        const input = line.querySelector('[data-pick-count]');
        line.classList.toggle('is-done', Number(input.value || 0) >= Number(line.dataset.quantity));
    };
    lines.forEach(line => {
        mark(line);
        line.addEventListener('input', () => mark(line));
    });
    scan?.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const code = scan.value.trim().toLowerCase();
        scan.value = '';
        if (!code) return;
        const matches = lines.filter(candidate => candidate.dataset.codes.split('|').includes(code));
        const line = matches.find(candidate => Number(candidate.querySelector('[data-pick-count]').value || 0) < Number(candidate.dataset.quantity)) || matches[0];
        lines.forEach(candidate => candidate.classList.remove('is-scanned'));
        if (!line) {
            say(scan.dataset.unknown.replace(':code', code), true);
            return;
        }
        const input = line.querySelector('[data-pick-count]');
        const name = line.querySelector('strong').textContent;
        line.classList.add('is-scanned');
        line.scrollIntoView({block: 'center', behavior: 'smooth'});
        if (Number(input.value || 0) >= Number(line.dataset.quantity)) {
            say(scan.dataset.done.replace(':product', name), true);
        } else {
            input.value = Number(input.value || 0) + 1;
            mark(line);
            say(scan.dataset.found.replace(':product', name).replace(':count', `${input.value} / ${line.dataset.quantity}`));
        }
        scan.focus();
    });
    document.addEventListener('submit', event => {
        const button = event.submitter;
        if (button?.dataset.confirm && !window.confirm(button.dataset.confirm)) event.preventDefault();
    });
})();
