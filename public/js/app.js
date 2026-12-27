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
  const setNavDisclosure = (button, panel, expanded) => {
    if (!expanded && panel.contains(document.activeElement)) button.focus();
    button.setAttribute('aria-expanded', String(expanded));
    panel.inert = !expanded;
  };
  document.querySelectorAll('.sidebar').forEach(sidebar => {
    const disclosures = sidebar.querySelectorAll('[data-nav-disclosure]');
    disclosures.forEach(button => button.addEventListener('click', () => {
      const panel = document.getElementById(button.getAttribute('aria-controls'));
      if (!panel) return;
      const expanded = button.getAttribute('aria-expanded') !== 'true';
      if (expanded) {
        const parentPanel = button.closest('.admin-subnav-panel');
        disclosures.forEach(other => {
          if (other === button || other.getAttribute('aria-expanded') !== 'true') return;
          if (other.closest('.admin-subnav-panel') !== parentPanel) return;
          const otherPanel = document.getElementById(other.getAttribute('aria-controls'));
          if (otherPanel) setNavDisclosure(other, otherPanel, false);
        });
      }
      setNavDisclosure(button, panel, expanded);
    }));
  });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    closeSidebar();
    document.querySelectorAll('[data-admin-account-menu], [data-topbar-disclosure]').forEach(menu => {
      menu.classList.remove('is-open');
      menu.querySelector('[data-account-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    });
  });
  document.querySelectorAll('[data-copy]').forEach(button => {
    // Icon buttons keep their icon and change the tooltip; the others change their text.
    const icon = button.querySelector('svg');
    const label = icon ? button.title : button.textContent;
    const say = (text, done) => {
      button.classList.toggle('is-copied', done);
      if (!icon) button.textContent = text;
      else { button.title = text; button.setAttribute('aria-label', text); }
    };
    let timer;
    button.addEventListener('click', async () => {
      const source = document.querySelector(button.dataset.copy);
      const text = (source.value ?? source.textContent).trim();
      let copied = false;
      try {
        await navigator.clipboard.writeText(text);
        copied = true;
      } catch {
        // The clipboard API only exists on https and localhost, so fall back to a hidden field.
        const field = document.createElement('textarea');
        field.value = text;
        field.style.cssText = 'position:fixed;opacity:0';
        (button.closest('dialog') ?? document.body).append(field);
        field.select();
        copied = document.execCommand('copy');
        field.remove();
        button.focus();
      }
      if (!copied) return;
      say(button.dataset.copiedLabel, true);
      clearTimeout(timer);
      timer = setTimeout(() => say(label, false), 2000);
    });
  });
  document.querySelectorAll('[data-password-toggle]').forEach(b => b.addEventListener('click', () => {
    const input = b.parentElement.querySelector('input');
    input.type = input.type === 'password' ? 'text' : 'password';
    b.setAttribute('aria-label', input.type === 'password' ? b.dataset.showLabel : b.dataset.hideLabel);
  }));
  document.querySelectorAll('[data-permission-picker], [data-permission-group]').forEach(group => {
    const button = group.querySelector('[data-permission-select-all]');
    const choices = Array.from(group.querySelectorAll('input[type="checkbox"]'));
    if (!button || !choices.length) return;

    const allSelected = () => choices.every(choice => choice.checked);
    const updateLabel = () => {
      button.textContent = allSelected() ? button.dataset.clearLabel : button.dataset.selectLabel;
    };

    button.addEventListener('click', () => {
      const selected = !allSelected();
      choices.forEach(choice => { choice.checked = selected; });
      group.querySelectorAll('[data-permission-group]').forEach(section => section.dispatchEvent(new Event('change')));
      group.dispatchEvent(new Event('change', { bubbles: true }));
    });
    group.addEventListener('change', updateLabel);
    updateLabel();
    button.hidden = false;
  });
  document.querySelectorAll('[data-dismiss]').forEach(b => b.addEventListener('click', () => b.closest('.alert').remove()));
  document.querySelectorAll('[data-dialog-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.dialogOpen)?.showModal()));
  document.querySelectorAll('[data-dialog-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
  document.querySelectorAll('dialog[data-dialog-auto-open]').forEach(dialog => dialog.showModal());
  document.querySelectorAll('dialog:not([data-dialog-manual-dismiss])').forEach(d => d.addEventListener('click', e => { if (e.target === d) { const r = d.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close(); } }));
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    if (form.hasAttribute('data-confirm')) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
      return;
    }
    if (form.method !== 'post') return;
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (button) {
      button.disabled = true;
      if (form.dataset.busyLabel) {
        // Slow steps, such as opening a payment page, say so and stay locked until the page changes.
        button.textContent = form.dataset.busyLabel;
        button.setAttribute('aria-busy', 'true');
        document.querySelectorAll('form[data-busy-label] button').forEach(other => { other.disabled = true; });
        return;
      }
      setTimeout(() => { button.disabled = false; }, 6000);
    }
  });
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

  document.querySelectorAll('[data-admin-account-menu], [data-topbar-disclosure]').forEach(menu => {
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

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-dialog-open="subscription-manage"]').forEach(button => {
    button.addEventListener('click', () => {
      const dialog = document.getElementById(button.dataset.dialogOpen);
      const form = dialog?.querySelector('[data-otp-resend]');
      if (!form) return;

      const challenge = dialog.querySelector('[data-package-otp]');
      if (challenge) challenge.hidden = true;
      form.hidden = false;
      form.elements.start_fresh.value = '1';
      if (form.elements.package) form.elements.package.value = form.elements.package.dataset.currentPackage;
      if (form.elements.renew_until) form.elements.renew_until.value = '';
      form.elements.package_reason.value = '';
      const submit = form.querySelector('[data-otp-send-label]');
      submit.textContent = submit.dataset.otpSendLabel;
      dialog.querySelectorAll('.subscription-field-error').forEach(error => { error.hidden = true; });
      (form.elements.package || form.elements.renew_until || form.elements.package_reason).focus();
    });
  });
  document.querySelectorAll('[data-package-otp]').forEach(challenge => {
    const input = challenge.querySelector('.subscription-code-input');
    const slots = challenge.querySelector('.subscription-otp-slots');
    const timer = challenge.querySelector('[data-otp-time]');
    const timerBadge = timer.closest('[data-otp-countdown]');
    const expires = Date.now() + Number(challenge.dataset.packageOtp) * 1000;
    const dialog = challenge.closest('dialog');
    const editForm = dialog.querySelector('[data-otp-resend]');
    if (!challenge.hidden && dialog.open) input.focus();


    function displayDigits() {
      input.value = input.value
        .replace(/[٠-٩۰-۹]/g, digit => String((digit.charCodeAt(0) & 15)))
        .replace(/[^0-9]/g, '').slice(0, 4);
      const active = Math.min(input.selectionStart ?? input.value.length, 3);
      [...slots.children].forEach((slot, index) => {
        slot.textContent = input.value[index] || '';
        slot.toggleAttribute('data-current', index === active);
      });
    }

    function tick() {
      const seconds = Math.max(0, Math.ceil((expires - Date.now()) / 1000));
      timer.textContent = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
      timerBadge.style.setProperty('--otp-progress', `${Math.min(seconds, 300) / 300 * 100}%`);
      timerBadge.toggleAttribute('data-ending', seconds <= 30);
      if (seconds) return;
      challenge.hidden = true;
      editForm.hidden = false;
      clearInterval(interval);
    }

    input.addEventListener('input', displayDigits);
    input.addEventListener('change', displayDigits);
    input.addEventListener('keyup', displayDigits);
    input.addEventListener('click', displayDigits);
    slots.hidden = false;
    displayDigits();
    const interval = setInterval(tick, 250);
    tick();
  });
});

// Coming back from a payment page can restore the locked button from the browser's cache.
window.addEventListener('pageshow', event => {
  if (event.persisted && document.querySelector('form[data-busy-label] [aria-busy="true"]')) window.location.reload();
});
