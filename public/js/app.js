document.addEventListener('DOMContentLoaded', () => {
  const sidebarButtons = [...document.querySelectorAll('[data-sidebar-toggle]')];
  const mobileSidebar = () => window.matchMedia('(max-width: 800px)').matches;
  const syncSidebarMode = () => {
    if (mobileSidebar()) document.body.classList.remove('sidebar-collapsed');
    else document.body.classList.remove('sidebar-open');
    const expanded = mobileSidebar()
      ? document.body.classList.contains('sidebar-open')
      : !document.body.classList.contains('sidebar-collapsed');
    sidebarButtons.forEach(button => button.setAttribute('aria-expanded', String(expanded)));
  };
  syncSidebarMode();
  window.addEventListener('resize', syncSidebarMode);
  sidebarButtons.forEach(button => button.addEventListener('click', () => {
    if (mobileSidebar()) {
      const open = document.body.classList.toggle('sidebar-open');
      button.setAttribute('aria-expanded', String(open));
    } else {
      document.body.classList.remove('sidebar-open');
      const compact = document.body.classList.toggle('sidebar-collapsed');
      button.setAttribute('aria-expanded', String(!compact));
    }
  }));
  const closeSidebar = () => {
    document.body.classList.remove('sidebar-open');
    const expanded = !mobileSidebar() && !document.body.classList.contains('sidebar-collapsed');
    sidebarButtons.forEach(button => button.setAttribute('aria-expanded', String(expanded)));
  };
  document.querySelectorAll('[data-sidebar-close]').forEach(b => b.addEventListener('click', closeSidebar));
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    closeSidebar();
    document.querySelectorAll('[data-admin-account-menu]').forEach(menu => {
      menu.classList.remove('is-open');
      menu.querySelector('[data-account-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    });
  });
  document.querySelectorAll('[data-password-toggle]').forEach(b => b.addEventListener('click', () => {
    const input = b.parentElement.querySelector('input');
    input.type = input.type === 'password' ? 'text' : 'password';
    b.setAttribute('aria-label', input.type === 'password' ? b.dataset.showLabel : b.dataset.hideLabel);
  }));
  document.querySelectorAll('[data-dismiss]').forEach(b => b.addEventListener('click', () => b.closest('.alert').remove()));
  document.querySelectorAll('[data-dialog-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.dialogOpen)?.showModal()));
  document.querySelectorAll('[data-dialog-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
  document.querySelectorAll('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) { const r = d.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close(); } }));
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); }));
  document.querySelectorAll('form[method="POST"]:not([data-confirm])').forEach(f => f.addEventListener('submit', () => {
    const button = f.querySelector('button[type="submit"], button:not([type])');
    if (button) { button.disabled = true; setTimeout(() => { button.disabled = false; }, 6000); }
  }));
});

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-admin-global-search]').forEach(form => {
    const input = form.querySelector('input[type="search"]');
    const panel = form.querySelector('.admin-search-results');
    if (!input || !panel) return;
    let timer;
    let controller;
    const close = () => {
      panel.hidden = true;
      panel.replaceChildren();
      input.setAttribute('aria-expanded', 'false');
    };
    const message = text => {
      const item = document.createElement('div');
      item.className = 'admin-search-message';
      item.setAttribute('role', 'status');
      item.textContent = text;
      panel.replaceChildren(item);
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    };
    input.addEventListener('input', () => {
      window.clearTimeout(timer);
      controller?.abort();
      const query = input.value.trim();
      if (query.length < 2) {
        if (query.length) message(form.dataset.searchHint);
        else close();
        return;
      }
      message(form.dataset.searching);
      timer = window.setTimeout(async () => {
        controller = new AbortController();
        const url = new URL(form.dataset.searchUrl, window.location.origin);
        url.searchParams.set('q', query);
        try {
          const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
          if (!response.ok) throw new Error('Search request failed');
          const { results = [] } = await response.json();
          if (!results.length) return message(form.dataset.noResults);
          const fragment = document.createDocumentFragment();
          results.forEach(result => {
            const link = document.createElement('a');
            link.className = 'admin-search-result';
            link.href = result.url;
            link.setAttribute('role', 'option');
            const type = document.createElement('span');
            type.className = 'admin-search-result-type';
            type.textContent = result.type;
            const copy = document.createElement('span');
            copy.className = 'admin-search-result-copy';
            const title = document.createElement('strong');
            title.textContent = result.title;
            const subtitle = document.createElement('small');
            subtitle.textContent = result.subtitle || '';
            copy.append(title, subtitle);
            link.append(type, copy);
            fragment.append(link);
          });
          panel.replaceChildren(fragment);
          panel.hidden = false;
          input.setAttribute('aria-expanded', 'true');
        } catch (error) {
          if (error.name !== 'AbortError') message(form.dataset.noResults);
        }
      }, 180);
    });
    form.addEventListener('submit', event => event.preventDefault());
    input.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    document.addEventListener('click', event => { if (!form.contains(event.target)) close(); });
  });

  document.querySelectorAll('[data-admin-account-menu]').forEach(menu => {
    const button = menu.querySelector('[data-account-menu-toggle]');
    if (!button) return;
    button.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      button.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', event => {
      if (!menu.contains(event.target)) {
        menu.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
      }
    });
  });

  document.addEventListener('keydown', event => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      const input = document.querySelector('[data-admin-global-search] input[type="search"]');
      if (input) { event.preventDefault(); input.focus(); }
    }
  });
});

// Limit role choices to the selected company when a platform administrator adds a user.
document.addEventListener('DOMContentLoaded', () => {
  const company = document.querySelector('[data-company-select]');
  const newCompany = document.querySelector('[data-new-company]');
  const roles = document.querySelector('[data-role-select]');
  if (!company || !roles) return;
  const updateRoles = () => {
    const creating = Boolean(newCompany?.value.trim());
    roles.disabled = creating;
    roles.required = !creating;
    company.required = !creating;
    [...roles.options].forEach(option => {
      if (!option.value) return;
      const allowed = option.dataset.company === company.value;
      option.disabled = !allowed;
      option.hidden = !allowed;
      if (!allowed && option.selected) roles.value = '';
    });
  };
  company.addEventListener('change', updateRoles);
  newCompany?.addEventListener('input', updateRoles);
  updateRoles();
});
