// Keeps the summary card in step with the form.
(() => {
  const form = document.querySelector('[data-customer-form]');
  if (!form) return;
  const show = (key, value) => {
    const target = form.querySelector(`[data-summary="${key}"]`);
    if (target) target.textContent = value || target.dataset.empty;
  };
  const dates = new Intl.DateTimeFormat(form.dataset.locale, { dateStyle: 'medium', timeZone: 'UTC' });
  const update = () => {
    const { name, company, expires_on: expires } = form.elements;
    const words = name.value.trim().split(/\s+/).filter(Boolean);
    show('name', name.value.trim());
    show('company', company.value.trim());
    show('initials', words.slice(0, 2).map(word => [...word][0]).join('').toUpperCase());
    show('package', form.querySelector('[name="package"]:checked')?.dataset.name);
    if (expires) show('expires', expires.value ? dates.format(new Date(expires.value + 'T00:00:00Z')) : '');
  };
  form.addEventListener('input', update);
  update();
})();
