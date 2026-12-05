(() => {
  const template = document.getElementById('searchable-select-template');
  if (!template || typeof HTMLElement.prototype.showPopover !== 'function') return;

  const popup = template.content.firstElementChild.cloneNode(true);
  const search = popup.querySelector('.searchable-select-query');
  const results = popup.querySelector('.searchable-select-options');
  const empty = popup.querySelector('.searchable-select-empty');
  const defaultLabel = popup.getAttribute('aria-label');
  let select = null;

  const canSearch = element => element instanceof HTMLSelectElement
    && !element.multiple && element.size <= 1 && !element.matches(':disabled');

  const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase();

  const position = () => {
    if (!select) return;
    const rect = select.getBoundingClientRect();
    if (!rect.width || !rect.height) {
      close(false);
      return;
    }

    const below = window.innerHeight - rect.bottom;
    const above = rect.top;
    const opensBelow = below >= Math.min(290, above);
    const width = Math.min(Math.max(rect.width, 190), window.innerWidth - 16);
    const start = getComputedStyle(select).direction === 'rtl' ? rect.right - width : rect.left;
    popup.style.width = `${width}px`;
    popup.style.left = `${Math.max(8, Math.min(start, window.innerWidth - width - 8))}px`;
    popup.style.setProperty('--select-options-height', `${Math.max(32, Math.min(220, (opensBelow ? below : above) - 62))}px`);
    popup.style.top = opensBelow ? `${rect.bottom + 4}px` : 'auto';
    popup.style.bottom = opensBelow ? 'auto' : `${window.innerHeight - rect.top + 4}px`;
  };

  const close = (restoreFocus = true) => {
    if (!select) return;
    const trigger = select;
    select = null;
    popup.hidePopover();
    popup.remove();
    if (restoreFocus) trigger.focus({ preventScroll: true });
  };

  const choose = option => {
    const trigger = select;
    if (!option || option.closest('select') !== trigger || option.matches(':disabled')) return;
    const changed = trigger.selectedIndex !== option.index;
    trigger.selectedIndex = option.index;
    close();
    if (changed) {
      trigger.dispatchEvent(new Event('input', { bubbles: true }));
      trigger.dispatchEvent(new Event('change', { bubbles: true }));
    }
  };

  const render = () => {
    const query = normalize(search.value.trim());
    const options = Array.from(select.options).filter(option =>
      !option.matches(':disabled') && !option.hidden && !option.parentElement.hidden && normalize(option.label).includes(query)
    );
    results.replaceChildren(...options.map(option => {
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'searchable-select-option';
      item.textContent = option.label;
      if (option.selected) item.setAttribute('aria-current', 'true');
      item.addEventListener('click', () => choose(option));
      return item;
    }));
    results.scrollTop = 0;
    empty.textContent = options.length ? '' : empty.dataset.message;
  };

  const open = trigger => {
    if (select === trigger) return;
    close(false);
    trigger.focus({ preventScroll: true });
    select = trigger;
    const label = trigger.getAttribute('aria-label') || trigger.labels?.[0]?.firstChild?.textContent.trim();
    popup.setAttribute('aria-label', label || defaultLabel);
    (trigger.closest('dialog[open]') || document.body).append(popup);
    search.value = '';
    render();
    popup.showPopover();
    position();
    search.focus({ preventScroll: true });
  };

  document.addEventListener('pointerdown', event => {
    if (popup.contains(event.target)) return;
    if (event.button === 0 && canSearch(event.target)) {
      event.preventDefault();
      if (select === event.target) close();
      else open(event.target);
    } else {
      close(false);
    }
  }, true);

  document.addEventListener('click', event => {
    if (!canSearch(event.target)) return;
    event.preventDefault();
    if (event.detail === 0) open(event.target);
  });

  document.addEventListener('keydown', event => {
    if (select && popup.contains(event.target)) {
      const options = Array.from(results.children);
      const index = options.indexOf(document.activeElement);
      if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();
      } else if (event.key === 'Tab') {
        close();
      } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (event.key === 'ArrowUp' && index <= 0) {
          if (index === 0) search.focus();
          else options.at(-1)?.focus();
        } else {
          options[Math.min(index + 1, options.length - 1)]?.focus();
        }
      } else if (event.key === 'Enter' && event.target === search && !event.isComposing) {
        event.preventDefault();
        options[0]?.click();
      }
      return;
    }
    if (canSearch(event.target) && ['Enter', ' ', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
      event.preventDefault();
      open(event.target);
    }
  }, true);

  search.addEventListener('input', render);
  document.addEventListener('scroll', event => {
    if (!popup.contains(event.target)) position();
  }, true);
  window.addEventListener('resize', position);
})();
