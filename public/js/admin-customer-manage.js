// Manage customer popup: saves, resets and reads the temporary password in the background, so the page never reloads.
(() => {
  const dialog = document.getElementById('customer-manage');
  if (!dialog) return;
  const confirmation = document.getElementById('customer-reset-password');
  const row = dialog.querySelector('[data-temporary-password]');
  const secret = row.querySelector('input');
  const copy = row.querySelector('[data-copy]');
  const hidden = secret.value;
  let latest = 0;

  const send = async (url, body) => {
    const response = await fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': dialog.querySelector('[name="_token"]').value },
      body,
    });
    const result = await response.json().catch(() => ({}));
    if (response.ok) return result;
    throw Object.assign(new Error('Request failed'), { status: response.status, errors: result.errors });
  };

  const showPassword = password => {
    secret.value = password ?? hidden;
    copy.disabled = !password;
  };
  const setAvailable = available => {
    row.toggleAttribute('data-has-password', available);
    row.querySelectorAll('[data-when]').forEach(part => { part.hidden = (part.dataset.when === 'password') !== available; });
  };
  const loadPassword = async () => {
    const request = ++latest;
    try {
      const { password } = await send(row.dataset.temporaryPassword);
      if (request === latest && dialog.open) showPassword(password);
    } catch (error) {
      if (request !== latest || !dialog.open) return;
      if (error.status === 404) setAvailable(false);
      else secret.value = dialog.dataset.failure;
    }
  };
  const opened = () => {
    latest++;
    showPassword(null);
    if (dialog.open && row.hasAttribute('data-has-password')) loadPassword();
  };
  new MutationObserver(opened).observe(dialog, { attributes: true, attributeFilter: ['open'] });
  opened();

  // Replaces the parts of the page behind the popup that show what was just changed.
  const refreshPage = async () => {
    const response = await fetch(window.location.href);
    if (!response.ok || response.redirected) throw new Error('Could not refresh the customer');
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    document.querySelectorAll('[data-customer-live]').forEach(part => {
      const fresh = page.querySelector(`[data-customer-live="${part.dataset.customerLive}"]`);
      if (fresh) part.replaceWith(fresh);
    });
  };

  const showErrors = (form, error) => {
    form.querySelectorAll('.subscription-field-error:not([data-form-error])').forEach(message => message.remove());
    form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
    let shown = false;
    for (const [name, [text]] of Object.entries(error?.errors ?? {})) {
      const field = form.elements[name];
      if (!field) continue;
      const message = document.createElement('span');
      message.className = 'subscription-field-error';
      message.setAttribute('role', 'alert');
      message.textContent = text;
      field.setAttribute('aria-invalid', 'true');
      field.after(message);
      if (!shown) field.focus();
      shown = true;
    }
    const general = form.querySelector('[data-form-error]');
    general.hidden = !error || shown;
    general.textContent = general.hidden ? '' : dialog.dataset.failure;
  };

  const handle = (form, done) => form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('.btn-primary');
    if (button.disabled) return;
    showErrors(form, null);
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    try {
      await done(await send(form.action, new FormData(form)));
    } catch (error) {
      showErrors(form, error);
    } finally {
      button.disabled = false;
      button.removeAttribute('aria-busy');
    }
  });

  handle(dialog.querySelector('form'), async ({ message }) => {
    try {
      await refreshPage();
    } catch {
      window.location.reload();
      return;
    }
    dialog.close();
    document.dispatchEvent(new CustomEvent('success-toast', { detail: message }));
  });

  // Edits in the popup stay as typed: only the password row changes.
  handle(confirmation.querySelector('form'), async ({ password }) => {
    latest++;
    setAvailable(true);
    showPassword(dialog.open ? password : null);
    const created = document.getElementById('temporary-password');
    if (created) created.textContent = password;
    confirmation.close();
    copy.focus();
    refreshPage().catch(() => {});
  });
})();
